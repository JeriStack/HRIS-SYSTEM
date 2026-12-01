<?php
/**
 * Named-Permission Authorization Middleware
 * Employee HRIS & Leave Management System
 */

namespace Core;

class PermissionMiddleware extends Middleware
{
    /** @var list<string> */
    private array $capabilities;

    /**
     * @param string|list<string> $capability One or more named permission tokens (any-of OR match)
     */
    public function __construct(string|array $capability)
    {
        $this->capabilities = is_array($capability) ? array_values($capability) : [$capability];
    }

    /**
     * Verify authenticated user has required capability under centralized RBAC policy.
     */
    public function handle(): bool
    {
        $isJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
            || str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/');

        // 1. Must be authenticated with valid live account state
        if (!isAuthenticated() || !Session::verifyAuthenticatedAccountState()) {
            if ($isJson) {
                json_response([
                    'status'  => 'error',
                    'code'    => 401,
                    'message' => 'Unauthenticated: Sign in is required to access this resource.'
                ], 401);
            }

            if (!Session::hasFlash('error') && !Session::hasFlash('timeout')) {
                Session::flash('error', 'Authentication required. Please sign in to access this page.');
            }
            redirect('/login');
            return false;
        }

        // 2. Validate capability against centralized permission policy (any-of)
        $userRole = currentUserRole();
        $allowed = false;
        foreach ($this->capabilities as $cap) {
            if (Permission::can($userRole, $cap)) {
                $allowed = true;
                break;
            }
        }

        if (!$allowed) {
            http_response_code(403);
            $label = implode(' / ', $this->capabilities);

            if ($isJson) {
                json_response([
                    'status'  => 'error',
                    'code'    => 403,
                    'message' => "Forbidden: You do not have permission for '{$label}'."
                ], 403);
            }

            if (getenv('APP_ENV') !== 'testing' && (!defined('PHPUNIT_RUNNING') || !PHPUNIT_RUNNING)) {
                $errorView = __DIR__ . '/../app/views/errors/403.php';
                if (file_exists($errorView)) {
                    require $errorView;
                } else {
                    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>403 Forbidden</title></head><body style="font-family:sans-serif;text-align:center;padding:50px;"><h1>403 Forbidden</h1><p>You do not have permission to perform this operation.</p><p><a href="' . url('/dashboard') . '">Return to Dashboard</a></p></body></html>';
                }
                exit;
            }

            return false;
        }

        return true;
    }
}
