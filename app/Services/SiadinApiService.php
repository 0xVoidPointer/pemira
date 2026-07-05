<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SiadinApiService
{
    private string $baseUrl;

    private int $timeout;

    public function __construct()
    {
        $this->baseUrl = config('services.siadin.base_url', 'http://api.dinus.ac.id/api/v1/siadin');
        $this->timeout = (int) config('services.siadin.timeout', 10);
    }

    /**
     * Authenticate a student with NIM and password via SIADIN API.
     *
     * @param  string  $nim
     * @param  string  $password
     * @return array{success: bool, data?: array{access_token: string, refresh_token: string}, error?: string}
     */
    public function login(string $nim, string $password): array
    {
        try {
            $response = Http::timeout($this->timeout)
                ->post("{$this->baseUrl}/login", [
                    'username' => $nim,
                    'password' => $password,
                ]);

            if ($response->successful()) {
                $body = $response->json();
                $data = $body['data'] ?? [];

                $this->cacheTokens($nim, $data);

                return ['success' => true, 'data' => $data];
            }

            return ['success' => false, 'error' => $response->json('message', 'Invalid credentials')];
        } catch (ConnectionException $e) {
            Log::error('SIADIN API connection failed', ['error' => $e->getMessage()]);

            return ['success' => false, 'error' => 'Authentication service unavailable'];
        } catch (RequestException $e) {
            Log::error('SIADIN API request failed', ['error' => $e->getMessage()]);

            return ['success' => false, 'error' => 'Authentication service error'];
        }
    }

    /**
     * Fetch the student's mini profile using a valid access token.
     * Automatically attempts token refresh on 401.
     *
     * @param  string  $nim
     * @return array{success: bool, data?: array, error?: string}
     */
    public function getMiniProfile(string $nim): array
    {
        $accessToken = $this->getCachedAccessToken($nim);

        if (! $accessToken) {
            return ['success' => false, 'error' => 'No access token available'];
        }

        try {
            $response = Http::timeout($this->timeout)
                ->withToken($accessToken)
                ->get("{$this->baseUrl}/get-mini-profile");

            if ($response->successful()) {
                return ['success' => true, 'data' => $response->json()];
            }

            // Attempt refresh on 401
            if ($response->status() === 401) {
                $refreshed = $this->refreshToken($nim);

                if ($refreshed) {
                    $newToken = $this->getCachedAccessToken($nim);

                    $retryResponse = Http::timeout($this->timeout)
                        ->withToken($newToken)
                        ->get("{$this->baseUrl}/get-mini-profile");

                    if ($retryResponse->successful()) {
                        return ['success' => true, 'data' => $retryResponse->json()];
                    }
                }

                return ['success' => false, 'error' => 'Token expired and refresh failed'];
            }

            return ['success' => false, 'error' => $response->json('message', 'Failed to fetch profile')];
        } catch (ConnectionException $e) {
            Log::error('SIADIN API connection failed on profile fetch', ['error' => $e->getMessage()]);

            return ['success' => false, 'error' => 'Profile service unavailable'];
        }
    }

    /**
     * Refresh the SIADIN access token using the stored refresh token.
     *
     * @param  string  $nim
     * @return bool
     */
    public function refreshToken(string $nim): bool
    {
        $refreshToken = $this->getCachedRefreshToken($nim);

        if (! $refreshToken) {
            Log::warning('SIADIN refresh token not found', ['nim' => $nim]);

            return false;
        }

        try {
            $response = Http::timeout($this->timeout)
                ->post("{$this->baseUrl}/refresh-token", [
                    'refresh_token' => $refreshToken,
                ]);

            if ($response->successful()) {
                $body = $response->json();
                $data = $body['data'] ?? [];

                // Refresh only returns access_token, retain existing refresh_token
                $this->cacheAccessToken($nim, $data['access_token']);

                return true;
            }

            Log::warning('SIADIN token refresh failed', [
                'nim' => $nim,
                'status' => $response->status(),
            ]);

            // Clear stale tokens if refresh fails
            $this->clearCachedTokens($nim);

            return false;
        } catch (ConnectionException $e) {
            Log::error('SIADIN API connection failed on token refresh', ['error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Cache SIADIN tokens for a student (TTL: 23 hours as preventive measure).
     *
     * @param  string  $nim
     * @param  array{access_token?: string, refresh_token?: string}  $data
     */
    private function cacheTokens(string $nim, array $data): void
    {
        $ttl = now()->addHours(23);

        if (isset($data['access_token'])) {
            Cache::put("siadin_access_token:{$nim}", $data['access_token'], $ttl);
        }

        if (isset($data['refresh_token'])) {
            Cache::put("siadin_refresh_token:{$nim}", $data['refresh_token'], $ttl);
        }
    }

    /**
     * Cache only the access token (used after refresh, which doesn't return a new refresh_token).
     */
    private function cacheAccessToken(string $nim, string $accessToken): void
    {
        Cache::put("siadin_access_token:{$nim}", $accessToken, now()->addHours(23));
    }

    /**
     * Get the cached access token for a student.
     */
    private function getCachedAccessToken(string $nim): ?string
    {
        return Cache::get("siadin_access_token:{$nim}");
    }

    /**
     * Get the cached refresh token for a student.
     */
    private function getCachedRefreshToken(string $nim): ?string
    {
        return Cache::get("siadin_refresh_token:{$nim}");
    }

    /**
     * Clear cached tokens for a student.
     */
    private function clearCachedTokens(string $nim): void
    {
        Cache::forget("siadin_access_token:{$nim}");
        Cache::forget("siadin_refresh_token:{$nim}");
    }
}
