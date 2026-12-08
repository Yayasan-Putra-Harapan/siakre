<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MasterDataClientService
{
    public function isEnabled(): bool
    {
        return (bool) config('services.mdm.enabled', false)
            && $this->baseUrl() !== '';
    }

    public function baseUrl(): string
    {
        return rtrim((string) config('services.mdm.base_url', ''), '/');
    }

    /**
     * Get the configured static system API token for SIAKRE -> MDM synchronization.
     */
    public function systemToken(): string
    {
        return trim((string) config('services.mdm.api_token', ''));
    }

    /**
     * Determine whether SIAKRE is configured to use a single static MDM system token.
     */
    public function hasSystemToken(): bool
    {
        return $this->systemToken() !== '';
    }

    /**
     * Resolve the effective MDM API bearer token: prefer static system token, falling back to session token.
     */
    public function resolveToken(?string $sessionToken = null): string
    {
        $systemToken = $this->systemToken();
        if ($systemToken !== '') {
            return $systemToken;
        }

        return trim((string) $sessionToken);
    }

    public function ssoLoginUrl(): ?string
    {
        $url = config('services.mdm.sso_login_url');

        return is_string($url) && trim($url) !== '' ? trim($url) : null;
    }

    public function ssoProfileUrl(): string
    {
        $url = config('services.mdm.sso_profile_url');
        if (is_string($url) && trim($url) !== '') {
            return trim($url);
        }

        return $this->baseUrl() !== '' ? $this->baseUrl().'/profile' : '#';
    }

    /**
     * Authenticate email/username and password against Master Data Yayasan API.
     *
     * @return array{ok: bool, status: int, message: string, data: array<string, mixed>, connection_error: bool}
     */
    public function login(string $login, string $password, string $deviceName = 'siakre_web'): array
    {
        try {
            $response = $this->http()->post('/api/v1/auth/login', [
                'login' => $login,
                'password' => $password,
                'device_name' => $deviceName,
            ]);

            if (! $response->successful()) {
                return [
                    'ok' => false,
                    'status' => $response->status(),
                    'message' => $this->extractErrorMessage(
                        $response,
                        'Email/username atau kata sandi tidak cocok dengan data Master Data Yayasan.'
                    ),
                    'data' => [],
                    'connection_error' => $response->status() >= 500,
                ];
            }

            $payload = $response->json('data');
            if (! is_array($payload) || empty($payload['token']) || ! is_array($payload['user'] ?? null)) {
                return [
                    'ok' => false,
                    'status' => 502,
                    'message' => 'Respons autentikasi dari server Master Data Yayasan tidak lengkap.',
                    'data' => [],
                    'connection_error' => true,
                ];
            }

            return [
                'ok' => true,
                'status' => $response->status(),
                'message' => (string) ($response->json('message') ?? 'Autentikasi berhasil.'),
                'data' => $payload,
                'connection_error' => false,
            ];
        } catch (\Throwable $e) {
            Log::warning('MDM auth login connection error', ['error' => $e->getMessage()]);

            return [
                'ok' => false,
                'status' => 503,
                'message' => 'Tidak dapat terhubung ke server Master Data Yayasan. Pastikan layanan Master Data aktif lalu coba lagi.',
                'data' => [],
                'connection_error' => true,
            ];
        }
    }

    /**
     * Fetch the currently authenticated user profile from Master Data using a Sanctum token.
     *
     * @return array{ok: bool, status: int, message: string, user: array<string, mixed>, connection_error: bool}
     */
    public function me(string $token): array
    {
        try {
            $response = $this->http($token)->get('/api/v1/auth/me');

            if (! $response->successful()) {
                return [
                    'ok' => false,
                    'status' => $response->status(),
                    'message' => $this->extractErrorMessage($response, 'Sesi token Master Data tidak valid atau telah berakhir.'),
                    'user' => [],
                    'connection_error' => $response->status() >= 500,
                ];
            }

            $user = $response->json('data');
            if (! is_array($user) || empty($user['id'])) {
                return [
                    'ok' => false,
                    'status' => 502,
                    'message' => 'Data pengguna dari Master Data tidak valid.',
                    'user' => [],
                    'connection_error' => true,
                ];
            }

            return [
                'ok' => true,
                'status' => $response->status(),
                'message' => 'OK',
                'user' => $user,
                'connection_error' => false,
            ];
        } catch (\Throwable $e) {
            Log::warning('MDM /auth/me connection error', ['error' => $e->getMessage()]);

            return [
                'ok' => false,
                'status' => 503,
                'message' => 'Koneksi ke Master Data Yayasan gagal.',
                'user' => [],
                'connection_error' => true,
            ];
        }
    }

    /**
     * Best-effort revocation of current Sanctum token on Master Data during logout.
     */
    public function logout(string $token): void
    {
        if (trim($token) === '') {
            return;
        }

        try {
            $this->http($token)->post('/api/v1/auth/logout');
        } catch (\Throwable $e) {
            Log::info('MDM logout notice (non-fatal)', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Fetch education units from Master Data.
     *
     * @return array{ok: bool, items: list<array<string, mixed>>, message: string}
     */
    public function fetchUnits(string $token, int $perPage = 100): array
    {
        return $this->fetchPaginatedResource($token, '/api/v1/units', ['is_aktif' => 1], $perPage, 3);
    }

    /**
     * Fetch single unit detail (includes siswa & karyawan counts via UnitApiController@show).
     *
     * @return array{ok: bool, item: array<string, mixed>, message: string}
     */
    public function fetchUnit(string $token, int $unitId): array
    {
        try {
            $response = $this->http($token)->get("/api/v1/units/{$unitId}");
            if (! $response->successful()) {
                return ['ok' => false, 'item' => [], 'message' => $this->extractErrorMessage($response, 'Gagal mengambil detail unit.')];
            }

            $item = $response->json('data') ?? $response->json();

            return [
                'ok' => is_array($item) && ! empty($item['id']),
                'item' => is_array($item) ? $item : [],
                'message' => 'OK',
            ];
        } catch (\Throwable $e) {
            Log::warning('MDM fetchUnit failed', ['unit_id' => $unitId, 'error' => $e->getMessage()]);

            return ['ok' => false, 'item' => [], 'message' => 'Koneksi ke Master Data gagal.'];
        }
    }

    /**
     * Fetch paginated users list from Master Data.
     *
     * @param  array<string, mixed>  $filters
     * @return array{ok: bool, items: list<array<string, mixed>>, message: string}
     */
    public function fetchUsers(string $token, array $filters = [], int $perPage = 100, int $maxPages = 10): array
    {
        return $this->fetchPaginatedResource($token, '/api/v1/users', $filters, $perPage, $maxPages);
    }

    /**
     * Fetch single user with loaded unit/karyawan/siswa/orangTua relations from Master Data.
     *
     * @return array{ok: bool, item: array<string, mixed>, message: string}
     */
    public function fetchUser(string $token, int $userId): array
    {
        try {
            $response = $this->http($token)->get("/api/v1/users/{$userId}");
            if (! $response->successful()) {
                return ['ok' => false, 'item' => [], 'message' => $this->extractErrorMessage($response, 'Pengguna tidak ditemukan di Master Data.')];
            }

            $item = $response->json('data') ?? $response->json();

            return [
                'ok' => is_array($item) && ! empty($item['id']),
                'item' => is_array($item) ? $item : [],
                'message' => 'OK',
            ];
        } catch (\Throwable $e) {
            Log::warning('MDM fetchUser failed', ['user_id' => $userId, 'error' => $e->getMessage()]);

            return ['ok' => false, 'item' => [], 'message' => 'Koneksi ke Master Data gagal.'];
        }
    }

    /**
     * Fetch academic years from Master Data.
     *
     * @return array{ok: bool, items: list<array<string, mixed>>, message: string}
     */
    public function fetchAcademicYears(string $token): array
    {
        return $this->fetchPaginatedResource($token, '/api/v1/tahun-ajaran', [], 50, 2);
    }

    /**
     * Fetch employees/teachers from Master Data (read-only accreditation support telemetry).
     *
     * @param  array<string, mixed>  $filters
     * @return array{ok: bool, items: list<array<string, mixed>>, message: string}
     */
    public function fetchKaryawan(string $token, array $filters = [], int $perPage = 100): array
    {
        return $this->fetchPaginatedResource($token, '/api/v1/karyawan', $filters, $perPage, 5);
    }

    /**
     * Shared paginated GET helper supporting Laravel Resource collections.
     *
     * @param  array<string, mixed>  $query
     * @return array{ok: bool, items: list<array<string, mixed>>, message: string}
     */
    private function fetchPaginatedResource(
        string $token,
        string $uri,
        array $query = [],
        int $perPage = 100,
        int $maxPages = 5
    ): array {
        if (trim($token) === '' || ! $this->isEnabled()) {
            return ['ok' => false, 'items' => [], 'message' => 'Integrasi Master Data belum aktif atau token tidak tersedia.'];
        }

        $items = [];
        $page = 1;

        try {
            do {
                $response = $this->http($token)->get($uri, array_merge($query, [
                    'per_page' => $perPage,
                    'page' => $page,
                ]));

                if (! $response->successful()) {
                    return [
                        'ok' => false,
                        'items' => $items,
                        'message' => $this->extractErrorMessage($response, 'Gagal mengambil data dari Master Data.'),
                    ];
                }

                $json = $response->json();
                $pageItems = is_array($json['data'] ?? null) ? $json['data'] : (is_array($json) ? $json : []);
                foreach ($pageItems as $row) {
                    if (is_array($row)) {
                        $items[] = $row;
                    }
                }

                $lastPage = (int) ($json['meta']['last_page'] ?? 1);
                $page++;
            } while ($page <= $lastPage && $page <= $maxPages);

            return [
                'ok' => true,
                'items' => $items,
                'message' => 'OK',
            ];
        } catch (\Throwable $e) {
            Log::warning('MDM fetchPaginatedResource failed', ['uri' => $uri, 'error' => $e->getMessage()]);

            return [
                'ok' => false,
                'items' => $items,
                'message' => 'Gagal terhubung ke server Master Data Yayasan.',
            ];
        }
    }

    private function http(?string $token = null): PendingRequest
    {
        $request = Http::baseUrl($this->baseUrl())
            ->acceptJson()
            ->connectTimeout(4)
            ->timeout(max(3, (int) config('services.mdm.timeout', 8)));

        if ($token !== null && trim($token) !== '') {
            $request = $request->withToken($token);
        }

        return $request;
    }

    private function extractErrorMessage(Response $response, string $fallback): string
    {
        $message = $response->json('message');
        if (is_string($message) && trim($message) !== '') {
            return trim($message);
        }

        $errors = $response->json('errors');
        if (is_array($errors)) {
            $firstError = collect($errors)->flatten()->first();
            if (is_string($firstError) && trim($firstError) !== '') {
                return trim($firstError);
            }
        }

        return $fallback;
    }
}
