<?php

namespace Database\Seeders;

use App\Enums\DocumentStatus;
use App\Enums\Jenjang;
use App\Enums\RegulationScope;
use App\Enums\RegulationStatus;
use App\Enums\UserRole;
use App\Models\AccreditationDocument;
use App\Models\ArchiveFile;
use App\Models\ArchiveFolder;
use App\Models\AssessmentRegulation;
use App\Models\OperatorAssignment;
use App\Models\SchoolUnit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@putraharapan.sch.id'],
            [
                'name' => 'Administrator Yayasan',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
                'jenjang' => null,
                'school_name' => 'Lembaga Pengembangan Anak Putra Harapan',
                'phone' => '081234567890',
                'is_active' => true,
            ]
        );

        $operatorsData = [
            [
                'name' => 'Dewi Kartika, S.Pd',
                'email' => 'operator.tpa@putraharapan.sch.id',
                'jenjang' => Jenjang::Tpa,
                'school_name' => 'TPA Putra Harapan',
                'npsn' => '69901000',
                'phone' => '081211110000',
            ],
            [
                'name' => 'Siti Aminah, S.Pd.AUD',
                'email' => 'operator.paud@putraharapan.sch.id',
                'jenjang' => Jenjang::Paud,
                'school_name' => 'PAUD Putra Harapan',
                'npsn' => '69901001',
                'phone' => '081211110001',
            ],
            [
                'name' => 'Ratna Sari, S.Pd',
                'email' => 'operator.tk@putraharapan.sch.id',
                'jenjang' => Jenjang::Tk,
                'school_name' => 'TK Putra Harapan',
                'npsn' => '20201001',
                'phone' => '081211110005',
            ],
            [
                'name' => 'Budi Santoso, S.Pd',
                'email' => 'operator.sd@putraharapan.sch.id',
                'jenjang' => Jenjang::Sd,
                'school_name' => 'SD Terpadu Putra Harapan',
                'npsn' => '20201002',
                'phone' => '081211110002',
            ],
            [
                'name' => 'Rina Wijaya, M.Pd',
                'email' => 'operator.smp@putraharapan.sch.id',
                'jenjang' => Jenjang::Smp,
                'school_name' => 'SMP Putra Harapan',
                'npsn' => '20201003',
                'phone' => '081211110003',
            ],
            [
                'name' => 'Hendro Prasetyo, S.Kom',
                'email' => 'operator.sma@putraharapan.sch.id',
                'jenjang' => Jenjang::Sma,
                'school_name' => 'SMA Putra Harapan',
                'npsn' => '20201004',
                'phone' => '081211110004',
            ],
        ];

        $operators = [];
        $schoolUnits = [];
        foreach ($operatorsData as $opData) {
            $unit = SchoolUnit::resolveForJenjang(
                $opData['jenjang'],
                $opData['school_name'],
                $opData['npsn']
            );
            $schoolUnits[$opData['jenjang']->value] = $unit;

            $opUser = User::updateOrCreate(
                ['email' => $opData['email']],
                [
                    'name' => $opData['name'],
                    'password' => Hash::make('password'),
                    'role' => UserRole::Operator,
                    'school_unit_id' => $unit->id,
                    'jenjang' => $opData['jenjang'],
                    'school_name' => $unit->name,
                    'npsn' => $unit->npsn,
                    'phone' => $opData['phone'],
                    'is_active' => true,
                ]
            );

            $operators[$opData['jenjang']->value] = $opUser;

            if (! OperatorAssignment::where('school_unit_id', $unit->id)->where('user_id', $opUser->id)->where('is_active', true)->exists()) {
                OperatorAssignment::where('school_unit_id', $unit->id)->where('is_active', true)->update([
                    'is_active' => false,
                    'revoked_at' => now(),
                ]);

                OperatorAssignment::create([
                    'user_id' => $opUser->id,
                    'school_unit_id' => $unit->id,
                    'sispena_account' => 'SISPENA-'.$opData['npsn'],
                    'is_active' => true,
                    'assigned_by' => $admin->id,
                    'assigned_at' => now(),
                    'notes' => 'Penanggung jawab SISPENA resmi '.$unit->name,
                ]);
            }
        }

        // Seed 1 sample Non-SISPENA Yayasan master staff user (PPDB/Beasiswa) to demonstrate access restriction & handover
        User::updateOrCreate(
            ['email' => 'staff.ppdb@putraharapan.sch.id'],
            [
                'name' => 'Ahmad Fauzi (Guru / Tim PPDB Yayasan)',
                'password' => Hash::make('password'),
                'role' => UserRole::YayasanStaff,
                'school_unit_id' => null,
                'jenjang' => null,
                'school_name' => 'Lembaga Pengembangan Anak Putra Harapan',
                'phone' => '081299990001',
                'is_active' => true,
            ]
        );

        // Create sample regulation PDF files
        $regFile1 = 'regulations/kepmendikbud-246-2024-instrumen-akreditasi.pdf';
        $regFile2 = 'regulations/pedoman-prediksi-mutu-sd-smp-sma.pdf';
        $regFile3 = 'regulations/rubrik-penilaian-paud-2025.pdf';

        $this->ensureSamplePdf($regFile1, 'Kepmendikbudristek No. 246/O/2024 - Instrumen Akreditasi Nasional');
        $this->ensureSamplePdf($regFile2, 'Pedoman Perhitungan Prediksi Akreditasi Pendidikan Dasar & Menengah');
        $this->ensureSamplePdf($regFile3, 'Rubrik Penilaian Instrumen Akreditasi PAUD Putra Harapan');

        $reg1 = AssessmentRegulation::updateOrCreate(
            ['regulation_number' => 'Kepmendikbudristek No. 246/O/2024'],
            [
                'title' => 'Instrumen Akreditasi BAN-PDM DASMEN Tahun 2024 (Versi Sebelumnya)',
                'year' => 2024,
                'jenjang' => RegulationScope::Dasmen->value,
                'input_mode' => 'upload',
                'category' => 'Pedoman Lama BAN-PDM',
                'description' => 'Aturan BAN-PDM versi 2024 untuk jenjang SD, SMP, SMA yang otomatis tersimpan sebagai Riwayat setelah aturan baru 2025 disahkan.',
                'scoring_rules' => [
                    'grade_a_min' => 91,
                    'grade_b_min' => 81,
                    'grade_c_min' => 71,
                ],
                'file_path' => $regFile1,
                'file_name' => 'kepmendikbud-246-2024-instrumen-akreditasi.pdf',
                'file_extension' => 'pdf',
                'file_size' => Storage::disk('local')->size($regFile1),
                'is_active' => false,
                'status' => RegulationStatus::Archived,
                'uploaded_by' => $admin->id,
                'approved_at' => now()->subMonths(6),
                'approved_by' => $admin->id,
            ]
        );

        $reg2 = AssessmentRegulation::updateOrCreate(
            ['regulation_number' => 'SK BAN-PDM DASMEN/02/2025'],
            [
                'title' => 'Instrumen Akreditasi 2024 (IA 2024) Versi 2025 — Jenjang DASMEN (SD, SMP, SMA)',
                'year' => 2025,
                'jenjang' => RegulationScope::Dasmen->value,
                'input_mode' => 'upload',
                'category' => 'Pedoman Utama DASMEN',
                'description' => 'Aturan aktif BAN-PDM IA 2024 (Kepmendikbudristek No. 246/O/2024) untuk jenjang SD, SMP, SMA Putra Harapan. Memuat 3 Komponen dan 14 Butir Kriteria (C1-C14) dengan Equal Weighting SAW (W_j = 0,0714 per butir).',
                'scoring_rules' => [
                    'grade_a_min' => 91,
                    'grade_b_min' => 81,
                    'grade_c_min' => 71,
                ],
                'file_path' => $regFile2,
                'file_name' => 'pedoman-prediksi-mutu-sd-smp-sma.pdf',
                'file_extension' => 'pdf',
                'file_size' => Storage::disk('local')->size($regFile2),
                'is_active' => true,
                'status' => RegulationStatus::Active,
                'uploaded_by' => $admin->id,
                'approved_at' => now()->subDays(5),
                'approved_by' => $admin->id,
            ]
        );

        $reg3 = AssessmentRegulation::updateOrCreate(
            ['regulation_number' => 'SK BAN-PDM PAUD/05/2025'],
            [
                'title' => 'Pedoman Instrumen & Rubrik Penilaian BAN-PDM PAUD (TPA, PAUD, TK)',
                'year' => 2025,
                'jenjang' => RegulationScope::Paud->value,
                'input_mode' => 'upload',
                'category' => 'Pedoman Utama PAUD',
                'description' => 'Aturan aktif BAN-PDM khusus jenjang TPA, PAUD, dan TK Putra Harapan dengan pembobotan Equal Weighting SAW (W_j = 1/N per kriteria) untuk prediksi akreditasi.',
                'scoring_rules' => [
                    'grade_a_min' => 91,
                    'grade_b_min' => 81,
                    'grade_c_min' => 71,
                ],
                'file_path' => $regFile3,
                'file_name' => 'rubrik-penilaian-paud-2025.pdf',
                'file_extension' => 'pdf',
                'file_size' => Storage::disk('local')->size($regFile3),
                'is_active' => true,
                'status' => RegulationStatus::Active,
                'uploaded_by' => $admin->id,
                'approved_at' => now()->subDays(3),
                'approved_by' => $admin->id,
            ]
        );

        $this->seedRegulationStructure($reg1, [
            ['code' => 'K-1', 'name' => 'Kinerja Pendidik (Versi Sebelumnya)', 'weight' => null, 'criteria' => [
                ['code' => 'C1', 'title' => 'Pendidik menyediakan dukungan sosial emosional bagi peserta didik dalam proses pembelajaran', 'weight' => 1.0000, 'note' => 'Modul ajar & observasi interaksi kelas', 'questions' => [
                    'Apakah terjadi percakapan bermakna antara guru dan murid dalam proses belajar?',
                    'Apakah murid merasa dihargai/didengar dalam proses belajar?',
                ]],
            ]],
        ]);

        // Official IA 2024 DASMEN Structure: 3 Komponen, 14 Butir (C1 - C14), Equal Weighting W_j = 0.0714
        $this->seedRegulationStructure($reg2, [
            ['code' => 'K-1', 'name' => 'Kinerja Pendidik dalam Mengelola Proses Pembelajaran yang Berpusat pada Peserta Didik', 'weight' => null, 'criteria' => [
                ['code' => 'C1', 'weight' => 0.0714, 'title' => 'Pendidik menyediakan dukungan sosial emosional bagi peserta didik dalam proses pembelajaran', 'note' => 'Hasil observasi proses pembelajaran; Telaah dokumen/dokumentasi; Hasil wawancara murid & guru', 'questions' => [
                    'Apakah terjadi percakapan bermakna antara guru dan murid dalam proses belajar?',
                    'Apakah interaksi antara guru dan murid dalam proses belajar menggunakan diksi/kosakata yang menghargai?',
                    'Apakah murid merasa dihargai/didengar dalam proses belajar?',
                ]],
                ['code' => 'C2', 'weight' => 0.0714, 'title' => 'Pendidik mengelola kelas untuk menciptakan suasana belajar yang aman, nyaman, dan mendukung tercapainya tujuan pembelajaran', 'note' => 'Hasil observasi pembelajaran; Telaah dokumen kesepakatan kelas; Wawancara guru & murid', 'questions' => [
                    'Apakah kesepakatan kelas disusun secara partisipatif bersama peserta didik?',
                    'Apakah penegakan disiplin dilakukan dengan pendekatan positif tanpa hukuman merendahkan?',
                    'Apakah waktu di kelas terfokus secara optimal pada kegiatan belajar?',
                ]],
                ['code' => 'C3', 'weight' => 0.0714, 'title' => 'Pendidik mengelola proses pembelajaran secara efektif dan bermakna', 'note' => 'Modul Ajar/RPP; Hasil observasi kelas; Instrumen asesmen formatif & sumatif; Rapor murid', 'questions' => [
                    'Apakah tersedia perencanaan pembelajaran yang memadai untuk mendukung pelaksanaan proses belajar?',
                    'Apakah penilaian formatif digunakan sebagai umpan balik untuk memperbaiki proses pembelajaran?',
                    'Apakah penilaian sumatif dilakukan dengan metode yang beragam dan dilaporkan secara informatif?',
                ]],
                ['code' => 'C4', 'weight' => 0.0714, 'title' => 'Pendidik memfasilitasi pembelajaran yang efektif dalam membangun keimanan, ketakwaan, komitmen kebangsaan, kemampuan bernalar dan memecahkan masalah, serta karakter dan kompetensi lainnya yang relevan bagi peserta didik', 'note' => 'Telaah dokumen pembelajaran & proyek siswa; Observasi pembelajaran; Wawancara perwakilan guru & murid', 'questions' => [
                    'Apakah pembelajaran menguatkan keimanan, ketakwaan pada Tuhan YME, dan akhlak mulia murid?',
                    'Apakah topik pembelajaran membangun penghargaan terhadap sejarah, budaya, dan komitmen kebangsaan?',
                    'Apakah proses belajar menumbuhkan keterampilan bernalar, memecahkan masalah, dan kemandirian murid?',
                ]],
            ]],
            ['code' => 'K-2', 'name' => 'Kepemimpinan Kepala Satuan Pendidikan dalam Pengelolaan Satuan Pendidikan', 'weight' => null, 'criteria' => [
                ['code' => 'C5', 'weight' => 0.0714, 'title' => 'Kepala satuan pendidikan menerapkan budaya refleksi untuk perbaikan pembelajaran yang berpusat pada peserta didik, serta evaluasi kinerja untuk rencana pengembangan profesional bagi pendidik dan tenaga kependidikan', 'note' => 'Dokumen supervisi/evaluasi kinerja guru; Catatan refleksi; Dokumen PKB/pelatihan PTK', 'questions' => [
                    'Apakah kepala sekolah memfasilitasi guru dan tendik untuk melakukan refleksi kinerja pembelajaran secara berkala?',
                    'Apakah evaluasi kinerja guru dilaksanakan dan ditindaklanjuti melalui program pengembangan profesional?',
                ]],
                ['code' => 'C6', 'weight' => 0.0714, 'title' => 'Kepala satuan pendidikan menghadirkan layanan belajar yang partisipatif dan kolaboratif untuk tercapainya visi dan misi', 'note' => 'Dokumen visi misi; RKT/RKAS; Dokumentasi kemitraan orang tua & eksternal; Wawancara', 'questions' => [
                    'Apakah visi dan misi satuan pendidikan dirumuskan secara jelas serta dipahami seluruh warga sekolah?',
                    'Apakah terdapat kolaborasi aktif dengan orang tua/wali dan pihak eksternal dalam layanan pendidikan?',
                    'Apakah perencanaan tahunan disusun berbasis evaluasi data dan melibatkan berbagai pihak?',
                ]],
                ['code' => 'C7', 'weight' => 0.0714, 'title' => 'Kepala satuan pendidikan memastikan pengelolaan anggaran dilakukan sesuai perencanaan berdasarkan refleksi yang berbasis data secara transparan dan akuntabel', 'note' => 'Dokumen RKAS/anggaran tahunan; Laporan realisasi & pertanggungjawaban anggaran; Wawancara komite', 'questions' => [
                    'Apakah rencana anggaran sekolah dikelola selaras dengan perencanaan tahunan berbasis kebutuhan nyata?',
                    'Apakah laporan pemanfaatan anggaran disampaikan secara berkala dan transparan kepada pemangku kepentingan?',
                ]],
                ['code' => 'C8', 'weight' => 0.0714, 'title' => 'Kepala satuan pendidikan memimpin pengelolaan sarana dan prasarana sesuai dengan kebutuhan pembelajaran yang berpusat pada peserta didik', 'note' => 'Daftar inventaris & analisis kebutuhan sarpras; Jadwal pemeliharaan; Observasi lingkungan sekolah', 'questions' => [
                    'Apakah pemenuhan sarana dan prasarana sesuai dengan kebutuhan belajar peserta didik?',
                    'Apakah pengelolaan dan pemeliharaan sarana prasarana berjalan optimal?',
                ]],
                ['code' => 'C9', 'weight' => 0.0714, 'title' => 'Kepala satuan pendidikan mengembangkan kurikulum di tingkat satuan pendidikan yang selaras dengan kurikulum nasional', 'note' => 'Dokumen Kurikulum Satuan Pendidikan (KSP/KOSP); Dokumen evaluasi & revisi kurikulum', 'questions' => [
                    'Apakah satuan pendidikan memiliki kurikulum operasional yang selaras dengan kebutuhan belajar murid?',
                    'Apakah terdapat mekanisme evaluasi dan penyempurnaan berkala terhadap penerapan kurikulum?',
                ]],
            ]],
            ['code' => 'K-3', 'name' => 'Iklim Lingkungan Belajar', 'weight' => null, 'criteria' => [
                ['code' => 'C10', 'weight' => 0.0714, 'title' => 'Satuan pendidikan memastikan terbangunnya iklim kebinekaan bagi peserta didik, pendidik, dan tenaga kependidikan', 'note' => 'Telaah dokumen program; Hasil observasi budaya sekolah; Wawancara warga sekolah', 'questions' => [
                    'Apakah iklim pembelajaran membangun sikap positif terhadap keberagaman dan kesetaraan gender?',
                    'Apakah satuan pendidikan memfasilitasi hak sipil warga sekolah untuk beribadah dan berbudaya sesuai keyakinan?',
                ]],
                ['code' => 'C11', 'weight' => 0.0714, 'title' => 'Satuan pendidikan menyediakan lingkungan belajar yang inklusif untuk memenuhi kebutuhan belajar peserta didik yang beragam', 'note' => 'Dokumen kebijakan/SOP inklusivitas; Program dukungan murid beragam; Observasi & wawancara', 'questions' => [
                    'Apakah tersedia kebijakan dan prosedur yang menghadirkan lingkungan belajar yang ramah dan inklusif?',
                    'Apakah sekolah menyelenggarakan program pembekalan bagi guru dan orang tua terkait keberagaman belajar murid?',
                ]],
                ['code' => 'C12', 'weight' => 0.0714, 'title' => 'Satuan pendidikan mewujudkan iklim lingkungan belajar yang aman secara psikis bagi peserta didik, pendidik, dan tenaga kependidikan', 'note' => 'SK TPPK; SOP pencegahan/penanganan perundungan & kekerasan; Dokumentasi sosialisasi', 'questions' => [
                    'Apakah satuan pendidikan memiliki kebijakan dan tim/prosedur pencegahan serta penanganan perundungan dan kekerasan?',
                    'Apakah tersedia program pencegahan kekerasan yang melibatkan murid, guru, dan orang tua?',
                ]],
                ['code' => 'C13', 'weight' => 0.0714, 'title' => 'Satuan pendidikan memastikan keselamatan peserta didik, pendidik, dan tenaga kependidikan', 'note' => 'Daftar cek keselamatan gedung/lingkungan; Perlengkapan P3K & UKS; SOP mitigasi bencana', 'questions' => [
                    'Apakah kondisi bangunan, prasarana, dan lingkungan sekolah aman serta bebas bahaya keselamatan?',
                    'Apakah prosedur & perlengkapan P3K serta kesiapsiagaan tanggap bencana tersedia dan dipahami warga sekolah?',
                ]],
                ['code' => 'C14', 'weight' => 0.0714, 'title' => 'Satuan pendidikan menjamin lingkungan yang sehat dan memiliki/melaksanakan program yang membangun kesehatan fisik dan mental pada peserta didik, pendidik, dan tenaga kependidikan', 'note' => 'Program UKS/PHBS; Kantin sehat; Layanan bimbingan kesehatan mental; Edukasi anti-adiksi', 'questions' => [
                    'Apakah lingkungan belajar mendukung pola hidup bersih, sehat, ketersediaan makanan aman, dan kebugaran fisik?',
                    'Apakah terdapat program pembinaan kesehatan mental serta edukasi pencegahan adiksi bagi murid?',
                ]],
            ]],
        ]);

        // Active PAUD Structure with Equal Weighting across 4 criteria (W_j = 0.2500)
        $this->seedRegulationStructure($reg3, [
            ['code' => 'K-1', 'name' => 'Layanan Pembelajaran & Stimulasi Sosial Emosional Anak', 'weight' => null, 'criteria' => [
                ['code' => 'C1', 'weight' => 0.2500, 'title' => 'Pendidik menyediakan dukungan sosial emosional bagi anak usia dini selama bermain dan belajar', 'note' => 'RPPH, Catatan Anekdot, dan Foto Interaksi Anak', 'questions' => [
                    'Apakah terjadi percakapan yang hangat dan ramah anak antara guru dan murid?',
                    'Apakah anak merasa dihargai dan nyaman saat guru merespons kebutuhannya?',
                ]],
                ['code' => 'C2', 'weight' => 0.2500, 'title' => 'Pendidik merencanakan dan memfasilitasi stimulasi bermain sambil belajar yang bermakna', 'note' => 'Dokumen RPPM/RPPH dan Portofolio Karya Anak', 'questions' => [
                    'Apakah kegiatan main dirancang sesuai tahap usia dan minat anak?',
                    'Apakah guru melakukan pencatatan asesmen autentik terhadap perkembangan anak?',
                ]],
            ]],
            ['code' => 'K-2', 'name' => 'Kualifikasi Pendidik & Pengelolaan Satuan PAUD', 'weight' => null, 'criteria' => [
                ['code' => 'C3', 'weight' => 0.2500, 'title' => 'Ketersediaan pendidik PAUD berkualifikasi serta kemitraan aktif dengan orang tua/wali', 'note' => 'Ijazah/Sertifikat Diklat Guru & Buku Penghubung Orang Tua', 'questions' => [
                    'Apakah guru PAUD memiliki kualifikasi dan pelatihan stimulasi anak usia dini?',
                    'Apakah komunikasi dengan orang tua berjalan rutin dan terdokumentasi?',
                ]],
            ]],
            ['code' => 'K-3', 'name' => 'Sarana Bermain Edukatif (APE), Kesehatan & Gizi', 'weight' => null, 'criteria' => [
                ['code' => 'C4', 'weight' => 0.2500, 'title' => 'Ketersediaan APE yang aman serta layanan pemantauan tumbuh kembang, kesehatan, dan gizi anak', 'note' => 'Inventaris APE & Catatan DDTK/Kesehatan Anak', 'questions' => [
                    'Apakah alat permainan edukatif (APE) dalam kondisi layak, bersih, dan aman?',
                    'Apakah pencatatan tumbuh kembang serta pemantauan gizi anak dilakukan secara berkala?',
                ]],
            ]],
        ]);

        // Seed sample monitoring documents across all 6 school units (strictly for accreditation prediction)
        $docSamples = [
            [
                'jenjang' => 'tpa',
                'reg' => $reg3->id,
                'component' => 'Layanan Stimulasi, Kesehatan & Pengasuhan',
                'code' => 'TPA-1.1',
                'title' => 'Rekap Catatan Pengasuhan Harian & Pemantauan Kesehatan Anak TPA',
                'score' => 86.0,
                'status' => DocumentStatus::Valid,
                'notes' => 'Catatan DDTK dan pengasuhan anak usia dini tervalidasi.',
                'file' => 'documents/tpa/catatan-pengasuhan-tpa.pdf',
                'prediction' => true,
            ],
            [
                'jenjang' => 'paud',
                'reg' => $reg3->id,
                'component' => 'Mutu Pendidik & Tenaga Kependidikan',
                'code' => 'PAUD-1.1',
                'title' => 'Rekap Kualifikasi Akademik & Sertifikat Diklat Guru PAUD',
                'score' => 88.5,
                'status' => DocumentStatus::Valid,
                'notes' => 'Dokumen SK dan ijazah guru lengkap, siap masuk kalkulasi prediksi.',
                'file' => 'documents/paud/rekap-guru-paud.pdf',
                'prediction' => true,
            ],
            [
                'jenjang' => 'paud',
                'reg' => $reg3->id,
                'component' => 'Sarana Prasarana & Lingkungan Belajar',
                'code' => 'PAUD-2.3',
                'title' => 'Inventaris Alat Permainan Edukatif (APE) Dalam & Luar Ruangan',
                'score' => 82.0,
                'status' => DocumentStatus::Menunggu,
                'notes' => null,
                'file' => 'documents/paud/inventaris-ape-paud.pdf',
                'prediction' => true,
            ],
            [
                'jenjang' => 'tk',
                'reg' => $reg3->id,
                'component' => 'Layanan Pembelajaran & Stimulasi Anak',
                'code' => 'TK-1.2',
                'title' => 'Portofolio RPPH Tematik & Catatan Perkembangan Anak TK',
                'score' => 89.5,
                'status' => DocumentStatus::Valid,
                'notes' => 'Perangkat pembelajaran bermain sambil belajar TK lengkap.',
                'file' => 'documents/tk/rpph-portofolio-tk.pdf',
                'prediction' => true,
            ],
            [
                'jenjang' => 'sd',
                'reg' => $reg2->id,
                'component' => 'Mutu Lulusan',
                'code' => 'SD-B01',
                'title' => 'Dokumen Analisis Pencapaian Kompetensi Literasi & Numerasi Siswa',
                'score' => 92.0,
                'status' => DocumentStatus::Valid,
                'notes' => 'Data rapor mutu dan portofolio prestasi siswa sudah sesuai pedoman.',
                'file' => 'documents/sd/analisis-literasi-sd.pdf',
                'prediction' => true,
            ],
            [
                'jenjang' => 'sd',
                'reg' => $reg2->id,
                'component' => 'Proses Pembelajaran',
                'code' => 'SD-B05',
                'title' => 'Kompilasi Modul Ajar Kurikulum Merdeka & Supervisi Kelas',
                'score' => 78.5,
                'status' => DocumentStatus::Revisi,
                'notes' => 'Mohon lampirkan lembar hasil supervisi kepala sekolah semester genap.',
                'file' => 'documents/sd/modul-ajar-sd.pdf',
                'prediction' => true,
            ],
            [
                'jenjang' => 'smp',
                'reg' => $reg2->id,
                'component' => 'Manajemen Sekolah',
                'code' => 'SMP-M02',
                'title' => 'Rencana Kerja Tahunan (RKT) & RKAS Berbasis Rapor Pendidikan',
                'score' => 90.0,
                'status' => DocumentStatus::Valid,
                'notes' => 'Disahkan oleh kepala sekolah dan komite, valid untuk bobot manajemen.',
                'file' => 'documents/smp/rkt-rkas-smp.pdf',
                'prediction' => true,
            ],
            [
                'jenjang' => 'smp',
                'reg' => $reg2->id,
                'component' => 'Mutu Guru',
                'code' => 'SMP-G03',
                'title' => 'Bukti Pelaksanaan Lesson Study & Pengembangan Keprofesian Berkelanjutan',
                'score' => 85.0,
                'status' => DocumentStatus::Menunggu,
                'notes' => null,
                'file' => 'documents/smp/lesson-study-smp.pdf',
                'prediction' => true,
            ],
            [
                'jenjang' => 'sma',
                'reg' => $reg2->id,
                'component' => 'Mutu Lulusan',
                'code' => 'SMA-L01',
                'title' => 'Rekapitulasi Serapan PTN, Prestasi Akademik & Non-Akademik 3 Tahun Terakhir',
                'score' => 94.0,
                'status' => DocumentStatus::Valid,
                'notes' => 'Sertifikat olimpiade dan rekap SNBP/SNBT terverifikasi.',
                'file' => 'documents/sma/rekap-lulusan-sma.pdf',
                'prediction' => true,
            ],
            [
                'jenjang' => 'sma',
                'reg' => $reg2->id,
                'component' => 'Proses Pembelajaran',
                'code' => 'SMA-P04',
                'title' => 'Laporan Praktikum Laboratorium IPA & Pemanfaatan Perpustakaan Digital',
                'score' => 87.5,
                'status' => DocumentStatus::Menunggu,
                'notes' => null,
                'file' => 'documents/sma/laporan-lab-sma.pdf',
                'prediction' => true,
            ],
            // Dokumen internal non-prediksi (tidak boleh tampil di menu monitoring prediksi admin)
            [
                'jenjang' => 'sma',
                'reg' => null,
                'component' => 'Arsip Umum Sekolah',
                'code' => 'UMUM-01',
                'title' => 'Surat Edaran Piket Harian Sekolah (Bukan Untuk Prediksi)',
                'score' => null,
                'status' => DocumentStatus::Menunggu,
                'notes' => null,
                'file' => 'documents/sma/surat-edaran-internal.pdf',
                'prediction' => false,
            ],
        ];

        foreach ($docSamples as $doc) {
            $operator = $operators[$doc['jenjang']];
            $unit = $schoolUnits[$doc['jenjang']] ?? null;
            $this->ensureSamplePdf($doc['file'], $doc['title']);

            AccreditationDocument::updateOrCreate(
                [
                    'user_id' => $operator->id,
                    'indicator_code' => $doc['code'],
                ],
                [
                    'school_unit_id' => $unit?->id,
                    'regulation_id' => $doc['reg'],
                    'jenjang' => $operator->jenjang,
                    'standard_component' => $doc['component'],
                    'document_title' => $doc['title'],
                    'description' => 'Dokumen bukti fisik terarsip untuk perhitungan prediksi akreditasi jenjang '.$operator->jenjang->label(),
                    'self_score' => $doc['score'],
                    'file_path' => $doc['file'],
                    'file_name' => basename($doc['file']),
                    'file_extension' => 'pdf',
                    'file_size' => Storage::disk('local')->size($doc['file']),
                    'is_for_prediction' => $doc['prediction'],
                    'status' => $doc['status'],
                    'admin_notes' => $doc['notes'],
                    'reviewed_by' => $doc['status'] !== DocumentStatus::Menunggu ? $admin->id : null,
                    'reviewed_at' => $doc['status'] !== DocumentStatus::Menunggu ? now()->subDays(1) : null,
                    'academic_year' => '2025/2026',
                ]
            );
        }

        // Seed starter Private Drive Archive for SD Terpadu Putra Harapan (owned by SchoolUnit SD)
        $sdOperator = $operators['sd'] ?? null;
        $sdUnit = $schoolUnits['sd'] ?? null;
        if ($sdOperator && $sdUnit) {
            $folder1 = ArchiveFolder::firstOrCreate(
                ['school_unit_id' => $sdUnit->id, 'parent_id' => null, 'name' => 'Komponen 1 - Bukti Pembelajaran SD'],
                [
                    'user_id' => $sdOperator->id,
                    'description' => 'Kumpulan modul ajar, catatan observasi kelas, dan kesepakatan kelas SD',
                ]
            );
            $driveSamplePath = 'drive/unit-sd/modul-ajar-kurikulum-merdeka-sd.pdf';
            $this->ensureSamplePdf($driveSamplePath, 'Modul Ajar & Kesepakatan Kelas SD Terpadu Putra Harapan');

            ArchiveFile::firstOrCreate(
                ['school_unit_id' => $sdUnit->id, 'file_path' => $driveSamplePath],
                [
                    'user_id' => $sdOperator->id,
                    'archive_folder_id' => $folder1->id,
                    'title' => 'Modul Ajar & Kesepakatan Kelas SD (Arsip Drive)',
                    'description' => 'Siap dipilih saat tahap pengumpulan bukti Komponen 1',
                    'file_name' => 'modul-ajar-kurikulum-merdeka-sd.pdf',
                    'file_extension' => 'pdf',
                    'file_size' => Storage::disk('local')->size($driveSamplePath),
                    'mime_type' => 'application/pdf',
                ]
            );
        }
    }

    /**
     * Seed nested components, criteria, and rating 1-4 questions for a regulation if empty.
     *
     * @param  list<array{code: string, name: string, weight: float|int|null, criteria: list<array{code: string, title: string, weight?: float|int|null, note: string, questions: list<string>}>}>  $components
     */
    private function seedRegulationStructure(AssessmentRegulation $regulation, array $components): void
    {
        if ($regulation->components()->exists()) {
            return;
        }

        $compOrder = 1;
        foreach ($components as $compData) {
            $component = $regulation->components()->create([
                'code' => $compData['code'],
                'name' => $compData['name'],
                'weight' => $compData['weight'],
                'sort_order' => $compOrder++,
            ]);

            $critOrder = 1;
            foreach ($compData['criteria'] as $critData) {
                $criterion = $component->criteria()->create([
                    'code' => $critData['code'],
                    'title' => $critData['title'],
                    'weight' => $critData['weight'] ?? null,
                    'required_document_note' => $critData['note'],
                    'sort_order' => $critOrder++,
                ]);

                $qOrder = 1;
                foreach ($critData['questions'] as $questionText) {
                    $criterion->questions()->create([
                        'question_text' => $questionText,
                        'scale_1_label' => 'Kurang',
                        'scale_2_label' => 'Cukup Baik',
                        'scale_3_label' => 'Baik',
                        'scale_4_label' => 'Sangat Baik',
                        'is_auto_generated' => true,
                        'sort_order' => $qOrder++,
                    ]);
                }
            }
        }
    }

    /**
     * Ensure a valid minimal PDF file exists in local storage for testing preview/download.
     */
    private function ensureSamplePdf(string $path, string $title): void
    {
        if (Storage::disk('local')->exists($path)) {
            return;
        }

        $safeTitle = preg_replace('/[^A-Za-z0-9 \-]/', '', $title) ?: 'Dokumen SIAKRE Putra Harapan';
        $pdfContent = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n3 0 obj\n<< /Type /Page /Parent 2 0 R /Resources << /Font << /F1 4 0 R >> >> /MediaBox [0 0 612 792] /Contents 5 0 R >>\nendobj\n4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n5 0 obj\n<< /Length 120 >>\nstream\nBT\n/F1 14 Tf\n50 720 Td\n(SIAKRE PUTRA HARAPAN - ARSIP RESMI) Tj\n0 -28 Td\n/F1 11 Tf\n(".substr($safeTitle, 0, 65).") Tj\nET\nendstream\nendobj\nxref\n0 6\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \n0000000241 00000 n \n0000000309 00000 n \ntrailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n479\n%%EOF";

        Storage::disk('local')->put($path, $pdfContent);
    }
}
