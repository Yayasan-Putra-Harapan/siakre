<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class OidcSsoService
{
    public function isEnabled(): bool
    {
        return (bool) config('services.sso.enabled')
            && $this->baseUrl() !== ''
            && $this->clientId() !== ''
            && $this->clientSecret() !== '';
    }

    public function baseUrl(): string
    {
        return rtrim((string) config('services.sso.base_url', 'https://sso.putraharapan.my.id'), '/');
    }

    public function clientId(): string
    {
        return trim((string) config('services.sso.client_id', ''));
    }

    public function clientSecret(): string
    {
        return trim((string) config('services.sso.client_secret', ''));
    }

    public function redirectUri(): string
    {
        $configured = trim((string) config('services.sso.redirect_uri', ''));

        return $configured !== '' ? $configured : route('sso.callback');
    }

    public function postLogoutRedirectUri(): string
    {
        $configured = trim((string) config('services.sso.post_logout_redirect_uri', ''));

        return $configured !== '' ? $configured : route('login');
    }

    public function scopes(): string
    {
        $scopes = trim((string) config('services.sso.scopes', 'openid profile email mdm'));

        return $scopes !== '' ? $scopes : 'openid profile email mdm';
    }

    /**
     * Build the OIDC authorization URL with state, nonce, and PKCE S256 challenge.
     */
    public function buildAuthorizationUrl(string $state, string $nonce, string $codeVerifier): string
    {
        $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => $this->clientId(),
            'redirect_uri' => $this->redirectUri(),
            'scope' => $this->scopes(),
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ]);

        return $this->baseUrl().'/oauth/authorize?'.$query;
    }

    /**
     * Build the OIDC end-session (Single Logout) URL.
     */
    public function buildLogoutUrl(?string $postLogoutRedirectUri = null): string
    {
        $query = http_build_query([
            'client_id' => $this->clientId(),
            'post_logout_redirect_uri' => $postLogoutRedirectUri ?: $this->postLogoutRedirectUri(),
        ]);

        return $this->baseUrl().'/oauth/logout?'.$query;
    }

    /**
     * Exchange an authorization code + PKCE code_verifier at the OIDC token endpoint.
     *
     * @return array{ok: bool, tokens?: array<string, mixed>, message?: string}
     */
    public function exchangeCodeForTokens(string $code, string $codeVerifier): array
    {
        try {
            $response = Http::acceptJson()
                ->asForm()
                ->timeout((int) config('services.sso.timeout', 10))
                ->post($this->baseUrl().'/oauth/token', [
                    'grant_type' => 'authorization_code',
                    'client_id' => $this->clientId(),
                    'client_secret' => $this->clientSecret(),
                    'redirect_uri' => $this->redirectUri(),
                    'code' => $code,
                    'code_verifier' => $codeVerifier,
                ]);
        } catch (\Throwable) {
            return [
                'ok' => false,
                'message' => 'Tidak dapat terhubung ke server SSO Yayasan saat menukar kode otorisasi.',
            ];
        }

        if ($response->failed() || ! is_array($response->json())) {
            return [
                'ok' => false,
                'message' => 'Pertukaran token SSO ditolak atau tidak valid.',
            ];
        }

        return [
            'ok' => true,
            'tokens' => $response->json(),
        ];
    }

    /**
     * Verify OIDC ID Token RS256 signature against JWKS and validate iss, aud, exp, iat, and nonce.
     *
     * @return array{ok: bool, claims?: array<string, mixed>, message?: string}
     */
    public function verifyIdToken(string $idToken, ?string $expectedNonce = null): array
    {
        $parts = explode('.', $idToken);
        if (count($parts) !== 3) {
            return ['ok' => false, 'message' => 'Format ID Token SSO tidak valid.'];
        }

        [$headerB64, $payloadB64, $signatureB64] = $parts;
        $header = json_decode($this->base64UrlDecode($headerB64), true);
        $claims = json_decode($this->base64UrlDecode($payloadB64), true);
        $signature = $this->base64UrlDecode($signatureB64);

        if (! is_array($header) || ! is_array($claims) || $signature === '') {
            return ['ok' => false, 'message' => 'Isi ID Token SSO tidak dapat dibaca.'];
        }

        if (($header['alg'] ?? null) !== 'RS256') {
            return ['ok' => false, 'message' => 'Algoritma tanda tangan ID Token SSO harus RS256.'];
        }

        $verified = $this->verifyJwtSignature($headerB64.'.'.$payloadB64, $signature, $header['kid'] ?? null);
        if (! $verified) {
            return ['ok' => false, 'message' => 'Tanda tangan ID Token SSO tidak valid.'];
        }

        $issuer = rtrim((string) ($claims['iss'] ?? ''), '/');
        if ($issuer !== $this->baseUrl()) {
            return ['ok' => false, 'message' => 'Issuer ID Token SSO tidak sesuai dengan portal Yayasan.'];
        }

        $aud = $claims['aud'] ?? null;
        $audMatches = is_array($aud)
            ? in_array($this->clientId(), $aud, true)
            : ((string) $aud === $this->clientId());

        if (! $audMatches) {
            return ['ok' => false, 'message' => 'Audience ID Token SSO tidak cocok dengan Client ID SIAKRE.'];
        }

        $now = time();
        $exp = $claims['exp'] ?? null;
        if (! is_numeric($exp) || ((int) $exp + 60) < $now) {
            return ['ok' => false, 'message' => 'Sesi ID Token SSO sudah kedaluwarsa. Silakan login ulang.'];
        }

        if (isset($claims['iat']) && is_numeric($claims['iat']) && ((int) $claims['iat'] - 600) > $now) {
            return ['ok' => false, 'message' => 'Waktu penerbitan ID Token SSO tidak valid.'];
        }

        if ($expectedNonce !== null && $expectedNonce !== '') {
            $tokenNonce = (string) ($claims['nonce'] ?? '');
            if ($tokenNonce === '' || ! hash_equals($expectedNonce, $tokenNonce)) {
                return ['ok' => false, 'message' => 'Nonce ID Token SSO tidak cocok.'];
            }
        }

        if (trim((string) ($claims['sub'] ?? '')) === '') {
            return ['ok' => false, 'message' => 'Identitas pengguna (sub) tidak ditemukan di ID Token SSO.'];
        }

        return [
            'ok' => true,
            'claims' => $claims,
        ];
    }

    /**
     * Fetch user claims from the OIDC UserInfo endpoint when additional claims are needed.
     *
     * @return array<string, mixed>
     */
    public function fetchUserInfo(string $accessToken): array
    {
        if (trim($accessToken) === '') {
            return [];
        }

        try {
            $response = Http::acceptJson()
                ->withToken($accessToken)
                ->timeout((int) config('services.sso.timeout', 10))
                ->get($this->baseUrl().'/oauth/userinfo');

            if ($response->successful() && is_array($response->json())) {
                return $response->json();
            }
        } catch (\Throwable) {
            // Fall back cleanly to ID Token claims when UserInfo is unreachable.
        }

        return [];
    }

    /**
     * Map OIDC claims (openid profile email mdm) into the payload shape expected by MasterDataSyncService.
     *
     * @param  array<string, mixed>  $claims
     * @return array<string, mixed>
     */
    public function mapClaimsToMdmUser(array $claims): array
    {
        $roles = is_array($claims['roles'] ?? null) ? array_values($claims['roles']) : [];
        $primaryRole = trim((string) ($claims['role'] ?? ($roles[0] ?? 'staf')));

        return [
            'id' => is_numeric($claims['sub'] ?? null) ? (int) $claims['sub'] : null,
            'sso_sub' => trim((string) ($claims['sub'] ?? '')),
            'name' => trim((string) ($claims['name'] ?? $claims['nickname'] ?? 'Pengguna SSO')),
            'username' => isset($claims['username']) && trim((string) $claims['username']) !== ''
                ? trim((string) $claims['username'])
                : null,
            'email' => trim((string) ($claims['email'] ?? '')),
            'role' => $primaryRole !== '' ? $primaryRole : 'staf',
            'roles' => $roles,
            'unit_id' => isset($claims['unit_id']) && is_numeric($claims['unit_id'])
                ? (int) $claims['unit_id']
                : null,
            'is_aktif' => array_key_exists('is_aktif', $claims) ? (bool) $claims['is_aktif'] : true,
        ];
    }

    private function verifyJwtSignature(string $signingInput, string $signature, ?string $kid): bool
    {
        $jwks = $this->fetchJwks(false);
        if ($this->verifyAgainstJwks($signingInput, $signature, $signatureB64Unused = $jwks, $kid)) {
            return true;
        }

        // Retry once with freshly pulled JWKS in case the SSO server rotated signing keys recently.
        $freshJwks = $this->fetchJwks(true);

        return $this->verifyAgainstJwks($signingInput, $signature, $freshJwks, $kid);
    }

    /**
     * @return array<string, mixed>
     */
    private function fetchJwks(bool $forceRefresh): array
    {
        $cacheKey = 'sso:jwks:'.sha1($this->baseUrl());

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && ! empty($cached['keys'])) {
            return $cached;
        }

        try {
            $response = Http::acceptJson()
                ->timeout((int) config('services.sso.timeout', 10))
                ->get($this->baseUrl().'/.well-known/jwks.json');

            $data = $response->successful() ? $response->json() : null;
            if (is_array($data) && ! empty($data['keys'])) {
                Cache::put($cacheKey, $data, 3600);

                return $data;
            }
        } catch (\Throwable) {
            return [];
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $jwks
     */
    private function verifyAgainstJwks(string $signingInput, string $signature, array $jwks, ?string $kid): bool
    {
        $keys = is_array($jwks['keys'] ?? null) ? $jwks['keys'] : [];
        if ($keys === []) {
            return false;
        }

        $selectedKey = null;
        if ($kid !== null && $kid !== '') {
            foreach ($keys as $candidate) {
                if (is_array($candidate) && ($candidate['kid'] ?? null) === $kid) {
                    $selectedKey = $candidate;
                    break;
                }
            }
        }

        if ($selectedKey === null) {
            $selectedKey = is_array($keys[0] ?? null) ? $keys[0] : null;
        }

        if ($selectedKey === null) {
            return false;
        }

        $pem = $this->jwkToPem($selectedKey);
        if ($pem === null) {
            return false;
        }

        $publicKey = openssl_pkey_get_public($pem);
        if ($publicKey === false) {
            return false;
        }

        return openssl_verify($signingInput, $signature, $publicKey, OPENSSL_ALGO_SHA256) === 1;
    }

    /**
     * Convert an RSA JWK (`n`, `e`) or X.509 certificate (`x5c`) into PEM format without external JWT libraries.
     *
     * @param  array<string, mixed>  $jwk
     */
    private function jwkToPem(array $jwk): ?string
    {
        if (! empty($jwk['x5c'][0]) && is_string($jwk['x5c'][0])) {
            $cert = chunk_split($jwk['x5c'][0], 64, "\n");

            return "-----BEGIN CERTIFICATE-----\n{$cert}-----END CERTIFICATE-----\n";
        }

        if (($jwk['kty'] ?? null) !== 'RSA' || empty($jwk['n']) || empty($jwk['e'])) {
            return null;
        }

        $modulus = $this->base64UrlDecode((string) $jwk['n']);
        $exponent = $this->base64UrlDecode((string) $jwk['e']);
        if ($modulus === '' || $exponent === '') {
            return null;
        }

        $rsaPublicKey = $this->asn1Sequence(
            $this->asn1Integer($modulus).$this->asn1Integer($exponent)
        );
        $rsaOid = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";
        $subjectPublicKeyInfo = $this->asn1Sequence(
            $rsaOid.$this->asn1BitString($rsaPublicKey)
        );

        return "-----BEGIN PUBLIC KEY-----\n"
            .chunk_split(base64_encode($subjectPublicKeyInfo), 64, "\n")
            ."-----END PUBLIC KEY-----\n";
    }

    private function asn1Length(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }

        $temp = ltrim(pack('N', $length), "\x00");

        return chr(0x80 | strlen($temp)).$temp;
    }

    private function asn1Integer(string $value): string
    {
        if (ord($value[0]) > 0x7F) {
            $value = "\x00".$value;
        }

        return "\x02".$this->asn1Length(strlen($value)).$value;
    }

    private function asn1Sequence(string $value): string
    {
        return "\x30".$this->asn1Length(strlen($value)).$value;
    }

    private function asn1BitString(string $value): string
    {
        $payload = "\x00".$value;

        return "\x03".$this->asn1Length(strlen($payload)).$payload;
    }

    private function base64UrlDecode(string $input): string
    {
        $remainder = strlen($input) % 4;
        if ($remainder > 0) {
            $input .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($input, '-_', '+/'), true);

        return $decoded === false ? '' : $decoded;
    }
}
