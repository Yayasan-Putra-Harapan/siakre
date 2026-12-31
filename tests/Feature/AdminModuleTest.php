<?php

namespace Tests\Feature;

use App\Enums\DocumentStatus;
use App\Enums\Jenjang;
use App\Enums\RegulationScope;
use App\Enums\RegulationStatus;
use App\Enums\UserRole;
use App\Models\AccreditationDocument;
use App\Models\ArchiveFile;
use App\Models\ArchiveFolder;
use App\Models\AssessmentRegulation;
use App\Models\SchoolUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminModuleTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'name' => 'Admin Test',
            'email' => 'admin@test.com',
            'password' => Hash::make('password'),
            'role' => UserRole::Admin,
            'jenjang' => null,
            'is_active' => true,
        ]);
    }

    private function createOperator(Jenjang $jenjang = Jenjang::Sd, bool $isActive = true): User
    {
        return User::factory()->create([
            'name' => 'Operator '.$jenjang->label(),
            'email' => 'op.'.$jenjang->value.'@test.com',
            'password' => Hash::make('password'),
            'role' => UserRole::Operator,
            'jenjang' => $jenjang,
            'school_name' => $jenjang->label().' Putra Harapan',
            'is_active' => $isActive,
        ]);
    }

    public function test_admin_can_login_and_access_dashboard(): void
    {
        $admin = $this->createAdmin();

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertStatus(200);
    }

    public function test_operator_cannot_access_admin_routes_and_redirects_to_operator_dashboard(): void
    {
        $operator = $this->createOperator(Jenjang::Paud);

        $response = $this->post('/login', [
            'email' => $operator->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('operator.dashboard'));
        $this->actingAs($operator)->get(route('operator.dashboard'))->assertStatus(200);
        $this->actingAs($operator)->get(route('admin.dashboard'))->assertStatus(403);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $operator = $this->createOperator(Jenjang::Smp, false);

        $response = $this->post('/login', [
            'email' => $operator->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_can_create_update_toggle_and_delete_operator(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->get(route('admin.operators.index'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.operators.create'))->assertStatus(200);

        $createResponse = $this->actingAs($admin)->post(route('admin.operators.store'), [
            'name' => 'Operator SMA Baru',
            'email' => 'op.sma.baru@putraharapan.sch.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'jenjang' => Jenjang::Sma->value,
            'school_name' => 'SMA Putra Harapan',
            'npsn' => '20209999',
            'phone' => '08123456789',
            'is_active' => '1',
        ]);

        $createResponse->assertRedirect(route('admin.operators.index'));
        $this->assertDatabaseHas('users', [
            'email' => 'op.sma.baru@putraharapan.sch.id',
            'role' => UserRole::Operator->value,
            'jenjang' => Jenjang::Sma->value,
        ]);

        $operator = User::where('email', 'op.sma.baru@putraharapan.sch.id')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.operators.edit', $operator))->assertStatus(200);

        $updateResponse = $this->actingAs($admin)->put(route('admin.operators.update', $operator), [
            'name' => 'Operator SMA Diperbarui',
            'email' => 'op.sma.baru@putraharapan.sch.id',
            'jenjang' => Jenjang::Sma->value,
            'school_name' => 'SMA Putra Harapan Unggulan',
            'is_active' => '1',
        ]);

        $updateResponse->assertRedirect(route('admin.operators.index'));
        $this->assertDatabaseHas('users', [
            'id' => $operator->id,
            'name' => 'Operator SMA Diperbarui',
            'school_name' => 'SMA Putra Harapan Unggulan',
        ]);

        $this->actingAs($admin)->patch(route('admin.operators.toggle-status', $operator));
        $this->assertFalse($operator->fresh()->is_active);

        $this->actingAs($admin)->delete(route('admin.operators.destroy', $operator));
        $this->assertDatabaseMissing('users', ['id' => $operator->id]);
    }

    public function test_admin_monitoring_strictly_displays_only_prediction_documents(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $operator = $this->createOperator(Jenjang::Sd);

        $predictionDoc = AccreditationDocument::create([
            'user_id' => $operator->id,
            'jenjang' => Jenjang::Sd,
            'standard_component' => 'Mutu Lulusan',
            'indicator_code' => 'SD-01',
            'document_title' => 'Dokumen Prediksi Literasi SD',
            'self_score' => 92.5,
            'file_path' => 'documents/sd/prediksi.pdf',
            'file_name' => 'prediksi.pdf',
            'file_extension' => 'pdf',
            'file_size' => 1024,
            'is_for_prediction' => true,
            'status' => DocumentStatus::Menunggu,
        ]);

        $nonPredictionDoc = AccreditationDocument::create([
            'user_id' => $operator->id,
            'jenjang' => Jenjang::Sd,
            'standard_component' => 'Arsip Biasa',
            'indicator_code' => 'NON-01',
            'document_title' => 'Surat Internal Non Prediksi',
            'file_path' => 'documents/sd/non-prediksi.pdf',
            'file_name' => 'non-prediksi.pdf',
            'file_extension' => 'pdf',
            'file_size' => 1024,
            'is_for_prediction' => false,
            'status' => DocumentStatus::Menunggu,
        ]);

        $indexResponse = $this->actingAs($admin)->get(route('admin.monitoring.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('Dokumen Prediksi Literasi SD');
        $indexResponse->assertDontSee('Surat Internal Non Prediksi');

        $this->actingAs($admin)->get(route('admin.monitoring.show', $nonPredictionDoc))->assertStatus(404);
        $this->actingAs($admin)->get(route('admin.monitoring.show', $predictionDoc))->assertRedirect(route('admin.monitoring.index'));

        $updateResponse = $this->actingAs($admin)->patch(route('admin.monitoring.update-status', $predictionDoc), [
            'status' => DocumentStatus::Valid->value,
            'admin_notes' => 'Berkas sudah lengkap untuk prediksi.',
        ]);

        $updateResponse->assertRedirect(route('admin.monitoring.index'));
        $this->assertDatabaseHas('accreditation_documents', [
            'id' => $predictionDoc->id,
            'status' => DocumentStatus::Valid->value,
            'admin_notes' => 'Berkas sudah lengkap untuk prediksi.',
        ]);
    }

    public function test_admin_can_view_prediction_session_grouped_by_components_and_answers(): void
    {
        $admin = $this->createAdmin();
        $operator = $this->createOperator(Jenjang::Sd);

        $prediction = \App\Models\AccreditationPrediction::create([
            'user_id' => $operator->id,
            'jenjang' => Jenjang::Sd,
            'title' => 'Simulasi Prediksi SD Terpadu',
            'regulation_title_snapshot' => 'IA 2024 DASMEN',
            'regulation_year_snapshot' => 2026,
            'academic_year' => '2025/2026',
            'status' => 'completed',
            'admin_sync_status' => 'submitted',
            'final_score' => 88.5,
            'predicted_grade' => 'A (Unggul)',
            'submitted_to_admin_at' => now(),
        ]);

        AccreditationDocument::create([
            'user_id' => $operator->id,
            'prediction_id' => $prediction->id,
            'jenjang' => Jenjang::Sd,
            'standard_component' => 'Iklim Lingkungan Belajar',
            'indicator_code' => 'K-3',
            'document_title' => 'SOP Kebersihan dan Keamanan Sekolah',
            'file_path' => 'documents/sd/sop.pdf',
            'file_name' => 'sop.pdf',
            'file_extension' => 'pdf',
            'file_size' => 2048,
            'is_for_prediction' => true,
            'status' => DocumentStatus::Menunggu,
        ]);

        // Test index sees the submission session
        $indexResponse = $this->actingAs($admin)->get(route('admin.monitoring.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('Simulasi Prediksi SD Terpadu');
        $indexResponse->assertSee('SOP Kebersihan dan Keamanan Sekolah');

        // Test showPrediction page renders components and attached documents
        $showResponse = $this->actingAs($admin)->get(route('admin.monitoring.prediction.show', $prediction));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Iklim Lingkungan Belajar');
        $showResponse->assertSee('SOP Kebersihan dan Keamanan Sekolah');
        $showResponse->assertSee('89')
            ->assertDontSee('88.5%');
    }

    public function test_admin_upload_ban_pdm_document_parses_automatically_and_redirects_to_review(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();

        $this->actingAs($admin)->get(route('admin.regulations.index'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.regulations.create'))->assertStatus(200);

        $banPdmContent = "Komponen 1: Kinerja Pendidik (Bobot 50%)\n"
            ."Butir 1.1: Pendidik menyediakan dukungan sosial emosional bagi peserta didik dalam proses pembelajaran\n"
            ."Komponen 2: Kepemimpinan Sekolah\n"
            ."Butir 2.1: Kepala sekolah melaksanakan supervisi kelas rutin\n";

        $file = UploadedFile::fake()->createWithContent('ban-pdm-paud.txt', $banPdmContent);

        $storeResponse = $this->actingAs($admin)->post(route('admin.regulations.store'), [
            'title' => 'Pedoman BAN-PDM PAUD 2026',
            'regulation_number' => 'BAN-PDM/PAUD/01/2026',
            'year' => 2026,
            'jenjang' => RegulationScope::Paud->value,
            'input_mode' => 'upload',
            'grade_a_min' => 92,
            'grade_b_min' => 82,
            'grade_c_min' => 72,
            'file' => $file,
        ]);

        $regulation = AssessmentRegulation::where('regulation_number', 'BAN-PDM/PAUD/01/2026')->firstOrFail();

        // Both paths always land on Review first as Draft!
        $storeResponse->assertRedirect(route('admin.regulations.review', $regulation));
        $this->assertSame(RegulationStatus::Draft, $regulation->status);
        $this->assertFalse($regulation->is_active);

        $regulation->load('components.criteria.questions');
        $this->assertCount(2, $regulation->components);
        $this->assertEquals(50.0, (float) $regulation->components[0]->weight);
        // Component 2 had no weight in document -> remains null so Admin can fill manually
        $this->assertNull($regulation->components[1]->weight);
        $this->assertNotEmpty($regulation->components[0]->criteria[0]->questions);

        $this->actingAs($admin)->get(route('admin.regulations.review', $regulation))
            ->assertStatus(200)
            ->assertSee('Pratinjau Dokumen Asli')
            ->assertSee('Edit Info / Lampiran');
        $this->actingAs($admin)->get(route('admin.regulations.download', $regulation))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.regulations.preview', $regulation))->assertStatus(200);
    }

    public function test_admin_manual_input_review_approval_and_history_single_active_rule(): void
    {
        $admin = $this->createAdmin();

        // 1. Create first DASMEN regulation manually -> goes to Draft + Review
        $storeFirst = $this->actingAs($admin)->post(route('admin.regulations.store'), [
            'title' => 'Aturan DASMEN Versi 1',
            'regulation_number' => 'DASMEN-01/2025',
            'year' => 2025,
            'jenjang' => RegulationScope::Dasmen->value,
            'input_mode' => 'manual',
            'components' => [
                [
                    'code' => 'K-1',
                    'name' => 'Komponen Mutu Lulusan',
                    'weight' => 100,
                    'criteria' => [
                        [
                            'code' => '1.1',
                            'title' => 'Pencapaian kompetensi literasi siswa',
                            'questions' => [
                                ['question_text' => 'Apakah siswa mencapai target literasi?'],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $regV1 = AssessmentRegulation::where('regulation_number', 'DASMEN-01/2025')->firstOrFail();
        $storeFirst->assertRedirect(route('admin.regulations.review', $regV1));
        $this->assertSame(RegulationStatus::Draft, $regV1->status);
        $this->assertNull($regV1->file_path);

        // Manual input mode must NOT display "Pratinjau Dokumen Asli" or file upload controls
        $this->actingAs($admin)->get(route('admin.regulations.review', $regV1))
            ->assertStatus(200)
            ->assertDontSee('Pratinjau Dokumen Asli')
            ->assertSee('Edit Informasi');
        $this->actingAs($admin)->get(route('admin.regulations.edit', $regV1))
            ->assertStatus(200)
            ->assertDontSee('Pratinjau File Saat Ini');
        $this->actingAs($admin)->get(route('admin.regulations.preview', $regV1))->assertStatus(404);

        // 2. Edit & Approve V1 on Review screen
        $approveV1 = $this->actingAs($admin)->put(route('admin.regulations.save-structure', $regV1), [
            'title' => 'Aturan DASMEN Versi 1 Disahkan',
            'regulation_number' => 'DASMEN-01/2025',
            'year' => 2025,
            'jenjang' => RegulationScope::Dasmen->value,
            'grade_a_min' => 91,
            'grade_b_min' => 81,
            'grade_c_min' => 71,
            'action' => 'save_and_activate',
            'components' => [
                [
                    'code' => 'K-1',
                    'name' => 'Komponen Mutu Lulusan',
                    'weight' => 100,
                    'criteria' => [
                        [
                            'code' => '1.1',
                            'title' => 'Pencapaian kompetensi literasi siswa',
                            'questions' => [
                                ['question_text' => 'Apakah siswa mencapai target literasi secara konsisten?'],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $approveV1->assertRedirect(route('admin.regulations.index'));
        $this->assertSame(RegulationStatus::Active, $regV1->fresh()->status);
        $this->assertTrue($regV1->fresh()->is_active);

        // 3. Create & Activate PAUD rule -> must NOT deactivate DASMEN V1!
        $paudReg = AssessmentRegulation::create([
            'title' => 'Aturan PAUD Aktif',
            'year' => 2025,
            'jenjang' => RegulationScope::Paud->value,
            'input_mode' => 'manual',
            'status' => RegulationStatus::Draft,
            'is_active' => false,
            'uploaded_by' => $admin->id,
        ]);
        $cP = $paudReg->components()->create(['code' => 'K-1', 'name' => 'PAUD Comp', 'weight' => 100, 'sort_order' => 1]);
        $kP = $cP->criteria()->create(['code' => '1.1', 'title' => 'PAUD Crit', 'sort_order' => 1]);
        $kP->questions()->create(['question_text' => 'PAUD Q1?', 'sort_order' => 1]);

        $this->actingAs($admin)->patch(route('admin.regulations.activate', $paudReg))
            ->assertRedirect(route('admin.regulations.index'));

        $this->assertSame(RegulationStatus::Active, $paudReg->fresh()->status);
        $this->assertSame(RegulationStatus::Active, $regV1->fresh()->status);

        // 4. Create & Activate DASMEN V2 -> DASMEN V1 must automatically move to Archived (Riwayat)!
        $dasmenV2 = AssessmentRegulation::create([
            'title' => 'Aturan DASMEN Versi 2 Baru',
            'year' => 2026,
            'jenjang' => RegulationScope::Dasmen->value,
            'input_mode' => 'manual',
            'status' => RegulationStatus::Draft,
            'is_active' => false,
            'uploaded_by' => $admin->id,
        ]);
        $cD = $dasmenV2->components()->create(['code' => 'K-1', 'name' => 'DASMEN V2 Comp', 'weight' => 100, 'sort_order' => 1]);
        $kD = $cD->criteria()->create(['code' => '1.1', 'title' => 'DASMEN V2 Crit', 'sort_order' => 1]);
        $kD->questions()->create(['question_text' => 'DASMEN V2 Q1?', 'sort_order' => 1]);

        $this->actingAs($admin)->patch(route('admin.regulations.activate', $dasmenV2))
            ->assertRedirect(route('admin.regulations.index'));

        $this->assertSame(RegulationStatus::Active, $dasmenV2->fresh()->status);
        $this->assertSame(RegulationStatus::Archived, $regV1->fresh()->status);
        $this->assertFalse($regV1->fresh()->is_active);
        // Only 1 active rule on DASMEN scope!
        $this->assertEquals(1, AssessmentRegulation::active()->where('jenjang', RegulationScope::Dasmen->value)->count());

        // 5. Re-activate archived DASMEN V1 from History -> V2 moves to Archived!
        $this->actingAs($admin)->patch(route('admin.regulations.activate', $regV1))
            ->assertRedirect(route('admin.regulations.index'));

        $this->assertSame(RegulationStatus::Active, $regV1->fresh()->status);
        $this->assertSame(RegulationStatus::Archived, $dasmenV2->fresh()->status);
        $this->assertEquals(1, AssessmentRegulation::active()->where('jenjang', RegulationScope::Dasmen->value)->count());
    }

    public function test_six_school_jenjang_map_correctly_to_paud_and_dasmen_accreditation_scopes(): void
    {
        $admin = $this->createAdmin();

        $this->assertCount(6, Jenjang::cases());

        // Create PAUD scope active rule and DASMEN scope active rule
        $paudRule = AssessmentRegulation::create([
            'title' => 'Pedoman Akreditasi PAUD Nasional',
            'year' => 2025,
            'jenjang' => RegulationScope::Paud->value,
            'input_mode' => 'manual',
            'status' => RegulationStatus::Active,
            'is_active' => true,
            'uploaded_by' => $admin->id,
            'approved_at' => now(),
        ]);

        $dasmenRule = AssessmentRegulation::create([
            'title' => 'Pedoman Akreditasi DASMEN Nasional',
            'year' => 2025,
            'jenjang' => RegulationScope::Dasmen->value,
            'input_mode' => 'manual',
            'status' => RegulationStatus::Active,
            'is_active' => true,
            'uploaded_by' => $admin->id,
            'approved_at' => now(),
        ]);

        // TPA, PAUD, TK -> PAUD scope
        foreach ([Jenjang::Tpa, Jenjang::Paud, Jenjang::Tk] as $schoolUnit) {
            $this->assertSame(RegulationScope::Paud, $schoolUnit->regulationScope());
            $this->assertSame($paudRule->id, AssessmentRegulation::activeForJenjang($schoolUnit->value)?->id);

            $this->actingAs($admin)->post(route('admin.operators.store'), [
                'name' => 'Operator '.$schoolUnit->label(),
                'email' => 'unit.'.$schoolUnit->value.'@putraharapan.sch.id',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'jenjang' => $schoolUnit->value,
                'school_name' => $schoolUnit->label().' Putra Harapan',
                'is_active' => '1',
            ])->assertRedirect(route('admin.operators.index'));
        }

        // SD, SMP, SMA -> DASMEN scope
        foreach ([Jenjang::Sd, Jenjang::Smp, Jenjang::Sma] as $schoolUnit) {
            $this->assertSame(RegulationScope::Dasmen, $schoolUnit->regulationScope());
            $this->assertSame($dasmenRule->id, AssessmentRegulation::activeForJenjang($schoolUnit->value)?->id);
        }

        $this->actingAs($admin)->get(route('admin.operators.create'))
            ->assertStatus(200)
            ->assertSee('TPA')
            ->assertSee('PAUD')
            ->assertSee('TK')
            ->assertSee('SD')
            ->assertSee('SMP')
            ->assertSee('SMA');

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertSee('TPA')
            ->assertSee('TK');
    }

    public function test_admin_upload_scanned_image_regulation_with_ocr_extracted_text_parses_and_redirects_to_review(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();

        $ocrScannedText = "Komponen 1: Kinerja Pendidik dalam Pembelajaran\n"
            ."Butir 1.1: Pendidik menyediakan dukungan emosional bagi murid\n"
            ."Komponen 2: Kepemimpinan Sekolah\n"
            ."Butir 2.1: Kepala sekolah melakukan evaluasi berkala\n";

        $imageFile = UploadedFile::fake()->image('pedoman_scan_ban_pdm.jpg', 800, 1200);

        $response = $this->actingAs($admin)->post(route('admin.regulations.store'), [
            'title' => 'Instrumen BAN-PDM PAUD Hasil Scan Foto',
            'regulation_number' => 'SK-SCAN-01/2026',
            'year' => 2026,
            'jenjang' => RegulationScope::Paud->value,
            'input_mode' => 'upload',
            'grade_a_min' => 91,
            'grade_b_min' => 81,
            'grade_c_min' => 71,
            'file' => $imageFile,
            'ocr_extracted_text' => $ocrScannedText,
        ]);

        $regulation = AssessmentRegulation::where('regulation_number', 'SK-SCAN-01/2026')->firstOrFail();

        $response->assertRedirect(route('admin.regulations.review', $regulation));
        $this->assertSame(RegulationStatus::Draft, $regulation->status);
        $this->assertSame(trim($ocrScannedText), $regulation->extracted_raw_text);

        $regulation->load('components.criteria.questions');
        $this->assertCount(2, $regulation->components);
        $this->assertSame('K-1', $regulation->components[0]->code);
        $this->assertSame('Kinerja Pendidik dalam Pembelajaran', $regulation->components[0]->name);
        $this->assertNotEmpty($regulation->components[0]->criteria);
        $this->assertNotEmpty($regulation->components[0]->criteria[0]->questions);

        // Preview and download works for uploaded image scan
        $this->actingAs($admin)->get(route('admin.regulations.review', $regulation))
            ->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.regulations.download', $regulation))
            ->assertStatus(200);
    }

    public function test_admin_upload_irrelevant_non_ban_pdm_document_is_rejected_and_not_saved(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();

        $irrelevantContent = <<<'TEXT'
        JADWAL PENELITIAN DAN TUGAS AKHIR TAHUN 2026
        1. Pengajuan proposal skripsi: 12 Januari 2026
        2. Bimbingan bab 1 sampai bab 3: 15 Februari 2026
        3. Seminar proposal: 20 Maret 2026
        4. Pengambilan data lapangan ke sekolah: 10 April 2026
        5. Sidang akhir yudisium: 25 Mei 2026
        TEXT;

        $fakeFile = UploadedFile::fake()->createWithContent('jadwal_penelitian_skripsi.txt', $irrelevantContent);

        $response = $this->actingAs($admin)->post(route('admin.regulations.store'), [
            'title' => 'Percobaan Upload Jadwal Penelitian',
            'regulation_number' => 'SK-INVALID-01',
            'year' => 2026,
            'jenjang' => RegulationScope::Paud->value,
            'input_mode' => 'upload',
            'grade_a_min' => 91,
            'grade_b_min' => 81,
            'grade_c_min' => 71,
            'file' => $fakeFile,
        ]);

        $response->assertSessionHasErrors(['file']);
        $this->assertDatabaseMissing('assessment_regulations', [
            'regulation_number' => 'SK-INVALID-01',
        ]);
    }

    public function test_admin_can_view_and_update_profile_and_password(): void
    {
        $admin = $this->createAdmin();
        $operator = $this->createOperator(Jenjang::Sd);

        // Operator cannot access admin profile page
        $this->actingAs($operator)->get(route('admin.profile.edit'))->assertStatus(403);

        // Navbar dropdown points to Profil Saya and removes redundant Kelola Akun Operator link
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertSee(route('admin.profile.edit'))
            ->assertDontSee('Kelola Akun Operator');

        // Admin can view profile page
        $this->actingAs($admin)->get(route('admin.profile.edit'))
            ->assertStatus(200)
            ->assertSee('Profil Saya')
            ->assertSee($admin->email);

        // Reject duplicate email belonging to another user
        $this->actingAs($admin)->put(route('admin.profile.update'), [
            'name' => 'Admin Updated',
            'email' => $operator->email,
            'phone' => '08111222333',
        ])->assertSessionHasErrors('email');

        // Successfully update basic profile
        $this->actingAs($admin)->put(route('admin.profile.update'), [
            'name' => 'Administrator Utama',
            'email' => 'admin.utama@putraharapan.sch.id',
            'phone' => '081299988877',
        ])->assertRedirect(route('admin.profile.edit'));

        $admin->refresh();
        $this->assertSame('Administrator Utama', $admin->name);
        $this->assertSame('admin.utama@putraharapan.sch.id', $admin->email);
        $this->assertSame('081299988877', $admin->phone);

        // Reject password update with wrong current password
        $this->actingAs($admin)->put(route('admin.profile.password'), [
            'current_password' => 'wrong-password',
            'password' => 'newsecure123',
            'password_confirmation' => 'newsecure123',
        ])->assertSessionHasErrors('current_password');

        // Successfully update password with valid current password
        $this->actingAs($admin)->put(route('admin.profile.password'), [
            'current_password' => 'password',
            'password' => 'newsecure123',
            'password_confirmation' => 'newsecure123',
        ])->assertRedirect(route('admin.profile.edit'));

        $admin->refresh();
        $this->assertTrue(Hash::check('newsecure123', $admin->password));
    }

    public function test_admin_upload_pdf_falls_back_to_browser_ocr_when_server_pdf_text_is_garbled_or_watermark(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();

        // Simulate a scanned PDF whose raw BT..ET stream has >50 characters of scanner watermark noise
        // without BAN-PDM keywords, while browser PDF.js/Tesseract OCR extracted the genuine instrument text.
        $garbledPdfContent = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n"
            ."2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n"
            ."3 0 obj\n<< /Type /Page /Parent 2 0 R /Contents 4 0 R >>\nendobj\n"
            ."4 0 obj\n<< /Length 90 >>\nstream\nBT\n/F1 12 Tf\n(Scanned with Mobile PDF Scanner Watermark Footer Page 1 of 10) Tj\nET\nendstream\nendobj\n%%EOF";

        $browserOcrText = "Instrumen Akreditasi BAN-PDM Dasar dan Menengah Tahun 2026\n"
            ."Komponen 1: Kinerja Pendidik dalam Mengelola Proses Pembelajaran\n"
            ."Butir 1.1: Pendidik menyediakan dukungan sosial emosional bagi peserta didik\n"
            ."Komponen 2: Kepemimpinan Kepala Satuan Pendidikan\n"
            ."Butir 2.1: Kepala sekolah memfasilitasi supervisi guru secara berkala\n";

        $pdfFile = UploadedFile::fake()->createWithContent('instrumen_scan_camscanner.pdf', $garbledPdfContent);

        $response = $this->actingAs($admin)->post(route('admin.regulations.store'), [
            'title' => 'Pedoman BAN-PDM DASMEN PDF Watermark Scan',
            'regulation_number' => 'SK-WATERMARK-01/2026',
            'year' => 2026,
            'jenjang' => RegulationScope::Dasmen->value,
            'input_mode' => 'upload',
            'grade_a_min' => 91,
            'grade_b_min' => 81,
            'grade_c_min' => 71,
            'file' => $pdfFile,
            'ocr_extracted_text' => $browserOcrText,
        ]);

        $regulation = AssessmentRegulation::where('regulation_number', 'SK-WATERMARK-01/2026')->firstOrFail();

        $response->assertRedirect(route('admin.regulations.review', $regulation));
        $this->assertSame(trim($browserOcrText), $regulation->extracted_raw_text);
        $regulation->load('components.criteria.questions');
        $this->assertCount(2, $regulation->components);
    }

    public function test_admin_can_monitor_read_only_school_drives_strictly_isolated_per_unit(): void
    {
        Storage::fake('local');

        $admin = $this->createAdmin();
        $sdUnit = SchoolUnit::resolveForJenjang(Jenjang::Sd, 'SD Putra Harapan', '20201002');
        $smaUnit = SchoolUnit::resolveForJenjang(Jenjang::Sma, 'SMA Putra Harapan', '20201004');

        $sdOperator = User::factory()->create([
            'name' => 'Operator SD Hebat',
            'email' => 'op.sd.drive@test.com',
            'password' => Hash::make('password'),
            'role' => UserRole::Operator,
            'school_unit_id' => $sdUnit->id,
            'jenjang' => Jenjang::Sd,
            'school_name' => $sdUnit->name,
            'is_active' => true,
        ]);

        $smaOperator = User::factory()->create([
            'name' => 'Operator SMA Hebat',
            'email' => 'op.sma.drive@test.com',
            'password' => Hash::make('password'),
            'role' => UserRole::Operator,
            'school_unit_id' => $smaUnit->id,
            'jenjang' => Jenjang::Sma,
            'school_name' => $smaUnit->name,
            'is_active' => true,
        ]);

        // Operators cannot access Admin's Drive Sekolah route (403)
        $this->actingAs($sdOperator)->get(route('admin.drives.index'))->assertStatus(403);

        // SD Operator uploads folder & TXT file into SD Drive
        $this->actingAs($sdOperator)->post(route('operator.drive.folders.store'), [
            'name' => 'Folder SD Rahasia',
            'description' => 'Arsip khusus lembaga SD',
        ])->assertRedirect(route('operator.drive.index'));

        $sdFolder = ArchiveFolder::where('school_unit_id', $sdUnit->id)->firstOrFail();

        $this->actingAs($sdOperator)->post(route('operator.drive.files.store'), [
            'archive_folder_id' => $sdFolder->id,
            'title' => 'Catatan Mutu SD Terpadu',
            'file' => UploadedFile::fake()->createWithContent('catatan-sd.txt', "Dokumen internal lembaga SD\nBaris dua verifikasi."),
        ])->assertRedirect(route('operator.drive.index', ['folder' => $sdFolder->id]));

        $sdFile = ArchiveFile::where('school_unit_id', $sdUnit->id)->firstOrFail();

        // SMA Operator uploads folder & PDF file into SMA Drive
        $this->actingAs($smaOperator)->post(route('operator.drive.folders.store'), [
            'name' => 'Folder SMA Rahasia',
        ])->assertRedirect(route('operator.drive.index'));

        $smaFolder = ArchiveFolder::where('school_unit_id', $smaUnit->id)->firstOrFail();

        $this->actingAs($smaOperator)->post(route('operator.drive.files.store'), [
            'archive_folder_id' => $smaFolder->id,
            'title' => 'Dokumen Rahasia SMA',
            'file' => UploadedFile::fake()->createWithContent('rahasia-sma.pdf', '%PDF-1.4 SMA'),
        ])->assertRedirect(route('operator.drive.index', ['folder' => $smaFolder->id]));

        // 1. Admin opens Drive Sekolah -> sees canonical unit switcher TPA..SMA and scoped SD folders ONLY
        $this->actingAs($admin)
            ->get(route('admin.drives.index', ['unit' => $sdUnit->id]))
            ->assertStatus(200)
            ->assertSee('Drive Sekolah')
            ->assertSee('Mode Pantau (Read-Only)')
            ->assertSeeInOrder(['TPA', 'PAUD', 'TK', 'SD', 'SMP', 'SMA'])
            ->assertSee('Folder SD Rahasia')
            ->assertDontSee('Folder SMA Rahasia')
            ->assertDontSee('Dokumen Rahasia SMA')
            ->assertDontSee('Upload File')
            ->assertDontSee('Buat Folder');

        // 2. Admin searches inside SD unit -> SMA records remain strictly invisible
        $this->actingAs($admin)
            ->get(route('admin.drives.index', ['unit' => $sdUnit->id, 'search' => 'Rahasia']))
            ->assertStatus(200)
            ->assertSee('Folder SD Rahasia')
            ->assertDontSee('Folder SMA Rahasia')
            ->assertDontSee('Dokumen Rahasia SMA');

        // 3. Admin drills into SD folder -> sees file + uploader + Pratinjau/Unduh (no rename/delete!)
        $this->actingAs($admin)
            ->get(route('admin.drives.index', ['unit' => $sdUnit->id, 'folder' => $sdFolder->id]))
            ->assertStatus(200)
            ->assertSee('Catatan Mutu SD Terpadu')
            ->assertSee('Operator SD Hebat')
            ->assertSee('Pratinjau')
            ->assertSee('Unduh')
            ->assertDontSee('Ubah Nama')
            ->assertDontSee('operator/drive');

        // 4. Cross-unit isolation checks return 403
        $this->actingAs($admin)
            ->get(route('admin.drives.index', ['unit' => $sdUnit->id, 'folder' => $smaFolder->id]))
            ->assertStatus(403);
        $this->actingAs($admin)
            ->get(route('admin.drives.files.preview', [$smaUnit, $sdFile]))
            ->assertStatus(403);
        $this->actingAs($admin)
            ->get(route('admin.drives.files.download', [$smaUnit, $sdFile]))
            ->assertStatus(403);

        // 5. Admin can preview & download SD file in read-only mode
        $this->actingAs($admin)
            ->getJson(route('admin.drives.files.preview', [$sdUnit, $sdFile]).'?structured=1')
            ->assertStatus(200)
            ->assertJsonPath('mode', 'text')
            ->assertSee('Dokumen internal lembaga SD');

        $this->actingAs($admin)
            ->get(route('admin.drives.files.download', [$sdUnit, $sdFile]))
            ->assertStatus(200);

        // 6. Write HTTP methods are not permitted on Admin School Drive & Operator Drive stays 403 for Admin
        $this->actingAs($admin)->post('/admin/drive-sekolah', [])->assertStatus(405);
        $this->actingAs($admin)->delete('/admin/drive-sekolah', [])->assertStatus(405);
        $this->actingAs($admin)->get(route('operator.drive.index'))->assertStatus(403);
    }

    public function test_saving_regulation_structure_from_review_redirects_to_index_and_adapts_footer_by_status(): void
    {
        $admin = $this->createAdmin();

        $regulation = AssessmentRegulation::create([
            'title' => 'Pedoman Uji Redirect',
            'regulation_number' => 'REDIR-01/2026',
            'year' => 2026,
            'jenjang' => RegulationScope::Paud->value,
            'input_mode' => 'manual',
            'status' => RegulationStatus::Draft,
            'is_active' => false,
            'grade_a_min' => 91,
            'grade_b_min' => 81,
            'grade_c_min' => 71,
            'uploaded_by' => $admin->id,
        ]);

        // 1. Draft review shows activation footer actions
        $this->actingAs($admin)
            ->get(route('admin.regulations.review', $regulation))
            ->assertStatus(200)
            ->assertSee('Siap untuk disahkan?')
            ->assertSee('Simpan Perubahan Draft')
            ->assertSee('Sahkan &amp; Aktifkan Pedoman', false);

        $structurePayload = [
            'title' => 'Pedoman Uji Redirect',
            'regulation_number' => 'REDIR-01/2026',
            'year' => 2026,
            'jenjang' => RegulationScope::Paud->value,
            'grade_a_min' => 91,
            'grade_b_min' => 81,
            'grade_c_min' => 71,
            'components' => [
                [
                    'code' => 'K-1',
                    'name' => 'Komponen Tata Kelola',
                    'weight' => 100,
                    'criteria' => [
                        [
                            'code' => '1.1',
                            'title' => 'Kriteria Tata Kelola Awal',
                            'questions' => [
                                ['question_text' => 'Apakah dokumen tata kelola tersedia?'],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        // 2. Saving draft redirects to index and renders success toast on regulations index
        $saveDraftResponse = $this->actingAs($admin)
            ->followingRedirects()
            ->put(route('admin.regulations.save-structure', $regulation), [
                ...$structurePayload,
                'action' => 'save_draft',
            ]);

        $saveDraftResponse->assertStatus(200)
            ->assertSee('Perubahan komponen, bobot SAW, kriteria, dan pertanyaan draft')
            ->assertSee('Pedoman Uji Redirect');

        $this->assertFalse($regulation->fresh()->is_active);

        // 3. Activate regulation -> review footer updates for active status
        $this->actingAs($admin)
            ->put(route('admin.regulations.save-structure', $regulation), [
                ...$structurePayload,
                'action' => 'save_and_activate',
            ])
            ->assertRedirect(route('admin.regulations.index'));

        $this->assertTrue($regulation->fresh()->is_active);

        $this->actingAs($admin)
            ->get(route('admin.regulations.review', $regulation))
            ->assertStatus(200)
            ->assertSee('Pedoman berstatus Disahkan &amp; Aktif', false)
            ->assertSee('Simpan Perubahan Pedoman')
            ->assertDontSee('Siap untuk disahkan?')
            ->assertDontSee('Simpan Perubahan Draft')
            ->assertDontSee('Sahkan &amp; Aktifkan Pedoman', false);

        // 4. Saving edits on an already-active regulation redirects to index with success toast
        $saveActiveEdits = $this->actingAs($admin)
            ->put(route('admin.regulations.save-structure', $regulation), [
                ...$structurePayload,
                'title' => 'Pedoman Uji Redirect Revisi',
                'action' => 'save_draft',
            ]);

        $saveActiveEdits->assertRedirect(route('admin.regulations.index'));

        $this->followRedirects($saveActiveEdits)
            ->assertStatus(200)
            ->assertSee('Perubahan komponen, bobot SAW, kriteria, dan pertanyaan pada pedoman aktif');

        $this->assertSame('Pedoman Uji Redirect Revisi', $regulation->fresh()->title);
        $this->assertTrue($regulation->fresh()->is_active);
    }

    public function test_admin_can_save_and_activate_regulation_with_component_without_criteria(): void
    {
        $admin = $this->createAdmin();

        $regulation = AssessmentRegulation::create([
            'title' => 'Pedoman BAN-PDM Dasmen 4 Komponen',
            'regulation_number' => 'BANPDM-4K/2026',
            'year' => 2026,
            'jenjang' => RegulationScope::Dasmen,
            'status' => RegulationStatus::Draft,
            'is_active' => false,
            'grade_a_min' => 91,
            'grade_b_min' => 81,
            'grade_c_min' => 71,
            'uploaded_by' => $admin->id,
        ]);

        // 1. All components having 0 criteria must still be rejected
        $this->actingAs($admin)
            ->put(route('admin.regulations.save-structure', $regulation), [
                'title' => 'Pedoman Tanpa Kriteria',
                'regulation_number' => 'BANPDM-4K/2026',
                'year' => 2026,
                'jenjang' => RegulationScope::Dasmen->value,
                'grade_a_min' => 91,
                'grade_b_min' => 81,
                'grade_c_min' => 71,
                'action' => 'save_draft',
                'components' => [
                    [
                        'code' => 'K-1',
                        'name' => 'Komponen Kosong',
                        'weight' => 100,
                        'criteria' => [],
                    ],
                ],
            ])
            ->assertSessionHasErrors('components');

        // 2. K-4 having 0 criteria WITHOUT assessment_note must be rejected
        $baseComponents = [
            [
                'code' => 'K-1',
                'name' => 'Kinerja Pendidik',
                'weight' => 30,
                'criteria' => [
                    [
                        'code' => 'C1',
                        'title' => 'Perencanaan Pembelajaran',
                        'questions' => [['question_text' => 'Pertanyaan C1?']],
                    ],
                ],
            ],
            [
                'code' => 'K-2',
                'name' => 'Kepemimpinan Kepala Sekolah',
                'weight' => 30,
                'criteria' => [
                    [
                        'code' => 'C2',
                        'title' => 'Tata Kelola',
                        'questions' => [['question_text' => 'Pertanyaan C2?']],
                    ],
                ],
            ],
            [
                'code' => 'K-3',
                'name' => 'Iklim Lingkungan Belajar',
                'weight' => 40,
                'criteria' => [
                    [
                        'code' => 'C3',
                        'title' => 'Keamanan Sekolah',
                        'questions' => [['question_text' => 'Pertanyaan C3?']],
                    ],
                ],
            ],
        ];

        $this->actingAs($admin)
            ->put(route('admin.regulations.save-structure', $regulation), [
                'title' => 'Pedoman BAN-PDM Dasmen 4 Komponen',
                'regulation_number' => 'BANPDM-4K/2026',
                'year' => 2026,
                'jenjang' => RegulationScope::Dasmen->value,
                'grade_a_min' => 91,
                'grade_b_min' => 81,
                'grade_c_min' => 71,
                'action' => 'save_draft',
                'components' => [
                    ...$baseComponents,
                    [
                        'code' => 'K-4',
                        'name' => 'Komponen Hasil Belajar Peserta Didik',
                        'weight' => 0,
                        'assessment_note' => '',
                        'criteria' => [],
                    ],
                ],
            ])
            ->assertSessionHasErrors('components.3.assessment_note');

        // 3. 4 components where K-4 has 0 criteria + assessment_note succeeds and activates
        $this->actingAs($admin)
            ->put(route('admin.regulations.save-structure', $regulation), [
                'title' => 'Pedoman BAN-PDM Dasmen 4 Komponen',
                'regulation_number' => 'BANPDM-4K/2026',
                'year' => 2026,
                'jenjang' => RegulationScope::Dasmen->value,
                'grade_a_min' => 91,
                'grade_b_min' => 81,
                'grade_c_min' => 71,
                'action' => 'save_and_activate',
                'components' => [
                    ...$baseComponents,
                    [
                        'code' => 'K-4',
                        'name' => 'Komponen Hasil Belajar Peserta Didik',
                        'weight' => 20,
                        'assessment_note' => 'Diperhitungkan dari hasil analisis asesmen nasional',
                        'criteria' => [],
                    ],
                ],
            ])
            ->assertRedirect(route('admin.regulations.index'));

        $regulation->refresh()->load('components.criteria.questions');
        $this->assertTrue($regulation->is_active);
        $this->assertTrue($regulation->hasCompleteStructure());
        $this->assertCount(4, $regulation->components);
        $this->assertCount(0, $regulation->components->last()->criteria);
        $this->assertSame(
            'Diperhitungkan dari hasil analisis asesmen nasional',
            $regulation->components->last()->assessment_note
        );

        $weights = app(\App\Services\SawCalculationService::class)->normalizeWeights($regulation->components);
        $sumNormalized = array_sum(array_column($weights['criteria'], 'normalized_weight'));
        $this->assertEqualsWithDelta(1.0, $sumNormalized, 0.0001);
    }
}
