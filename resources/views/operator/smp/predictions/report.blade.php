@php
    $opUnit = $operator->resolvedSchoolUnit();
    $opJenjang = $opUnit?->jenjang ?? $operator->jenjang ?? \App\Enums\Jenjang::Sd;
    $opTheme = $opJenjang->themeColors();
    $opLogo = $opJenjang->logoPath();
    $schoolName = $opUnit?->displayName() ?? $operator->effectiveSchoolName();
    $scopeLabel = $opJenjang->regulationScope()->label();
    $breakdown = $prediction->saw_breakdown ?? [];
    $recommendations = $prediction->recommendations ?? [];
    $syncBadge = $prediction->adminSyncBadge();
    $components = $regulation?->components->sortBy('sort_order')->values() ?? collect();
    $simulationDate = $prediction->calculated_at ?? $prediction->created_at;
    $rawScore = min(100, max(0, (float) $prediction->final_score));
    $scorePctFormatted = (string) round($rawScore);

    $headlineText = $recommendations['headline'] ?? ('Skor Akhir: ' . $scorePctFormatted);
    $headlineText = preg_replace_callback('/\b(\d+(?:\.\d+)?)\s*%/', static function (array $matches): string {
        return (string) round((float) $matches[1]);
    }, (string) $headlineText);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Rekap Nilai &amp; Saran Perbaikan #{{ $prediction->id }} - {{ $schoolName }}</title>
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
            background: #f8fafc;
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
    <div class="no-print max-w-[210mm] mx-auto mb-4 flex flex-wrap items-center justify-between gap-3 bg-white border border-slate-200 rounded-2xl px-5 py-3.5 shadow-sm">
        <div class="flex items-center gap-3">
            <a href="{{ route('operator.predictions.show', $prediction) }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-bold text-slate-700 transition">
                <span>&larr;</span>
                <span>Kembali ke Hasil</span>
            </a>
            <span class="text-xs text-slate-600">
                Gunakan tombol Cetak lalu pilih <strong>Save as PDF / Simpan sebagai PDF</strong>.
            </span>
        </div>

        <button type="button"
                onclick="window.print()"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-white text-xs font-extrabold shadow-sm transition cursor-pointer hover:opacity-95"
                style="background-color: {{ $opTheme['primary'] }};">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
            </svg>
            <span>Cetak / Simpan PDF</span>
        </button>
    </div>

    <!-- Printable A4 Report Sheet -->
    <article class="report-sheet rounded-2xl border border-slate-200 shadow-lg p-7 sm:p-10 space-y-6">

        <!-- Header Sekolah & Yayasan -->
        <header class="pb-5 border-b-2 flex items-center justify-between gap-4" style="border-color: {{ $opTheme['dark'] }};">
            <div class="flex items-center gap-4">
                <img src="{{ $opLogo }}"
                     alt="Logo {{ $schoolName }}"
                     class="w-14 h-14 object-contain shrink-0 rounded-lg">
                <div>
                    <p class="text-[10px] font-extrabold uppercase tracking-[0.16em]" style="color: {{ $opTheme['dark'] }};">
                        {{ $schoolName }} &bull; Yayasan Putra Harapan
                    </p>
                    <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 leading-tight mt-0.5">
                        LAPORAN REKAP NILAI SIMULASI &amp; SARAN PERBAIKAN
                    </h1>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Sistem Pengarsipan &amp; Prediksi Akreditasi BAN-PDM Metode SAW (SIAKRE)
                    </p>
                </div>
            </div>

            <div class="text-right shrink-0">
                <span class="inline-block px-3 py-1 rounded-lg text-white font-mono font-bold text-xs"
                      style="background-color: {{ $opTheme['dark'] }};">
                    ID #{{ $prediction->id }}
                </span>
                <p class="text-[10px] text-slate-400 mt-1">Tahun Ajaran {{ $prediction->academic_year ?? '2025/2026' }}</p>
            </div>
        </header>

        <!-- Identitas Sesi Riwayat, Lembaga, Tanggal & Pedoman -->
        <section class="avoid-break rounded-xl border border-slate-200 bg-slate-50 p-4 sm:p-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2.5 text-xs">
                <div class="flex justify-between gap-3 border-b border-slate-200/70 pb-1.5">
                    <span class="text-slate-500 font-medium">ID Riwayat &amp; Hasil</span>
                    <strong class="text-slate-900 font-mono">#{{ $prediction->id }} &bull; {{ $prediction->title }}</strong>
                </div>
                <div class="flex justify-between gap-3 border-b border-slate-200/70 pb-1.5">
                    <span class="text-slate-500 font-medium">Lembaga / Satuan Pendidikan</span>
                    <strong class="text-slate-900 text-right">
                        {{ $schoolName }} ({{ $opJenjang->label() }})
                        @if ($operator->npsn)
                            &bull; NPSN: {{ $operator->npsn }}
                        @endif
                    </strong>
                </div>
                <div class="flex justify-between gap-3 border-b border-slate-200/70 pb-1.5">
                    <span class="text-slate-500 font-medium">Tanggal Simulasi</span>
                    <strong class="text-slate-900">{{ $simulationDate?->translatedFormat('d F Y, H:i') ?? '-' }} WIB</strong>
                </div>
                <div class="flex justify-between gap-3 border-b border-slate-200/70 pb-1.5">
                    <span class="text-slate-500 font-medium">Status Verifikasi Admin</span>
                    <strong class="text-slate-900">{{ $syncBadge['label'] }}</strong>
                </div>
                <div class="sm:col-span-2 flex flex-wrap justify-between gap-3 pt-0.5">
                    <span class="text-slate-500 font-medium">Pedoman BAN-PDM yang Digunakan</span>
                    <strong class="text-slate-900">
                        {{ $prediction->regulation_title_snapshot }} (Tahun {{ $prediction->regulation_year_snapshot }} &bull; Lingkup {{ $scopeLabel }})
                    </strong>
                </div>
            </div>
        </section>

        <!-- Ringkasan Skor & Predikat -->
        <section class="avoid-break rounded-xl border border-slate-200 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white">
            <div class="space-y-1 max-w-lg">
                <p class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Ringkasan Hasil Simulasi</p>
                <p class="text-sm font-extrabold text-slate-900">{{ $headlineText }}</p>
                @if (!empty($recommendations['summary']))
                    <p class="text-xs text-slate-600 leading-relaxed">{{ $recommendations['summary'] }}</p>
                @endif
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <div class="px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-center">
                    <span class="block text-[10px] font-bold uppercase text-slate-500">Skor Akhir</span>
                    <span class="text-2xl font-extrabold font-mono text-slate-900">{{ $scorePctFormatted }}</span>
                </div>
                <div class="px-4 py-2.5 rounded-xl border text-center text-white" style="background-color: {{ $opTheme['dark'] }};">
                    <span class="block text-[10px] font-bold uppercase text-white/80">Predikat</span>
                    <span class="text-base font-extrabold mt-0.5 block">{{ $prediction->predicted_grade ?: 'Estimasi' }}</span>
                </div>
            </div>
        </section>

        <!-- Rincian Nilai & Status Dokumen -->
        <section class="space-y-4">
            <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider border-b border-slate-200 pb-2">
                Rincian Nilai &amp; Status Dokumen
            </h2>

            @foreach ($components as $cIdx => $comp)
                @php
                    $compDocs = $documentsByComponent->get($comp->id, collect());
                @endphp
                <div class="rounded-xl border border-slate-300 overflow-hidden">
                    <div class="px-4 py-2.5 bg-slate-100 border-b border-slate-300 flex items-start justify-between gap-6">
                        <h3 class="text-xs font-extrabold text-slate-900 max-w-[65%] leading-snug">
                            Bagian {{ $cIdx + 1 }}: {{ $comp->name }}
                        </h3>
                        <span class="text-[11px] text-slate-600 font-semibold shrink-0 whitespace-nowrap text-right">
                            {{ $comp->criteria->isEmpty() && $compDocs->isEmpty() ? 'Tanpa Kriteria' : $compDocs->count() . ' Dokumen' }}
                        </span>
                    </div>

                    @if ($comp->criteria->isEmpty())
                        <div class="p-3.5 bg-slate-50/70 text-[11px] text-slate-600 italic">
                            {{ $comp->resolvedEmptyCriteriaNote() }}
                        </div>
                    @else
                        <!-- Tabel Rincian Nilai Kriteria -->
                        <table class="w-full text-left text-[11px] border-collapse">
                            <thead>
                                <tr class="bg-slate-50 text-slate-600 uppercase text-[10px] border-b border-slate-200">
                                    <th class="py-2 px-3 w-16">Kode</th>
                                    <th class="py-2 px-3">Kriteria</th>
                                    <th class="py-2 px-3 text-center w-16">Nilai</th>
                                    <th class="py-2 px-3 text-center w-16">Bobot</th>
                                    <th class="py-2 px-3 text-right w-24">Kontribusi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @foreach ($comp->criteria as $crit)
                                    @php
                                        $cScore = $breakdown['criteria_scores'][$crit->id] ?? null;
                                    @endphp
                                    <tr>
                                        <td class="py-2 px-3 font-mono font-bold text-slate-800 align-top whitespace-nowrap">
                                            {{ $crit->code ?: $crit->sort_order }}
                                        </td>
                                        <td class="py-2 pl-3 pr-5 text-slate-800 align-top leading-relaxed">{{ $crit->title }}</td>
                                        <td class="py-2 px-3 text-center font-bold align-top whitespace-nowrap">
                                            {{ isset($cScore['avg_rating']) ? number_format((float) $cScore['avg_rating'], 1) : '-' }}
                                        </td>
                                        <td class="py-2 px-3 text-center font-mono align-top whitespace-nowrap">
                                            {{ isset($cScore['weight']) ? number_format((float) $cScore['weight'], 2) : '-' }}
                                        </td>
                                        <td class="py-2 px-3 text-right font-mono font-bold text-emerald-700 align-top whitespace-nowrap">
                                            {{ isset($cScore['weighted_contribution']) ? number_format((float) $cScore['weighted_contribution'], 1).'%' : '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <!-- Status Dokumen pada Bagian Ini -->
                        <div class="p-3.5 bg-slate-50/70 border-t border-slate-200 space-y-2">
                            <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Status Dokumen Pendukung</p>
                            @if ($compDocs->isEmpty())
                                <p class="text-[11px] text-slate-400 italic">Belum ada dokumen terpasang pada bagian ini.</p>
                        @else
                            <table class="w-full text-left text-[11px] border-collapse border border-slate-200 bg-white">
                                <thead>
                                    <tr class="bg-slate-100 text-slate-600 uppercase text-[10px]">
                                        <th class="py-1.5 px-2.5 border border-slate-200">Nama File</th>
                                        <th class="py-1.5 px-2.5 border border-slate-200 w-28 text-center">Status</th>
                                        <th class="py-1.5 px-2.5 border border-slate-200 w-2/5">Catatan Admin</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($compDocs as $doc)
                                        <tr>
                                            <td class="py-1.5 px-2.5 border border-slate-200 font-semibold text-slate-900 align-top">
                                                {{ $doc->file_name }}
                                            </td>
                                            <td class="py-1.5 px-2.5 border border-slate-200 text-center font-bold align-top">
                                                {{ $doc->status->label() }}
                                            </td>
                                            <td class="py-1.5 px-2.5 border border-slate-200 text-slate-600 align-top whitespace-pre-line">
                                                {{ $doc->admin_notes ?: '-' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </section>

        <!-- Saran Perbaikan dari Sistem -->
        <section class="avoid-break space-y-3">
            <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider border-b border-slate-200 pb-2">
                Saran Perbaikan dari Sistem
            </h2>

            @if (empty($recommendations['items']))
                <p class="text-xs text-slate-500 italic">Tidak ada saran perbaikan tambahan.</p>
            @else
                <div class="space-y-2.5">
                    @foreach ($recommendations['items'] as $item)
                        @php
                            $isHigh = ($item['priority'] ?? 'medium') === 'high';
                            $priorityLabel = $isHigh ? 'Prioritas' : (($item['priority'] ?? '') === 'low' ? 'Baik' : 'Saran');
                            $adviceText = preg_replace_callback('/\b(\d+)\.(\d{2,})\b/', static function (array $matches): string {
                                return number_format((float) ($matches[1] . '.' . $matches[2]), 1);
                            }, (string) ($item['advice'] ?? ''));
                            $adviceText = preg_replace(
                                '/Skor rata-rata butir masih\s+(\d+(?:\.\d+)?)\/4(?:\.0)?\s*\(r_ij\s*=\s*\d+(?:\.\d+)?\)/i',
                                'Nilai kriteria ini masih rendah (rata-rata $1 dari nilai maksimal 4)',
                                (string) $adviceText
                            );
                            $adviceText = preg_replace(
                                '/Skor butir masih rendah\s*\(rata-rata\s*=\s*(\d+(?:\.\d+)?)\/4(?:\.0)?\)/i',
                                'Nilai kriteria ini masih rendah (rata-rata $1 dari nilai maksimal 4)',
                                (string) $adviceText
                            );
                            $adviceText = preg_replace(
                                '/Skor cukup baik\s*\((?:rata-rata\s*=\s*)?(\d+(?:\.\d+)?)\/4(?:\.0)?\)/i',
                                'Nilai kriteria ini sudah cukup baik (rata-rata $1 dari nilai maksimal 4)',
                                (string) $adviceText
                            );
                            $adviceText = preg_replace(
                                '/\(r_ij\s*=\s*(\d+(?:\.\d+)?)\)/i',
                                isset($item['avg_rating']) ? '(rata-rata ' . number_format((float) $item['avg_rating'], 1) . ' dari nilai maksimal 4)' : '(rata-rata $1)',
                                (string) $adviceText
                            );
                            $adviceText = preg_replace(
                                '/(\d+(?:\.\d+)?)\/4\.0\b/',
                                '$1 dari nilai maksimal 4',
                                (string) $adviceText
                            );
                        @endphp
                        <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/70 space-y-1">
                            <div class="flex items-center gap-2 text-[11px]">
                                <span class="px-2 py-0.5 rounded font-bold uppercase text-white {{ $isHigh ? 'bg-rose-600' : 'bg-slate-600' }}">
                                    {{ $priorityLabel }}
                                </span>
                                <span class="font-mono font-bold text-slate-800">{{ $item['criterion_code'] ?? '-' }}</span>
                                <span class="font-bold text-slate-900">&mdash; {{ $item['criterion_title'] ?? '' }}</span>
                            </div>
                            <p class="text-xs text-slate-700 leading-relaxed">{{ $adviceText }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <!-- Footer Cetak -->
        <footer class="avoid-break pt-4 border-t border-slate-300 flex flex-col sm:flex-row sm:items-end justify-between gap-4 text-[11px] text-slate-500">
            <div>
                <p>Operator Penanggung Jawab: <strong class="text-slate-800">{{ $operator->name }}</strong></p>
                <p>Dicetak pada {{ now()->translatedFormat('d F Y, H:i') }} WIB</p>
            </div>
            <div class="text-left sm:text-right">
                <p class="font-bold text-slate-900">SIAKRE &mdash; {{ $schoolName }}</p>
                <p>Yayasan Putra Harapan</p>
            </div>
        </footer>
    </article>

</body>
</html>
