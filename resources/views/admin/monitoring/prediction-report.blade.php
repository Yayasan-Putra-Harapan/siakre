@php
    $schoolName = $prediction->schoolUnit?->displayName()
        ?: ($prediction->operator?->effectiveSchoolName() ?? $prediction->title);
    $jenjangLabel = $prediction->jenjang?->label() ?? '-';
    $scopeLabel = $prediction->jenjang?->regulationScope()->label() ?? '-';
    $simulationDate = $prediction->calculated_at ?? $prediction->submitted_to_admin_at ?? $prediction->created_at;
    $regulationTitle = $prediction->regulation_title_snapshot ?: ($regulation->title ?? 'Pedoman BAN-PDM');
    $regulationYear = $prediction->regulation_year_snapshot ?: ($regulation->year ?? '-');
    $syncBadge = $prediction->adminSyncBadge();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Rekap Hasil &amp; Evaluasi Diri #{{ $prediction->id }} - {{ $schoolName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm;
        }
        body {
            background: #eef4ff;
            background-image: none;
            color: #0f172a;
        }
        .report-sheet {
            max-width: 210mm;
            margin: 0 auto;
            background: #ffffff;
        }
        @media print {
            body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .report-sheet {
                max-width: none !important;
                width: 100% !important;
                box-shadow: none !important;
                border: none !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .avoid-break {
                break-inside: avoid;
                page-break-inside: avoid;
            }
            thead {
                display: table-header-group;
            }
            tr {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body class="font-sans antialiased py-6 px-4 sm:px-6" @if (!empty($autoPrint)) onload="window.print()" @endif>

    <!-- Action Toolbar (Hidden When Printing/Saving as PDF) -->
    <div class="no-print max-w-[210mm] mx-auto mb-4 flex flex-wrap items-center justify-between gap-3 bg-white border border-[#C9DCFE] rounded-2xl px-5 py-3.5 shadow-sm">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.monitoring.prediction.show', $prediction) }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-[#DCE5F6] bg-[#F5F8FE] hover:bg-[#EEF4FF] text-xs font-bold text-[#051847] transition">
                <span>&larr;</span>
                <span>Kembali</span>
            </a>
        </div>

        <button type="button"
                onclick="window.print()"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#051847] hover:bg-[#1B4CB8] text-white text-xs font-extrabold shadow-sm transition cursor-pointer">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
            </svg>
            <span>Cetak / Simpan PDF</span>
        </button>
    </div>

    <!-- Printable A4 Report Sheet -->
    <article class="report-sheet rounded-2xl border border-[#DCE5F6] shadow-lg p-7 sm:p-10 space-y-6">

        <!-- Official Kop Surat Yayasan Putra Harapan -->
        <header class="pb-5 border-b-2 border-[#051847] flex items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/logo-putra-harapan.png') }}"
                     alt="Logo Yayasan Putra Harapan"
                     class="w-14 h-14 object-contain shrink-0">
                <div>
                    <p class="text-[10px] font-extrabold uppercase tracking-[0.16em] text-[#1B4CB8]">
                        Lembaga Pengembangan Anak Yayasan Putra Harapan
                    </p>
                    <h1 class="text-lg sm:text-xl font-extrabold text-[#051847] leading-tight mt-0.5">
                        LAPORAN REKAP HASIL SIMULASI &amp; EVALUASI DIRI AKREDITASI
                    </h1>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Sistem Pengarsipan &amp; Prediksi Akreditasi BAN-PDM (SIAKRE) &mdash; Rekapitulasi Administrator
                    </p>
                </div>
            </div>

            <div class="text-right shrink-0">
                <span class="inline-block px-3 py-1 rounded-lg bg-[#051847] text-white font-mono font-bold text-xs">
                    ID #{{ $prediction->id }}
                </span>
                <p class="text-[10px] text-slate-400 mt-1">Tahun Ajaran {{ $prediction->academic_year ?? '2025/2026' }}</p>
            </div>
        </header>

        <!-- Identitas Lembaga, Tanggal Simulasi & Pedoman -->
        <section class="avoid-break rounded-xl border border-[#DCE5F6] bg-[#F8FAFC] p-4 sm:p-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2.5 text-xs">
                <div class="flex justify-between gap-3 border-b border-slate-200/70 pb-1.5">
                    <span class="text-slate-500 font-medium">ID Riwayat &amp; Hasil</span>
                    <strong class="text-[#051847] font-mono">#{{ $prediction->id }} &bull; {{ $prediction->title }}</strong>
                </div>
                <div class="flex justify-between gap-3 border-b border-slate-200/70 pb-1.5">
                    <span class="text-slate-500 font-medium">Lembaga / Satuan Pendidikan</span>
                    <strong class="text-[#051847] text-right">
                        {{ $schoolName }} ({{ $jenjangLabel }})
                        @if ($prediction->operator?->npsn)
                            &bull; NPSN: {{ $prediction->operator->npsn }}
                        @endif
                    </strong>
                </div>
                <div class="flex justify-between gap-3 border-b border-slate-200/70 pb-1.5">
                    <span class="text-slate-500 font-medium">Tanggal Simulasi</span>
                    <strong class="text-[#051847]">{{ $simulationDate?->translatedFormat('d F Y, H:i') ?? '-' }} WIB</strong>
                </div>
                <div class="flex justify-between gap-3 border-b border-slate-200/70 pb-1.5">
                    <span class="text-slate-500 font-medium">Operator Sekolah</span>
                    <strong class="text-[#051847]">{{ $prediction->operator?->name ?? '-' }}</strong>
                </div>
                <div class="sm:col-span-2 flex flex-wrap justify-between gap-3 pt-0.5">
                    <span class="text-slate-500 font-medium">Pedoman BAN-PDM yang Digunakan</span>
                    <strong class="text-[#051847]">
                        {{ $regulationTitle }} (Tahun {{ $regulationYear }} &bull; Lingkup {{ $scopeLabel }})
                    </strong>
                </div>
            </div>
        </section>

        <!-- Ringkasan Hasil Simulasi & Status Dokumen -->
        <section class="avoid-break grid grid-cols-2 sm:grid-cols-5 gap-3 text-center">
            <div class="p-3 rounded-xl border border-[#C9DCFE] bg-[#EEF4FF]/60">
                <span class="block text-[10px] font-bold uppercase text-slate-500">Skor Simulasi SAW</span>
                <span class="text-xl font-extrabold text-[#051847] font-mono mt-0.5 block">
                    {{ $prediction->final_score ? round((float) $prediction->final_score) : '-' }}
                </span>
            </div>
            <div class="p-3 rounded-xl border border-[#C9DCFE] bg-[#EEF4FF]/60">
                <span class="block text-[10px] font-bold uppercase text-slate-500">Predikat</span>
                <span class="text-sm font-extrabold text-[#1B4CB8] mt-1 block">
                    {{ $prediction->predicted_grade ?: 'Estimasi' }}
                </span>
            </div>
            <div class="p-3 rounded-xl border border-slate-200 bg-white">
                <span class="block text-[10px] font-bold uppercase text-slate-500">Total Berkas</span>
                <span class="text-xl font-extrabold text-slate-800 font-mono mt-0.5 block">{{ $statusCounts['total'] }}</span>
            </div>
            <div class="p-3 rounded-xl border border-emerald-200 bg-emerald-50/50">
                <span class="block text-[10px] font-bold uppercase text-emerald-700">Valid (ACC)</span>
                <span class="text-xl font-extrabold text-emerald-700 font-mono mt-0.5 block">{{ $statusCounts['valid'] }}</span>
            </div>
            <div class="p-3 rounded-xl border border-rose-200 bg-rose-50/50">
                <span class="block text-[10px] font-bold uppercase text-rose-700">Revisi / Menunggu</span>
                <span class="text-xl font-extrabold text-rose-700 font-mono mt-0.5 block">
                    {{ $statusCounts['revisi'] }} / {{ $statusCounts['menunggu'] }}
                </span>
            </div>
        </section>

        <!-- Rincian Jawaban Evaluasi Diri (Self-Assessment) & Status Dokumen per Komponen -->
        <section class="space-y-5">
            @foreach ($components as $index => $comp)
                @php
                    $compId = $comp->id ?? null;
                    $compDocs = $compId ? $documentsByComponentId->get($compId, collect()) : collect();
                    if ($compDocs->isEmpty() && isset($comp->name)) {
                        $compDocs = $documentsByComponentName->get($comp->name, collect());
                    }
                    $compAnswers = $compId ? $answersByComponentId->get($compId, collect()) : collect();
                @endphp

                <div class="rounded-xl border border-slate-300 overflow-hidden space-y-0">
                    <div class="px-4 py-2.5 bg-[#051847] text-white flex items-start justify-between gap-6">
                        <h2 class="text-xs sm:text-sm font-extrabold max-w-[65%] leading-snug">
                            Bagian {{ $index + 1 }}: {{ $comp->name ?? 'Komponen Penilaian' }}
                        </h2>
                        <span class="text-[11px] font-mono text-[#C9DCFE] shrink-0 whitespace-nowrap text-right">
                            {{ $compAnswers->count() }} Jawaban &bull; {{ $compDocs->count() }} Dokumen
                        </span>
                    </div>

                    <!-- Jawaban Evaluasi Diri (Self-Assessment) -->
                    <div class="p-4 space-y-2 border-b border-slate-200">
                        <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-[#051847]">
                            Jawaban Evaluasi Diri (Self-Assessment)
                        </h3>

                        @if ($compAnswers->isEmpty())
                            <p class="text-xs text-slate-500 italic">
                                {{ ($comp instanceof \App\Models\RegulationComponent && $comp->criteria->isEmpty())
                                    ? $comp->resolvedEmptyCriteriaNote()
                                    : 'Belum ada jawaban evaluasi diri pada bagian ini.' }}
                            </p>
                        @else
                            <table class="w-full text-left text-[11px] border-collapse border border-slate-200">
                                <thead>
                                    <tr class="bg-slate-100 text-slate-600 uppercase text-[10px]">
                                        <th class="py-2 px-2.5 border border-slate-200 w-14">Kode</th>
                                        <th class="py-2 px-2.5 border border-slate-200">Kriteria &amp; Pertanyaan Evaluasi</th>
                                        <th class="py-2 px-2.5 border border-slate-200 text-center w-20">Nilai</th>
                                        <th class="py-2 px-2.5 border border-slate-200 w-1/3">Catatan Evaluasi Diri</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($compAnswers as $ans)
                                        <tr>
                                            <td class="py-2 px-2.5 border border-slate-200 font-mono font-bold align-top">
                                                {{ $ans->criterion?->code ?: '-' }}
                                            </td>
                                            <td class="py-2 px-2.5 border border-slate-200 align-top">
                                                <p class="font-bold text-slate-900">{{ $ans->criterion?->title ?? 'Indikator Standar' }}</p>
                                                @if ($ans->question?->question_text)
                                                    <p class="text-slate-600 mt-0.5">{{ $ans->question->question_text }}</p>
                                                @endif
                                            </td>
                                            <td class="py-2 px-2.5 border border-slate-200 text-center font-mono font-extrabold align-top">
                                                {{ $ans->rating }}/4
                                            </td>
                                            <td class="py-2 px-2.5 border border-slate-200 text-slate-600 align-top">
                                                {{ $ans->notes ?: '-' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </div>

                    <!-- Status Dokumen & Catatan Admin -->
                    <div class="p-4 space-y-2 bg-slate-50/40">
                        <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-[#051847]">
                            Status Dokumen &amp; Catatan Admin
                        </h3>

                        @if ($compDocs->isEmpty())
                            <p class="text-xs text-slate-500 italic">
                                {{ ($comp instanceof \App\Models\RegulationComponent && $comp->criteria->isEmpty())
                                    ? $comp->resolvedEmptyCriteriaNote()
                                    : 'Tidak ada berkas dokumen pada bagian ini.' }}
                            </p>
                        @else
                            <table class="w-full text-left text-[11px] border-collapse border border-slate-200 bg-white">
                                <thead>
                                    <tr class="bg-slate-100 text-slate-600 uppercase text-[10px]">
                                        <th class="py-2 px-2.5 border border-slate-200">Judul / Nama Dokumen</th>
                                        <th class="py-2 px-2.5 border border-slate-200 w-28 text-center">Status Dokumen</th>
                                        <th class="py-2 px-2.5 border border-slate-200 w-2/5">Catatan Admin</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($compDocs as $doc)
                                        <tr>
                                            <td class="py-2 px-2.5 border border-slate-200 align-top">
                                                <p class="font-bold text-slate-900">{{ $doc->document_title ?: $doc->file_name }}</p>
                                                <p class="text-[10px] text-slate-500">
                                                    {{ $doc->file_name }} &bull; Diunggah: {{ $doc->created_at->format('d M Y, H:i') }}
                                                </p>
                                            </td>
                                            <td class="py-2 px-2.5 border border-slate-200 text-center font-bold align-top">
                                                {{ $doc->status->label() }}
                                            </td>
                                            <td class="py-2 px-2.5 border border-slate-200 text-slate-700 align-top whitespace-pre-line">
                                                {{ $doc->admin_notes ?: '-' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </div>
                </div>
            @endforeach
        </section>

        <!-- Footer Pengesahan / Metadata Cetak -->
        <footer class="avoid-break pt-4 border-t border-slate-300 flex flex-col sm:flex-row sm:items-end justify-between gap-4 text-[11px] text-slate-500">
            <div>
                <p>Status Verifikasi Keseluruhan: <strong class="text-slate-800">{{ $syncBadge['label'] }}</strong></p>
                <p>Dicetak pada {{ now()->translatedFormat('d F Y, H:i') }} WIB oleh {{ $printedBy ?? 'Administrator Yayasan' }}</p>
            </div>
            <div class="text-left sm:text-right">
                <p class="font-bold text-[#051847]">SIAKRE &mdash; Yayasan Putra Harapan</p>
                <p>Dokumen rekapitulasi resmi hasil simulasi &amp; evaluasi diri</p>
            </div>
        </footer>
    </article>

</body>
</html>
