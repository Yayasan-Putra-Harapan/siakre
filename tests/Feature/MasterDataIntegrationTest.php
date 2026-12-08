<?php

namespace Tests\Feature;

use App\Enums\DocumentStatus;
use App\Enums\Jenjang;
use App\Enums\RegulationScope;
use App\Enums\RegulationStatus;
use App\Enums\UserRole;
use App\Models\AccreditationDocument;
use App\Models\AccreditationPrediction;
use App\Models\AssessmentRegulation;
use App\Models\SchoolUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MasterDataIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function enableMdm(): void
    {
        config([
            'services.mdm.enabled' => true,
            'services.mdm.base_url' => 'https://mdm.putraharapan.my.id',
            'services.mdm.auto_assign_mdm_operators' => true,
            'services.mdm.integration_token' => 'test-siakre-integration-secret',
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function sampleMdmUnits(): array
    {
        return [
            ['id' => 1, 'kode_unit' => 'PG', 'nama_unit' => 'Playgroup Putra Harapan', 'jenjang' => 'PG', 'kepala_sekolah' => 'Siti Nurhaliza, S.Pd.', 'is_aktif' => true, 'total_siswa' => 10, 'total_karyawan' => 4],
            ['id' => 2, 'kode_unit' => 'TK', 'nama_unit' => 'TK Putra Harapan', 'jenjang' => 'TK', 'kepala_sekolah' => 'Rina Wijayanti, S.Pd.AUD.', 'is_aktif' => true, 'total_siswa' => 10, 'total_karyawan' => 3],
            ['id' => 3, 'kode_unit' => 'SD', 'nama_unit' => 'SD Putra Harapan', 'jenjang' => 'SD', 'kepala_sekolah' => 'Bambang Santoso, M.Pd.', 'is_aktif' => true, 'total_siswa' => 10, 'total_karyawan' => 4],
            ['id' => 4, 'kode_unit' => 'SMP', 'nama_unit' => 'SMP Putra Harapan', 'jenjang' => 'SMP', 'kepala_sekolah' => 'Drs. Hendro Wibowo, M.M.', 'is_aktif' => true, 'total_siswa' => 10, 'total_karyawan' => 3],
            ['id' => 5, 'kode_unit' => 'SMA', 'nama_unit' => 'SMA Putra Harapan', 'jenjang' => 'SMA', 'kepala_sekolah' => 'Dr. Tri Wulandari, M.Pd.', 'is_aktif' => true, 'total_siswa' => 11, 'total_karyawan' => 3],
            ['id' => 6, 'kode_unit' => 'BOARDING', 'nama_unit' => 'Boarding School Putra Harapan', 'jenjang' => 'BOARDING', 'kepala_sekolah' => 'Ustadz Ahmad Fauzi, Lc., M.A.', 'is_aktif' => true, 'total_siswa' => 10, 'total_karyawan' => 3],
            ['id' => 7, 'kode_unit' => 'TPA', 'nama_unit' => 'Taman Penitipan Anak', 'jenjang' => 'TPA', 'kepala_sekolah' => null, 'is_aktif' => true, 'total_siswa' => 0, 'total_karyawan' => 0],
        ];
    }

    public function test_superadmin_logs_in_via_mdm_api_syncs_units_without_boarding_and_logs_out(): void
    {
        $this->enableMdm();
        $units = $this->sampleMdmUnits();

        Http::fake([
            'https://mdm.putraharapan.my.id/api/v1/auth/login' => Http::response([
                'status' => 'success',
                'data' => [
                    'token' => 'sk-yayasan-ph-superadmin-token',
                    'token_type' => 'Bearer',
                    'user' => [
                        'id' => 1,
                        'name' => 'Administrator Yayasan',
                        'username' => 'admin_yayasan',
                        'email' => 'admin@yayasan.ac.id',
                        'role' => 'superadmin',
                        'unit_id' => null,
                        'is_aktif' => true,
                        'karyawan_id' => null,
                        'siswa_id' => null,
                        'orang_tua_id' => null,
                    ],
                ],
            ], 200),
            'https://mdm.putraharapan.my.id/api/v1/units*' => Http::response([
                'data' => $units,
                'meta' => ['current_page' => 1, 'last_page' => 1],
            ], 200),
            'https://mdm.putraharapan.my.id/api/v1/auth/logout' => Http::response(['status' => 'success'], 200),
        ]);

        // Supports username or email login seamlessly
        $response = $this->post(route('login.submit'), [
            'email' => 'admin_yayasan',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));

        $admin = User::where('email', 'admin@yayasan.ac.id')->firstOrFail();
        $this->assertSame(1, $admin->master_user_id);
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertNull($admin->password);
        $this->assertSame('sk-yayasan-ph-superadmin-token', session('mdm_token'));

        // Should sync exactly 6 accredited school units (TPA, PG->paud, TK, SD, SMP, SMA) and exclude BOARDING
        $this->assertCount(6, SchoolUnit::all());
        $this->assertDatabaseMissing('school_units', ['master_code' => 'BOARDING']);
        $this->assertDatabaseHas('school_units', [
            'master_unit_id' => 1,
            'code' => Jenjang::Paud->value,
            'master_code' => 'PG',
            'name' => 'Playgroup Putra Harapan',
        ]);
        $this->assertDatabaseHas('school_units', [
            'master_unit_id' => 7,
            'code' => Jenjang::Tpa->value,
            'master_code' => 'TPA',
            'name' => 'Taman Penitipan Anak',
        ]);

        // Read-only MDM profile notice shown cleanly
        $this->actingAs($admin)->get(route('admin.profile.edit'))
            ->assertStatus(200)
            ->assertSee('Read-Only')
            ->assertSee('admin_yayasan');

        // Local profile/password edit must be prevented cleanly for MDM-managed account
        $this->actingAs($admin)->put(route('admin.profile.update'), [
            'name' => 'Hack Local Name',
            'email' => 'hack@example.com',
        ])->assertRedirect(route('admin.profile.edit'));
        $this->assertSame('Administrator Yayasan', $admin->fresh()->name);

        // Logout revokes token against MDM API
        $this->actingAs($admin)->post(route('logout'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
        Http::assertSent(fn ($req) => $req->url() === 'https://mdm.putraharapan.my.id/api/v1/auth/logout');
    }

    public function test_mdm_pg_operator_maps_to_paud_regulation_scope_and_student_parent_unassigned_are_rejected(): void
    {
        $this->enableMdm();
        $units = $this->sampleMdmUnits();

        Http::fake([
            'https://mdm.putraharapan.my.id/api/v1/auth/login' => function ($request) use ($units) {
                $login = $request['login'];

                if ($login === 'op.pg@putraharapan.sch.id') {
                    return Http::response([
                        'status' => 'success',
                        'data' => [
                            'token' => 'sk-yayasan-ph-pg-token',
                            'user' => [
                                'id' => 12,
                                'name' => 'Sonya Haag',
                                'username' => 'op_pg',
                                'email' => 'op.pg@putraharapan.sch.id',
                                'role' => 'operator',
                                'unit_id' => 1,
                                'unit' => $units[0],
                                'is_aktif' => true,
                                'karyawan_id' => 5,
                                'siswa_id' => null,
                                'orang_tua_id' => null,
                            ],
                        ],
                    ], 200);
                }

                if ($login === 'siswa@putraharapan.sch.id') {
                    return Http::response([
                        'status' => 'success',
                        'data' => [
                            'token' => 'sk-yayasan-ph-student-token',
                            'user' => [
                                'id' => 50,
                                'name' => 'Renggo Siswa',
                                'email' => 'siswa@putraharapan.sch.id',
                                'role' => 'siswa',
                                'unit_id' => 5,
                                'is_aktif' => true,
                                'siswa_id' => 20,
                            ],
                        ],
                    ], 200);
                }

                if ($login === 'boarding.staf@putraharapan.sch.id') {
                    return Http::response([
                        'status' => 'success',
                        'data' => [
                            'token' => 'sk-yayasan-ph-boarding-token',
                            'user' => [
                                'id' => 60,
                                'name' => 'Staf Boarding',
                                'email' => 'boarding.staf@putraharapan.sch.id',
                                'role' => 'operator',
                                'unit_id' => 6,
                                'unit' => $units[5], // BOARDING
                                'is_aktif' => true,
                                'karyawan_id' => 10,
                            ],
                        ],
                    ], 200);
                }

                return Http::response(['message' => 'Kredensial tidak valid.'], 401);
            },
            'https://mdm.putraharapan.my.id/api/v1/tahun-ajaran*' => Http::response([
                'data' => [
                    ['id' => 1, 'kode' => '2026-GANJIL', 'nama' => 'Tahun Ajaran 2026/2027 Semester Ganjil', 'is_aktif' => true],
                ],
                'meta' => ['current_page' => 1, 'last_page' => 1],
            ], 200),
            'https://mdm.putraharapan.my.id/api/v1/auth/logout' => Http::response(['status' => 'success'], 200),
        ]);

        // 1. Student blocked
        $this->post(route('login.submit'), ['email' => 'siswa@putraharapan.sch.id', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // 2. Unassigned BOARDING account blocked (no separate Boarding accreditation unit!)
        $this->post(route('login.submit'), ['email' => 'boarding.staf@putraharapan.sch.id', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // 3. PG Operator logs in -> maps cleanly to Jenjang::Paud + Playgroup Putra Harapan
        $this->post(route('login.submit'), ['email' => 'op.pg@putraharapan.sch.id', 'password' => 'password'])
            ->assertRedirect(route('operator.dashboard'));

        $pgOp = User::where('master_user_id', 12)->firstOrFail();
        $this->assertSame(UserRole::Operator, $pgOp->role);
        $this->assertSame(Jenjang::Paud, $pgOp->jenjang);

        $paudReg = AssessmentRegulation::create([
            'title' => 'Pedoman BAN-PDM PAUD 2026',
            'year' => 2026,
            'jenjang' => RegulationScope::Paud->value,
            'input_mode' => 'manual',
            'status' => RegulationStatus::Active,
            'is_active' => true,
            'uploaded_by' => $pgOp->id,
            'approved_at' => now(),
        ]);
        $comp = $paudReg->components()->create(['code' => 'K-1', 'name' => 'Komponen 1', 'sort_order' => 1]);
        $crit = $comp->criteria()->create(['code' => 'C1', 'title' => 'Kriteria 1', 'weight' => 1.0, 'sort_order' => 1]);
        $crit->questions()->create(['question_text' => 'Pertanyaan 1?', 'sort_order' => 1]);

        // Database stays synced with raw Master Data (PG / Playgroup Putra Harapan) while UI presents PAUD
        $this->assertDatabaseHas('school_units', [
            'code' => Jenjang::Paud->value,
            'master_code' => 'PG',
            'name' => 'Playgroup Putra Harapan',
        ]);

        $this->actingAs($pgOp)->get(route('operator.dashboard'))
            ->assertStatus(200)
            ->assertSee('PAUD Putra Harapan')
            ->assertSee('PAUD')
            ->assertDontSee('Playgroup Putra Harapan');

        $this->actingAs($pgOp)
            ->withSession(['mdm_token' => 'sk-yayasan-ph-pg-token'])
            ->get(route('operator.predictions.index'))
            ->assertStatus(200)
            ->assertSee('value="2026/2027"', false);
    }

    public function test_mdm_connection_failure_fails_gracefully_without_500_error(): void
    {
        $this->enableMdm();

        Http::fake([
            'https://mdm.putraharapan.my.id/api/v1/auth/login' => static function (): void {
                throw new ConnectionException('Connection timed out');
            },
        ]);

        $response = $this->post(route('login.submit'), [
            'email' => 'admin@yayasan.ac.id',
            'password' => 'password',
        ]);

        $response->assertStatus(302)->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_can_assign_mdm_employee_and_sso_callback_works(): void
    {
        $this->enableMdm();
        $units = $this->sampleMdmUnits();

        $admin = User::factory()->create([
            'master_user_id' => 1,
            'name' => 'Administrator Yayasan',
            'email' => 'admin@yayasan.ac.id',
            'role' => UserRole::Admin,
            'password' => null,
            'is_active' => true,
        ]);

        $boardingGuru = [
            'id' => 88,
            'name' => 'Walton Schamberger',
            'username' => 'walton_boarding',
            'email' => 'walton@putraharapan.sch.id',
            'role' => 'guru',
            'unit_id' => 6,
            'unit' => $units[5], // BOARDING staff helping SMP accreditation
            'is_aktif' => true,
            'karyawan_id' => 18,
            'siswa_id' => null,
            'orang_tua_id' => null,
        ];

        Http::fake([
            'https://mdm.putraharapan.my.id/api/v1/units*' => Http::response([
                'data' => $units,
                'meta' => ['current_page' => 1, 'last_page' => 1],
            ], 200),
            'https://mdm.putraharapan.my.id/api/v1/users/88' => Http::response([
                'data' => $boardingGuru,
            ], 200),
            'https://mdm.putraharapan.my.id/api/v1/users*' => Http::response([
                'data' => [$boardingGuru],
                'meta' => ['current_page' => 1, 'last_page' => 1],
            ], 200),
            'https://mdm.putraharapan.my.id/api/v1/auth/me' => Http::response([
                'status' => 'success',
                'data' => $boardingGuru,
            ], 200),
        ]);

        $this->actingAs($admin)
            ->withSession(['mdm_token' => 'sk-yayasan-ph-admin-token'])
            ->get(route('admin.operators.create'))
            ->assertStatus(200)
            ->assertSee('Walton Schamberger')
            ->assertSee('Pilih Guru / Pegawai dari Master Data Yayasan');

        // Assign Walton (from BOARDING) as SISPENA Operator for SMP without setting any password
        $this->actingAs($admin)
            ->withSession(['mdm_token' => 'sk-yayasan-ph-admin-token'])
            ->post(route('admin.operators.store'), [
                'master_user_id' => 88,
                'jenjang' => Jenjang::Smp->value,
                'npsn' => '20201003',
                'sispena_account' => 'SISPENA-SMP-PH',
                'is_active' => '1',
            ])->assertRedirect(route('admin.operators.index'));

        $assignedUser = User::where('master_user_id', 88)->firstOrFail();
        $this->assertSame(UserRole::Operator, $assignedUser->role);
        $this->assertSame(Jenjang::Smp, $assignedUser->jenjang);
        $this->assertNull($assignedUser->password);

        // Now SSO callback from Portal with token authenticates Walton seamlessly via /api/v1/auth/me
        auth()->logout();
        $this->get(route('sso.callback', ['token' => 'sk-yayasan-ph-walton-sso']))
            ->assertRedirect(route('operator.dashboard'));
        $this->assertAuthenticatedAs($assignedUser);
    }

    public function test_bidirectional_siakre_integration_api_endpoints_and_webhook_sync(): void
    {
        $this->enableMdm();

        $admin = User::factory()->create([
            'master_user_id' => 1,
            'name' => 'Admin Yayasan',
            'email' => 'admin@yayasan.ac.id',
            'role' => UserRole::Admin,
            'password' => null,
            'is_active' => true,
        ]);

        $sdUnit = SchoolUnit::resolveForJenjang(Jenjang::Sd, 'SD Putra Harapan', '20201002');
        $sdUnit->update(['master_unit_id' => 3, 'master_code' => 'SD']);

        $op = User::factory()->create([
            'master_user_id' => 35,
            'name' => 'Budi Operator SD',
            'email' => 'budi.sd@putraharapan.sch.id',
            'role' => UserRole::Operator,
            'school_unit_id' => $sdUnit->id,
            'jenjang' => Jenjang::Sd,
            'password' => null,
            'is_active' => true,
        ]);
        $op->operatorAssignments()->create([
            'school_unit_id' => $sdUnit->id,
            'sispena_account' => 'SISPENA-SD-PH',
            'is_active' => true,
            'assigned_at' => now(),
        ]);

        $reg = AssessmentRegulation::create([
            'title' => 'IA 2024 DASMEN',
            'year' => 2026,
            'jenjang' => RegulationScope::Dasmen->value,
            'input_mode' => 'manual',
            'status' => RegulationStatus::Active,
            'is_active' => true,
            'uploaded_by' => $admin->id,
            'approved_at' => now(),
        ]);

        AccreditationPrediction::create([
            'user_id' => $op->id,
            'school_unit_id' => $sdUnit->id,
            'regulation_id' => $reg->id,
            'regulation_title_snapshot' => $reg->title,
            'regulation_year_snapshot' => $reg->year,
            'jenjang' => Jenjang::Sd->value,
            'academic_year' => '2025/2026',
            'title' => 'Simulasi SD Q4',
            'final_score' => 92.50,
            'predicted_grade' => 'A (Unggul)',
            'status' => 'calculated',
            'calculated_at' => now(),
        ]);

        AccreditationDocument::create([
            'user_id' => $op->id,
            'school_unit_id' => $sdUnit->id,
            'regulation_id' => $reg->id,
            'jenjang' => Jenjang::Sd->value,
            'standard_component' => 'Komponen 1',
            'indicator_code' => 'C1',
            'document_title' => 'RKT SD Valid',
            'file_path' => 'docs/rkt.pdf',
            'file_name' => 'rkt.pdf',
            'file_extension' => 'pdf',
            'file_size' => 1024,
            'status' => DocumentStatus::Valid,
            'is_for_prediction' => true,
        ]);

        // Public health check
        $this->getJson('/api/v1/health')
            ->assertStatus(200)
            ->assertJsonPath('service', 'siakre')
            ->assertJsonPath('mdm_enabled', true);

        // Unauthorized without token
        $this->getJson('/api/v1/integration/readiness-summary')->assertStatus(401);

        // Authorized Portal query: access-check & readiness-summary
        $headers = ['Authorization' => 'Bearer test-siakre-integration-secret'];

        $this->withHeaders($headers)
            ->getJson('/api/v1/integration/access-check?master_user_id=35')
            ->assertStatus(200)
            ->assertJsonPath('data.has_access', true)
            ->assertJsonPath('data.siakre_role', 'operator')
            ->assertJsonPath('data.school_unit.master_unit_id', 3)
            ->assertJsonPath('data.school_unit.kode_unit', 'SD');

        $this->withHeaders($headers)
            ->getJson('/api/v1/integration/readiness-summary?jenjang=SD')
            ->assertStatus(200)
            ->assertJsonPath('data.0.kode_unit', 'SD')
            ->assertJsonPath('data.0.latest_prediction.predicted_grade', 'A (Unggul)')
            ->assertJsonPath('data.0.documents.valid', 1);

        // MDM Webhook pushes user deactivation -> revokes SIAKRE operator assignment immediately
        $this->withHeaders($headers)
            ->postJson('/api/v1/integration/webhooks/user-sync', [
                'master_user_id' => 35,
                'name' => 'Budi Operator SD',
                'email' => 'budi.sd@putraharapan.sch.id',
                'role' => 'operator',
                'unit_id' => 3,
                'is_aktif' => false,
            ])->assertStatus(200)
            ->assertJsonPath('data.is_active', false);

        $this->assertFalse($op->fresh()->hasActiveOperatorAccess());
    }

    public function test_units_operators_dropdowns_and_readiness_are_ordered_canonically_from_tpa_to_sma(): void
    {
        $this->enableMdm();
        $units = $this->sampleMdmUnits();

        $admin = User::factory()->create([
            'master_user_id' => 1,
            'name' => 'Administrator Yayasan',
            'email' => 'admin@yayasan.ac.id',
            'role' => UserRole::Admin,
            'password' => null,
            'is_active' => true,
        ]);

        // Pre-seed units in scrambled order (PG first, TPA last) just like MDM IDs
        foreach ($units as $uPayload) {
            app(\App\Services\MasterDataSyncService::class)->syncUnitFromPayload($uPayload);
        }

        // Create operators in scrambled chronological/alphabetical order
        $scrambledConfigs = [
            ['jenjang' => Jenjang::Tk, 'name' => 'Ratna TK Operator', 'email' => 'tk@test.id'],
            ['jenjang' => Jenjang::Sma, 'name' => 'Hendro SMA Operator', 'email' => 'sma@test.id'],
            ['jenjang' => Jenjang::Paud, 'name' => 'Siti PG Operator', 'email' => 'pg@test.id'],
            ['jenjang' => Jenjang::Tpa, 'name' => 'Zaki TPA Operator', 'email' => 'tpa@test.id'],
            ['jenjang' => Jenjang::Smp, 'name' => 'Rina SMP Operator', 'email' => 'smp@test.id'],
            ['jenjang' => Jenjang::Sd, 'name' => 'Budi SD Operator', 'email' => 'sd@test.id'],
        ];

        foreach ($scrambledConfigs as $idx => $cfg) {
            $unit = SchoolUnit::where('jenjang', $cfg['jenjang']->value)->firstOrFail();
            $user = User::factory()->create([
                'name' => $cfg['name'],
                'email' => $cfg['email'],
                'role' => UserRole::Operator,
                'school_unit_id' => $unit->id,
                'jenjang' => $cfg['jenjang'],
                'school_name' => $unit->name,
                'is_active' => true,
                'created_at' => now()->addMinutes($idx),
            ]);
            $user->operatorAssignments()->create([
                'school_unit_id' => $unit->id,
                'is_active' => true,
                'assigned_at' => now(),
            ]);
        }

        Http::fake([
            'https://mdm.putraharapan.my.id/api/v1/units*' => Http::response([
                'data' => $units,
                'meta' => ['current_page' => 1, 'last_page' => 1],
            ], 200),
            'https://mdm.putraharapan.my.id/api/v1/users*' => Http::response([
                'data' => [
                    ['id' => 101, 'name' => 'Amir TK Staff', 'email' => 'amir@test.id', 'role' => 'kepala_sekolah', 'unit_id' => 2, 'unit' => $units[1], 'is_aktif' => true],
                    ['id' => 102, 'name' => 'Angelo Boarding Staff', 'email' => 'angelo@test.id', 'role' => 'staf', 'unit_id' => 6, 'unit' => $units[5], 'is_aktif' => true],
                    ['id' => 103, 'name' => 'Ayden SD Staff', 'email' => 'ayden@test.id', 'role' => 'administrasi', 'unit_id' => 3, 'unit' => $units[2], 'is_aktif' => true],
                    ['id' => 104, 'name' => 'Zaki TPA Staff', 'email' => 'zaki@test.id', 'role' => 'guru', 'unit_id' => 7, 'unit' => $units[6], 'is_aktif' => true],
                    ['id' => 105, 'name' => 'Budi PG Staff', 'email' => 'budipg@test.id', 'role' => 'guru', 'unit_id' => 1, 'unit' => $units[0], 'is_aktif' => true],
                ],
                'meta' => ['current_page' => 1, 'last_page' => 1],
            ], 200),
        ]);

        // 1. Admin Operators page renders unit cards and table rows strictly TPA -> PAUD -> TK -> SD -> SMP -> SMA
        $this->actingAs($admin)
            ->withSession(['mdm_token' => 'sk-yayasan-ph-admin-token'])
            ->get(route('admin.operators.index'))
            ->assertStatus(200)
            ->assertSeeInOrder([
                'TPA Putra Harapan',
                'PAUD Putra Harapan',
                'TK Putra Harapan',
                'SD Putra Harapan',
                'SMP Putra Harapan',
                'SMA Putra Harapan',
            ])
            ->assertSeeInOrder([
                'Zaki TPA Operator',
                'Siti PG Operator',
                'Ratna TK Operator',
                'Budi SD Operator',
                'Rina SMP Operator',
                'Hendro SMA Operator',
            ])
            ->assertSeeInOrder([
                'Zaki TPA Staff',
                'Budi PG Staff',
                'Amir TK Staff',
                'Ayden SD Staff',
                'Angelo Boarding Staff',
            ]);

        // 2. Admin Monitoring operator filter lists operators TPA -> PAUD -> TK -> SD -> SMP -> SMA
        $this->actingAs($admin)
            ->get(route('admin.monitoring.index'))
            ->assertStatus(200)
            ->assertSeeInOrder([
                'Zaki TPA Operator',
                'Siti PG Operator',
                'Ratna TK Operator',
                'Budi SD Operator',
                'Rina SMP Operator',
                'Hendro SMA Operator',
            ]);

        // 3. Integration Readiness API returns units TPA -> PAUD -> TK -> SD -> SMP -> SMA
        $response = $this->withHeaders(['Authorization' => 'Bearer test-siakre-integration-secret'])
            ->getJson('/api/v1/integration/readiness-summary')
            ->assertStatus(200);

        $this->assertSame(
            ['tpa', 'paud', 'tk', 'sd', 'smp', 'sma'],
            collect($response->json('data'))->pluck('jenjang')->all()
        );
    }

    public function test_multi_operator_unit_invitation_claim_flow_and_individual_revocation(): void
    {
        $this->enableMdm();
        $units = $this->sampleMdmUnits();

        $admin = User::factory()->create([
            'master_user_id' => 1,
            'name' => 'Administrator Yayasan',
            'email' => 'admin@yayasan.ac.id',
            'role' => UserRole::Admin,
            'password' => null,
            'is_active' => true,
        ]);

        $aydenSd = [
            'id' => 9,
            'name' => 'Ayden Bernhard',
            'username' => '19851023759107',
            'email' => 'lucienne87@example.net',
            'role' => 'administrasi',
            'unit_id' => 3,
            'unit' => $units[2],
            'is_aktif' => true,
            'karyawan_id' => 9,
        ];

        $dayanaSd = [
            'id' => 11,
            'name' => 'Dayana Gerlach',
            'username' => '19859894511373',
            'email' => 'antone.olson@example.net',
            'role' => 'staf',
            'unit_id' => 3,
            'unit' => $units[2],
            'is_aktif' => true,
            'karyawan_id' => 11,
        ];

        Http::fake([
            'https://mdm.putraharapan.my.id/api/v1/units*' => Http::response([
                'data' => $units,
                'meta' => ['current_page' => 1, 'last_page' => 1],
            ], 200),
            'https://mdm.putraharapan.my.id/api/v1/users/9' => Http::response(['data' => $aydenSd], 200),
            'https://mdm.putraharapan.my.id/api/v1/users/11' => Http::response(['data' => $dayanaSd], 200),
            'https://mdm.putraharapan.my.id/api/v1/users*' => Http::response([
                'data' => [$aydenSd, $dayanaSd],
                'meta' => ['current_page' => 1, 'last_page' => 1],
            ], 200),
            'https://mdm.putraharapan.my.id/api/v1/auth/login' => Http::response([
                'status' => 'error',
                'message' => 'Email/username atau kata sandi tidak cocok di MDM.',
            ], 401),
            'https://mdm.putraharapan.my.id/api/v1/auth/logout' => Http::response(['status' => 'success'], 200),
        ]);

        // 1. Admin assigns first SD operator (Ayden) in default 'add' mode -> receives invite flash
        $firstResponse = $this->actingAs($admin)
            ->withSession(['mdm_token' => 'sk-yayasan-ph-admin-token'])
            ->post(route('admin.operators.store'), [
                'master_user_id' => 9,
                'jenjang' => Jenjang::Sd->value,
                'assignment_action' => 'add',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.operators.index'))
            ->assertSessionHas('generated_invite');

        $aydenUser = User::where('master_user_id', 9)->firstOrFail();
        $sdUnit = SchoolUnit::where('jenjang', Jenjang::Sd->value)->firstOrFail();
        $this->assertNull($aydenUser->password);

        // 2. Admin invites SECOND operator (Dayana) to the SAME SD unit without revoking Ayden
        $secondResponse = $this->actingAs($admin)
            ->withSession(['mdm_token' => 'sk-yayasan-ph-admin-token'])
            ->post(route('admin.operators.handover'), [
                'school_unit_id' => $sdUnit->id,
                'assignment_action' => 'add',
                'handover_mode' => 'mdm',
                'master_user_id' => 11,
            ])
            ->assertRedirect(route('admin.operators.index'))
            ->assertSessionHas('generated_invite');

        $dayanaUser = User::where('master_user_id', 11)->firstOrFail();
        $inviteData = session('generated_invite');
        $inviteUrl = (string) ($inviteData['url'] ?? '');
        $this->assertNotEmpty($inviteUrl);
        $token = basename((string) parse_url($inviteUrl, PHP_URL_PATH));

        // Verify BOTH operators remain active for SD Putra Harapan (>1 operator per unit)
        $this->assertSame(
            2,
            \App\Models\OperatorAssignment::where('school_unit_id', $sdUnit->id)
                ->where('is_active', true)
                ->count()
        );
        $this->assertTrue($aydenUser->fresh()->hasActiveOperatorAccess());
        $this->assertTrue($dayanaUser->fresh()->hasActiveOperatorAccess());

        // API readiness summary exposes both operators cleanly under active_operators
        $apiResponse = $this->withHeaders(['Authorization' => 'Bearer test-siakre-integration-secret'])
            ->getJson('/api/v1/integration/readiness-summary?jenjang=SD')
            ->assertStatus(200);
        $this->assertCount(2, $apiResponse->json('data.0.active_operators'));

        // 3. Regenerating Ayden's invite link invalidates his old one and creates a working new URL
        $oldAydenInvite = (string) ($aydenUser->fresh()->pendingInvitation?->claimUrl() ?? '');
        $this->actingAs($admin)
            ->post(route('admin.operators.invite', $aydenUser))
            ->assertRedirect(route('admin.operators.index'))
            ->assertSessionHas('generated_invite');
        $newAydenPayload = session('generated_invite');
        $newAydenInvite = (string) ($newAydenPayload['url'] ?? '');
        $this->assertNotSame($oldAydenInvite, $newAydenInvite);
        $this->get($oldAydenInvite)->assertStatus(410);

        // Verify consolidated 'Salin Link Undangan' button carries full ready-to-send message without separate WhatsApp button
        $this->actingAs($admin)
            ->withSession(['generated_invite' => $newAydenPayload])
            ->get(route('admin.operators.index'))
            ->assertStatus(200)
            ->assertSee('Salin Link Undangan')
            ->assertDontSee('Salin Pesan WhatsApp')
            ->assertSee('Anda telah ditugaskan sebagai Operator Akreditasi unit', false)
            ->assertSee('Tautan berlaku 7 hari dan hanya untuk 1 kali aktivasi.', false)
            ->assertDontSee('Buka Link');

        // 4. Dayana opens her invite link (even in same browser while Admin is logged in) and sets her own password
        $sdUnit->refresh();
        $this->actingAs($admin)
            ->get(route('operator.invite.show', ['token' => $token]))
            ->assertStatus(200)
            ->assertSee('Dayana Gerlach')
            ->assertSee($sdUnit->name);

        $this->post(route('operator.invite.claim', ['token' => $token]), [
            'password' => 'SandiDayana2026!',
            'password_confirmation' => 'SandiDayana2026!',
        ])->assertRedirect(route('operator.dashboard'));

        $this->assertAuthenticatedAs($dayanaUser->fresh());
        $this->assertTrue($dayanaUser->fresh()->hasClaimedInvitePassword());

        // Reusing already claimed invite token must fail (single-use)
        $this->get(route('operator.invite.show', ['token' => $token]))->assertStatus(410);

        // 5. Log out and sign back in via /login using NIP/username + self-created invite password
        auth()->logout();
        $this->post(route('login.submit'), [
            'email' => '19859894511373',
            'password' => 'WrongPassword!',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login.submit'), [
            'email' => '19859894511373',
            'password' => 'SandiDayana2026!',
        ])->assertRedirect(route('operator.dashboard'));
        $this->assertAuthenticatedAs($dayanaUser->fresh());

        // 6. Admin revokes ONLY Dayana -> Dayana immediately blocked even with her claimed password,
        // while Ayden remains active on SD Putra Harapan
        auth()->logout();
        $this->actingAs($admin)
            ->delete(route('admin.operators.destroy', [$dayanaUser, 'revoke_only' => 1]))
            ->assertRedirect(route('admin.operators.index'));

        $this->assertFalse($dayanaUser->fresh()->hasActiveOperatorAccess());
        $this->assertTrue($aydenUser->fresh()->hasActiveOperatorAccess());
        $this->assertSame(
            1,
            \App\Models\OperatorAssignment::where('school_unit_id', $sdUnit->id)
                ->where('is_active', true)
                ->count()
        );

        auth()->logout();
        $this->post(route('login.submit'), [
            'email' => 'antone.olson@example.net',
            'password' => 'SandiDayana2026!',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Ayden's unclaimed link cannot be used once Ayden is revoked too
        $newAydenToken = basename((string) parse_url($newAydenInvite, PHP_URL_PATH));
        $this->actingAs($admin)
            ->delete(route('admin.operators.destroy', [$aydenUser, 'revoke_only' => 1]))
            ->assertRedirect(route('admin.operators.index'));
        $this->get(route('operator.invite.show', ['token' => $newAydenToken]))->assertStatus(410);
    }

    public function test_single_static_mdm_api_token_syncs_data_and_immediately_revokes_temporary_login_token(): void
    {
        config([
            'services.mdm.enabled' => true,
            'services.mdm.base_url' => 'https://mdm.putraharapan.my.id',
            'services.mdm.api_token' => 'siakre-static-system-token-999',
        ]);

        $units = $this->sampleMdmUnits();
        $superadmin = [
            'id' => 1,
            'name' => 'Superadmin Yayasan',
            'username' => 'admin',
            'email' => 'admin@yayasan.ac.id',
            'role' => 'superadmin',
            'unit_id' => null,
            'is_aktif' => true,
        ];
        $smpTeacher = [
            'id' => 25,
            'name' => 'Rina Wijaya, M.Pd',
            'username' => '198801012015032001',
            'email' => 'rina.smp@putraharapan.sch.id',
            'role' => 'guru',
            'unit_id' => 4,
            'unit' => $units[3],
            'is_aktif' => true,
            'karyawan_id' => 25,
        ];

        Http::fake([
            'https://mdm.putraharapan.my.id/api/v1/auth/login' => Http::response([
                'status' => 'success',
                'data' => [
                    'token' => 'temp-per-login-token-123',
                    'user' => $superadmin,
                ],
            ], 200),
            'https://mdm.putraharapan.my.id/api/v1/auth/logout' => Http::response(['status' => 'success'], 200),
            'https://mdm.putraharapan.my.id/api/v1/units*' => Http::response([
                'data' => $units,
                'meta' => ['current_page' => 1, 'last_page' => 1],
            ], 200),
            'https://mdm.putraharapan.my.id/api/v1/users/25' => Http::response(['data' => $smpTeacher], 200),
            'https://mdm.putraharapan.my.id/api/v1/users*' => Http::response([
                'data' => [$smpTeacher],
                'meta' => ['current_page' => 1, 'last_page' => 1],
            ], 200),
        ]);

        // 1. Admin logs in via /login: verifies credentials, immediately revokes temporary login token,
        // omits session mdm_token, and syncs units using the static MDM_API_TOKEN.
        $this->post(route('login.submit'), [
            'email' => 'admin@yayasan.ac.id',
            'password' => 'secret123',
        ])->assertRedirect(route('admin.dashboard'))
            ->assertSessionMissing('mdm_token');

        Http::assertSent(static function (\Illuminate\Http\Client\Request $req): bool {
            return str_contains($req->url(), '/api/v1/auth/logout')
                && $req->hasHeader('Authorization', 'Bearer temp-per-login-token-123');
        });

        Http::assertSent(static function (\Illuminate\Http\Client\Request $req): bool {
            return str_contains($req->url(), '/api/v1/units')
                && $req->hasHeader('Authorization', 'Bearer siakre-static-system-token-999');
        });

        $admin = User::where('email', 'admin@yayasan.ac.id')->firstOrFail();

        // 2. Subsequent syncMdm & operator assignment work cleanly with empty session mdm_token
        $this->actingAs($admin)
            ->post(route('admin.operators.sync-mdm'))
            ->assertRedirect(route('admin.operators.index'))
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->post(route('admin.operators.store'), [
                'master_user_id' => 25,
                'jenjang' => Jenjang::Smp->value,
                'assignment_action' => 'add',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.operators.index'))
            ->assertSessionHas('generated_invite');

        $this->assertDatabaseHas('users', [
            'email' => 'rina.smp@putraharapan.sch.id',
            'jenjang' => Jenjang::Smp->value,
        ]);
    }
}
