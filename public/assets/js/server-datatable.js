/**
 * Progressive Server-Side DataTable Enhancer (NEXORA HR)
 *
 * Offloads all pagination, search, rows-per-page, and column sorting to the
 * backend PHP + MySQL server while keeping transitions smooth via partial
 * DOM swaps (PJAX). Falls back gracefully to full-page navigation on any error.
 */
(function () {
    'use strict';

    var activeControllers = new WeakMap();
    var debounceTimers = new WeakMap();

    function safeDecodeSegment(value) {
        try {
            return decodeURIComponent(String(value));
        } catch (e) {
            return String(value);
        }
    }

    /**
     * Validate and normalize a URL to a safe same-origin relative path.
     * Rejects non-HTTP(S) schemes (e.g. javascript:, data:) and cross-origin targets,
     * and percent-encodes all dynamic path, query, and fragment components.
     */
    function toSafeSameOriginUrl(rawUrl) {
        if (typeof rawUrl !== 'string' || rawUrl.trim() === '') {
            return null;
        }

        var parsed;
        try {
            parsed = new URL(rawUrl, window.location.origin + window.location.pathname);
        } catch (e) {
            return null;
        }

        if (
            parsed.origin !== window.location.origin ||
            (parsed.protocol !== 'http:' && parsed.protocol !== 'https:')
        ) {
            return null;
        }

        var strippedPath = parsed.pathname.replace(/^[/\\]+/, '');
        var encodedParts = [];
        if (strippedPath !== '') {
            var rawParts = strippedPath.split('/');
            for (var i = 0; i < rawParts.length; i++) {
                encodedParts.push(encodeURIComponent(safeDecodeSegment(rawParts[i])));
            }
        }
        var encodedPath = encodedParts.join('/');

        var queryPairs = [];
        parsed.searchParams.forEach(function (value, key) {
            queryPairs.push(encodeURIComponent(key) + '=' + encodeURIComponent(value));
        });
        var encodedQuery = queryPairs.length > 0 ? '?' + queryPairs.join('&') : '';

        var encodedHash = '';
        if (parsed.hash && parsed.hash.length > 1) {
            encodedHash = '#' + encodeURIComponent(safeDecodeSegment(parsed.hash.slice(1)));
        }

        var safeRelative = '/' + encodedPath + encodedQuery + encodedHash;
        if (safeRelative.charAt(0) !== '/' || safeRelative.charAt(1) === '/') {
            return null;
        }

        return safeRelative;
    }

    function navigateToSameOrigin(rawUrl) {
        var safeUrl = toSafeSameOriginUrl(rawUrl);
        if (!safeUrl) {
            return;
        }
        window.location.assign(safeUrl);
    }

    function findTableContainer(root, tableId) {
        var nodes = root.querySelectorAll('[data-server-datatable]');
        for (var i = 0; i < nodes.length; i++) {
            if (nodes[i].getAttribute('data-server-datatable') === tableId) {
                return nodes[i];
            }
        }
        return null;
    }

    function findSearchInput(container, fieldName) {
        var inputs = container.querySelectorAll('input[data-dt-search]');
        for (var i = 0; i < inputs.length; i++) {
            if (inputs[i].getAttribute('name') === fieldName) {
                return inputs[i];
            }
        }
        return null;
    }

    function replaceContainerContents(container, nextContainer) {
        var fragment = document.createDocumentFragment();
        var child = nextContainer.firstChild;
        while (child) {
            fragment.appendChild(document.importNode(child, true));
            child = child.nextSibling;
        }
        if (typeof container.replaceChildren === 'function') {
            container.replaceChildren(fragment);
        } else {
            while (container.firstChild) {
                container.removeChild(container.firstChild);
            }
            container.appendChild(fragment);
        }
    }

    function buildFormUrl(form) {
        var action = form.getAttribute('action') || window.location.pathname;
        var hash = '';
        var hashIdx = action.indexOf('#');
        if (hashIdx !== -1) {
            hash = action.slice(hashIdx);
            action = action.slice(0, hashIdx);
        }

        var params = new URLSearchParams();
        var data = new FormData(form);
        data.forEach(function (val, key) {
            var str = String(val).trim();
            if (str !== '') {
                params.set(key, str);
            }
        });

        var qs = params.toString();
        return toSafeSameOriginUrl(action + (qs ? '?' + qs : '') + hash);
    }

    function swapContainer(container, targetUrl, options) {
        options = options || {};
        var safeUrl = toSafeSameOriginUrl(targetUrl);
        if (!safeUrl) {
            return;
        }

        var tableId = container.getAttribute('data-server-datatable');
        if (!tableId || !window.fetch || !window.DOMParser) {
            navigateToSameOrigin(safeUrl);
            return;
        }

        var prevController = activeControllers.get(container);
        if (prevController && typeof prevController.abort === 'function') {
            prevController.abort();
        }

        var controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
        if (controller) {
            activeControllers.set(container, controller);
        }

        container.setAttribute('aria-busy', 'true');

        fetch(safeUrl, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'text/html'
            },
            signal: controller ? controller.signal : undefined
        })
            .then(function (resp) {
                if (!resp.ok || (resp.redirected && resp.url && resp.url.indexOf('/login') !== -1)) {
                    navigateToSameOrigin(safeUrl);
                    return null;
                }
                return resp.text();
            })
            .then(function (html) {
                if (html === null) {
                    return;
                }
                var parser = new DOMParser();
                var doc = parser.parseFromString(html, 'text/html');
                var nextContainer = findTableContainer(doc, tableId);
                if (!nextContainer) {
                    navigateToSameOrigin(safeUrl);
                    return;
                }

                replaceContainerContents(container, nextContainer);
                container.removeAttribute('aria-busy');

                if (window.history && typeof window.history.replaceState === 'function') {
                    if (options.replaceState) {
                        window.history.replaceState({ dtTableId: tableId }, '', safeUrl);
                    } else {
                        window.history.pushState({ dtTableId: tableId }, '', safeUrl);
                    }
                }

                if (options.refocusSearchName) {
                    var input = findSearchInput(container, options.refocusSearchName);
                    if (input) {
                        input.focus();
                        try {
                            var len = input.value.length;
                            input.setSelectionRange(len, len);
                        } catch (e) {}
                    }
                } else if (options.scrollIntoView) {
                    var rect = container.getBoundingClientRect();
                    if (rect.top < 72 || rect.top > window.innerHeight - 100) {
                        container.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                }
            })
            .catch(function (err) {
                if (err && err.name === 'AbortError') {
                    return;
                }
                container.removeAttribute('aria-busy');
                navigateToSameOrigin(safeUrl);
            });
    }

    // Delegated click handler for pagination & sortable column header links
    document.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }
        var link = event.target.closest('a[data-dt-link]');
        if (!link) {
            return;
        }
        var container = link.closest('[data-server-datatable]');
        if (!container) {
            return;
        }
        var href = toSafeSameOriginUrl(link.getAttribute('href'));
        if (!href) {
            return;
        }
        event.preventDefault();
        swapContainer(container, href, { scrollIntoView: true });
    });

    // Delegated change handler for rows-per-page selector
    document.addEventListener('change', function (event) {
        var select = event.target.closest('select[data-dt-per-page]');
        if (!select) {
            return;
        }
        var selectedOption = select.options[select.selectedIndex];
        var targetUrl = selectedOption ? toSafeSameOriginUrl(selectedOption.getAttribute('data-url')) : null;
        if (!targetUrl) {
            return;
        }
        var container = select.closest('[data-server-datatable]');
        if (container) {
            swapContainer(container, targetUrl, { scrollIntoView: false });
        } else {
            navigateToSameOrigin(targetUrl);
        }
    });

    // Delegated submit handler for server-side search/filter forms inside a datatable container
    document.addEventListener('submit', function (event) {
        var form = event.target.closest('form[data-dt-form]');
        if (!form) {
            return;
        }
        var container = form.closest('[data-server-datatable]');
        if (!container) {
            return;
        }
        var targetUrl = buildFormUrl(form);
        if (!targetUrl) {
            return;
        }
        event.preventDefault();
        swapContainer(container, targetUrl, { scrollIntoView: false });
    });

    // Debounced live server-side search on inputs marked data-dt-search
    document.addEventListener('input', function (event) {
        var input = event.target.closest('input[data-dt-search]');
        if (!input) {
            return;
        }
        var form = input.closest('form[data-dt-form]');
        var container = input.closest('[data-server-datatable]');
        if (!form || !container) {
            return;
        }
        var prevTimer = debounceTimers.get(input);
        if (prevTimer) {
            window.clearTimeout(prevTimer);
        }
        var timer = window.setTimeout(function () {
            var targetUrl = buildFormUrl(form);
            if (!targetUrl) {
                return;
            }
            swapContainer(container, targetUrl, {
                replaceState: true,
                refocusSearchName: input.getAttribute('name') || ''
            });
        }, 350);
        debounceTimers.set(input, timer);
    });

    // Handle browser back/forward cleanly
    window.addEventListener('popstate', function (event) {
        if (event.state && event.state.dtTableId) {
            window.location.reload();
        }
    });
})();
