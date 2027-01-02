<?php

namespace Tests\Feature;

use App\Enums\DocumentStatus;
use App\Enums\Jenjang;
use App\Enums\RegulationScope;
use App\Enums\RegulationStatus;
use App\Enums\UserRole;
use App\Models\AccreditationDocument;
use App\Models\AccreditationPrediction;
use App\Models\ArchiveFile;
use App\Models\ArchiveFolder;
use App\Models\AssessmentRegulation;
use App\Models\OperatorAssignment;
use App\Models\SchoolUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class OperatorModuleTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'name' => 'Admin Yayasan',
            'email' => 'admin.optest@putraharapan.sch.id',
            'password' => Hash::make('password'),
            'role' => UserRole::Admin,
            'jenjang' => null,
            'is_active' => true,
        ]);
    }

    private function createOperator(Jenjang $jenjang, string $emailPrefix): User
    {
        return User::factory()->create([
            'name' => 'Operator '.$jenjang->label(),
            'email' => $emailPrefix.'@putraharapan.sch.id',
            'password' => Hash::make('password'),
            'role' => UserRole::Operator,
            'jenjang' => $jenjang,
            'school_name' => $jenjang->label().' Putra Harapan',
            'is_active' => true,
        ]);
    }

    private function createActiveDasmenRegulation(User $admin): array
    {
        $regulation = AssessmentRegulation::create([
            'title' => 'IA 2024 DASMEN Versi Uji',
            'regulation_number' => 'Kepmendikbudristek No. 246/O/2024',
            'year' => 2025,
            'jenjang' => RegulationScope::Dasmen->value,
            'input_mode' => 'upload',
            'scoring_rules' => ['grade_a_min' => 91, 'grade_b_min' => 81, 'grade_c_min' => 71],
            'status' => RegulationStatus::Active,
            'is_active' => true,
            'uploaded_by' => $admin->id,
            'approved_at' => now(),
            'approved_by' => $admin->id,
        ]);

        // 2 Components, 2 Criteria each -> Equal Weighting 0.2500
        $comp1 = $regulation->components()->create(['code' => 'K-1', 'name' => 'Kinerja Pendidik', 'sort_order' => 1]);
        $c1 = $comp1->criteria()->create(['code' => 'C1', 'title' => 'Dukungan sosial emosional', 'weight' => 0.2500, 'required_document_note' => 'Modul Ajar & Observasi', 'sort_order' => 1]);
        $q1 = $c1->questions()->create(['question_text' => 'Apakah terjadi percakapan bermakna?', 'scale_1_label' => 'Kurang', 'scale_2_label' => 'Cukup Baik', 'scale_3_label' => 'Baik', 'scale_4_label' => 'Sangat Baik', 'sort_order' => 1]);
        $c2 = $comp1->criteria()->create(['code' => 'C2', 'title' => 'Suasana kelas aman & nyaman', 'weight' => 0.2500, 'required_document_note' => 'Kesepakatan Kelas', 'sort_order' => 2]);
        $q2 = $c2->questions()->create(['question_text' => 'Apakah kesepakatan kelas dibuat bersama?', 'scale_1_label' => 'Kurang', 'scale_2_label' => 'Cukup Baik', 'scale_3_label' => 'Baik', 'scale_4_label' => 'Sangat Baik', 'sort_order' => 1]);

        $comp2 = $regulation->components()->create(['code' => 'K-2', 'name' => 'Kepemimpinan Sekolah', 'sort_order' => 2]);
        $c3 = $comp2->criteria()->create(['code' => 'C3', 'title' => 'Budaya refleksi dan supervisi', 'weight' => 0.2500, 'required_document_note' => 'Dokumen Supervisi Kepala Sekolah', 'sort_order' => 1]);
        $q3 = $c3->questions()->create(['question_text' => 'Apakah supervisi dilakukan berkala?', 'scale_1_label' => 'Kurang', 'scale_2_label' => 'Cukup Baik', 'scale_3_label' => 'Baik', 'scale_4_label' => 'Sangat Baik', 'sort_order' => 1]);
        $c4 = $comp2->criteria()->create(['code' => 'C4', 'title' => 'Pengelolaan anggaran RKAS transparan', 'weight' => 0.2500, 'required_document_note' => 'Dokumen RKAS & Laporan Keuangan', 'sort_order' => 2]);
        $q4 = $c4->questions()->create(['question_text' => 'Apakah anggaran selaras dengan RKT?', 'scale_1_label' => 'Kurang', 'scale_2_label' => 'Cukup Baik', 'scale_3_label' => 'Baik', 'scale_4_label' => 'Sangat Baik', 'sort_order' => 1]);

        return [
            'regulation' => $regulation,
            'criteria' => [$c1, $c2, $c3, $c4],
            'questions' => [$q1, $q2, $q3, $q4],
        ];
    }

    public function test_sd_operator_renders_red_logo_and_drive_is_strictly_isolated_from_other_operators_and_admin(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $sdOperator = $this->createOperator(Jenjang::Sd, 'sd.drive');
        $smaOperator = $this->createOperator(Jenjang::Sma, 'sma.drive');

        // SD operator dashboard loads with SD red logo & theme
        $this->actingAs($sdOperator)->get(route('operator.dashboard'))
            ->assertStatus(200)
            ->assertSee('logo-sd-putra-harapan.jpg')
            ->assertSee('#DC2626');

        // Admin MUST NOT have access to Operator's raw private Drive (403)
        $this->actingAs($admin)->get(route('operator.drive.index'))->assertStatus(403);

        // SD creates folder & uploads private archive file
        $this->actingAs($sdOperator)->post(route('operator.drive.folders.store'), [
            'name' => 'Arsip Internal SD Rahasia',
            'description' => 'Dokumen mentah SD',
        ])->assertRedirect(route('operator.drive.index'));

        $sdFolder = ArchiveFolder::where('user_id', $sdOperator->id)->firstOrFail();

        $this->actingAs($sdOperator)->post(route('operator.drive.files.store'), [
            'archive_folder_id' => $sdFolder->id,
            'title' => 'Draft RPP SD Internal',
            'file' => UploadedFile::fake()->createWithContent('rpp-sd.pdf', '%PDF-1.4 SD'),
        ])->assertRedirect(route('operator.drive.index', ['folder' => $sdFolder->id]));

        $sdFile = ArchiveFile::where('user_id', $sdOperator->id)->firstOrFail();

        // SMA operator cannot see SD files in their Drive, nor access/preview/download/delete SD folder or file!
        $this->actingAs($smaOperator)->get(route('operator.drive.index'))
            ->assertStatus(200)
            ->assertDontSee('Arsip Internal SD Rahasia')
            ->assertDontSee('Draft RPP SD Internal');

        $this->actingAs($smaOperator)->get(route('operator.drive.index', ['folder' => $sdFolder->id]))->assertStatus(403);
        $this->actingAs($smaOperator)->get(route('operator.drive.files.preview', $sdFile))->assertStatus(403);
        $this->actingAs($smaOperator)->get(route('operator.drive.files.download', $sdFile))->assertStatus(403);
        $this->actingAs($smaOperator)->delete(route('operator.drive.files.destroy', $sdFile))->assertStatus(403);
        $this->actingAs($smaOperator)->delete(route('operator.drive.folders.destroy', $sdFolder))->assertStatus(403);

        // Owner SD CAN preview & download their own file
        $this->actingAs($sdOperator)->get(route('operator.drive.files.download', $sdFile))->assertStatus(200);
    }

    public function test_guided_sequential_wizard_async_admin_verification_suggestions_and_in_place_history_repair(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $sdOperator = $this->createOperator(Jenjang::Sd, 'sd.pred');
        $smaOperator = $this->createOperator(Jenjang::Sma, 'sma.pred');
        $setup = $this->createActiveDasmenRegulation($admin);
        [$c1, $c2, $c3, $c4] = $setup['criteria'];
        [$q1, $q2, $q3, $q4] = $setup['questions'];

        // SD has a private Drive file ready to attach during Step 1
        $driveFile = ArchiveFile::create([
            'user_id' => $sdOperator->id,
            'title' => 'Kesepakatan Kelas dari Drive SD',
            'file_path' => 'drive/'.$sdOperator->id.'/kesepakatan.pdf',
            'file_name' => 'kesepakatan.pdf',
            'file_extension' => 'pdf',
            'file_size' => 512,
        ]);
        Storage::disk('local')->put($driveFile->file_path, '%PDF-1.4 ARCHIVE');

        // 1. Start prediction wizard
        $startRes = $this->actingAs($sdOperator)->post(route('operator.predictions.start'), [
            'title' => 'Simulasi Akreditasi SD Putra Harapan 2025',
            'academic_year' => '2025/2026',
        ]);
        $prediction = AccreditationPrediction::where('user_id', $sdOperator->id)->firstOrFail();
        $startRes->assertRedirect(route('operator.predictions.documents', ['prediction' => $prediction, 'component' => 1]));

        // Sequential Lock Check: Cannot skip directly to Component 2 docs or Component 1 Questions before Component 1 docs
        $this->actingAs($sdOperator)
            ->get(route('operator.predictions.documents', ['prediction' => $prediction, 'component' => 2]))
            ->assertRedirect(route('operator.predictions.documents', ['prediction' => $prediction, 'component' => 1]));

        $this->actingAs($sdOperator)
            ->get(route('operator.predictions.questions', ['prediction' => $prediction, 'component' => 1]))
            ->assertRedirect(route('operator.predictions.documents', ['prediction' => $prediction, 'component' => 1]));

        // 2. Upload MULTIPLE files to Component 1 (2 direct uploads + 1 Private Drive Archive) -> goes to Questions Component 1!
        $this->actingAs($sdOperator)->post(route('operator.predictions.documents.save', $prediction), [
            'component_order' => 1,
            'files' => [
                UploadedFile::fake()->createWithContent('modul-ajar-1.pdf', '%PDF-1.4 C1'),
                UploadedFile::fake()->createWithContent('jurnal-refleksi.pdf', '%PDF-1.4 J1'),
            ],
            'archive_ids' => [
                $driveFile->id,
            ],
        ])->assertRedirect(route('operator.predictions.questions', ['prediction' => $prediction, 'component' => 1]));

        $this->assertEquals(3, AccreditationDocument::where('prediction_id', $prediction->id)->where('regulation_component_id', $c1->regulation_component_id)->count());

        // Sequential Lock Check: STILL cannot skip to Component 2 Docs until Component 1 Questions (1-4) are answered!
        $this->actingAs($sdOperator)
            ->get(route('operator.predictions.documents', ['prediction' => $prediction, 'component' => 2]))
            ->assertRedirect(route('operator.predictions.questions', ['prediction' => $prediction, 'component' => 1]));

        // Verify SMA cannot access SD's prediction session
        $this->actingAs($smaOperator)->get(route('operator.predictions.show', $prediction))->assertStatus(403);

        // 3. Answer Questions Component 1 (ratings: q1=4, q2=4) -> unlocks & advances to Component 2 Documents Upload!
        $this->actingAs($sdOperator)->post(route('operator.predictions.questions.save', $prediction), [
            'component_order' => 1,
            'answers' => [
                $q1->id => 4,
                $q2->id => 4,
            ],
        ])->assertRedirect(route('operator.predictions.documents', ['prediction' => $prediction, 'component' => 2]));

        // 4. Upload multiple files to Component 2 -> advances to Component 2 Questions
        $this->actingAs($sdOperator)->post(route('operator.predictions.documents.save', $prediction), [
            'component_order' => 2,
            'files' => [
                UploadedFile::fake()->createWithContent('supervisi-c3.pdf', '%PDF-1.4 C3'),
                UploadedFile::fake()->createWithContent('rkas-c4.pdf', '%PDF-1.4 C4'),
            ],
        ])->assertRedirect(route('operator.predictions.questions', ['prediction' => $prediction, 'component' => 2]));

        // 5. Answer Questions Component 2 (ratings: q3=2, q4=3 -> avg=(1 + 1 + 0.5 + 0.75)*0.25*100 = 81.25% -> B Baik)
        // Completes SAW Calculation immediately WITHOUT waiting on Admin, AND syncs async to Admin!
        $calcResponse = $this->actingAs($sdOperator)->post(route('operator.predictions.questions.save', $prediction), [
            'component_order' => 2,
            'answers' => [
                $q3->id => 2,
                $q4->id => 3,
            ],
        ]);
        $calcResponse->assertRedirect(route('operator.predictions.show', $prediction));

        $prediction->refresh();
        $this->assertSame('calculated', $prediction->status);
        $this->assertEquals(81.25, (float) $prediction->final_score);
        $this->assertSame('B (Baik)', $prediction->predicted_grade);
        $this->assertSame('IA 2024 DASMEN Versi Uji', $prediction->regulation_title_snapshot);
        $this->assertSame(2025, $prediction->regulation_year_snapshot);
        $this->assertNotEmpty($prediction->recommendations['items'] ?? []);

        // Verify Async Sync sent all 5 component documents (is_for_prediction=true) & Notification to Admin
        $this->assertEquals(5, AccreditationDocument::where('prediction_id', $prediction->id)->where('is_for_prediction', true)->count());
        $this->assertGreaterThanOrEqual(1, $admin->fresh()->unreadNotifications()->count());

        // Check History lists guideline version/year and SAW result
        $this->actingAs($sdOperator)->get(route('operator.predictions.history'))
            ->assertStatus(200)
            ->assertSee('Simulasi Akreditasi SD Putra Harapan 2025')
            ->assertSee('IA 2024 DASMEN Versi Uji')
            ->assertSee('Tahun 2025');

        // 6. Admin verifies Component 2 document: Revisi MUST require feedback admin_notes!
        $comp2Doc = AccreditationDocument::where('prediction_id', $prediction->id)
            ->where('regulation_component_id', $c3->regulation_component_id)
            ->firstOrFail();

        $this->actingAs($admin)->patch(route('admin.monitoring.update-status', $comp2Doc), [
            'status' => DocumentStatus::Revisi->value,
            'admin_notes' => '',
        ])->assertSessionHasErrors('admin_notes');

        $this->actingAs($admin)->patch(route('admin.monitoring.update-status', $comp2Doc), [
            'status' => DocumentStatus::Revisi->value,
            'admin_notes' => 'Mohon lengkapi lembar tanda tangan supervisi kepala sekolah pada berkas Komponen 2.',
        ])->assertRedirect(route('admin.monitoring.prediction.show', $prediction));

        // Verify Operator SD received notification & prediction sync status updated to has_revision
        $this->assertSame('has_revision', $prediction->fresh()->admin_sync_status);
        $this->assertGreaterThanOrEqual(1, $sdOperator->fresh()->unreadNotifications()->count());

        // 7. In-Place Repair on History #1 (Component 2): delete revised doc, upload fixed doc & recalculate -> updates SAME Riwayat #1!
        $this->actingAs($sdOperator)
            ->delete(route('operator.predictions.document-destroy', ['prediction' => $prediction, 'document' => $comp2Doc]))
            ->assertRedirect();

        $this->actingAs($sdOperator)->post(route('operator.predictions.documents.save', $prediction), [
            'component_order' => 2,
            'after_action' => 'recalculate',
            'files' => [
                UploadedFile::fake()->createWithContent('supervisi-comp2-revisi.pdf', '%PDF-1.4 C3-FIXED'),
            ],
        ])->assertRedirect(route('operator.predictions.show', $prediction));

        // Ensure NO duplicate Riwayat record was created
        $this->assertEquals(1, AccreditationPrediction::where('user_id', $sdOperator->id)->count());

        // Operator also upgrades Q3 rating from 2 -> 4 -> score rises from 81.25% (B) to 93.75% (A Unggul) on same Riwayat #1!
        $this->actingAs($sdOperator)->post(route('operator.predictions.questions.save', $prediction), [
            'component_order' => 2,
            'after_action' => 'calculate',
            'answers' => [
                $q3->id => 4,
                $q4->id => 3,
            ],
        ])->assertRedirect(route('operator.predictions.show', $prediction));

        $prediction->refresh();
        $this->assertEquals(93.75, (float) $prediction->final_score);
        $this->assertSame('A (Unggul)', $prediction->predicted_grade);
        $this->assertEquals(1, AccreditationPrediction::where('user_id', $sdOperator->id)->count());
    }

    public function test_in_system_file_preview_supports_documents_photos_and_blocks_new_tab_links(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $sdOperator = $this->createOperator(Jenjang::Sd, 'sd.preview@putraharapan.sch.id');
        $smpOperator = $this->createOperator(Jenjang::Smp, 'smp.preview@putraharapan.sch.id');

        // Build real minimal valid DOCX & XLSX binary contents for structured inline modal preview
        $docxTmp = tempnam(sys_get_temp_dir(), 'docx_test_').'.docx';
        $zipDocx = new ZipArchive;
        $zipDocx->open($docxTmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zipDocx->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"></Types>');
        $zipDocx->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Laporan Supervisi Akademik SD</w:t></w:r></w:p></w:body></w:document>');
        $zipDocx->close();
        $docxContent = (string) file_get_contents($docxTmp);
        @unlink($docxTmp);

        $xlsxTmp = tempnam(sys_get_temp_dir(), 'xlsx_test_').'.xlsx';
        $zipXlsx = new ZipArchive;
        $zipXlsx->open($xlsxTmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zipXlsx->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook><sheets><sheet name="RekapNilai" sheetId="1"/></sheets></workbook>');
        $zipXlsx->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8"?><worksheet><sheetData><row r="1"><c r="A1" t="inlineStr"><is><t>Aspek</t></is></c><c r="B1"><v>95</v></c></row></sheetData></worksheet>');
        $zipXlsx->close();
        $xlsxContent = (string) file_get_contents($xlsxTmp);
        @unlink($xlsxTmp);

        $pngHeader = "\x89PNG\r\n\x1a\n\x00\x00\x00\rIHDR\x00\x00\x00\x01\x00\x00\x00\x01\x08\x02\x00\x00\x00\x90wS\xde\x00\x00\x00\x0cIDATx\x9cc`\x00\x00\x00\x02\x00\x01H\xaf\xa4q\x00\x00\x00\x00IEND\xaeB`\x82";

        // 1. Upload DOCX, XLSX, TXT, and Photo PNG to SD Operator Drive
        $this->actingAs($sdOperator)->post(route('operator.drive.files.store'), [
            'title' => 'Laporan Supervisi',
            'file' => UploadedFile::fake()->createWithContent('supervisi.docx', $docxContent),
        ])->assertRedirect();

        $this->actingAs($sdOperator)->post(route('operator.drive.files.store'), [
            'title' => 'Rekap Nilai Excel',
            'file' => UploadedFile::fake()->createWithContent('rekap.xlsx', $xlsxContent),
        ])->assertRedirect();

        $this->actingAs($sdOperator)->post(route('operator.drive.files.store'), [
            'title' => 'Foto Dokumentasi Kelas',
            'file' => UploadedFile::fake()->createWithContent('kegiatan.png', $pngHeader),
        ])->assertRedirect();

        $docxFile = ArchiveFile::where('user_id', $sdOperator->id)->where('file_extension', 'docx')->firstOrFail();
        $xlsxFile = ArchiveFile::where('user_id', $sdOperator->id)->where('file_extension', 'xlsx')->firstOrFail();
        $pngFile = ArchiveFile::where('user_id', $sdOperator->id)->where('file_extension', 'png')->firstOrFail();

        // Drive page uses in-system modal dispatch and must NOT have target="_blank"
        $this->actingAs($sdOperator)->get(route('operator.drive.index'))
            ->assertStatus(200)
            ->assertSee('open-file-preview')
            ->assertDontSee('target="_blank"', false);

        // Owner CAN preview structured DOCX, XLSX, PNG in-system, and download via ?download=1
        $this->actingAs($sdOperator)->getJson(route('operator.drive.files.preview', $docxFile).'?structured=1')
            ->assertStatus(200)
            ->assertJsonPath('mode', 'document')
            ->assertJsonPath('blocks.0.text', 'Laporan Supervisi Akademik SD');

        $this->actingAs($sdOperator)->getJson(route('operator.drive.files.preview', $xlsxFile).'?structured=1')
            ->assertStatus(200)
            ->assertJsonPath('mode', 'table')
            ->assertJsonPath('sheets.0.name', 'RekapNilai')
            ->assertJsonPath('sheets.0.rows.0.0', 'Aspek');

        $this->actingAs($sdOperator)->get(route('operator.drive.files.preview', $pngFile))
            ->assertStatus(200)
            ->assertHeader('Content-Disposition', 'inline; filename="kegiatan.png"');

        // Other unit & Admin remain strictly forbidden (403) on Drive structured preview too
        $this->actingAs($smpOperator)->getJson(route('operator.drive.files.preview', $docxFile).'?structured=1')->assertStatus(403);
        $this->actingAs($admin)->getJson(route('operator.drive.files.preview', $docxFile).'?structured=1')->assertStatus(403);

        // 2. Prediction Documents, Questions, History Show, and Admin Monitoring/Regulation pages render zero target="_blank"
        $reg = AssessmentRegulation::create([
            'title' => 'Pedoman Uji Pratinjau',
            'year' => 2025,
            'jenjang' => RegulationScope::Dasmen->value,
            'input_mode' => 'upload',
            'file_path' => 'regulations/uji.pdf',
            'file_name' => 'uji.pdf',
            'file_extension' => 'pdf',
            'file_size' => 128,
            'status' => RegulationStatus::Active,
            'is_active' => true,
            'uploaded_by' => $admin->id,
        ]);
        Storage::disk('local')->put('regulations/uji.pdf', '%PDF-1.4 REG');

        $comp = $reg->components()->create(['code' => 'K-1', 'name' => 'Komponen 1', 'weight' => 100, 'sort_order' => 1]);
        $crit = $comp->criteria()->create(['code' => 'B-1', 'title' => 'Butir Uji', 'weight' => 1.0, 'sort_order' => 1]);
        $q1 = $crit->questions()->create(['question_text' => 'Apakah terlaksana?', 'sort_order' => 1]);

        $this->actingAs($sdOperator)->post(route('operator.predictions.start'));
        $prediction = AccreditationPrediction::where('user_id', $sdOperator->id)->firstOrFail();

        $this->actingAs($sdOperator)->post(route('operator.predictions.documents.save', $prediction), [
            'component_order' => 1,
            'archive_ids' => [$docxFile->id],
        ])->assertRedirect(route('operator.predictions.questions', ['prediction' => $prediction, 'component' => 1]));

        $predDoc = AccreditationDocument::where('prediction_id', $prediction->id)->firstOrFail();

        $this->actingAs($sdOperator)->get(route('operator.predictions.documents', $prediction))
            ->assertStatus(200)
            ->assertSee('open-file-preview')
            ->assertDontSee('target="_blank"', false);

        $this->actingAs($sdOperator)->get(route('operator.predictions.questions', $prediction))
            ->assertStatus(200)
            ->assertSee('open-file-preview')
            ->assertDontSee('target="_blank"', false);

        $this->actingAs($sdOperator)->post(route('operator.predictions.questions.save', $prediction), [
            'component_order' => 1,
            'after_action' => 'calculate',
            'answers' => [$q1->id => 4],
        ])->assertRedirect(route('operator.predictions.show', $prediction));

        $this->actingAs($sdOperator)->get(route('operator.predictions.show', $prediction))
            ->assertStatus(200)
            ->assertSee('open-file-preview')
            ->assertDontSee('target="_blank"', false);

        // Structured & ?download=1 work on operator prediction document preview
        $this->actingAs($sdOperator)->getJson(route('operator.predictions.document-preview', ['prediction' => $prediction, 'document' => $predDoc]).'?structured=1')
            ->assertStatus(200)
            ->assertJsonPath('mode', 'document')
            ->assertJsonPath('blocks.0.text', 'Laporan Supervisi Akademik SD');

        $this->actingAs($sdOperator)->get(route('operator.predictions.document-preview', ['prediction' => $prediction, 'document' => $predDoc]).'?download=1')
            ->assertStatus(200);

        // Admin monitoring & regulation pages render zero target="_blank" and support structured preview
        $this->actingAs($admin)->get(route('admin.monitoring.prediction.show', $prediction))
            ->assertStatus(200)
            ->assertSee('open-file-preview')
            ->assertDontSee('target="_blank"', false);

        $this->actingAs($admin)->getJson(route('admin.monitoring.preview', $predDoc).'?structured=1')
            ->assertStatus(200)
            ->assertJsonPath('mode', 'document')
            ->assertJsonPath('blocks.0.text', 'Laporan Supervisi Akademik SD');

        $this->actingAs($admin)->get(route('admin.regulations.index'))
            ->assertStatus(200)
            ->assertSee('open-file-preview')
            ->assertDontSee('target="_blank"', false);

        $this->actingAs($admin)->get(route('admin.regulations.review', $reg))
            ->assertStatus(200)
            ->assertSee('open-file-preview')
            ->assertDontSee('target="_blank"', false);

        $this->actingAs($admin)->get(route('admin.regulations.edit', $reg))
            ->assertStatus(200)
            ->assertSee('open-file-preview')
            ->assertDontSee('target="_blank"', false);
    }

    public function test_school_unit_ownership_restricts_non_sispena_staff_and_preserves_data_across_operator_handover(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $setup = $this->createActiveDasmenRegulation($admin);
        [$q1, $q2, $q3, $q4] = $setup['questions'];

        // 1. Non-SISPENA Yayasan master teacher (e.g. PPDB staff) CANNOT log into SIAKRE
        $ppdbTeacher = User::factory()->create([
            'name' => 'Ahmad Fauzi PPDB',
            'email' => 'ahmad.ppdb@putraharapan.sch.id',
            'password' => Hash::make('password'),
            'role' => UserRole::YayasanStaff,
            'is_active' => true,
        ]);

        $this->post('/login', [
            'email' => $ppdbTeacher->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($ppdbTeacher)->get(route('operator.dashboard'))->assertStatus(403);
        $this->actingAs($ppdbTeacher)->get(route('operator.drive.index'))->assertStatus(403);

        // 2. Admin assigns Guru A (Bu Sari) via Admin Operator CRUD -> creates SchoolUnit SD & active OperatorAssignment
        $this->actingAs($admin)->post(route('admin.operators.store'), [
            'name' => 'Ibu Sari, S.Pd',
            'email' => 'sari.sd@putraharapan.sch.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'jenjang' => Jenjang::Sd->value,
            'school_name' => 'SD Terpadu Putra Harapan',
            'npsn' => '20201002',
            'sispena_account' => 'SISPENA-SD-01',
            'is_active' => '1',
        ])->assertRedirect(route('admin.operators.index'));

        $guruA = User::where('email', 'sari.sd@putraharapan.sch.id')->firstOrFail();
        $sdUnit = SchoolUnit::where('code', Jenjang::Sd->value)->firstOrFail();
        $this->assertEquals($sdUnit->id, $guruA->school_unit_id);

        // 3. Guru A uploads Drive folder & file AND completes 1 Prediction History for SD unit
        $this->actingAs($guruA)->post(route('operator.drive.folders.store'), [
            'name' => 'Arsip Permanen Unit SD',
        ])->assertRedirect();

        $sdFolder = ArchiveFolder::where('school_unit_id', $sdUnit->id)->firstOrFail();

        $this->actingAs($guruA)->post(route('operator.drive.files.store'), [
            'archive_folder_id' => $sdFolder->id,
            'title' => 'SK Pembagian Tugas Guru SD',
            'file' => UploadedFile::fake()->createWithContent('sk-sd.pdf', '%PDF-1.4 SK-SD'),
        ])->assertRedirect();

        $sdFile = ArchiveFile::where('school_unit_id', $sdUnit->id)->firstOrFail();

        $this->actingAs($guruA)->post(route('operator.predictions.start'), [
            'title' => 'Simulasi Awal Unit SD (Oleh Ibu Sari)',
        ]);
        $prediction = AccreditationPrediction::where('school_unit_id', $sdUnit->id)->firstOrFail();

        $this->actingAs($guruA)->post(route('operator.predictions.documents.save', $prediction), [
            'component_order' => 1,
            'archive_ids' => [$sdFile->id],
        ])->assertRedirect(route('operator.predictions.questions', ['prediction' => $prediction, 'component' => 1]));

        $this->actingAs($guruA)->post(route('operator.predictions.questions.save', $prediction), [
            'component_order' => 1,
            'answers' => [$q1->id => 4, $q2->id => 4],
        ])->assertRedirect(route('operator.predictions.documents', ['prediction' => $prediction, 'component' => 2]));

        $this->actingAs($guruA)->post(route('operator.predictions.documents.save', $prediction), [
            'component_order' => 2,
            'files' => [UploadedFile::fake()->createWithContent('supervisi-sd.pdf', '%PDF-1.4 SUP')],
        ])->assertRedirect(route('operator.predictions.questions', ['prediction' => $prediction, 'component' => 2]));

        $this->actingAs($guruA)->post(route('operator.predictions.questions.save', $prediction), [
            'component_order' => 2,
            'answers' => [$q3->id => 3, $q4->id => 3],
        ])->assertRedirect(route('operator.predictions.show', $prediction));

        $sdMonitoredDoc = AccreditationDocument::where('prediction_id', $prediction->id)->latest('id')->firstOrFail();

        // 4. Next Year Handover: Admin transfers SD SISPENA responsibility from Guru A to Guru B (Ahmad Fauzi)
        $this->actingAs($admin)->post(route('admin.operators.handover'), [
            'school_unit_id' => $sdUnit->id,
            'handover_mode' => 'existing',
            'existing_user_id' => $ppdbTeacher->id,
            'sispena_account' => 'SISPENA-SD-02',
            'notes' => 'Serah terima operator SISPENA 2026',
        ])->assertRedirect(route('admin.operators.index'));

        // Guru A's master account STILL exists & remains is_active=true (safe for PPDB/Beasiswa!),
        // BUT Guru A's SIAKRE assignment is revoked and Guru A can NO LONGER access SIAKRE!
        $guruA->refresh();
        $this->assertTrue($guruA->is_active);
        $this->assertFalse($guruA->hasActiveOperatorAccess());
        $this->assertDatabaseHas('operator_assignments', [
            'user_id' => $guruA->id,
            'school_unit_id' => $sdUnit->id,
            'is_active' => false,
        ]);

        $this->post('/logout');
        auth()->logout();

        $this->post('/login', [
            'email' => $guruA->email,
            'password' => 'password123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($guruA)->get(route('operator.drive.index'))->assertRedirect(route('login'));

        // Guru B logs in as the new SISPENA Operator for SD and sees ALL SD Drive files & History!
        $guruB = $ppdbTeacher->fresh();
        $this->assertTrue($guruB->hasActiveOperatorAccess());
        $this->assertEquals($sdUnit->id, $guruB->activeUnitId());

        $this->actingAs($guruB)->get(route('operator.drive.index'))
            ->assertStatus(200)
            ->assertSee('Arsip Permanen Unit SD');

        $this->actingAs($guruB)->get(route('operator.drive.index', ['folder' => $sdFolder->id]))
            ->assertStatus(200)
            ->assertSee('SK Pembagian Tugas Guru SD')
            ->assertSee('Ibu Sari, S.Pd');

        $this->actingAs($guruB)->get(route('operator.drive.files.download', $sdFile))->assertStatus(200);

        $this->actingAs($guruB)->get(route('operator.predictions.history'))
            ->assertStatus(200)
            ->assertSee('Simulasi Awal Unit SD (Oleh Ibu Sari)');

        $this->actingAs($guruB)->get(route('operator.predictions.show', $prediction))
            ->assertStatus(200)
            ->assertSee('sk-sd.pdf')
            ->assertSee('supervisi-sd.pdf');

        // 5. Admin sends Revisi feedback on SD doc -> Notification goes to CURRENT active unit operator (Guru B)!
        $this->actingAs($admin)->patch(route('admin.monitoring.update-status', $sdMonitoredDoc), [
            'status' => DocumentStatus::Revisi->value,
            'admin_notes' => 'Mohon perbarui berkas supervisi terbaru oleh petugas SD baru.',
        ])->assertRedirect();

        $this->assertGreaterThanOrEqual(1, $guruB->fresh()->unreadNotifications()->count());

        // Another unit (SMA) still gets 403 on SD Drive & Predictions
        $smaOperator = $this->createOperator(Jenjang::Sma, 'sma.iso@putraharapan.sch.id');
        $this->actingAs($smaOperator)->get(route('operator.drive.files.download', $sdFile))->assertStatus(403);
        $this->actingAs($smaOperator)->get(route('operator.predictions.show', $prediction))->assertStatus(403);

        // Clean check: OperatorAssignment active count for SD unit is strictly 1 (Guru B)
        $this->assertEquals(1, OperatorAssignment::where('school_unit_id', $sdUnit->id)->where('is_active', true)->count());
    }

    public function test_notifications_sync_with_deleted_documents_and_predictions_without_404(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $sdOperator = $this->createOperator(Jenjang::Sd, 'sd.notif-sync');

        $setup = $this->createActiveDasmenRegulation($admin);
        [$q1, $q2, $q3, $q4] = $setup['questions'];

        $this->actingAs($sdOperator)->post(route('operator.predictions.start'), [
            'title' => 'Simulasi Notif Sync SD',
        ]);
        $prediction = AccreditationPrediction::where('user_id', $sdOperator->id)->firstOrFail();

        $this->actingAs($sdOperator)->post(route('operator.predictions.documents.save', $prediction), [
            'component_order' => 1,
            'files' => [UploadedFile::fake()->createWithContent('dok-k1.pdf', '%PDF-1.4 K1')],
        ]);
        $this->actingAs($sdOperator)->post(route('operator.predictions.questions.save', $prediction), [
            'component_order' => 1,
            'answers' => [$q1->id => 4, $q2->id => 4],
        ]);
        $this->actingAs($sdOperator)->post(route('operator.predictions.documents.save', $prediction), [
            'component_order' => 2,
            'files' => [UploadedFile::fake()->createWithContent('dok-k2.pdf', '%PDF-1.4 K2')],
        ]);
        $this->actingAs($sdOperator)->post(route('operator.predictions.questions.save', $prediction), [
            'component_order' => 2,
            'answers' => [$q3->id => 4, $q4->id => 4],
        ]);

        $docK1 = AccreditationDocument::where('prediction_id', $prediction->id)
            ->where('file_name', 'dok-k1.pdf')
            ->firstOrFail();

        // Admin reviews docK1 -> Operator receives notification pointing to docK1
        $this->actingAs($admin)->patch(route('admin.monitoring.update-status', $docK1), [
            'status' => DocumentStatus::Valid->value,
            'admin_notes' => 'Berkas disetujui.',
        ])->assertRedirect();

        $this->assertGreaterThanOrEqual(1, $sdOperator->fresh()->notifications()->count());
        $this->assertGreaterThanOrEqual(1, $admin->fresh()->notifications()->count());

        // 1. Simulate stale notification pointing to a deleted document (e.g. legacy deleted DB row) -> open MUST NOT 404
        $staleOpNotif = $sdOperator->notifications()->create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'type' => \App\Notifications\DocumentVerifiedNotification::class,
            'data' => [
                'title' => 'Dokumen Lama Dihapus',
                'message' => 'Stale doc notification',
                'document_id' => 999999,
                'prediction_id' => $prediction->id,
                'action_url' => route('operator.predictions.show', $prediction->id),
            ],
        ]);

        $this->actingAs($sdOperator)
            ->get(route('notifications.open', $staleOpNotif->id))
            ->assertRedirect(route('operator.predictions.history'));
        $this->assertDatabaseMissing('notifications', ['id' => $staleOpNotif->id]);

        // 2. Simulate stale Admin notification pointing to deleted prediction -> Admin dashboard auto-prunes it & open never 404s
        $staleAdminNotif = $admin->notifications()->create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'type' => \App\Notifications\PredictionSubmittedNotification::class,
            'data' => [
                'title' => 'Simulasi Hilang',
                'message' => 'Stale prediction notification',
                'prediction_id' => 888888,
                'action_url' => '/admin/monitoring/prediksi/888888',
            ],
        ]);

        $this->actingAs($admin)
            ->get(route('notifications.open', $staleAdminNotif->id))
            ->assertRedirect(route('admin.monitoring.index'));
        $this->assertDatabaseMissing('notifications', ['id' => $staleAdminNotif->id]);

        // 2b. Another stale notification on Admin dashboard is automatically pruned on dashboard render
        $staleAdminNotif2 = $admin->notifications()->create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'type' => \App\Notifications\PredictionSubmittedNotification::class,
            'data' => [
                'title' => 'Simulasi Hilang Lagi',
                'message' => 'Auto-prune check',
                'prediction_id' => 777777,
                'action_url' => '/admin/monitoring/prediksi/777777',
            ],
        ]);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertStatus(200);
        $this->assertDatabaseMissing('notifications', ['id' => $staleAdminNotif2->id]);

        // 3. Operator deletes docK1 -> Operator notifications referencing docK1 are pruned immediately
        $this->actingAs($sdOperator)
            ->delete(route('operator.predictions.document-destroy', ['prediction' => $prediction, 'document' => $docK1]))
            ->assertRedirect();
        $this->assertEquals(0, $sdOperator->fresh()->notifications()->count());

        // 4. Operator permanently deletes prediction -> Admin notifications for that prediction are pruned immediately
        $this->actingAs($sdOperator)
            ->delete(route('operator.predictions.destroy', $prediction))
            ->assertRedirect(route('operator.predictions.history'));

        $this->assertDatabaseMissing('accreditation_predictions', ['id' => $prediction->id]);
        $this->assertEquals(0, $admin->fresh()->notifications()->count());
    }

    public function test_operator_history_supports_archive_restore_and_two_step_permanent_delete(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $sdOperator = $this->createOperator(Jenjang::Sd, 'sd.archive-hist');
        $smpOperator = $this->createOperator(Jenjang::Smp, 'smp.archive-hist');

        $setup = $this->createActiveDasmenRegulation($admin);
        [$q1, $q2, $q3, $q4] = $setup['questions'];

        $this->actingAs($sdOperator)->post(route('operator.predictions.start'), [
            'title' => 'Simulasi Aktif Utama',
        ]);
        $predActive = AccreditationPrediction::where('title', 'Simulasi Aktif Utama')->firstOrFail();

        $this->actingAs($sdOperator)->post(route('operator.predictions.documents.save', $predActive), [
            'component_order' => 1,
            'files' => [UploadedFile::fake()->createWithContent('aktif-k1.pdf', '%PDF-1.4 A1')],
        ]);

        $this->actingAs($sdOperator)->post(route('operator.predictions.start'), [
            'title' => 'Simulasi Lama Arsip',
        ]);
        $predArchive = AccreditationPrediction::where('title', 'Simulasi Lama Arsip')->firstOrFail();

        $this->actingAs($sdOperator)->post(route('operator.predictions.documents.save', $predArchive), [
            'component_order' => 1,
            'files' => [UploadedFile::fake()->createWithContent('arsip-k1.pdf', '%PDF-1.4 R1')],
        ]);
        $archivedDoc = AccreditationDocument::where('prediction_id', $predArchive->id)->firstOrFail();
        $archivedDocPath = $archivedDoc->file_path;
        Storage::disk('local')->assertExists($archivedDocPath);

        // History page exposes 2-choice archive/delete UI & permanent delete warning copy
        $this->actingAs($sdOperator)->get(route('operator.predictions.history'))
            ->assertStatus(200)
            ->assertSee('Simulasi Aktif Utama')
            ->assertSee('Simulasi Lama Arsip')
            ->assertSee('Arsipkan Simulasi')
            ->assertSee('Hapus Permanen')
            ->assertSee('Simulasi yang sudah dihapus permanen tidak akan bisa dipulihkan lagi.');

        // Cross-unit isolation: SMP operator cannot archive/restore/destroy SD prediction
        $this->actingAs($smpOperator)->patch(route('operator.predictions.archive', $predArchive))->assertStatus(403);
        $this->actingAs($smpOperator)->patch(route('operator.predictions.restore', $predArchive))->assertStatus(403);
        $this->actingAs($smpOperator)->delete(route('operator.predictions.destroy', $predArchive))->assertStatus(403);

        // 1. Archive -> removed from active history, still recoverable in Archive tab
        $this->actingAs($sdOperator)->patch(route('operator.predictions.archive', $predArchive))
            ->assertRedirect(route('operator.predictions.history'))
            ->assertSessionHas('success');

        $this->assertNotNull($predArchive->fresh()->archived_at);

        // Consume flash toast and inspect active view collection & HTML list
        $activeResponse = $this->actingAs($sdOperator)->get(route('operator.predictions.history'));
        $activeResponse->assertStatus(200);
        $this->assertEquals(1, $activeResponse->viewData('activeCount'));
        $this->assertEquals(1, $activeResponse->viewData('archivedCount'));
        $this->assertNotContains($predArchive->id, $activeResponse->viewData('predictions')->pluck('id')->all());

        // Subsequent clean page load confirms archived title does not appear anywhere in active history list
        $this->actingAs($sdOperator)->get(route('operator.predictions.history'))
            ->assertStatus(200)
            ->assertSee('Simulasi Aktif Utama')
            ->assertDontSee('Simulasi Lama Arsip');

        $archiveResponse = $this->actingAs($sdOperator)->get(route('operator.predictions.history', ['view' => 'arsip']));
        $archiveResponse->assertStatus(200)
            ->assertSee('Simulasi Lama Arsip')
            ->assertSee('Pulihkan')
            ->assertDontSee('Simulasi Aktif Utama');
        $this->assertContains($predArchive->id, $archiveResponse->viewData('predictions')->pluck('id')->all());

        // 2. Restore -> returns to active history cleanly
        $this->actingAs($sdOperator)->patch(route('operator.predictions.restore', $predArchive))
            ->assertRedirect(route('operator.predictions.history'));

        $this->assertNull($predArchive->fresh()->archived_at);

        $this->actingAs($sdOperator)->get(route('operator.predictions.history'))
            ->assertStatus(200)
            ->assertSee('Simulasi Aktif Utama')
            ->assertSee('Simulasi Lama Arsip');

        // 3. Re-archive & permanently delete from Archive view -> removes DB rows & local files completely
        $this->actingAs($sdOperator)->patch(route('operator.predictions.archive', $predArchive));
        $this->actingAs($sdOperator)->delete(route('operator.predictions.destroy', $predArchive), [
            'from_view' => 'arsip',
        ])->assertRedirect(route('operator.predictions.history', ['view' => 'arsip']));

        $this->assertDatabaseMissing('accreditation_predictions', ['id' => $predArchive->id]);
        $this->assertDatabaseMissing('accreditation_documents', ['id' => $archivedDoc->id]);
        Storage::disk('local')->assertMissing($archivedDocPath);
    }

    public function test_save_only_redirects_to_history_and_pdf_reports_render_for_admin_and_operator(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $sdOperator = $this->createOperator(Jenjang::Sd, 'sd.report');
        $smaOperator = $this->createOperator(Jenjang::Sma, 'sma.report');

        $bundle = $this->createActiveDasmenRegulation($admin);
        $reg = $bundle['regulation'];
        [$q1, $q2, $q3, $q4] = $bundle['questions'];

        $this->actingAs($sdOperator)->post(route('operator.predictions.start'), [
            'title' => 'Simulasi Laporan PDF SD',
        ])->assertRedirect();

        $prediction = AccreditationPrediction::where('title', 'Simulasi Laporan PDF SD')->firstOrFail();

        // 1. "Simpan Saja" (after_action=stay) redirects cleanly to Riwayat & Hasil
        $this->actingAs($sdOperator)->post(route('operator.predictions.documents.save', $prediction), [
            'component_order' => 1,
            'after_action' => 'stay',
            'files' => [UploadedFile::fake()->createWithContent('bukti-laporan-sd.pdf', '%PDF-1.4 SD Report')],
        ])->assertRedirect(route('operator.predictions.history'))
            ->assertSessionHas('success');

        // 2. Complete questions & component 2 so SAW breakdown, recommendations, and admin submission exist
        $this->actingAs($sdOperator)->post(route('operator.predictions.questions.save', $prediction), [
            'component_order' => 1,
            'answers' => [$q1->id => 2, $q2->id => 3],
        ])->assertRedirect(route('operator.predictions.documents', ['prediction' => $prediction, 'component' => 2]));

        $this->actingAs($sdOperator)->post(route('operator.predictions.documents.save', $prediction), [
            'component_order' => 2,
            'after_action' => 'next',
            'files' => [UploadedFile::fake()->createWithContent('bukti-laporan-k2.pdf', '%PDF-1.4 K2')],
        ])->assertRedirect(route('operator.predictions.questions', ['prediction' => $prediction, 'component' => 2]));

        $this->actingAs($sdOperator)->post(route('operator.predictions.questions.save', $prediction), [
            'component_order' => 2,
            'answers' => [$q3->id => 2, $q4->id => 4],
        ])->assertRedirect(route('operator.predictions.show', $prediction));

        $prediction->refresh();
        $doc = $prediction->documents()->firstOrFail();

        // Admin marks document as Revisi with feedback notes
        $this->actingAs($admin)->patch(route('admin.monitoring.update-status', $doc), [
            'status' => DocumentStatus::Revisi->value,
            'admin_notes' => 'Mohon lengkapi tanda tangan kepala sekolah pada halaman akhir.',
        ])->assertRedirect();

        // 3. Operator show & printable PDF report page contain required metadata, scores, document status, and advice
        $this->actingAs($sdOperator)->get(route('operator.predictions.show', $prediction))
            ->assertStatus(200)
            ->assertSee(route('operator.predictions.report', $prediction), false);

        $this->actingAs($sdOperator)->get(route('operator.predictions.report', $prediction))
            ->assertStatus(200)
            ->assertSee('#'.$prediction->id)
            ->assertSee('SD Putra Harapan')
            ->assertSee($reg->title)
            ->assertSee('Rincian Nilai &amp; Status Dokumen', false)
            ->assertSee('Saran Perbaikan dari Sistem')
            ->assertSee('bukti-laporan-sd.pdf')
            ->assertSee(DocumentStatus::Revisi->label())
            ->assertSee('Mohon lengkapi tanda tangan kepala sekolah pada halaman akhir.');

        // Cross-unit operator isolation stays 403
        $this->actingAs($smaOperator)->get(route('operator.predictions.report', $prediction))
            ->assertStatus(403);

        // 4. Admin monitoring show & printable PDF report contain self-assessment answers, scores, status, and admin notes
        $this->actingAs($admin)->get(route('admin.monitoring.prediction.show', $prediction))
            ->assertStatus(200)
            ->assertSee(route('admin.monitoring.prediction.report', $prediction), false);

        $this->actingAs($admin)->get(route('admin.monitoring.prediction.report', $prediction))
            ->assertStatus(200)
            ->assertSee('#'.$prediction->id)
            ->assertSee('SD Putra Harapan')
            ->assertSee($reg->title)
            ->assertSee('Jawaban Evaluasi Diri (Self-Assessment)')
            ->assertSee($q1->question_text)
            ->assertSee('2/4')
            ->assertSee(DocumentStatus::Revisi->label())
            ->assertSee('Mohon lengkapi tanda tangan kepala sekolah pada halaman akhir.');
    }

    public function test_smp_operator_renders_luminous_light_blue_theme_logo_and_full_features(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $smpOperator = $this->createOperator(Jenjang::Smp, 'smp.full');
        $sdOperator = $this->createOperator(Jenjang::Sd, 'sd.iso-check');

        $bundle = $this->createActiveDasmenRegulation($admin);
        $reg = $bundle['regulation'];
        [$q1, $q2, $q3, $q4] = $bundle['questions'];

        // 1. SMP Dashboard renders SMP official logo & luminous light-blue theme (distinct from Admin & SD)
        $this->actingAs($smpOperator)->get(route('operator.dashboard'))
            ->assertStatus(200)
            ->assertSee('logo-smp-putra-harapan.jpg')
            ->assertSee('SMP Putra Harapan')
            ->assertSee('#0EA5E9')
            ->assertSee('#38BDF8')
            ->assertSee('#E0F6FF')
            ->assertDontSee('logo-sd-putra-harapan.jpg')
            ->assertDontSee('#FF2626')
            ->assertDontSee('#051847');

        // 2. SMP Drive Sekolah isolated from SD & supports folder/file workflow
        $this->actingAs($smpOperator)->get(route('operator.drive.index'))
            ->assertStatus(200)
            ->assertSee('logo-smp-putra-harapan.jpg')
            ->assertSee('#0EA5E9');

        $this->actingAs($smpOperator)->post(route('operator.drive.folders.store'), [
            'name' => 'Arsip SMP Boarding School',
            'description' => 'Dokumen akreditasi SMP',
        ])->assertRedirect(route('operator.drive.index'));

        $smpFolder = ArchiveFolder::where('user_id', $smpOperator->id)->firstOrFail();

        $this->actingAs($smpOperator)->post(route('operator.drive.files.store'), [
            'archive_folder_id' => $smpFolder->id,
            'title' => 'Program Kerja SMP',
            'file' => UploadedFile::fake()->createWithContent('proker-smp.pdf', '%PDF-1.4 SMP'),
        ])->assertRedirect(route('operator.drive.index', ['folder' => $smpFolder->id]));

        $smpFile = ArchiveFile::where('user_id', $smpOperator->id)->firstOrFail();
        $this->actingAs($sdOperator)->get(route('operator.drive.files.download', $smpFile))->assertStatus(403);

        // 3. SMP Prediction Wizard (Index, Documents, Questions with SMP theme, Result Show, & PDF Report)
        $this->actingAs($smpOperator)->get(route('operator.predictions.index'))
            ->assertStatus(200)
            ->assertSee('#0EA5E9')
            ->assertDontSee('#FF2626');

        $this->actingAs($smpOperator)->post(route('operator.predictions.start'), [
            'title' => 'Simulasi Akreditasi SMP 2026',
            'academic_year' => '2025/2026',
        ])->assertRedirect();

        $prediction = AccreditationPrediction::where('title', 'Simulasi Akreditasi SMP 2026')->firstOrFail();

        $this->actingAs($smpOperator)->get(route('operator.predictions.documents', ['prediction' => $prediction, 'component' => 1]))
            ->assertStatus(200)
            ->assertSee('#38BDF8')
            ->assertDontSee('#FF2626');

        $this->actingAs($smpOperator)->post(route('operator.predictions.documents.save', $prediction), [
            'component_order' => 1,
            'after_action' => 'next',
            'archive_ids' => [$smpFile->id],
        ])->assertRedirect(route('operator.predictions.questions', ['prediction' => $prediction, 'component' => 1]));

        $this->actingAs($smpOperator)->get(route('operator.predictions.questions', ['prediction' => $prediction, 'component' => 1]))
            ->assertStatus(200)
            ->assertSee('#38BDF8')
            ->assertDontSee('#FF2626');

        $this->actingAs($smpOperator)->post(route('operator.predictions.questions.save', $prediction), [
            'component_order' => 1,
            'answers' => [$q1->id => 4, $q2->id => 3],
        ])->assertRedirect(route('operator.predictions.documents', ['prediction' => $prediction, 'component' => 2]));

        $this->actingAs($smpOperator)->post(route('operator.predictions.documents.save', $prediction), [
            'component_order' => 2,
            'after_action' => 'next',
            'files' => [UploadedFile::fake()->createWithContent('supervisi-smp.pdf', '%PDF-1.4 SMP K2')],
        ])->assertRedirect(route('operator.predictions.questions', ['prediction' => $prediction, 'component' => 2]));

        $this->actingAs($smpOperator)->post(route('operator.predictions.questions.save', $prediction), [
            'component_order' => 2,
            'answers' => [$q3->id => 4, $q4->id => 4],
        ])->assertRedirect(route('operator.predictions.show', $prediction));

        $this->actingAs($smpOperator)->get(route('operator.predictions.show', $prediction))
            ->assertStatus(200)
            ->assertSee('logo-smp-putra-harapan.jpg')
            ->assertSee('#38BDF8')
            ->assertSee('94')
            ->assertDontSee('93.8%');

        $this->actingAs($smpOperator)->get(route('operator.predictions.history'))
            ->assertStatus(200)
            ->assertSee('Simulasi Akreditasi SMP 2026')
            ->assertSee('#0EA5E9');

        $this->actingAs($smpOperator)->get(route('operator.predictions.report', $prediction))
            ->assertStatus(200)
            ->assertSee('logo-smp-putra-harapan.jpg')
            ->assertSee('SMP Putra Harapan')
            ->assertSee($reg->title);

        $this->actingAs($sdOperator)->get(route('operator.predictions.show', $prediction))->assertStatus(403);
    }

    public function test_sma_operator_renders_arctic_harbor_dark_blue_theme_logo_and_full_features(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $smaOperator = $this->createOperator(Jenjang::Sma, 'sma.full');
        $smpOperator = $this->createOperator(Jenjang::Smp, 'smp.iso-check');

        $bundle = $this->createActiveDasmenRegulation($admin);
        $reg = $bundle['regulation'];
        [$q1, $q2, $q3, $q4] = $bundle['questions'];

        // 1. SMA Dashboard renders SMA official logo & Arctic Harbor dark-blue theme (distinct from Admin #2563EB, SMP #0EA5E9, & SD #FF2626)
        $this->actingAs($smaOperator)->get(route('operator.dashboard'))
            ->assertStatus(200)
            ->assertViewIs('operator.sma.dashboard')
            ->assertSee('logo-sma-putra-harapan.jpg')
            ->assertSee('SMA Putra Harapan')
            ->assertSee('#16314A')
            ->assertSee('#2E4F6B')
            ->assertSee('#08131F')
            ->assertSee('#E8EFF3')
            ->assertDontSee('logo-sd-putra-harapan.jpg')
            ->assertDontSee('logo-smp-putra-harapan.jpg')
            ->assertDontSee('#FF2626')
            ->assertDontSee('#38BDF8')
            ->assertDontSee('#0EA5E9')
            ->assertDontSee('#2563EB')
            ->assertDontSee('#051847');

        // 2. SMA Drive Sekolah isolated from SMP & supports folder/file workflow
        $this->actingAs($smaOperator)->get(route('operator.drive.index'))
            ->assertStatus(200)
            ->assertViewIs('operator.sma.drive.index')
            ->assertSee('logo-sma-putra-harapan.jpg')
            ->assertSee('#16314A');

        $this->actingAs($smaOperator)->post(route('operator.drive.folders.store'), [
            'name' => 'Arsip SMA Boarding School',
            'description' => 'Dokumen akreditasi SMA',
        ])->assertRedirect(route('operator.drive.index'));

        $smaFolder = ArchiveFolder::where('user_id', $smaOperator->id)->firstOrFail();

        $this->actingAs($smaOperator)->post(route('operator.drive.files.store'), [
            'archive_folder_id' => $smaFolder->id,
            'title' => 'Program Kerja SMA',
            'file' => UploadedFile::fake()->createWithContent('proker-sma.pdf', '%PDF-1.4 SMA'),
        ])->assertRedirect(route('operator.drive.index', ['folder' => $smaFolder->id]));

        $smaFile = ArchiveFile::where('user_id', $smaOperator->id)->firstOrFail();
        $this->actingAs($smpOperator)->get(route('operator.drive.files.download', $smaFile))->assertStatus(403);

        // 3. SMA Prediction Wizard (Index, Documents, Questions with Arctic Harbor theme, Result Show, & PDF Report)
        $this->actingAs($smaOperator)->get(route('operator.predictions.index'))
            ->assertStatus(200)
            ->assertViewIs('operator.sma.predictions.index')
            ->assertSee('#16314A')
            ->assertDontSee('#FF2626')
            ->assertDontSee('#38BDF8');

        $this->actingAs($smaOperator)->post(route('operator.predictions.start'), [
            'title' => 'Simulasi Akreditasi SMA 2026',
            'academic_year' => '2025/2026',
        ])->assertRedirect();

        $prediction = AccreditationPrediction::where('title', 'Simulasi Akreditasi SMA 2026')->firstOrFail();

        $this->actingAs($smaOperator)->get(route('operator.predictions.documents', ['prediction' => $prediction, 'component' => 1]))
            ->assertStatus(200)
            ->assertViewIs('operator.sma.predictions.documents')
            ->assertSee('#16314A')
            ->assertDontSee('#FF2626')
            ->assertDontSee('#38BDF8');

        $this->actingAs($smaOperator)->post(route('operator.predictions.documents.save', $prediction), [
            'component_order' => 1,
            'after_action' => 'next',
            'archive_ids' => [$smaFile->id],
        ])->assertRedirect(route('operator.predictions.questions', ['prediction' => $prediction, 'component' => 1]));

        $this->actingAs($smaOperator)->get(route('operator.predictions.questions', ['prediction' => $prediction, 'component' => 1]))
            ->assertStatus(200)
            ->assertViewIs('operator.sma.predictions.questions')
            ->assertSee('#16314A')
            ->assertDontSee('#FF2626')
            ->assertDontSee('#38BDF8');

        $this->actingAs($smaOperator)->post(route('operator.predictions.questions.save', $prediction), [
            'component_order' => 1,
            'answers' => [$q1->id => 4, $q2->id => 3],
        ])->assertRedirect(route('operator.predictions.documents', ['prediction' => $prediction, 'component' => 2]));

        $this->actingAs($smaOperator)->post(route('operator.predictions.documents.save', $prediction), [
            'component_order' => 2,
            'after_action' => 'next',
            'files' => [UploadedFile::fake()->createWithContent('supervisi-sma.pdf', '%PDF-1.4 SMA K2')],
        ])->assertRedirect(route('operator.predictions.questions', ['prediction' => $prediction, 'component' => 2]));

        $this->actingAs($smaOperator)->post(route('operator.predictions.questions.save', $prediction), [
            'component_order' => 2,
            'answers' => [$q3->id => 4, $q4->id => 4],
        ])->assertRedirect(route('operator.predictions.show', $prediction));

        $this->actingAs($smaOperator)->get(route('operator.predictions.show', $prediction))
            ->assertStatus(200)
            ->assertViewIs('operator.sma.predictions.show')
            ->assertSee('logo-sma-putra-harapan.jpg')
            ->assertSee('#08131F')
            ->assertSee('94')
            ->assertDontSee('93.8%');

        $this->actingAs($smaOperator)->get(route('operator.predictions.history'))
            ->assertStatus(200)
            ->assertViewIs('operator.sma.predictions.history')
            ->assertSee('Simulasi Akreditasi SMA 2026')
            ->assertSee('#16314A');

        $this->actingAs($smaOperator)->get(route('operator.predictions.report', $prediction))
            ->assertStatus(200)
            ->assertViewIs('operator.sma.predictions.report')
            ->assertSee('logo-sma-putra-harapan.jpg')
            ->assertSee('SMA Putra Harapan')
            ->assertSee($reg->title);

        $this->actingAs($smpOperator)->get(route('operator.predictions.show', $prediction))->assertStatus(403);
    }

    private function createActivePaudRegulation(User $admin): array
    {
        $regulation = AssessmentRegulation::create([
            'title' => 'IA 2024 PAUD Versi Uji',
            'regulation_number' => 'Kepmendikbudristek No. 246/O/2024 PAUD',
            'year' => 2025,
            'jenjang' => RegulationScope::Paud->value,
            'input_mode' => 'upload',
            'scoring_rules' => ['grade_a_min' => 91, 'grade_b_min' => 81, 'grade_c_min' => 71],
            'status' => RegulationStatus::Active,
            'is_active' => true,
            'uploaded_by' => $admin->id,
            'approved_at' => now(),
            'approved_by' => $admin->id,
        ]);

        $comp1 = $regulation->components()->create(['code' => 'P-1', 'name' => 'Layanan Stimulasi & Pengasuhan', 'sort_order' => 1]);
        $c1 = $comp1->criteria()->create(['code' => 'C1', 'title' => 'Deteksi tumbuh kembang anak', 'weight' => 0.5000, 'required_document_note' => 'Catatan DDTK & Observasi', 'sort_order' => 1]);
        $q1 = $c1->questions()->create(['question_text' => 'Apakah pemantauan tumbuh kembang dilakukan rutin?', 'scale_1_label' => 'Kurang', 'scale_2_label' => 'Cukup Baik', 'scale_3_label' => 'Baik', 'scale_4_label' => 'Sangat Baik', 'sort_order' => 1]);

        $comp2 = $regulation->components()->create(['code' => 'P-2', 'name' => 'Lingkungan Belajar Aman', 'sort_order' => 2]);
        $c2 = $comp2->criteria()->create(['code' => 'C2', 'title' => 'Ketersediaan APE sesuai usia', 'weight' => 0.5000, 'required_document_note' => 'Inventaris APE & RPPH', 'sort_order' => 1]);
        $q2 = $c2->questions()->create(['question_text' => 'Apakah APE tersedia aman dan terawat?', 'scale_1_label' => 'Kurang', 'scale_2_label' => 'Cukup Baik', 'scale_3_label' => 'Baik', 'scale_4_label' => 'Sangat Baik', 'sort_order' => 1]);

        return [
            'regulation' => $regulation,
            'criteria' => [$c1, $c2],
            'questions' => [$q1, $q2],
        ];
    }

    public function test_tpa_paud_tk_operators_share_magenta_logo_and_palette_with_isolated_data_and_single_paud_regulation(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $tpaOperator = $this->createOperator(Jenjang::Tpa, 'tpa.full');
        $paudOperator = $this->createOperator(Jenjang::Paud, 'paud.full');
        $tkOperator = $this->createOperator(Jenjang::Tk, 'tk.full');

        $bundle = $this->createActivePaudRegulation($admin);
        $reg = $bundle['regulation'];
        [$q1, $q2] = $bundle['questions'];

        $unitCases = [
            ['operator' => $tpaOperator, 'jenjang' => Jenjang::Tpa, 'label' => 'TPA', 'unit_name' => 'TPA Putra Harapan', 'other' => $paudOperator],
            ['operator' => $paudOperator, 'jenjang' => Jenjang::Paud, 'label' => 'KB', 'unit_name' => 'KB Putra Harapan', 'other' => $tkOperator],
            ['operator' => $tkOperator, 'jenjang' => Jenjang::Tk, 'label' => 'TK', 'unit_name' => 'TK Putra Harapan', 'other' => $tpaOperator],
        ];

        foreach ($unitCases as $case) {
            /** @var User $op */
            $op = $case['operator'];
            /** @var User $otherOp */
            $otherOp = $case['other'];
            $prefix = 'operator.'.$case['jenjang']->value.'.';

            // 1. Dashboard renders shared official PAUD Terpadu logo & Magenta palette while keeping distinct unit identity
            $this->actingAs($op)->get(route('operator.dashboard'))
                ->assertStatus(200)
                ->assertViewIs($prefix.'dashboard')
                ->assertSee('logo-paud-putra-harapan.png')
                ->assertSee('Portal Akreditasi '.$case['label'])
                ->assertSee($case['unit_name'])
                ->assertSee('#D81078')
                ->assertSee('#8E094E')
                ->assertSee('#FDF2F8')
                ->assertDontSee('logo-sd-putra-harapan.jpg')
                ->assertDontSee('logo-smp-putra-harapan.jpg')
                ->assertDontSee('logo-sma-putra-harapan.jpg')
                ->assertDontSee('#FF2626')
                ->assertDontSee('#0EA5E9')
                ->assertDontSee('#16314A');

            // 2. Drive Sekolah is isolated per unit even under the same PAUD scope
            $this->actingAs($op)->get(route('operator.drive.index'))
                ->assertStatus(200)
                ->assertViewIs($prefix.'drive.index')
                ->assertSee('#D81078');

            $this->actingAs($op)->post(route('operator.drive.folders.store'), [
                'name' => 'Arsip '.$case['label'],
                'description' => 'Dokumen akreditasi '.$case['label'],
            ])->assertRedirect(route('operator.drive.index'));

            $folder = ArchiveFolder::where('user_id', $op->id)->firstOrFail();

            $this->actingAs($op)->post(route('operator.drive.files.store'), [
                'archive_folder_id' => $folder->id,
                'title' => 'Bukti '.$case['label'],
                'file' => UploadedFile::fake()->createWithContent('bukti-'.$case['jenjang']->value.'.pdf', '%PDF-1.4 '.$case['label']),
            ])->assertRedirect(route('operator.drive.index', ['folder' => $folder->id]));

            $file = ArchiveFile::where('user_id', $op->id)->firstOrFail();
            $this->actingAs($otherOp)->get(route('operator.drive.files.download', $file))->assertStatus(403);

            // 3. All 3 units share the single active PAUD regulation while keeping separate simulation & report history
            $this->actingAs($op)->get(route('operator.predictions.index'))
                ->assertStatus(200)
                ->assertViewIs($prefix.'predictions.index')
                ->assertSee($reg->title)
                ->assertSee('#D81078');

            $simTitle = 'Simulasi '.$case['label'].' 2026';
            $this->actingAs($op)->post(route('operator.predictions.start'), [
                'title' => $simTitle,
                'academic_year' => '2025/2026',
            ])->assertRedirect();

            $prediction = AccreditationPrediction::where('title', $simTitle)->firstOrFail();

            $this->actingAs($op)->post(route('operator.predictions.documents.save', $prediction), [
                'component_order' => 1,
                'after_action' => 'next',
                'archive_ids' => [$file->id],
            ])->assertRedirect(route('operator.predictions.questions', ['prediction' => $prediction, 'component' => 1]));

            $this->actingAs($op)->post(route('operator.predictions.questions.save', $prediction), [
                'component_order' => 1,
                'answers' => [$q1->id => 4],
            ])->assertRedirect(route('operator.predictions.documents', ['prediction' => $prediction, 'component' => 2]));

            $this->actingAs($op)->post(route('operator.predictions.documents.save', $prediction), [
                'component_order' => 2,
                'after_action' => 'next',
                'files' => [UploadedFile::fake()->createWithContent('ape-'.$case['jenjang']->value.'.pdf', '%PDF-1.4 APE')],
            ])->assertRedirect(route('operator.predictions.questions', ['prediction' => $prediction, 'component' => 2]));

            $this->actingAs($op)->post(route('operator.predictions.questions.save', $prediction), [
                'component_order' => 2,
                'answers' => [$q2->id => 4],
            ])->assertRedirect(route('operator.predictions.show', $prediction));

            $this->actingAs($op)->get(route('operator.predictions.show', $prediction))
                ->assertStatus(200)
                ->assertViewIs($prefix.'predictions.show')
                ->assertSee('logo-paud-putra-harapan.png')
                ->assertSee('100')
                ->assertDontSee('100.0%');

            $this->actingAs($op)->get(route('operator.predictions.report', $prediction))
                ->assertStatus(200)
                ->assertViewIs($prefix.'predictions.report')
                ->assertSee('logo-paud-putra-harapan.png')
                ->assertSee($case['unit_name'])
                ->assertSee($reg->title);

            $this->actingAs($otherOp)->get(route('operator.predictions.show', $prediction))->assertStatus(403);
        }
    }

    public function test_operator_views_resolve_per_jenjang_for_all_six_units(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $sdOperator = $this->createOperator(Jenjang::Sd, 'sd.viewsplit');
        $smpOperator = $this->createOperator(Jenjang::Smp, 'smp.viewsplit');
        $smaOperator = $this->createOperator(Jenjang::Sma, 'sma.viewsplit');
        $tpaOperator = $this->createOperator(Jenjang::Tpa, 'tpa.viewsplit');
        $paudOperator = $this->createOperator(Jenjang::Paud, 'paud.viewsplit');
        $tkOperator = $this->createOperator(Jenjang::Tk, 'tk.viewsplit');

        $dasmenBundle = $this->createActiveDasmenRegulation($admin);
        [$dq1, $dq2, $dq3, $dq4] = $dasmenBundle['questions'];
        $paudBundle = $this->createActivePaudRegulation($admin);
        [$pq1, $pq2] = $paudBundle['questions'];

        foreach ([
            ['operator' => $sdOperator, 'prefix' => 'operator.sd.', 'title' => 'View Test SD', 'is_paud' => false],
            ['operator' => $smpOperator, 'prefix' => 'operator.smp.', 'title' => 'View Test SMP', 'is_paud' => false],
            ['operator' => $smaOperator, 'prefix' => 'operator.sma.', 'title' => 'View Test SMA', 'is_paud' => false],
            ['operator' => $tpaOperator, 'prefix' => 'operator.tpa.', 'title' => 'View Test TPA', 'is_paud' => true],
            ['operator' => $paudOperator, 'prefix' => 'operator.paud.', 'title' => 'View Test PAUD', 'is_paud' => true],
            ['operator' => $tkOperator, 'prefix' => 'operator.tk.', 'title' => 'View Test TK', 'is_paud' => true],
        ] as $case) {
            /** @var User $op */
            $op = $case['operator'];
            $prefix = $case['prefix'];

            $this->actingAs($op)->get(route('operator.dashboard'))->assertStatus(200)->assertViewIs($prefix.'dashboard');
            $this->actingAs($op)->get(route('operator.standby'))->assertStatus(200)->assertViewIs($prefix.'standby');
            $this->actingAs($op)->get(route('operator.drive.index'))->assertStatus(200)->assertViewIs($prefix.'drive.index');
            $this->actingAs($op)->get(route('operator.predictions.index'))->assertStatus(200)->assertViewIs($prefix.'predictions.index');
            $this->actingAs($op)->get(route('operator.predictions.history'))->assertStatus(200)->assertViewIs($prefix.'predictions.history');

            $this->actingAs($op)->post(route('operator.predictions.start'), [
                'title' => $case['title'],
                'academic_year' => '2025/2026',
            ])->assertRedirect();

            $prediction = AccreditationPrediction::where('title', $case['title'])->firstOrFail();

            $this->actingAs($op)
                ->get(route('operator.predictions.documents', ['prediction' => $prediction, 'component' => 1]))
                ->assertStatus(200)
                ->assertViewIs($prefix.'predictions.documents');

            $this->actingAs($op)->post(route('operator.predictions.documents.save', $prediction), [
                'component_order' => 1,
                'after_action' => 'next',
                'files' => [UploadedFile::fake()->createWithContent('bukti-k1.pdf', '%PDF-1.4 Test')],
            ])->assertRedirect(route('operator.predictions.questions', ['prediction' => $prediction, 'component' => 1]));

            $this->actingAs($op)
                ->get(route('operator.predictions.questions', ['prediction' => $prediction, 'component' => 1]))
                ->assertStatus(200)
                ->assertViewIs($prefix.'predictions.questions');

            $this->actingAs($op)->post(route('operator.predictions.questions.save', $prediction), [
                'component_order' => 1,
                'answers' => $case['is_paud'] ? [$pq1->id => 4] : [$dq1->id => 4, $dq2->id => 4],
            ])->assertRedirect(route('operator.predictions.documents', ['prediction' => $prediction, 'component' => 2]));

            $this->actingAs($op)->post(route('operator.predictions.documents.save', $prediction), [
                'component_order' => 2,
                'after_action' => 'next',
                'files' => [UploadedFile::fake()->createWithContent('bukti-k2.pdf', '%PDF-1.4 Test K2')],
            ])->assertRedirect(route('operator.predictions.questions', ['prediction' => $prediction, 'component' => 2]));

            $this->actingAs($op)->post(route('operator.predictions.questions.save', $prediction), [
                'component_order' => 2,
                'answers' => $case['is_paud'] ? [$pq2->id => 4] : [$dq3->id => 4, $dq4->id => 4],
            ])->assertRedirect(route('operator.predictions.show', $prediction));

            $this->actingAs($op)->get(route('operator.predictions.show', $prediction))
                ->assertStatus(200)
                ->assertViewIs($prefix.'predictions.show');

            $this->actingAs($op)->get(route('operator.predictions.report', $prediction))
                ->assertStatus(200)
                ->assertViewIs($prefix.'predictions.report');
        }

        $this->assertSame('Drive Sekolah', Jenjang::Sd->driveLabel());
        $this->assertSame('Drive Sekolah', Jenjang::Smp->driveLabel());
        $this->assertSame('Drive Sekolah', Jenjang::Sma->driveLabel());
        $this->assertSame('Drive Sekolah', Jenjang::Tpa->driveLabel());
        $this->assertSame('Drive Sekolah', Jenjang::Paud->driveLabel());
        $this->assertSame('Drive Sekolah', Jenjang::Tk->driveLabel());
        $this->assertSame('Simulasi Nilai', Jenjang::Sma->simulationLabel());
        $this->assertSame('Riwayat & Hasil', Jenjang::Sma->historyLabel());
    }

    public function test_tk_drive_folder_rename_and_https_reverse_proxy_form_urls_stay_secure(): void
    {
        $tkOperator = $this->createOperator(Jenjang::Tk, 'tk.https-drive');

        $this->actingAs($tkOperator)->post(route('operator.drive.folders.store'), [
            'name' => 'Folder Awal TK',
            'description' => 'Keterangan lama',
        ])->assertRedirect(route('operator.drive.index'));

        $folder = ArchiveFolder::where('user_id', $tkOperator->id)->firstOrFail();

        // Simulate reverse-proxy HTTPS request (like Cloudflare/Nginx -> Docker container)
        $response = $this->actingAs($tkOperator)
            ->withHeaders([
                'X-Forwarded-Host' => 'siakre.putraharapan.my.id',
                'X-Forwarded-Proto' => 'https',
                'X-Forwarded-Port' => '443',
            ])
            ->get('http://siakre.putraharapan.my.id/operator/drive');

        $response->assertStatus(200)
            ->assertViewIs('operator.tk.drive.index')
            ->assertSee('https://siakre.putraharapan.my.id/operator/drive/folders', false)
            ->assertDontSee('http://siakre.putraharapan.my.id/operator/drive/folders', false)
            ->assertSee('renameFolderAction', false);

        // Renaming the folder via PUT updates name & description cleanly
        $this->actingAs($tkOperator)->put(route('operator.drive.folders.update', $folder), [
            'name' => 'Berkas Pembelajaran TK 2026',
            'description' => 'Keterangan terbaru',
        ])->assertRedirect();

        $this->assertSame('Berkas Pembelajaran TK 2026', $folder->fresh()->name);
        $this->assertSame('Keterangan terbaru', $folder->fresh()->description);
    }

    public function test_operator_simulation_skips_document_upload_and_questions_for_component_without_criteria(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $operator = $this->createOperator(Jenjang::Sd, 'sd.four-components');

        $regulation = AssessmentRegulation::create([
            'title' => 'Pedoman BAN-PDM 4 Komponen',
            'regulation_number' => 'BANPDM-SD-4K/2026',
            'year' => 2026,
            'jenjang' => RegulationScope::Dasmen,
            'status' => RegulationStatus::Active,
            'is_active' => true,
            'grade_a_min' => 91,
            'grade_b_min' => 81,
            'grade_c_min' => 71,
            'uploaded_by' => $admin->id,
        ]);

        $questions = [];
        for ($i = 1; $i <= 3; $i++) {
            $comp = \App\Models\RegulationComponent::create([
                'assessment_regulation_id' => $regulation->id,
                'code' => 'K-'.$i,
                'name' => 'Komponen '.$i,
                'weight' => $i === 3 ? 40 : 30,
                'sort_order' => $i,
            ]);
            $crit = \App\Models\RegulationCriterion::create([
                'regulation_component_id' => $comp->id,
                'code' => 'C'.$i,
                'title' => 'Kriteria '.$i,
                'weight' => $i === 3 ? 40 : 30,
                'sort_order' => 1,
            ]);
            $questions[$i] = \App\Models\RegulationQuestion::create([
                'regulation_criterion_id' => $crit->id,
                'question_text' => 'Pertanyaan komponen '.$i.'?',
                'sort_order' => 1,
            ]);
        }

        // Komponen 4 berdiri sendiri tanpa kriteria dan menampilkan keterangan yang diisi Admin
        \App\Models\RegulationComponent::create([
            'assessment_regulation_id' => $regulation->id,
            'code' => 'K-4',
            'name' => 'Komponen Hasil Belajar Peserta Didik',
            'weight' => 0,
            'assessment_note' => 'Diperhitungkan dari hasil analisis asesmen nasional',
            'sort_order' => 4,
        ]);

        // Index still displays Component 4 as a standalone component with its assessment_note
        $this->actingAs($operator)
            ->get(route('operator.predictions.index'))
            ->assertStatus(200)
            ->assertSee('Komponen Hasil Belajar Peserta Didik')
            ->assertSee('Tanpa Kriteria')
            ->assertSee('Diperhitungkan dari hasil analisis asesmen nasional');

        $this->actingAs($operator)->post(route('operator.predictions.start'), [
            'title' => 'Simulasi 4 Komponen SD',
            'academic_year' => '2025/2026',
        ])->assertRedirect();

        $prediction = AccreditationPrediction::where('title', 'Simulasi 4 Komponen SD')->firstOrFail();

        // Stepper omits K4: Dokumen and K4: Pertanyaan completely
        $this->actingAs($operator)
            ->get(route('operator.predictions.documents', ['prediction' => $prediction, 'component' => 1]))
            ->assertStatus(200)
            ->assertDontSee('K4: Dokumen')
            ->assertDontSee('K4: Pertanyaan');

        for ($i = 1; $i <= 3; $i++) {
            $this->actingAs($operator)->post(route('operator.predictions.documents.save', $prediction), [
                'component_order' => $i,
                'after_action' => 'next',
                'files' => [UploadedFile::fake()->createWithContent("bukti-k{$i}.pdf", '%PDF-1.4 Test')],
            ])->assertRedirect(route('operator.predictions.questions', ['prediction' => $prediction, 'component' => $i]));

            if ($i === 3) {
                // On K-3 questions, button goes straight to final result instead of Bagian 4
                $this->actingAs($operator)
                    ->get(route('operator.predictions.questions', ['prediction' => $prediction, 'component' => 3]))
                    ->assertStatus(200)
                    ->assertSee('Simpan &amp; Lihat Hasil Nilai', false)
                    ->assertDontSee('Lanjut Bagian 4');
            }

            $expectedNext = $i < 3
                ? route('operator.predictions.documents', ['prediction' => $prediction, 'component' => $i + 1])
                : route('operator.predictions.show', $prediction);

            $this->actingAs($operator)->post(route('operator.predictions.questions.save', $prediction), [
                'component_order' => $i,
                'answers' => [$questions[$i]->id => 4],
            ])->assertRedirect($expectedNext);
        }

        $prediction->refresh();
        $this->assertSame('calculated', $prediction->status);
        $this->assertEqualsWithDelta(100.0, (float) $prediction->final_score, 0.01);

        // No missing-document warning generated for K-4
        $recTitles = array_column($prediction->recommendations['items'] ?? [], 'criterion_title');
        $this->assertNotContains('Kelengkapan Dokumen Komponen Hasil Belajar Peserta Didik', $recTitles);

        // Direct navigation to K-4 documents redirects cleanly to show
        $this->actingAs($operator)
            ->get(route('operator.predictions.documents', ['prediction' => $prediction, 'component' => 4]))
            ->assertRedirect(route('operator.predictions.show', $prediction));

        // Result & Report pages display K-4 cleanly with Admin's assessment_note
        $this->actingAs($operator)
            ->get(route('operator.predictions.show', $prediction))
            ->assertStatus(200)
            ->assertSee('Bagian 4: Komponen Hasil Belajar Peserta Didik')
            ->assertSee('Diperhitungkan dari hasil analisis asesmen nasional');

        $this->actingAs($operator)
            ->get(route('operator.predictions.report', $prediction))
            ->assertStatus(200)
            ->assertSee('Bagian 4: Komponen Hasil Belajar Peserta Didik')
            ->assertSee('Diperhitungkan dari hasil analisis asesmen nasional');
    }

    public function test_operator_can_upload_multiple_files_at_once_in_drive_and_attach_whole_folder_in_simulation(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $sdOperator = $this->createOperator(Jenjang::Sd, 'sd.multifile');
        $smpOperator = $this->createOperator(Jenjang::Smp, 'smp.otherunit');

        $this->createActiveDasmenRegulation($admin);

        // 1. Create a Drive folder + nested subfolder for SD operator
        $this->actingAs($sdOperator)->post(route('operator.drive.folders.store'), [
            'name' => 'Bukti Komponen 1 Lengkap',
        ])->assertRedirect(route('operator.drive.index'));

        $mainFolder = ArchiveFolder::where('user_id', $sdOperator->id)
            ->where('name', 'Bukti Komponen 1 Lengkap')
            ->firstOrFail();

        $this->actingAs($sdOperator)->post(route('operator.drive.folders.store'), [
            'parent_id' => $mainFolder->id,
            'name' => 'Subfolder RPP',
        ])->assertRedirect(route('operator.drive.index', ['folder' => $mainFolder->id]));

        $subFolder = ArchiveFolder::where('parent_id', $mainFolder->id)->firstOrFail();

        // 2. Upload 3 files simultaneously into mainFolder in Drive Sekolah
        $this->actingAs($sdOperator)->post(route('operator.drive.files.store'), [
            'archive_folder_id' => $mainFolder->id,
            'title' => 'Paket Bukti K1',
            'files' => [
                UploadedFile::fake()->createWithContent('observasi-kelas.pdf', '%PDF-1.4 File 1'),
                UploadedFile::fake()->createWithContent('wawancara-siswa.pdf', '%PDF-1.4 File 2'),
                UploadedFile::fake()->create('dokumentasi-kbm.jpg', 120, 'image/jpeg'),
            ],
        ])->assertRedirect(route('operator.drive.index', ['folder' => $mainFolder->id]));

        // And upload 1 file into nested subfolder
        $this->actingAs($sdOperator)->post(route('operator.drive.files.store'), [
            'archive_folder_id' => $subFolder->id,
            'files' => [
                UploadedFile::fake()->createWithContent('modul-ajar-sd.pdf', '%PDF-1.4 Modul'),
            ],
        ])->assertRedirect(route('operator.drive.index', ['folder' => $subFolder->id]));

        // And upload 1 root file stored outside any folder
        $this->actingAs($sdOperator)->post(route('operator.drive.files.store'), [
            'files' => [
                UploadedFile::fake()->createWithContent('file-luar-folder.pdf', '%PDF-1.4 Root File'),
            ],
        ])->assertRedirect(route('operator.drive.index'));

        $this->assertSame(3, ArchiveFile::where('archive_folder_id', $mainFolder->id)->count());
        $this->assertSame(1, ArchiveFile::where('archive_folder_id', $subFolder->id)->count());
        $this->assertSame(1, ArchiveFile::where('user_id', $sdOperator->id)->whereNull('archive_folder_id')->count());

        // Create a folder owned by SMP operator to verify cross-unit isolation
        $this->actingAs($smpOperator)->post(route('operator.drive.folders.store'), [
            'name' => 'Folder Rahasia SMP',
        ]);
        $smpFolder = ArchiveFolder::where('user_id', $smpOperator->id)->firstOrFail();

        // 3. Start Simulation and verify hierarchical folder tree (folder -> subfolder -> files) + root file below folders
        $this->actingAs($sdOperator)->post(route('operator.predictions.start'), [
            'title' => 'Simulasi Upload Folder & Multi File',
            'academic_year' => '2025/2026',
        ])->assertRedirect();

        $prediction = AccreditationPrediction::where('title', 'Simulasi Upload Folder & Multi File')->firstOrFail();

        $docPage = $this->actingAs($sdOperator)
            ->get(route('operator.predictions.documents', ['prediction' => $prediction, 'component' => 1]));

        $docPage->assertStatus(200)
            ->assertSee('Upload 1 Folder')
            ->assertSee('Lihat isi')
            ->assertSeeInOrder([
                'Bukti Komponen 1 Lengkap',
                'Subfolder RPP',
                'modul-ajar-sd.pdf',
                'observasi-kelas.pdf',
                'file-luar-folder.pdf',
            ]);

        // Verify folder file checkbox is rendered once (inside its folder tree, never duplicated at root)
        $folderFile = ArchiveFile::where('file_name', 'observasi-kelas.pdf')->firstOrFail();
        $this->assertSame(
            1,
            substr_count($docPage->getContent(), 'name="archive_ids[]"'."\n".'                                   value="'.$folderFile->id.'"')
            + substr_count($docPage->getContent(), 'value="'.$folderFile->id.'"'."\n".'                                           x-model="selectedArchiveIds"')
        );

        // Cross-unit folder attachment attempt must return 403
        $this->actingAs($sdOperator)->post(route('operator.predictions.documents.save', $prediction), [
            'component_order' => 1,
            'after_action' => 'next',
            'archive_folder_ids' => [$smpFolder->id],
        ])->assertStatus(403);

        // 4. Attach the entire Drive folder (3 direct files + 1 subfolder file) PLUS 2 simultaneous local folder files
        $this->actingAs($sdOperator)->post(route('operator.predictions.documents.save', $prediction), [
            'component_order' => 1,
            'after_action' => 'next',
            'archive_folder_ids' => [$mainFolder->id],
            'files' => [
                UploadedFile::fake()->createWithContent('lokal-folder-1.pdf', '%PDF-1.4 Local 1'),
                UploadedFile::fake()->createWithContent('lokal-folder-2.pdf', '%PDF-1.4 Local 2'),
            ],
        ])->assertRedirect(route('operator.predictions.questions', ['prediction' => $prediction, 'component' => 1]));

        $this->assertSame(6, $prediction->documents()->count());
        $this->assertSame(4, $prediction->documents()->where('source_type', 'archive')->count());
        $this->assertSame(2, $prediction->documents()->where('source_type', 'upload')->count());
    }

    public function test_operator_workflow_steps_2_3_4_are_fulfilled_even_when_step_1_drive_is_skipped(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $kbOperator = $this->createOperator(Jenjang::Paud, 'kb.skip-drive');

        $bundle = $this->createActivePaudRegulation($admin);
        [$q1, $q2] = $bundle['questions'];

        $this->assertSame([1 => false, 2 => false, 3 => false, 4 => false], $kbOperator->operatorWorkflowSteps());

        // Jump straight to Step 2 (Start & Upload Document directly from device without using Drive Sekolah)
        $this->actingAs($kbOperator)->post(route('operator.predictions.start'), [
            'title' => 'Simulasi KB Tanpa Drive',
            'academic_year' => '2025/2026',
        ])->assertRedirect();

        $prediction = AccreditationPrediction::where('title', 'Simulasi KB Tanpa Drive')->firstOrFail();

        $this->actingAs($kbOperator)->post(route('operator.predictions.documents.save', $prediction), [
            'component_order' => 1,
            'after_action' => 'next',
            'files' => [UploadedFile::fake()->createWithContent('bukti-kb-k1.pdf', '%PDF-1.4 K1')],
        ])->assertRedirect(route('operator.predictions.questions', ['prediction' => $prediction, 'component' => 1]));

        // Step 2 is immediately Terpenuhi even though Step 1 (Drive) is still false
        $this->assertSame([1 => false, 2 => true, 3 => false, 4 => false], $kbOperator->fresh()->operatorWorkflowSteps());

        // Complete remaining components -> Step 3 becomes Terpenuhi
        $this->actingAs($kbOperator)->post(route('operator.predictions.questions.save', $prediction), [
            'component_order' => 1,
            'answers' => [$q1->id => 4],
        ])->assertRedirect(route('operator.predictions.documents', ['prediction' => $prediction, 'component' => 2]));

        $this->actingAs($kbOperator)->post(route('operator.predictions.documents.save', $prediction), [
            'component_order' => 2,
            'after_action' => 'next',
            'files' => [UploadedFile::fake()->createWithContent('bukti-kb-k2.pdf', '%PDF-1.4 K2')],
        ])->assertRedirect(route('operator.predictions.questions', ['prediction' => $prediction, 'component' => 2]));

        $this->actingAs($kbOperator)->post(route('operator.predictions.questions.save', $prediction), [
            'component_order' => 2,
            'answers' => [$q2->id => 4],
        ])->assertRedirect(route('operator.predictions.show', $prediction));

        // Viewing the result page marks Step 4 Terpenuhi while Step 1 remains false
        $this->actingAs($kbOperator)->get(route('operator.predictions.show', $prediction))->assertStatus(200);

        $this->assertSame([1 => false, 2 => true, 3 => true, 4 => true], $kbOperator->fresh()->operatorWorkflowSteps());

        $dashboardHtml = $this->actingAs($kbOperator)->get(route('operator.dashboard'))->assertStatus(200)->getContent();
        $this->assertSame(3, substr_count($dashboardHtml, '<span>Terpenuhi</span>'));
    }

    public function test_outdated_draft_shows_red_warning_blocks_resuming_and_deletes_unsubmitted_draft(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $sdOperator = $this->createOperator(Jenjang::Sd, 'sd.outdated-draft');

        // 1. Old active regulation
        $oldBundle = $this->createActiveDasmenRegulation($admin);
        $oldReg = $oldBundle['regulation'];
        [$dq1, $dq2, $dq3, $dq4] = $oldBundle['questions'];

        // Create 1 completed simulation under Old Regulation (must stay preserved in history!)
        $this->actingAs($sdOperator)->post(route('operator.predictions.start'), [
            'title' => 'Simulasi Lama Sudah Dikirim',
            'academic_year' => '2025/2026',
        ])->assertRedirect();
        $completedSim = AccreditationPrediction::where('title', 'Simulasi Lama Sudah Dikirim')->firstOrFail();

        $this->actingAs($sdOperator)->post(route('operator.predictions.documents.save', $completedSim), [
            'component_order' => 1,
            'after_action' => 'next',
            'files' => [UploadedFile::fake()->createWithContent('final-k1.pdf', '%PDF-1.4 K1')],
        ]);
        $this->actingAs($sdOperator)->post(route('operator.predictions.questions.save', $completedSim), [
            'component_order' => 1,
            'answers' => [$dq1->id => 4, $dq2->id => 4],
        ]);
        $this->actingAs($sdOperator)->post(route('operator.predictions.documents.save', $completedSim), [
            'component_order' => 2,
            'after_action' => 'next',
            'files' => [UploadedFile::fake()->createWithContent('final-k2.pdf', '%PDF-1.4 K2')],
        ]);
        $this->actingAs($sdOperator)->post(route('operator.predictions.questions.save', $completedSim), [
            'component_order' => 2,
            'answers' => [$dq3->id => 4, $dq4->id => 4],
        ])->assertRedirect(route('operator.predictions.show', $completedSim));

        // Create 1 unfinished draft under Old Regulation with 1 uploaded temporary file
        $this->actingAs($sdOperator)->post(route('operator.predictions.start'), [
            'title' => 'Draft Pedoman Lama Belum Selesai',
            'academic_year' => '2025/2026',
        ])->assertRedirect();
        $outdatedDraft = AccreditationPrediction::where('title', 'Draft Pedoman Lama Belum Selesai')->firstOrFail();

        $this->actingAs($sdOperator)->post(route('operator.predictions.documents.save', $outdatedDraft), [
            'component_order' => 1,
            'after_action' => 'next',
            'files' => [UploadedFile::fake()->createWithContent('temp-draft-lama.pdf', '%PDF-1.4 Draft')],
        ])->assertRedirect(route('operator.predictions.questions', ['prediction' => $outdatedDraft, 'component' => 1]));

        $draftDocPath = $outdatedDraft->documents()->firstOrFail()->file_path;
        Storage::disk('local')->assertExists($draftDocPath);

        // 2. Admin activates a NEW BAN-PDM regulation for DASMEN (superseding $oldReg)
        $newReg = AssessmentRegulation::create([
            'title' => 'Instrumen BAN-PDM DASMEN Edisi Baru 2027',
            'regulation_number' => 'SK-BARU/2027',
            'year' => 2027,
            'jenjang' => RegulationScope::Dasmen,
            'status' => RegulationStatus::Draft,
            'is_active' => false,
            'grade_a_min' => 91,
            'grade_b_min' => 81,
            'grade_c_min' => 71,
            'uploaded_by' => $admin->id,
        ]);
        $newComp = \App\Models\RegulationComponent::create([
            'assessment_regulation_id' => $newReg->id,
            'code' => 'K-1',
            'name' => 'Komponen Baru 2027',
            'sort_order' => 1,
        ]);
        $newCrit = \App\Models\RegulationCriterion::create([
            'regulation_component_id' => $newComp->id,
            'code' => 'C1',
            'title' => 'Kriteria Baru 2027',
            'weight' => 1.0,
            'sort_order' => 1,
        ]);
        \App\Models\RegulationQuestion::create([
            'regulation_criterion_id' => $newCrit->id,
            'question_text' => 'Pertanyaan Baru 2027?',
            'sort_order' => 1,
        ]);
        $newReg->activateBy($admin->id);

        $this->assertFalse($oldReg->fresh()->is_active);
        $this->assertTrue($outdatedDraft->fresh()->isOutdatedDraft());
        $this->assertFalse($completedSim->fresh()->isOutdatedDraft());

        // 3. Dashboard, Simulasi Index, and History render the red outdated-draft warning & replacement button
        $this->actingAs($sdOperator)->get(route('operator.dashboard'))
            ->assertStatus(200)
            ->assertSee('memakai pedoman lama')
            ->assertSee('Hapus &amp; Ganti Pedoman Baru', false);

        $this->actingAs($sdOperator)->get(route('operator.predictions.index'))
            ->assertStatus(200)
            ->assertSee('Pedoman Lama')
            ->assertSee('Hapus &amp; Ganti Pedoman Baru', false);

        $this->actingAs($sdOperator)->get(route('operator.predictions.history'))
            ->assertStatus(200)
            ->assertSee('Draft Pedoman Lama')
            ->assertSee('Hapus &amp; Ganti Pedoman Baru', false);

        // 4. Attempting to resume the outdated draft via URL or POST is blocked with red error flash
        $this->actingAs($sdOperator)
            ->get(route('operator.predictions.documents', ['prediction' => $outdatedDraft, 'component' => 1]))
            ->assertRedirect(route('operator.predictions.index'))
            ->assertSessionHas('error');

        $this->actingAs($sdOperator)
            ->get(route('operator.predictions.questions', ['prediction' => $outdatedDraft, 'component' => 1]))
            ->assertRedirect(route('operator.predictions.index'))
            ->assertSessionHas('error');

        // 5. Confirming "Hapus & Ganti Pedoman Baru" deletes the outdated draft + temp file while keeping completed history safe
        $this->actingAs($sdOperator)
            ->delete(route('operator.predictions.destroy', $outdatedDraft), [
                'from_view' => 'replace_outdated',
            ])
            ->assertRedirect(route('operator.predictions.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('accreditation_predictions', ['id' => $outdatedDraft->id]);
        Storage::disk('local')->assertMissing($draftDocPath);
        $this->assertDatabaseHas('accreditation_predictions', ['id' => $completedSim->id, 'status' => 'calculated']);
    }
}
