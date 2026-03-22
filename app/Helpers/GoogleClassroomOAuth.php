<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * GoogleClassroomOAuth — OAuth2 Authentication Handler
 * ═══════════════════════════════════════════════════════════════════════════
 * Manage OAuth2 flow with Google Classroom
 * ═══════════════════════════════════════════════════════════════════════════
*/

class GoogleClassroomOAuth
{
    private static string $tokenEndpoint = 'https://oauth2.googleapis.com/token';
    private static string $authEndpoint = 'https://accounts.google.com/o/oauth2/v2/auth';

    /**
     * Get authorization URL for user to click
     */
    public static function getAuthorizationUrl(string $clientId, string $redirectUri, array $scopes = []): string
    {
        $defaultScopes = [
            'https://www.googleapis.com/auth/classroom.courses.readonly',
            'https://www.googleapis.com/auth/classroom.rosters.readonly',
            'https://www.googleapis.com/auth/classroom.coursework.me',
            'https://www.googleapis.com/auth/classroom.student-submissions.me.readonly'
        ];

        $scopes = !empty($scopes) ? $scopes : $defaultScopes;
        
        $params = [
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => implode(' ', $scopes),
            'access_type' => 'offline',
            'prompt' => 'consent'
        ];

        return self::$authEndpoint . '?' . http_build_query($params);
    }

    /**
     * Exchange authorization code for tokens
     */
    public static function exchangeCodeForTokens(string $code, string $clientId, string $clientSecret, string $redirectUri): ?array
    {
        $payload = [
            'code' => $code,
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code'
        ];

        $response = self::makeRequest('POST', self::$tokenEndpoint, $payload);
        
        if ($response && isset($response['access_token'])) {
            return [
                'access_token' => $response['access_token'],
                'refresh_token' => $response['refresh_token'] ?? null,
                'expires_in' => $response['expires_in'] ?? 3600,
                'token_type' => $response['token_type'] ?? 'Bearer'
            ];
        }

        return null;
    }

    /**
     * Refresh access token using refresh token
     */
    public static function refreshAccessToken(string $refreshToken, ?string $clientId = null, ?string $clientSecret = null): ?array
    {
        // Get credentials from settings if not provided
        if (!$clientId || !$clientSecret) {
            $settings = (new GoogleClassroomSettingsModel())->getCurrent();
            if (!$settings) {
                return null;
            }
            $clientId = $clientId ?: $settings['client_id'];
            $clientSecret = $clientSecret ?: $settings['client_secret'];
        }

        $payload = [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'refresh_token' => $refreshToken,
            'grant_type' => 'refresh_token'
        ];

        $response = self::makeRequest('POST', self::$tokenEndpoint, $payload);

        if ($response && isset($response['access_token'])) {
            return [
                'access_token' => $response['access_token'],
                'expires_in' => $response['expires_in'] ?? 3600,
                'token_type' => $response['token_type'] ?? 'Bearer'
            ];
        }

        return null;
    }

    /**
     * Make HTTP request to Google API
     */
    private static function makeRequest(string $method, string $url, array $data = []): ?array
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/x-www-form-urlencoded'
            ]);
        }

        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 || $httpCode === 201) {
            return json_decode($response, true);
        }

        error_log("Google OAuth Error: HTTP $httpCode - $response");
        return null;
    }
}
