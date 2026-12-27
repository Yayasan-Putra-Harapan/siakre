<?php

namespace Tests\Feature;

use App\Enums\Jenjang;
use App\Enums\UserRole;
use App\Models\OperatorAssignment;
use App\Models\SchoolUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OidcSsoTest extends TestCase
{
    use RefreshDatabase;

    private string $privateKeyPem = '';

    /** @var array<string, mixed> */
    private array $jwksPayload = [];

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        config([
            'services.sso.enabled' => true,
            'services.sso.base_url' => 'https://sso.putraharapan.my.id',
            'services.sso.client_id' => 'siakre-client-id',
            'services.sso.client_secret' => 'siakre-client-secret',
            'services.sso.redirect_uri' => 'https://siakre.putraharapan.my.id/sso/callback',
            'services.sso.post_logout_redirect_uri' => 'https://siakre.putraharapan.my.id/login',
            'services.sso.scopes' => 'openid profile email mdm',
        ]);

        $this->privateKeyPem = str_replace("\r\n", "\n", <<<'PEM'
-----BEGIN PRIVATE KEY-----
MIIEvAIBADANBgkqhkiG9w0BAQEFAASCBKYwggSiAgEAAoIBAQCij7xXY/Nwg0WT
fkUs8qXBsInFnlOaf/q1PT6Rm2K6K5+3oVxO+af95KJbHpDwRP4k/fst6j3I8vye
w4UaQUDRm+IN8dQTTjAarUYPIBYivnnNWXRQDadyGPPYQ2QQXWgTS1upZuwlGF57
aK1/rBZ8F1Lz3OLdenk2nszp5z2fWkg7gjtC5qt+feEbHW3pWfY0yce27ayFauuM
p0iC9IXr7E736i5HOp6ISUvITn6VZn0i7aZQMBeToeBhNh5sJVcczhhg7nCYlQWH
lz/kOgv2qkGmrWiDHIIrxtHD8Z/cKdvCGoCMPuBaWCfQOeD1RaxVZyuJ3wQ6PM3x
+Q+0cnWJAgMBAAECggEAAjK4Sn/LUN5pi9PqGFT2VuXkrU8DXgjZDfnUWfB4/BtB
Qrw4zOxwpvqgOBr9GKoOvCBjxyMgnRtSBl9qFrseFJU5NK/+eE/uBjt2ys4Q8fz4
AypwhzpxwF6/gaOnW41vNyhuhovYxPU2SrUeeFPOV5luI9QYejqOn2V9GTRyTULC
/wEdFmddY+lz0W1RNmy0wCqzF/Q5jPkkrA2yYq9gOtI6OrNARX4Ir8dg2t6sIASv
OzauQOrc6k3fsto9JEkDLsh/qxZYyLAQpFbDRQz/KZVWPJbW6SB4Pij5blSbvHYb
pvsrWmcQTkQ46BAvWuAbGnPPnS5ieebfatO1USyUPQKBgQDMjTloImWA/6Ey/sTT
UgDb2K9X+5FMyA1Nk2twrZwXBlUP8qn7jpeItqRWx0vOUVFp+L5PzU09ryy73A9P
i3SAxe+ji7CdkXW3YJo3oaxk7FF7Vl1QtDJL0wuHPvUKYEpzN/Fwd5yjSKWOt4Qu
5aPkCKk8ThcQdl4S1ZDR3eH4xQKBgQDLctNrcdaZn9mnFAr/wOCmo0kWdEwKYU+6
vi9oa+FIvRPKcnFt9t/3fStR+PctEbzqLFNK3aTCV3Oqnod99AL1/VNNUwYrX8UR
o431B/Jw9zLEQEIKgkMMwwn21NSItjMMPLWW3S6teOHFDtyDAfPPYZOQNvFUh5bU
yMf8DG3t9QKBgHTXOnJkK2zLGA4j/tPipIDvvgDYvv+HyimEyrs7P8zbHh2U9Emw
ApjiEu9Kud9pDcMlhbfZwoQ4mqnYIprCQtMHvUHDGih3HTGZKZ4baHjhkA2OoJDn
zU8Ihy5C5P9/TyePTgd7G2sdpQvngcaz/7DSzbCXvo71vfiuKyHlxx0tAoGABZ5s
PGFufduuVTD2hM285p1H3XjkyLybSRsLkCS6mhmuvD6g51qUIO+yDJeFrBb7UrRa
sIyiikOEDEhIka/1jPmsHUyXtQb2GGCeARBxH7GUE1t693NVirqwQcLrA8OUcVgT
49DEA0J9acXZTTz2kNmvC6KY067S+Zl5/HoTZykCgYAF8KCNiHMRr8xXFEKHwCsP
vVSj3M/VsfmunSvhyzTMidwtGjhSWrZ3MXp6dXP4/f9TWlcpbcJFO3CHuRUMANYg
/UjdDAYa60uTWTB1/xWf7ORtfbxf5K1kKreEgbaZSgVeI0O8odWhOUtxOUwf2kBz
D7ih71ji4WFlih8++ebDew==
-----END PRIVATE KEY-----
PEM);

        $this->jwksPayload = [
            'keys' => [
                [
                    'kty' => 'RSA',
                    'use' => 'sig',
                    'alg' => 'RS256',
                    'kid' => 'sso-key-1',
                    'n' => 'oo-8V2PzcINFk35FLPKlwbCJxZ5Tmn_6tT0-kZtiuiuft6FcTvmn_eSiWx6Q8ET-JP37Leo9yPL8nsOFGkFA0ZviDfHUE04wGq1GDyAWIr55zVl0UA2nchjz2ENkEF1oE0tbqWbsJRhee2itf6wWfBdS89zi3Xp5Np7M6ec9n1pIO4I7Quarfn3hGx1t6Vn2NMnHtu2shWrrjKdIgvSF6-xO9-ouRzqeiElLyE5-lWZ9Iu2mUDAXk6HgYTYebCVXHM4YYO5wmJUFh5c_5DoL9qpBpq1ogxyCK8bRw_Gf3CnbwhqAjD7gWlgn0Dng9UWsVWcrid8EOjzN8fkPtHJ1iQ',
                    'e' => 'AQAB',
                ],
            ],
        ];
    }

    public function test_login_page_shows_sso_button_and_redirects_with_pkce_state_and_nonce(): void
    {
        $this->get(route('login'))
            ->assertStatus(200)
            ->assertSee('Masuk melalui SSO Portal Yayasan')
            ->assertSee(route('sso.login'), false);

        $response = $this->get(route('sso.login'));
        $response->assertRedirect();

        $targetUrl = (string) $response->headers->get('Location');
        $this->assertStringStartsWith('https://sso.putraharapan.my.id/oauth/authorize?', $targetUrl);

        parse_str((string) parse_url($targetUrl, PHP_URL_QUERY), $query);

        $this->assertSame('code', $query['response_type'] ?? null);
        $this->assertSame('siakre-client-id', $query['client_id'] ?? null);
        $this->assertSame('https://siakre.putraharapan.my.id/sso/callback', $query['redirect_uri'] ?? null);
        $this->assertSame('openid profile email mdm', $query['scope'] ?? null);
        $this->assertSame('S256', $query['code_challenge_method'] ?? null);
        $this->assertNotEmpty($query['state'] ?? null);
        $this->assertNotEmpty($query['nonce'] ?? null);
        $this->assertNotEmpty($query['code_challenge'] ?? null);

        $expectedChallenge = $this->base64UrlEncode(
            hash('sha256', (string) session('sso_code_verifier'), true)
        );
        $this->assertSame($expectedChallenge, $query['code_challenge']);
        $this->assertSame(session('sso_state'), $query['state']);
    }

    public function test_superadmin_can_login_via_oidc_callback_and_logout_via_end_session(): void
    {
        $nonce = 'nonce-superadmin-123';
        $idToken = $this->signIdToken([
            'iss' => 'https://sso.putraharapan.my.id',
            'aud' => 'siakre-client-id',
            'sub' => '1',
            'name' => 'Administrator Yayasan',
            'email' => 'admin.sso@putraharapan.my.id',
            'username' => 'admin_sso',
            'role' => 'superadmin',
            'roles' => ['superadmin'],
            'is_aktif' => true,
            'nonce' => $nonce,
            'iat' => time() - 10,
            'exp' => time() + 600,
        ]);

        Http::fake([
            'https://sso.putraharapan.my.id/oauth/token' => Http::response([
                'token_type' => 'Bearer',
                'access_token' => 'sso-access-token',
                'id_token' => $idToken,
            ], 200),
            'https://sso.putraharapan.my.id/.well-known/jwks.json' => Http::response($this->jwksPayload, 200),
        ]);

        $response = $this->withSession([
            'sso_state' => 'valid-state-abc',
            'sso_nonce' => $nonce,
            'sso_code_verifier' => 'verifier-abc-123',
        ])->get(route('sso.auth-callback', [
            'state' => 'valid-state-abc',
            'code' => 'auth-code-123',
        ]));

        $response->assertRedirect(route('admin.dashboard'));

        $admin = User::where('sso_sub', '1')->firstOrFail();
        $this->assertSame(1, $admin->master_user_id);
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue(auth()->check());
        $this->assertTrue((bool) session('sso_authenticated'));

        // Logging out redirects to OIDC end_session_endpoint
        $logoutResponse = $this->post(route('logout'));
        $logoutResponse->assertRedirect(
            'https://sso.putraharapan.my.id/oauth/logout?client_id=siakre-client-id&post_logout_redirect_uri='.urlencode('https://siakre.putraharapan.my.id/login')
        );
        $this->assertGuest();
    }

    public function test_assigned_operator_can_login_via_oidc_while_student_is_rejected(): void
    {
        $smpUnit = SchoolUnit::resolveForJenjang(Jenjang::Smp, 'SMP Putra Harapan', '20201003');
        $smpUnit->update(['master_unit_id' => 4]);

        $operatorUser = User::factory()->create([
            'master_user_id' => 25,
            'name' => 'Rina Wijaya, M.Pd',
            'email' => 'rina.smp@putraharapan.my.id',
            'role' => UserRole::Operator,
            'school_unit_id' => $smpUnit->id,
            'jenjang' => Jenjang::Smp,
            'school_name' => $smpUnit->name,
            'password' => null,
            'is_active' => true,
        ]);

        OperatorAssignment::create([
            'user_id' => $operatorUser->id,
            'school_unit_id' => $smpUnit->id,
            'is_active' => true,
            'assigned_at' => now(),
        ]);

        $opNonce = 'nonce-operator-456';
        $opIdToken = $this->signIdToken([
            'iss' => 'https://sso.putraharapan.my.id',
            'aud' => 'siakre-client-id',
            'sub' => '25',
            'name' => 'Rina Wijaya, M.Pd',
            'email' => 'rina.smp@putraharapan.my.id',
            'role' => 'guru',
            'roles' => ['guru'],
            'unit_id' => 4,
            'is_aktif' => true,
            'nonce' => $opNonce,
            'iat' => time() - 5,
            'exp' => time() + 600,
        ]);

        $studentNonce = 'nonce-student-789';
        $studentIdToken = $this->signIdToken([
            'iss' => 'https://sso.putraharapan.my.id',
            'aud' => 'siakre-client-id',
            'sub' => '99',
            'name' => 'Siswa Uji',
            'email' => 'siswa@putraharapan.my.id',
            'role' => 'siswa',
            'roles' => ['siswa'],
            'is_aktif' => true,
            'nonce' => $studentNonce,
            'iat' => time() - 5,
            'exp' => time() + 600,
        ]);

        Http::fake([
            'https://sso.putraharapan.my.id/oauth/token' => Http::sequence()
                ->push(['token_type' => 'Bearer', 'access_token' => 'tok-op', 'id_token' => $opIdToken], 200)
                ->push(['token_type' => 'Bearer', 'access_token' => 'tok-stu', 'id_token' => $studentIdToken], 200),
            'https://sso.putraharapan.my.id/.well-known/jwks.json' => Http::response($this->jwksPayload, 200),
        ]);

        $this->withSession([
            'sso_state' => 'state-op',
            'sso_nonce' => $opNonce,
            'sso_code_verifier' => 'verifier-op',
        ])->get(route('sso.callback', [
            'state' => 'state-op',
            'code' => 'code-op',
        ]))->assertRedirect(route('operator.dashboard'));

        $this->assertSame('25', $operatorUser->fresh()->sso_sub);
        $this->assertAuthenticatedAs($operatorUser);

        auth()->logout();

        $this->withSession([
            'sso_state' => 'state-stu',
            'sso_nonce' => $studentNonce,
            'sso_code_verifier' => 'verifier-stu',
        ])->get(route('sso.callback', [
            'state' => 'state-stu',
            'code' => 'code-stu',
        ]))->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_oidc_callback_rejects_invalid_state_and_tampered_or_wrong_nonce_id_tokens(): void
    {
        $this->withSession([
            'sso_state' => 'expected-state',
            'sso_nonce' => 'expected-nonce',
            'sso_code_verifier' => 'verifier-xyz',
        ])->get(route('sso.callback', [
            'state' => 'tampered-state',
            'code' => 'code-123',
        ]))->assertStatus(419);

        $wrongNonceToken = $this->signIdToken([
            'iss' => 'https://sso.putraharapan.my.id',
            'aud' => 'siakre-client-id',
            'sub' => '1',
            'role' => 'superadmin',
            'nonce' => 'wrong-nonce',
            'iat' => time() - 5,
            'exp' => time() + 600,
        ]);

        Http::fake([
            'https://sso.putraharapan.my.id/oauth/token' => Http::response([
                'token_type' => 'Bearer',
                'access_token' => 'tok-bad',
                'id_token' => $wrongNonceToken,
            ], 200),
            'https://sso.putraharapan.my.id/.well-known/jwks.json' => Http::response($this->jwksPayload, 200),
        ]);

        $this->withSession([
            'sso_state' => 'good-state',
            'sso_nonce' => 'expected-nonce',
            'sso_code_verifier' => 'verifier-xyz',
        ])->get(route('sso.callback', [
            'state' => 'good-state',
            'code' => 'code-bad-nonce',
        ]))->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_sso_enabled_mode_blocks_unassigned_teacher_and_shows_sso_whitelist_ui(): void
    {
        $this->get(route('login'))
            ->assertStatus(200)
            ->assertSee('Masuk melalui SSO Portal Yayasan')
            ->assertDontSee('atau masuk langsung (cadangan)');

        $teacherNonce = 'nonce-unassigned-teacher';
        $teacherIdToken = $this->signIdToken([
            'iss' => 'https://sso.putraharapan.my.id',
            'aud' => 'siakre-client-id',
            'sub' => '777',
            'name' => 'Guru Biasa',
            'email' => 'guru.biasa@putraharapan.my.id',
            'role' => 'guru',
            'roles' => ['guru'],
            'is_aktif' => true,
            'nonce' => $teacherNonce,
            'iat' => time() - 5,
            'exp' => time() + 600,
        ]);

        Http::fake([
            'https://sso.putraharapan.my.id/oauth/token' => Http::response([
                'token_type' => 'Bearer',
                'access_token' => 'tok-teacher',
                'id_token' => $teacherIdToken,
            ], 200),
            'https://sso.putraharapan.my.id/.well-known/jwks.json' => Http::response($this->jwksPayload, 200),
        ]);

        // Unassigned teacher is authenticated by SSO, then rejected cleanly by SIAKRE access whitelist
        $this->withSession([
            'sso_state' => 'state-teacher',
            'sso_nonce' => $teacherNonce,
            'sso_code_verifier' => 'verifier-teacher',
        ])->get(route('sso.auth-callback', [
            'state' => 'state-teacher',
            'code' => 'code-teacher',
        ]))->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();

        // Admin operators page displays SSO whitelist notice instead of password-creation invite UI
        $admin = User::factory()->create([
            'name' => 'Admin Yayasan',
            'email' => 'admin.ui@putraharapan.my.id',
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->withSession([
                'generated_invite' => [
                    'operator_name' => 'Guru TK',
                    'operator_email' => 'guru.tk.3@putraharapan.my.id',
                    'unit_name' => 'TK Putra Harapan',
                    'url' => 'https://siakre.putraharapan.my.id/invite/dummy',
                    'whatsapp_message' => 'dummy',
                    'expires_at_label' => '3 Jan 2027',
                ],
            ])
            ->get(route('admin.operators.index'))
            ->assertStatus(200)
            ->assertSee('Akses Operator Diaktifkan (Login SSO)')
            ->assertSee('Salin Pemberitahuan Akses')
            ->assertDontSee('Tautan Undangan Operator Siap Dikirim');
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    private function signIdToken(array $claims): string
    {
        $header = $this->base64UrlEncode((string) json_encode([
            'alg' => 'RS256',
            'typ' => 'JWT',
            'kid' => 'sso-key-1',
        ]));
        $payload = $this->base64UrlEncode((string) json_encode($claims));
        $signingInput = $header.'.'.$payload;

        $privateKey = openssl_pkey_get_private($this->privateKeyPem);
        $this->assertNotFalse($privateKey);

        $signature = '';
        openssl_sign($signingInput, $signature, $privateKey, OPENSSL_ALGO_SHA256);

        return $signingInput.'.'.$this->base64UrlEncode($signature);
    }

    private function base64UrlEncode(string $binary): string
    {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }
}
