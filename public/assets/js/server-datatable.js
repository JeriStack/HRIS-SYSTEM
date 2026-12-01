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
        return action + (qs ? '?' + qs : '') + hash;
    }

    function swapContainer(container, targetUrl, options) {
        options = options || {};
        var tableId = container.getAttribute('data-server-datatable');
        if (!tableId || !window.fetch || !window.DOMParser) {
            window.location.assign(targetUrl);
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

        fetch(targetUrl, {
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
                    window.location.assign(targetUrl);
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
                var nextContainer = doc.querySelector('[data-server-datatable="' + CSS.escape(tableId) + '"]');
                if (!nextContainer) {
                    window.location.assign(targetUrl);
                    return;
                }

                container.innerHTML = nextContainer.innerHTML;
                container.removeAttribute('aria-busy');

                if (window.history && typeof window.history.replaceState === 'function') {
                    if (options.replaceState) {
                        window.history.replaceState({ dtTableId: tableId }, '', targetUrl);
                    } else {
                        window.history.pushState({ dtTableId: tableId }, '', targetUrl);
                    }
                }

                if (options.refocusSearchName) {
                    var input = container.querySelector('input[data-dt-search][name="' + CSS.escape(options.refocusSearchName) + '"]');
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
                window.location.assign(targetUrl);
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
        var href = link.getAttribute('href');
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
        var targetUrl = selectedOption ? selectedOption.getAttribute('data-url') : '';
        if (!targetUrl) {
            return;
        }
        var container = select.closest('[data-server-datatable]');
        if (container) {
            swapContainer(container, targetUrl, { scrollIntoView: false });
        } else {
            window.location.assign(targetUrl);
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
        event.preventDefault();
        var targetUrl = buildFormUrl(form);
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
