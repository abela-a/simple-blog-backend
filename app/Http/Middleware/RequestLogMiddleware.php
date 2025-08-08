<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RequestLogMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $startTime = microtime(true);

        // Generate unique request ID for tracking
        $requestId = Str::uuid();
        $request->attributes->set('request_id', $requestId);

        // Log incoming request
        $this->logIncomingRequest($request, $requestId, $startTime);

        $response = $next($request);

        // Calculate request duration
        $duration = round((microtime(true) - $startTime) * 1000, 2); // milliseconds

        // Log response
        $this->logResponse($request, $response, $requestId, $duration);

        return $response;
    }

    /**
     * Log incoming request details
     */
    private function logIncomingRequest(Request $request, string $requestId, float $startTime): void
    {
        $headers = $request->header();

        $data = [
            'request_id' => $requestId,
            'type' => 'incoming_request',
            'method' => $request->getMethod(),
            'url' => $request->fullUrl(),
            'path' => $request->getPathInfo(),
            'ip' => $this->getClientIp($request),
            'user_agent' => $headers['user-agent'][0] ?? 'Unknown',
            'timestamp' => Carbon::now()->toISOString(),
            'headers' => $this->filterHeaders($headers),
            'query_params' => $request->query(),
        ];

        // Add authenticated user info
        $userData = $this->getUserData($request);
        if ($userData) {
            $data['user'] = $userData;
        }

        // Add request body for non-GET requests (with sensitive data filtering)
        if (! $request->isMethod('GET') && $request->getContentTypeFormat() !== 'multipart/form-data') {
            $data['request_body'] = $this->filterSensitiveData($request->all());
        }

        // Add file upload info
        if (count($request->allFiles()) > 0) {
            $data['files'] = $this->getFileInfo($request);
        }

        Log::channel('request')->info('Incoming Request', $data);
    }

    /**
     * Log response details
     */
    private function logResponse(Request $request, $response, string $requestId, float $duration): void
    {
        $statusCode = $response->getStatusCode();
        $isError = $statusCode >= 400;

        $data = [
            'request_id' => $requestId,
            'type' => 'response',
            'method' => $request->getMethod(),
            'path' => $request->getPathInfo(),
            'status_code' => $statusCode,
            'status_text' => Response::$statusTexts[$statusCode] ?? 'Unknown',
            'duration_ms' => $duration,
            'memory_usage_mb' => round(memory_get_peak_usage(true) / 1024 / 1024, 2),
            'timestamp' => Carbon::now()->toISOString(),
        ];

        // Add response content for JSON responses
        if ($response->headers->get('Content-Type') &&
            Str::contains($response->headers->get('Content-Type'), 'application/json')) {
            $contents = json_decode($response->getContent(), true);

            if ($contents !== null) {
                if (! empty($contents['message'])) {
                    $data['response']['message'] = $contents['message'];
                }

                if (! empty($contents['errors'])) {
                    $data['response']['errors'] = $contents['errors'];
                }

                if (! empty($contents['result']) && ! $isError) {
                    // Only log result structure for successful responses to avoid logging sensitive data
                    $data['response']['result_type'] = gettype($contents['result']);
                    if (is_array($contents['result'])) {
                        $data['response']['result_count'] = count($contents['result']);
                    }
                }
            }
        }

        // Add performance warnings
        if ($duration > 5000) { // 5 seconds
            $data['performance_warning'] = 'slow_request';
        }

        if (memory_get_peak_usage(true) > 128 * 1024 * 1024) { // 128MB
            $data['performance_warning'] = 'high_memory_usage';
        }

        // Use appropriate log level based on status code
        $logLevel = $isError ? 'warning' : 'info';
        $message = sprintf(
            '%s %s - %d (%sms)',
            $request->getMethod(),
            $request->getPathInfo(),
            $statusCode,
            $duration
        );

        Log::channel('request')->{$logLevel}($message, $data);
    }

    /**
     * Get real client IP address
     */
    private function getClientIp(Request $request): string
    {
        $ipKeys = [
            'HTTP_CF_CONNECTING_IP',     // CloudFlare
            'HTTP_CLIENT_IP',            // Proxy
            'HTTP_X_FORWARDED_FOR',      // Load Balancer/Proxy
            'HTTP_X_FORWARDED',          // Proxy
            'HTTP_X_CLUSTER_CLIENT_IP',  // Cluster
            'HTTP_FORWARDED_FOR',        // Proxy
            'HTTP_FORWARDED',            // Proxy
            'REMOTE_ADDR',                // Standard
        ];

        foreach ($ipKeys as $key) {
            if (! empty($_SERVER[$key])) {
                $ips = explode(',', $_SERVER[$key]);
                $ip = trim($ips[0]);

                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }

        return $request->ip();
    }

    /**
     * Filter headers to remove sensitive information
     */
    private function filterHeaders(array $headers): array
    {
        $allowedHeaders = [
            'content-type',
            'accept',
            'accept-language',
            'accept-encoding',
            'cache-control',
            'origin',
            'referer',
            'x-requested-with',
        ];

        $filtered = [];
        foreach ($allowedHeaders as $header) {
            if (isset($headers[$header])) {
                $filtered[$header] = $headers[$header][0] ?? $headers[$header];
            }
        }

        return $filtered;
    }

    /**
     * Filter sensitive data from request
     */
    private function filterSensitiveData(array $data): array
    {
        $sensitiveKeys = [
            'password',
            'password_confirmation',
            'token',
            'api_key',
            'secret',
            'credit_card',
            'ssn',
            'social_security',
        ];

        foreach ($sensitiveKeys as $key) {
            if (isset($data[$key])) {
                $data[$key] = '[FILTERED]';
            }
        }

        // Recursively filter nested arrays
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->filterSensitiveData($value);
            }
        }

        return $data;
    }

    /**
     * Get file upload information
     */
    private function getFileInfo(Request $request): array
    {
        $files = [];

        foreach ($request->allFiles() as $key => $file) {
            if (is_array($file)) {
                foreach ($file as $index => $f) {
                    $files[] = [
                        'field' => $key.'['.$index.']',
                        'name' => $f->getClientOriginalName(),
                        'size' => $f->getSize(),
                        'mime_type' => $f->getMimeType(),
                    ];
                }
            } else {
                $files[] = [
                    'field' => $key,
                    'name' => $file->getClientOriginalName(),
                    'size' => $file->getSize(),
                    'mime_type' => $file->getMimeType(),
                ];
            }
        }

        return $files;
    }

    /**
     * Get authenticated user data
     */
    private function getUserData(Request $request): ?array
    {
        // Try Sanctum authentication first (API tokens)
        $user = $request->user('sanctum');

        // If no Sanctum user, try default guard
        if (! $user) {
            $user = $request->user();
        }

        if (! $user) {
            // Check for custom auth header with JWT data as fallback
            if ($request->hasHeader('auth')) {
                $auth = json_decode($request->header('auth'), true);

                if ($auth && isset($auth['data'])) {
                    $userData = $auth['data'];

                    // Add JWT expiration info
                    $userData['jwt_exp'] = $auth['exp'] ?? null;
                    $userData['jwt_iat'] = $auth['iat'] ?? null;

                    // Format expiration time for readability
                    if (isset($auth['exp'])) {
                        $userData['jwt_expires_at'] = date('Y-m-d H:i:s', $auth['exp']);
                    }

                    return $userData;
                }
            }

            return null;
        }

        $userData = [
            'id' => $user->id,
            'email' => $user->email ?? null,
        ];

        // Add additional user fields if they exist
        if (isset($user->name)) {
            $userData['name'] = $user->name;
        }

        if (isset($user->username)) {
            $userData['username'] = $user->username;
        }

        // Add Sanctum token information if available
        $currentAccessToken = $user->currentAccessToken();
        if ($currentAccessToken) {
            $userData['token_info'] = [
                'token_id' => $currentAccessToken->id,
                'token_name' => $currentAccessToken->name,
                'abilities' => $currentAccessToken->abilities,
                'created_at' => $currentAccessToken->created_at ? $currentAccessToken->created_at->toISOString() : null,
                'last_used_at' => $currentAccessToken->last_used_at ? $currentAccessToken->last_used_at->toISOString() : null,
                'expires_at' => $currentAccessToken->expires_at ? $currentAccessToken->expires_at->toISOString() : null,
            ];
        }

        // Add role information if available
        if (isset($user->role) || method_exists($user, 'getRoleNames')) {
            if (method_exists($user, 'getRoleNames')) {
                // For Spatie Laravel Permission package
                $userData['roles'] = $user->getRoleNames()->toArray();
            } elseif (isset($user->role)) {
                $userData['role'] = $user->role;
            }
        }

        return $userData;
    }
}
