<?php

namespace Tests\Unit;

use App\Enums\Jenjang;
use App\Enums\RegulationScope;
use App\Enums\RegulationStatus;
use App\Models\AssessmentRegulation;
use App\Models\User;
use App\Services\BanPdmDocumentParserService;
use App\Services\SawCalculationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BanPdmParserAndSawTest extends TestCase
{
    use RefreshDatabase;

    public function test_parser_detects_components_weights_criteria_and_generates_questions(): void
    {
        $parser = new BanPdmDocumentParserService;

        $sampleText = <<<'TEXT'
        Komponen 1: Kinerja Pendidik dalam Mengelola Pembelajaran (Bobot 60%)
        Butir 1.1: Pendidik menyediakan dukungan sosial emosional bagi peserta didik dalam proses pembelajaran

        Komponen 2: Kepemimpinan Kepala Satuan Pendidikan (Bobot 40%)
        Butir 2.1: Kepala sekolah melaksanakan supervisi akademik dan perencanaan RKT/RKAS berbasis mutu
        TEXT;

        $parsed = $parser->parseStructure($sampleText);

        $this->assertTrue($parsed['detected_from_text']);
        $this->assertTrue($parsed['has_weights']);
        $this->assertCount(2, $parsed['components']);

        $this->assertSame(60.0, $parsed['components'][0]['weight']);
        $this->assertSame(40.0, $parsed['components'][1]['weight']);
        $this->assertSame(0.6, $parsed['components'][0]['criteria'][0]['weight']);
        $this->assertSame(0.4, $parsed['components'][1]['criteria'][0]['weight']);

        $questions = $parsed['components'][0]['criteria'][0]['questions'];
        $this->assertNotEmpty($questions);
        $this->assertTrue($questions[0]['is_auto_generated']);
        $this->assertStringContainsString('percakapan', strtolower($questions[0]['question_text']));
    }

    public function test_parser_applies_equal_weighting_to_criteria_when_not_present_in_document(): void
    {
        $parser = new BanPdmDocumentParserService;

        $sampleText = <<<'TEXT'
        Komponen 1: Layanan Pembelajaran Anak Usia Dini
        Butir 1.1: Pendidik menyediakan dukungan sosial emosional bagi anak usia dini
        Butir 1.2: Pendidik memfasilitasi stimulasi bermain sambil belajar yang bermakna
        TEXT;

        $parsed = $parser->parseStructure($sampleText);

        $this->assertFalse($parsed['has_weights']);
        $this->assertSame('equal_weighting', $parsed['weight_mode']);
        $this->assertCount(1, $parsed['components']);
        $this->assertNull($parsed['components'][0]['weight']);
        $this->assertSame(0.5, $parsed['components'][0]['criteria'][0]['weight']);
        $this->assertSame(0.5, $parsed['components'][0]['criteria'][1]['weight']);
        $this->assertNotEmpty($parsed['components'][0]['criteria'][0]['questions']);
    }

    public function test_parser_extracts_official_ia_2024_components_butir_subindicators_and_evidence(): void
    {
        $parser = new BanPdmDocumentParserService;

        $ia2024Sample = <<<'TEXT'
        Komponen 1. Kinerja Pendidik dalam Mengelola Proses Pembelajaran yang Berpusat pada Peserta Didik
        Komponen 1 terdiri dari 2 butir:
        Butir 1 Pendidik menyediakan dukungan sosial emosional bagi peserta didik dalam proses pembelajaran
        Butir 2 Pendidik mengelola kelas untuk menciptakan suasana belajar yang aman dan nyaman
        Catatan: Redaksi butir sesuai Kepmendikbudristek No. 246/O/2024.

        Tabel 1. Rekap Indikator dan Subindikator untuk Butir 1
        1.1.1 Interaksi yang setara dan saling menghargai
        1. Terjadi percakapan bermakna antara guru dan murid dalam proses belajar
        2. Interaksi antara guru dan murid menggunakan diksi/kosakata yang menghargai
        Indikator 1.1.1. Interaksi guru dengan murid
        E. Bukti
        Bukti dapat berupa: 1. Hasil observasi proses pembelajaran 2. Hasil wawancara dengan minimal 5 orang murid 3. Bukti lain yang relevan

        Tabel 2. Rekap Indikator dan Subindikator untuk Butir 2
        1.2.1 Kesepakatan kelas partisipatif
        1. Kesepakatan kelas disusun secara partisipatif bersama murid
        Indikator 1.2.1. Kesepakatan kelas
        E. Bukti
        Bukti dapat berupa: 1. Telaah dokumen/dokumentasi 2. Hasil observasi kelas

        Komponen 2. Kepemimpinan Kepala Satuan Pendidikan
        Komponen 2 terdiri atas 1 butir:
        Butir 3 Kepala satuan pendidikan menerapkan budaya refleksi untuk perbaikan pembelajaran
        Tabel 3. Rekap Rubrik Instrumen Akreditasi untuk Butir 3
        2.3.1 Budaya refleksi guru
        1. Tersedia jadwal refleksi kinerja pendidik secara rutin
        Indikator 2.3.1. Refleksi kinerja
        E. Bukti
        1. Dokumen supervisi kepala sekolah
        TEXT;

        $parsed = $parser->parseStructure($ia2024Sample);

        $this->assertTrue($parsed['detected_from_text']);
        $this->assertFalse($parsed['has_weights']);
        $this->assertSame('equal_weighting', $parsed['weight_mode']);
        $this->assertCount(2, $parsed['components']);
        $this->assertCount(2, $parsed['components'][0]['criteria']);
        $this->assertCount(1, $parsed['components'][1]['criteria']);

        // 3 criteria total -> Equal Weighting 1/3 = 0.3333
        $this->assertSame(0.3333, $parsed['components'][0]['criteria'][0]['weight']);
        $this->assertSame('C1', $parsed['components'][0]['criteria'][0]['code']);
        $this->assertSame('C3', $parsed['components'][1]['criteria'][0]['code']);

        // Questions built from Sub-indikator in Tabel 1..3
        $c1Questions = $parsed['components'][0]['criteria'][0]['questions'];
        $this->assertCount(2, $c1Questions);
        $this->assertSame(
            'Apakah terjadi percakapan bermakna antara guru dan murid dalam proses belajar?',
            $c1Questions[0]['question_text']
        );

        // Evidence extracted from E. Bukti
        $this->assertStringContainsString('Hasil observasi proses pembelajaran', (string) $parsed['components'][0]['criteria'][0]['required_document_note']);
        $this->assertStringContainsString('Dokumen supervisi kepala sekolah', (string) $parsed['components'][1]['criteria'][0]['required_document_note']);
    }

    public function test_saw_calculation_computes_accurate_preference_score_from_component_weights(): void
    {
        $user = User::factory()->create();

        $regulation = AssessmentRegulation::create([
            'title' => 'Test SAW BAN-PDM Component Fallback',
            'year' => 2025,
            'jenjang' => RegulationScope::Paud->value,
            'input_mode' => 'manual',
            'scoring_rules' => ['grade_a_min' => 91, 'grade_b_min' => 81, 'grade_c_min' => 71],
            'status' => RegulationStatus::Active,
            'is_active' => true,
            'uploaded_by' => $user->id,
        ]);

        $c1 = $regulation->components()->create(['code' => 'K-1', 'name' => 'Comp 1', 'weight' => 60, 'sort_order' => 1]);
        $k1 = $c1->criteria()->create(['code' => 'C1', 'title' => 'Crit 1', 'sort_order' => 1]);
        $q1 = $k1->questions()->create(['question_text' => 'Q1?', 'sort_order' => 1]);

        $c2 = $regulation->components()->create(['code' => 'K-2', 'name' => 'Comp 2', 'weight' => 40, 'sort_order' => 2]);
        $k2 = $c2->criteria()->create(['code' => 'C2', 'title' => 'Crit 2', 'sort_order' => 1]);
        $q2 = $k2->questions()->create(['question_text' => 'Q2?', 'sort_order' => 1]);

        $saw = new SawCalculationService;

        // Rating 4 (max) on Comp 1 (60%) + Rating 3 on Comp 2 (40%):
        // (4/4 * 0.60 + 3/4 * 0.40) * 100 = (0.60 + 0.30) * 100 = 90.0 -> Grade B (Baik)
        $result = $saw->calculateScore($regulation, [
            $q1->id => 4,
            $q2->id => 3,
        ]);

        $this->assertEquals(90.0, $result['final_score']);
        $this->assertSame('B (Baik)', $result['predicted_grade']['label']);
    }

    public function test_saw_matches_exact_thesis_table_5_and_6_equal_weighting_calculations(): void
    {
        $user = User::factory()->create();

        $regulation = AssessmentRegulation::create([
            'title' => 'IA 2024 DASMEN (14 Kriteria Equal Weighting)',
            'year' => 2025,
            'jenjang' => RegulationScope::Dasmen->value,
            'input_mode' => 'upload',
            'scoring_rules' => ['grade_a_min' => 91, 'grade_b_min' => 81, 'grade_c_min' => 71],
            'status' => RegulationStatus::Active,
            'is_active' => true,
            'uploaded_by' => $user->id,
        ]);

        // 3 Components containing 14 criteria (C1..C4, C5..C9, C10..C14), W_j = 0.0714 each
        $counts = [4, 5, 5];
        $globalIdx = 1;
        foreach ($counts as $cIdx => $critCount) {
            $component = $regulation->components()->create([
                'code' => 'K-'.($cIdx + 1),
                'name' => 'Komponen '.($cIdx + 1),
                'weight' => null,
                'sort_order' => $cIdx + 1,
            ]);

            for ($k = 1; $k <= $critCount; $k++) {
                $crit = $component->criteria()->create([
                    'code' => 'C'.$globalIdx,
                    'title' => 'Kriteria C'.$globalIdx,
                    'weight' => 0.0714,
                    'sort_order' => $k,
                ]);
                $crit->questions()->create([
                    'question_text' => 'Pertanyaan C'.$globalIdx.'?',
                    'scale_1_label' => 'Kurang',
                    'scale_2_label' => 'Cukup Baik',
                    'scale_3_label' => 'Baik',
                    'scale_4_label' => 'Sangat Baik',
                    'sort_order' => 1,
                ]);
                $globalIdx++;
            }
        }

        $saw = new SawCalculationService;

        // Alternatif A1 (SD) from Thesis Table 5: [3,4,2,3,4,2,3,4,2,2,3,3,2,2] -> sum(r_ij)=9.75 -> 69.615% (TT)
        $a1 = [
            'C1' => 3, 'C2' => 4, 'C3' => 2, 'C4' => 3, 'C5' => 4, 'C6' => 2, 'C7' => 3,
            'C8' => 4, 'C9' => 2, 'C10' => 2, 'C11' => 3, 'C12' => 3, 'C13' => 2, 'C14' => 2,
        ];
        $resA1 = $saw->calculateScoreFromCriterionValues($regulation, $a1);
        $this->assertEquals(69.615, $resA1['final_score']);
        $this->assertSame('Tidak Terakreditasi (TT)', $resA1['predicted_grade']['label']);

        // Alternatif A2 (SMP) from Thesis Table 5: [4,3,1,3,4,4,4,4,2,3,4,4,2,4] -> sum(r_ij)=11.5 -> 82.11% (B - Baik)
        $a2 = [
            'C1' => 4, 'C2' => 3, 'C3' => 1, 'C4' => 3, 'C5' => 4, 'C6' => 4, 'C7' => 4,
            'C8' => 4, 'C9' => 2, 'C10' => 3, 'C11' => 4, 'C12' => 4, 'C13' => 2, 'C14' => 4,
        ];
        $resA2 = $saw->calculateScoreFromCriterionValues($regulation, $a2);
        $this->assertEquals(82.11, $resA2['final_score']);
        $this->assertSame('B (Baik)', $resA2['predicted_grade']['label']);

        // Alternatif A3 (SMA) from Thesis Table 5: [2,1,3,4,2,2,2,4,2,4,3,4,3,3] -> sum(r_ij)=9.75 -> 69.615% (TT)
        $a3 = [
            'C1' => 2, 'C2' => 1, 'C3' => 3, 'C4' => 4, 'C5' => 2, 'C6' => 2, 'C7' => 2,
            'C8' => 4, 'C9' => 2, 'C10' => 4, 'C11' => 3, 'C12' => 4, 'C13' => 3, 'C14' => 3,
        ];
        $resA3 = $saw->calculateScoreFromCriterionValues($regulation, $a3);
        $this->assertEquals(69.615, $resA3['final_score']);
        $this->assertSame('Tidak Terakreditasi (TT)', $resA3['predicted_grade']['label']);

        // Grade C (Cukup Baik) check (all rating 3 -> 0.75 * 14 * 0.0714 * 100 = 74.97% -> C)
        $allThree = array_fill_keys(array_keys($a1), 3);
        $resC = $saw->calculateScoreFromCriterionValues($regulation, $allThree);
        $this->assertSame('C (Cukup Baik)', $resC['predicted_grade']['label']);
    }

    public function test_parser_relevance_validation_accepts_valid_ban_pdm_and_rejects_arbitrary_files(): void
    {
        $parser = new BanPdmDocumentParserService;

        $validText = <<<'TEXT'
        Instrumen Akreditasi BAN-PDM PAUD Tahun 2025
        Komponen 1. Kinerja Pendidik dalam Mengelola Proses Pembelajaran
        Butir 1. Pendidik menyediakan dukungan sosial emosional bagi peserta didik
        TEXT;

        $validResult = $parser->validateDocumentRelevance($validText);
        $this->assertTrue($validResult['is_valid']);
        $this->assertNull($validResult['reason']);
        $this->assertSame(1, $validResult['components_count']);
        $this->assertSame(1, $validResult['criteria_count']);

        $irrelevantText = <<<'TEXT'
        JADWAL PENELITIAN DAN TUGAS AKHIR
        1. Bimbingan bab 1: 15 Februari 2026
        2. Pengambilan data lapangan: 10 April 2026
        TEXT;

        $irrelevantResult = $parser->validateDocumentRelevance($irrelevantText);
        $this->assertFalse($irrelevantResult['is_valid']);
        $this->assertNotNull($irrelevantResult['reason']);
        $this->assertStringContainsString('kata kunci/istilah akreditasi', $irrelevantResult['reason']);

        $emptyComponentsText = <<<'TEXT'
        Pedoman Akreditasi dan Instrumen BAN-PDM untuk Guru dan Pendidik di Sekolah.
        Ini adalah dokumen pengantar umum tanpa rincian nomor butir penilaian sama sekali.
        TEXT;

        $emptyCompResult = $parser->validateDocumentRelevance($emptyComponentsText);
        $this->assertFalse($emptyCompResult['is_valid']);
        $this->assertStringContainsString('penanda hierarki Komponen', $emptyCompResult['reason']);
    }

    public function test_parser_caps_autogenerated_questions_to_maximum_of_five_per_criterion(): void
    {
        $parser = new BanPdmDocumentParserService;

        // IA 2024 sample with 8 sub-indicators for Butir 1
        $sampleTextWithManySubindicators = <<<'TEXT'
        Komponen 1. Kinerja Pendidik dalam Mengelola Proses Pembelajaran
        Butir 1 Pendidik memfasilitasi pembelajaran aktif dan partisipatif

        Tabel 1. Rekap Indikator dan Subindikator untuk Butir 1
        1.1.1 Sub-indikator Pembelajaran
        1. Subindikator pertama: Interaksi aktif di kelas
        2. Subindikator kedua: Pendidik memberi umpan balik
        3. Subindikator ketiga: Pendidik memfasilitasi kerja kelompok
        4. Subindikator keempat: Pendidik menggunakan media pembelajaran
        5. Subindikator kelima: Pendidik melibatkan murid dalam diskusi
        6. Subindikator keenam: Pendidik membimbing peserta didik yang kesulitan
        7. Subindikator ketujuh: Pendidik mengevaluasi pemahaman berkala
        8. Subindikator kedelapan: Pendidik memberikan asesmen formatif
        Indikator 1.1.1. Penjelasan lebih lanjut
        E. Bukti
        1. Dokumentasi rencana pembelajaran dan modul ajar
        TEXT;

        $parsed = $parser->parseStructure($sampleTextWithManySubindicators);

        $this->assertTrue($parsed['detected_from_text']);
        $this->assertCount(1, $parsed['components']);
        $this->assertCount(1, $parsed['components'][0]['criteria']);

        $questions = $parsed['components'][0]['criteria'][0]['questions'];

        // Must be capped at exactly 5 questions (out of 8 extracted sub-indicators)
        $this->assertCount(5, $questions);
        $this->assertCount(BanPdmDocumentParserService::MAX_AUTOGENERATED_QUESTIONS_PER_CRITERION, $questions);

        // First 5 sub-indicators should be preserved in order
        $this->assertStringContainsString('pertama', $questions[0]['question_text']);
        $this->assertStringContainsString('kelima', $questions[4]['question_text']);
        foreach ($questions as $q) {
            $this->assertTrue($q['is_auto_generated']);
        }
    }

    public function test_saw_recommendations_formats_scores_and_gaps_with_single_decimal_digit(): void
    {
        $user = User::factory()->create();

        $regulation = AssessmentRegulation::create([
            'title' => 'Pedoman Format Desimal Uji',
            'jenjang' => Jenjang::Sd,
            'year' => 2026,
            'is_active' => true,
            'uploaded_by' => $user->id,
            'scoring_rules' => [
                'grade_a_min' => 91,
                'grade_b_min' => 81,
                'grade_c_min' => 71,
            ],
        ]);

        $saw = new SawCalculationService;

        // Score 46.354% (TT) -> headline should have '46.4%' and 1-decimal gap to 71 (24.6 poin)
        $recTT = $saw->generateRecommendations($regulation, [
            'final_score' => 46.354,
            'predicted_grade' => ['label' => 'Tidak Terakreditasi (TT)'],
            'criteria_scores' => [],
        ], collect());

        $this->assertStringContainsString('46.4%', $recTT['headline']);
        $this->assertStringContainsString('24.6 poin', $recTT['headline']);
        $this->assertStringNotContainsString('46.354%', $recTT['headline']);

        // Score 85.678% (B) -> headline should have '85.7%' and gap to 91 (5.3 poin)
        $recB = $saw->generateRecommendations($regulation, [
            'final_score' => 85.678,
            'predicted_grade' => ['label' => 'B (Baik)'],
            'criteria_scores' => [],
        ], collect());

        $this->assertStringContainsString('85.7%', $recB['headline']);
        $this->assertStringContainsString('5.3 poin', $recB['headline']);
        $this->assertStringNotContainsString('85.678%', $recB['headline']);
    }
}
