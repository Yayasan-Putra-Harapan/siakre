@extends('layouts.admin')

@section('title', 'Review & Pengesahan Aturan BAN-PDM')
@section('page_title', 'Review & Pengesahan BAN-PDM')

@php
    $initialComponents = $regulation->components->map(function ($comp) {
        return [
            'code' => $comp->code ?? '',
            'name' => $comp->name,
            'weight' => $comp->weight !== null ? (string) ((float) $comp->weight) : '',
            'assessment_note' => $comp->assessment_note ?? '',
            'criteria' => $comp->criteria->map(function ($crit) {
                return [
                    'code' => $crit->code ?? '',
                    'title' => $crit->title,
                    'weight' => $crit->weight !== null ? (string) ((float) $crit->weight) : '',
                    'required_document_note' => $crit->required_document_note ?? '',
                    'questions' => $crit->questions->map(function ($q) {
                        return [
                            'question_text' => $q->question_text,
                            'is_auto_generated' => (bool) $q->is_auto_generated,
                        ];
                    })->values()->all(),
                ];
            })->values()->all(),
        ];
    })->values()->all();

    if (empty($initialComponents)) {
        $initialComponents = [
            [
                'code' => 'K-1',
                'name' => '',
                'weight' => '',
                'assessment_note' => '',
                'criteria' => [
                    [
                        'code' => 'C1',
                        'title' => '',
                        'weight' => '1.0000',
                        'required_document_note' => '',
                        'questions' => [
                            ['question_text' => '', 'is_auto_generated' => false],
                        ],
                    ],
                ],
            ],
        ];
    }

    $rules = $regulation->scoring_rules ?? [];
    $resolvedComponents = old('components', $initialComponents);
@endphp

@section('content')
    <div class="space-y-6"
         x-data="{
             showRawText: false,
             showSawSimulator: false,
             showSawFormula: false,
             showSimFormula: false,
             showNormalizeHelp: false,
             deletedComponents: [],
             gradeAMin: {{ (float) ($rules['grade_a_min'] ?? 91) }},
             gradeBMin: {{ (float) ($rules['grade_b_min'] ?? 81) }},
             gradeCMin: {{ (float) ($rules['grade_c_min'] ?? 71) }},
             components: (() => {
                 const globalSeenEv = new Set();
                 return @js($resolvedComponents).map(c => {
                     const criteria = (c.criteria || []).map(k => ({
                         ...k,
                         expanded: false,
                         deleted_questions: [],
                         weight: k.weight ?? '',
                         questions: (k.questions || []).map(q => ({
                             ...q,
                             sim_rating: parseFloat(q.sim_rating) || 4
                         }))
                     }));
                     const evidenceItems = [];
                     criteria.forEach((k, kIdx) => {
                         const keptParts = [];
                         String(k.required_document_note || '')
                             .split(/[;\r\n]+/)
                             .map(s => s.trim().replace(/[.;,]+$/, '').trim())
                             .filter(Boolean)
                             .forEach(item => {
                                 const key = item.toLowerCase().replace(/\s+/g, ' ');
                                 if (!globalSeenEv.has(key)) {
                                     globalSeenEv.add(key);
                                     evidenceItems.push({ text: item, crit_idx: kIdx });
                                     keptParts.push(item);
                                 }
                             });
                         k.required_document_note = keptParts.join('; ');
                     });
                     return {
                         ...c,
                         expanded: criteria.length === 0 && !String(c.assessment_note || '').trim(),
                         weight: c.weight ?? '',
                         assessment_note: c.assessment_note ?? '',
                         evidence_items: evidenceItems,
                         deleted_evidence: [],
                         deleted_criteria: [],
                         criteria
                     };
                 });
             })(),
             get totalCriteria() {
                 return this.components.reduce((sum, c) => sum + ((c.criteria || []).length), 0);
             },
             get sortedSimCriteria() {
                 const items = [];
                 this.components.forEach((comp, scIdx) => {
                     (comp.criteria || []).forEach((crit, skIdx) => {
                         items.push({ crit, comp, key: scIdx + '-' + skIdx });
                     });
                 });
                 return items.sort((a, b) => {
                     const codeA = (a.crit.code || '').trim();
                     const codeB = (b.crit.code || '').trim();
                     if (!codeA && !codeB) return 0;
                     if (!codeA) return 1;
                     if (!codeB) return -1;
                     return codeA.localeCompare(codeB, undefined, { numeric: true, sensitivity: 'base' });
                 });
             },
             get totalRawCriterionWeight() {
                 let total = 0;
                 this.components.forEach(c => {
                     (c.criteria || []).forEach(k => {
                         const val = parseFloat(k.weight);
                         if (!isNaN(val) && val > 0) {
                             total += val;
                         }
                     });
                 });
                 return total;
             },
             get emptyCritWeightCount() {
                 let count = 0;
                 this.components.forEach(c => {
                     (c.criteria || []).forEach(k => {
                         const val = parseFloat(k.weight);
                         if (k.weight === '' || k.weight === null || isNaN(val) || val <= 0) {
                             count++;
                         }
                     });
                 });
                 return count;
             },
             get totalRawComponentWeight() {
                 return this.components.reduce((sum, c) => {
                     const val = parseFloat(c.weight);
                     return sum + (!isNaN(val) && val > 0 ? val : 0);
                 }, 0);
             },
             get effectiveWeightModeLabel() {
                 if (this.totalRawCriterionWeight > 0) {
                     return this.isAllCriteriaSameWeight ? 'Equal Weighting (Asumsi Laplace)' : 'Bobot Kustom per Kriteria';
                 }
                 if (this.totalRawComponentWeight > 0) {
                     return 'Distribusi Bobot Komponen';
                 }
                 return 'Equal Weighting Otomatis (1 / N)';
             },
             normalizedCriterionWeight(crit, comp) {
                 if (this.totalRawCriterionWeight > 0) {
                     if (this.isAllCriteriaSameWeight) {
                         return Number((1 / Math.max(1, this.totalCriteria)).toFixed(4));
                     }
                     const allWeighted = this.emptyCritWeightCount === 0;
                     const isUnitSum = allWeighted && Math.abs(this.totalRawCriterionWeight - 1.0) <= 0.005;
                     const val = parseFloat(crit.weight);
                     if (isNaN(val) || val <= 0) {
                         return 0;
                     }
                     return isUnitSum ? val : (val / this.totalRawCriterionWeight);
                 }
                 if (this.totalRawComponentWeight > 0) {
                     const compVal = parseFloat(comp.weight);
                     if (isNaN(compVal) || compVal <= 0) {
                         return 0;
                     }
                     const compShare = compVal / this.totalRawComponentWeight;
                     return compShare / Math.max(1, (comp.criteria || []).length);
                 }
                 return Number((1 / Math.max(1, this.totalCriteria)).toFixed(4));
             },
             criterionNormalizedPct(crit, comp) {
                 return (this.normalizedCriterionWeight(crit, comp) * 100).toFixed(2);
             },
             componentNormalizedPct(comp) {
                 let pct = 0;
                 (comp.criteria || []).forEach(k => {
                     pct += this.normalizedCriterionWeight(k, comp) * 100;
                 });
                 return pct.toFixed(2);
             },
             criterionAvgRating(crit) {
                 const qs = crit.questions || [];
                 if (qs.length === 0) {
                     return 0;
                 }
                 const sum = qs.reduce((acc, q) => acc + (parseFloat(q.sim_rating) || 4), 0);
                 return sum / qs.length;
             },
             setCriterionSimRating(crit, val) {
                 (crit.questions || []).forEach(q => {
                     q.sim_rating = val;
                 });
             },
             get simulatedSawScore() {
                 let total = 0;
                 this.components.forEach(c => {
                     (c.criteria || []).forEach(k => {
                         const avgRating = this.criterionAvgRating(k);
                         const r_ij = avgRating / 4.0;
                         const w_j = this.normalizedCriterionWeight(k, c);
                         total += (w_j * r_ij) * 100;
                     });
                 });
                 return Math.round(total);
             },
             get simulatedSawGrade() {
                 const score = this.simulatedSawScore;
                 if (score >= this.gradeAMin) return 'A (Unggul)';
                 if (score >= this.gradeBMin) return 'B (Baik)';
                 if (score >= this.gradeCMin) return 'C (Cukup Baik)';
                 return 'Tidak Terakreditasi (TT)';
             },
             get isAllCriteriaSameWeight() {
                 if (this.totalCriteria === 0 || this.emptyCritWeightCount > 0) {
                     return false;
                 }
                 let firstVal = null;
                 for (const c of this.components) {
                     for (const k of (c.criteria || [])) {
                         const val = parseFloat(k.weight);
                         if (firstVal === null) {
                             firstVal = val;
                         } else if (Math.abs(val - firstVal) > 0.0005) {
                             return false;
                         }
                     }
                 }
                 return firstVal !== null && firstVal > 0;
             },
             get isCustomUnnormalized() {
                 return !this.isAllCriteriaSameWeight && this.totalRawCriterionWeight > 0 && Math.abs(this.totalRawCriterionWeight - 1.0) > 0.005;
             },
             normalizeWeightsToOne() {
                 const total = this.totalRawCriterionWeight;
                 if (total <= 0) return;

                 // If all active criteria share the same weight, keep pure Laplace Equal Weighting (round(1/N, 4))
                 // instead of dumping rounding remainder (+0.0004) onto the last criterion.
                 if (this.isAllCriteriaSameWeight) {
                     this.applyEqualCriterionWeights();
                     return;
                 }

                 const targets = [];
                 this.components.forEach(c => {
                     c.weight = '';
                     (c.criteria || []).forEach(k => {
                         const val = parseFloat(k.weight);
                         if (!isNaN(val) && val > 0) {
                             targets.push({ k, val });
                         }
                     });
                 });

                 let running = 0;
                 targets.forEach((item, idx) => {
                     if (idx === targets.length - 1) {
                         const remainder = Math.max(0, 1 - running);
                         item.k.weight = remainder.toFixed(4);
                     } else {
                         const norm = Number((item.val / total).toFixed(4));
                         running += norm;
                         item.k.weight = norm.toFixed(4);
                     }
                 });
             },
             applyEqualCriterionWeights() {
                 const eq = (1 / Math.max(1, this.totalCriteria)).toFixed(4);
                 this.components.forEach(c => {
                     c.weight = '';
                     (c.criteria || []).forEach(k => {
                         k.weight = eq;
                     });
                 });
             },
             clearAllWeights() {
                 this.components.forEach(c => {
                     c.weight = '';
                     (c.criteria || []).forEach(k => {
                         k.weight = '';
                     });
                 });
             },
             addComponent() {
                 const idx = this.components.length + 1;
                 this.components.push({
                     code: 'K-' + idx,
                     name: '',
                     expanded: true,
                     weight: '',
                     assessment_note: '',
                     evidence_items: [],
                     deleted_evidence: [],
                     deleted_criteria: [],
                     criteria: []
                 });
                 this.resizeAllTextareas();
             },
             ensureInvalidEmptyCriteriaExpanded() {
                 this.components.forEach(comp => {
                     if ((comp.criteria || []).length === 0 && !String(comp.assessment_note || '').trim()) {
                         comp.expanded = true;
                     }
                 });
             },
             removeComponent(cIdx) {
                 if (this.components.length > 1) {
                     const wasEqual = this.isAllCriteriaSameWeight;
                     const [removed] = this.components.splice(cIdx, 1);
                     this.deletedComponents.push({ item: removed, index: cIdx });
                     if (wasEqual && this.totalCriteria > 0) {
                         this.applyEqualCriterionWeights();
                     }
                 }
             },
             undoComponent() {
                 if (this.deletedComponents.length === 0) return;
                 const wasEqual = this.isAllCriteriaSameWeight;
                 const { item, index } = this.deletedComponents.pop();
                 item.expanded = true;
                 this.components.splice(Math.min(index, this.components.length), 0, item);
                 if (wasEqual && this.totalCriteria > 0) {
                     this.applyEqualCriterionWeights();
                 }
                 this.resizeAllTextareas();
             },
             addCriterion(cIdx) {
                 const wasEqual = this.isAllCriteriaSameWeight || this.totalCriteria === 0;
                 const nextCritNum = this.totalCriteria + 1;
                 this.components[cIdx].expanded = true;
                 this.components[cIdx].criteria.push({
                     code: 'C' + nextCritNum,
                     title: '',
                     expanded: true,
                     deleted_questions: [],
                     weight: '',
                     required_document_note: '',
                     questions: [{ question_text: '', is_auto_generated: false, sim_rating: 4 }]
                 });
                 if (wasEqual && this.totalRawCriterionWeight > 0) {
                     this.applyEqualCriterionWeights();
                 }
                 this.resizeAllTextareas();
             },
             removeCriterion(cIdx, kIdx) {
                 if (this.components[cIdx].criteria.length > 0) {
                     const wasEqual = this.isAllCriteriaSameWeight;
                     if (!Array.isArray(this.components[cIdx].deleted_criteria)) {
                         this.components[cIdx].deleted_criteria = [];
                     }
                     const [removed] = this.components[cIdx].criteria.splice(kIdx, 1);
                     this.components[cIdx].deleted_criteria.push({ item: removed, index: kIdx });
                     this.syncComponentEvidence(this.components[cIdx]);
                     if (wasEqual && this.totalCriteria > 0) {
                         this.applyEqualCriterionWeights();
                     }
                 }
             },
             undoCriterion(cIdx) {
                 const stack = this.components[cIdx].deleted_criteria || [];
                 if (stack.length === 0) return;
                 const wasEqual = this.isAllCriteriaSameWeight;
                 const { item, index } = stack.pop();
                 item.expanded = true;
                 this.components[cIdx].criteria.splice(Math.min(index, this.components[cIdx].criteria.length), 0, item);
                 this.syncComponentEvidence(this.components[cIdx]);
                 if (wasEqual && this.totalCriteria > 0) {
                     this.applyEqualCriterionWeights();
                 }
                 this.resizeAllTextareas();
             },
             addQuestion(cIdx, kIdx) {
                 this.components[cIdx].criteria[kIdx].questions.push({
                     question_text: '',
                     is_auto_generated: false,
                     sim_rating: 4
                 });
             },
             syncComponentEvidence(comp) {
                 const crits = comp.criteria || [];
                 if (crits.length === 0) return;
                 const buckets = crits.map(() => []);
                 const seen = new Set();
                 (comp.evidence_items || []).forEach(entry => {
                     const raw = typeof entry === 'string' ? entry : (entry?.text || '');
                     const clean = String(raw).trim().replace(/[.;,]+$/, '').trim();
                     if (!clean) return;
                     const key = clean.toLowerCase().replace(/\s+/g, ' ');
                     if (seen.has(key)) return;
                     seen.add(key);
                     const rawIdx = typeof entry === 'object' && entry !== null ? Number(entry.crit_idx) : 0;
                     const targetIdx = (!isNaN(rawIdx) && rawIdx >= 0 && rawIdx < crits.length) ? rawIdx : 0;
                     buckets[targetIdx].push(clean);
                 });
                 crits.forEach((crit, idx) => {
                     crit.required_document_note = buckets[idx].join('; ');
                 });
             },
             addEvidenceItem(comp) {
                 if (!Array.isArray(comp.evidence_items)) {
                     comp.evidence_items = [];
                 }
                 comp.evidence_items.push({ text: '', crit_idx: 0 });
                 this.syncComponentEvidence(comp);
             },
             removeEvidenceItem(comp, eIdx) {
                 if (!Array.isArray(comp.deleted_evidence)) {
                     comp.deleted_evidence = [];
                 }
                 const [removed] = comp.evidence_items.splice(eIdx, 1);
                 comp.deleted_evidence.push({ item: removed, index: eIdx });
                 this.syncComponentEvidence(comp);
             },
             undoEvidenceItem(comp) {
                 const stack = comp.deleted_evidence || [];
                 if (stack.length === 0) return;
                 const { item, index } = stack.pop();
                 comp.evidence_items.splice(Math.min(index, comp.evidence_items.length), 0, item);
                 this.syncComponentEvidence(comp);
             },
             autoResize(el) {
                 if (!el) return;
                 el.style.height = 'auto';
                 el.style.height = el.scrollHeight + 'px';
             },
             resizeAllTextareas() {
                 this.$nextTick(() => {
                     this.$root.querySelectorAll('textarea[data-autoresize]').forEach((el) => {
                         this.autoResize(el);
                     });
                 });
             },
             init() {
                 this.resizeAllTextareas();
             },
             removeQuestion(cIdx, kIdx, qIdx) {
                 const crit = this.components[cIdx].criteria[kIdx];
                 if (crit.questions.length > 1) {
                     if (!Array.isArray(crit.deleted_questions)) {
                         crit.deleted_questions = [];
                     }
                     const [removed] = crit.questions.splice(qIdx, 1);
                     crit.deleted_questions.push({ item: removed, index: qIdx });
                 }
             },
             undoQuestion(cIdx, kIdx) {
                 const crit = this.components[cIdx].criteria[kIdx];
                 const stack = crit.deleted_questions || [];
                 if (stack.length === 0) return;
                 const { item, index } = stack.pop();
                 crit.questions.splice(Math.min(index, crit.questions.length), 0, item);
                 this.resizeAllTextareas();
             }
         }">

        <x-admin.page-header
            :title="'Review & Edit: ' . $regulation->title"
            subtitle="Periksa, edit, tambah, atau hapus komponen, bobot SAW per kriteria, butir BAN-PDM, dan pertanyaan rating 1-4 sebelum pengesahan aturan."
            :backUrl="route('admin.regulations.index')"
            backLabel="Kembali ke Daftar Peraturan"
            :badge="$regulation->status->label()">
            <x-slot:actions>
                <a href="{{ route('admin.regulations.edit', $regulation) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-2xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition">
                    <span>{{ $regulation->input_mode === 'upload' ? 'Edit Info / Lampiran' : 'Edit Informasi' }}</span>
                </a>
                @if ($regulation->input_mode === 'upload' && $regulation->file_path)
                    <button type="button"
                            @click="$dispatch('open-file-preview', {{ \Illuminate\Support\Js::from([
                                'url' => route('admin.regulations.preview', $regulation),
                                'downloadUrl' => route('admin.regulations.download', $regulation),
                                'name' => $regulation->file_name,
                                'extension' => strtolower($regulation->file_extension ?? pathinfo($regulation->file_name, PATHINFO_EXTENSION)),
                            ]) }})"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-2xl border border-[#B2CCFD] bg-[#EEF4FF] hover:bg-[#2563EB] text-xs font-bold text-[#0F327F] hover:text-white transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <span>Pratinjau Dokumen Asli</span>
                    </button>
                @endif
            </x-slot:actions>
        </x-admin.page-header>

        <!-- Warning if replacing existing active rule -->
        @if ($existingActive && $regulation->status !== \App\Enums\RegulationStatus::Active)
            <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex items-start gap-3">
                <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <div class="leading-relaxed">
                    <strong>Aturan Penggantian Pedoman Aktif ({{ $regulation->scope_label }}):</strong>
                    Saat ini aturan aktif yang berlaku adalah <strong>"{{ $existingActive->title }}"</strong>. Apabila Anda menekan <strong>Sahkan &amp; Aktifkan</strong> pada aturan ini, aturan sebelumnya tersebut akan otomatis dipindahkan ke <strong>Riwayat Aturan</strong>.
                </div>
            </div>
        @endif

        <!-- Live SAW Telemetry Summary Panel -->
        <div class="modern-card rounded-xl p-5 sm:p-6 space-y-4 shadow-2xs">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Metode SAW (Simple Additive Weighting)</span>
                        <span class="px-2 py-0.2 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-700 border border-slate-200"
                              x-text="effectiveWeightModeLabel"></span>
                    </div>
                    <h2 class="text-base sm:text-lg font-bold text-slate-900 mt-1">Pembobotan Kriteria (C<sub>1</sub>&ndash;C<sub>N</sub>) &amp; Normalisasi SAW</h2>
                    <div class="mt-1 flex flex-wrap items-center gap-2 relative">
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Skala penilaian: <strong>1 (Kurang) &ndash; 4 (Sangat Baik)</strong>.
                        </p>
                        <button type="button"
                                @click="showSawFormula = !showSawFormula"
                                :aria-expanded="showSawFormula.toString()"
                                title="Lihat rumus Normalisasi Benefit &amp; Nilai Preferensi SAW"
                                class="inline-flex items-center justify-center w-5 h-5 rounded-full border text-[11px] font-extrabold transition cursor-pointer"
                                :class="showSawFormula
                                    ? 'bg-[#2563EB] text-white border-[#2563EB] shadow-2xs'
                                    : 'bg-[#EEF4FF] text-[#1B4CB8] border-[#C9DCFE] hover:bg-[#C9DCFE]/70'">
                            ?
                        </button>
                    </div>

                    <!-- Collapsible Formula Help Box (Shown Only When ? Clicked) -->
                    <div x-show="showSawFormula"
                         x-transition
                         @click.outside="showSawFormula = false"
                         style="display: none;"
                         class="mt-3 p-3.5 rounded-xl bg-[#F5F8FE] border border-[#C9DCFE] text-xs text-slate-700 space-y-2 max-w-2xl shadow-2xs">
                        <div class="flex items-center justify-between gap-2 pb-1.5 border-b border-[#DCE5F6]">
                            <span class="font-bold text-[#051847]">Panduan Pembobotan &amp; Rumus SAW</span>
                            <button type="button"
                                    @click="showSawFormula = false"
                                    class="text-[11px] font-semibold text-slate-400 hover:text-slate-700 cursor-pointer">
                                Tutup &times;
                            </button>
                        </div>
                        <div class="space-y-2">
                            <p>
                                <strong>1. Equal Weighting (Bobot Sama Rata):</strong>
                                <code class="bg-white px-1.5 py-0.5 rounded border border-[#C9DCFE] text-[#051847] font-mono text-[11px]"
                                      x-text="'W_j = 1 / ' + totalCriteria + ' = ' + (1 / Math.max(1, totalCriteria)).toFixed(4)"></code>
                                <span class="text-slate-500 block mt-0.5">Dipakai saat pedoman resmi belum mencantumkan bobot: nilai <strong>1 (100%)</strong> dibagi rata ke seluruh kriteria (Asumsi Laplace), dan masih bisa diubah manual per kriteria.</span>
                            </p>
                            <p>
                                <strong>2. Normalisasi Benefit:</strong>
                                <code class="bg-white px-1.5 py-0.5 rounded border border-[#C9DCFE] text-[#051847] font-mono text-[11px]">r_ij = X_ij / 4</code>
                                <span class="text-slate-500 block sm:inline sm:ml-1">(skor kriteria 1&ndash;4 dibagi nilai maksimal 4)</span>
                            </p>
                            <p>
                                <strong>3. Nilai Preferensi:</strong>
                                <code class="bg-white px-1.5 py-0.5 rounded border border-[#C9DCFE] text-[#051847] font-mono text-[11px]">V_i = &Sigma;(W_j &times; r_ij) &times; 100%</code>
                                <span class="text-slate-500 block sm:inline sm:ml-1">(jumlah perkalian bobot kriteria W<sub>j</sub> dengan normalisasi r<sub>ij</sub>)</span>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <div class="px-3.5 py-2 rounded-lg bg-slate-50 border border-slate-200 text-center shadow-2xs">
                        <span class="block text-[10px] font-semibold text-slate-500 uppercase">Total &Sigma;W<sub>j</sub></span>
                        <span class="text-base sm:text-lg font-mono font-bold"
                              :class="Math.abs(totalRawCriterionWeight - 1) <= 0.005 ? 'text-emerald-700' : (totalRawCriterionWeight > 0 ? 'text-slate-900' : 'text-amber-700')"
                              x-text="totalRawCriterionWeight > 0 ? totalRawCriterionWeight.toFixed(4) : (totalRawComponentWeight > 0 ? totalRawComponentWeight.toFixed(1) + '%' : 'Auto 1/N')"></span>
                        <template x-if="effectiveWeightModeLabel.includes('Equal Weighting') && totalRawCriterionWeight > 0 && Math.abs(totalRawCriterionWeight - 1) > 0.00005 && Math.abs(totalRawCriterionWeight - 1) <= 0.005">
                            <span class="block text-[9px] font-semibold text-emerald-700 mt-0.5"
                                  x-text="'≈ 1 (' + totalCriteria + ' × ' + (1 / Math.max(1, totalCriteria)).toFixed(4) + ')'"></span>
                        </template>
                    </div>
                    <div class="px-3.5 py-2 rounded-lg bg-slate-50 border border-slate-200 text-center shadow-2xs">
                        <span class="block text-[10px] font-semibold text-slate-500 uppercase">Komponen</span>
                        <span class="text-base sm:text-lg font-mono font-bold text-slate-900" x-text="components.length"></span>
                    </div>
                    <div class="px-3.5 py-2 rounded-lg bg-slate-50 border border-slate-200 text-center shadow-2xs">
                        <span class="block text-[10px] font-semibold text-slate-500 uppercase">Kriteria</span>
                        <span class="text-base sm:text-lg font-mono font-bold text-slate-900" x-text="totalCriteria"></span>
                    </div>
                </div>
            </div>

            <!-- SAW Quick Toolbar -->
            <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button"
                            @click="applyEqualCriterionWeights()"
                            class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-2xs transition cursor-pointer">
                        &equals; Terapkan Equal Weighting (1 / <span x-text="totalCriteria"></span> = <span x-text="(1 / Math.max(1, totalCriteria)).toFixed(4)"></span>)
                    </button>
                    <button type="button"
                            @click="clearAllWeights()"
                            class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold transition cursor-pointer shadow-2xs">
                        Kosongkan Bobot
                    </button>
                    <button type="button"
                            @click="showSawSimulator = !showSawSimulator"
                            class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 text-xs font-semibold transition cursor-pointer">
                        <span x-text="showSawSimulator ? 'Tutup Simulasi Perhitungan SAW ▲' : 'Simulasi Matriks & Skor SAW (V_i) ▼'"></span>
                    </button>
                </div>

                @if ($regulation->extracted_raw_text)
                    <button type="button"
                            @click="showRawText = !showRawText"
                            class="text-xs font-semibold text-slate-600 hover:text-slate-900 cursor-pointer">
                        <span x-text="showRawText ? 'Sembunyikan Teks Ekstraksi PDF ▲' : 'Lihat Teks Ekstraksi Dokumen ▼'"></span>
                    </button>
                @endif
            </div>

            <!-- Warning if some criteria have empty weight -->
            <template x-if="emptyCritWeightCount > 0">
                <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-900 font-medium leading-relaxed">
                    Terdapat <strong x-text="emptyCritWeightCount"></strong> butir kriteria yang bobotnya masih kosong. Anda dapat menekan tombol <strong>Terapkan Equal Weighting</strong> di atas (<code class="bg-white px-1 rounded" x-text="(1 / Math.max(1, totalCriteria)).toFixed(4)"></code> per kriteria), mengisinya manual, atau membiarkannya kosong agar pembagian merata diterapkan otomatis saat kalkulasi.
                </div>
            </template>

            <!-- Collapsible Interactive SAW Simulator Panel -->
            <div x-show="showSawSimulator" x-transition class="p-4 sm:p-5 rounded-lg bg-slate-50 border border-slate-200 space-y-4" style="display: none;">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-slate-200">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-xs sm:text-sm font-bold text-slate-900">Simulasi Perhitungan SAW</h3>
                            <button type="button"
                                    @click="showSimFormula = !showSimFormula"
                                    :aria-expanded="showSimFormula.toString()"
                                    title="Lihat rumus Normalisasi Benefit"
                                    class="inline-flex items-center justify-center w-5 h-5 rounded-full border text-[11px] font-extrabold transition cursor-pointer"
                                    :class="showSimFormula
                                        ? 'bg-[#2563EB] text-white border-[#2563EB] shadow-2xs'
                                        : 'bg-[#EEF4FF] text-[#1B4CB8] border-[#C9DCFE] hover:bg-[#C9DCFE]/70'">
                                ?
                            </button>
                        </div>

                        <div x-show="showSimFormula"
                             x-transition
                             @click.outside="showSimFormula = false"
                             style="display: none;"
                             class="mt-2.5 p-3 rounded-xl bg-[#F5F8FE] border border-[#C9DCFE] text-xs text-slate-700 space-y-1 max-w-md shadow-2xs">
                            <div class="flex items-center justify-between gap-2 pb-1 border-b border-[#DCE5F6]">
                                <span class="font-bold text-[#051847]">Rumus Normalisasi Benefit</span>
                                <button type="button"
                                        @click="showSimFormula = false"
                                        class="text-[11px] font-semibold text-slate-400 hover:text-slate-700 cursor-pointer">
                                    Tutup &times;
                                </button>
                            </div>
                            <p>
                                <code class="bg-white px-1.5 py-0.5 rounded border border-[#C9DCFE] text-[#051847] font-mono text-[11px]">Benefit: r<sub>ij</sub> = X<sub>ij</sub> / 4</code>
                                <span class="text-slate-500 block sm:inline sm:ml-1">(skor kriteria 1&ndash;4 dibagi nilai maksimal 4)</span>
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 shrink-0">
                        <div class="px-3.5 py-1.5 rounded-lg bg-white border border-slate-200 text-right shadow-2xs">
                            <span class="block text-[10px] font-semibold text-slate-500 uppercase">Skor Preferensi V<sub>i</sub></span>
                            <span class="text-base sm:text-lg font-mono font-bold text-slate-900" x-text="simulatedSawScore"></span>
                        </div>
                        <div class="px-3.5 py-1.5 rounded-lg bg-slate-900 text-white text-center">
                            <span class="block text-[10px] font-semibold text-slate-400 uppercase">Predikat</span>
                            <span class="text-xs sm:text-sm font-bold" x-text="simulatedSawGrade"></span>
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead>
                            <tr class="border-b border-slate-200 text-[10px] font-bold uppercase text-slate-500">
                                <th class="py-2 pr-3">Kode</th>
                                <th class="py-2 pr-3">Kriteria / Butir</th>
                                <th class="py-2 pr-3 text-center">Skor (X<sub>ij</sub>)</th>
                                <th class="py-2 pr-3 text-right">Normalisasi (r<sub>ij</sub>)</th>
                                <th class="py-2 pr-3 text-right">
                                    <span x-text="isCustomUnnormalized ? 'Bobot Efektif (W_j)' : 'Bobot (W_j)'"></span>
                                </th>
                                <th class="py-2 text-right">W<sub>j</sub> &times; r<sub>ij</sub></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <template x-for="(item, sIdx) in sortedSimCriteria" :key="'sim-k-' + item.key">
                                <tr class="hover:bg-white/60">
                                    <td class="py-2 pr-3 font-mono font-bold text-slate-900" x-text="item.crit.code || ('C' + (sIdx + 1))"></td>
                                    <td class="py-2 pr-3 text-slate-600 max-w-xs truncate" x-text="item.crit.title || '(Tanpa judul)'"></td>
                                    <td class="py-2 pr-3">
                                        <div class="flex items-center justify-center gap-1">
                                            <template x-for="val in [1, 2, 3, 4]" :key="val">
                                                <button type="button"
                                                        @click="setCriterionSimRating(item.crit, val)"
                                                        :class="Math.round(criterionAvgRating(item.crit)) === val ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-100'"
                                                        class="w-6 h-6 rounded border text-xs font-bold transition cursor-pointer"
                                                        x-text="val"></button>
                                            </template>
                                        </div>
                                    </td>
                                    <td class="py-2 pr-3 text-right font-mono text-slate-700" x-text="(criterionAvgRating(item.crit) / 4).toFixed(2)"></td>
                                    <td class="py-2 pr-3 text-right font-mono text-slate-900" x-text="normalizedCriterionWeight(item.crit, item.comp).toFixed(4)"></td>
                                    <td class="py-2 text-right font-mono font-bold text-emerald-700"
                                        x-text="(normalizedCriterionWeight(item.crit, item.comp) * (criterionAvgRating(item.crit) / 4)).toFixed(4)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Collapsible Extracted Text Drawer -->
            @if ($regulation->extracted_raw_text)
                <div x-show="showRawText" x-transition class="p-4 rounded-lg bg-slate-50 border border-slate-200 max-h-64 overflow-y-auto text-xs font-mono text-slate-600 whitespace-pre-wrap leading-relaxed" style="display: none;">{{ \Illuminate\Support\Str::limit($regulation->extracted_raw_text, 40000) }}</div>
            @endif
        </div>

        <!-- Review & Edit Structure Form -->
        <form method="POST" action="{{ route('admin.regulations.save-structure', $regulation) }}" @submit="ensureInvalidEmptyCriteriaExpanded()" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Editable Base Info -->
            <div class="modern-card rounded-xl p-5 sm:p-6 space-y-4 shadow-2xs">
                <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider pb-2 border-b border-slate-200">
                    1. Informasi Umum &amp; Ambang Nilai Prediksi Akreditasi
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3.5">
                    <div class="sm:col-span-6">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Judul Peraturan <span class="text-rose-500">*</span></label>
                        <input type="text" name="title" value="{{ old('title', $regulation->title) }}" required
                               class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs sm:text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-slate-400">
                    </div>
                    <div class="sm:col-span-4">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor SK / BAN-PDM</label>
                        <input type="text" name="regulation_number" value="{{ old('regulation_number', $regulation->regulation_number) }}"
                               class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-slate-400">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tahun <span class="text-rose-500">*</span></label>
                        <input type="number" name="year" value="{{ old('year', $regulation->year) }}" required
                               class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs sm:text-sm font-mono focus:outline-none focus:ring-2 focus:ring-slate-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Target Jenjang BAN-PDM <span class="text-rose-500">*</span></label>
                        <select name="jenjang" required
                                class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs sm:text-sm font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-400">
                            @foreach ($scopeOptions as $scope)
                                <option value="{{ $scope->value }}" @selected(old('jenjang', $regulation->jenjang) === $scope->value)>
                                    {{ $scope->fullDescription() }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-emerald-800 mb-1">Min. A (Unggul)</label>
                        <input type="number" step="0.5" name="grade_a_min" x-model="gradeAMin" value="{{ old('grade_a_min', $rules['grade_a_min'] ?? 91) }}"
                               class="w-full px-3 py-2 rounded-lg border border-emerald-300 bg-emerald-50/50 text-xs sm:text-sm font-bold text-emerald-800 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-blue-800 mb-1">Min. B (Baik)</label>
                        <input type="number" step="0.5" name="grade_b_min" x-model="gradeBMin" value="{{ old('grade_b_min', $rules['grade_b_min'] ?? 81) }}"
                               class="w-full px-3 py-2 rounded-lg border border-blue-300 bg-blue-50/50 text-xs sm:text-sm font-bold text-blue-800 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-amber-800 mb-1">Min. C (Cukup Baik)</label>
                        <input type="number" step="0.5" name="grade_c_min" x-model="gradeCMin" value="{{ old('grade_c_min', $rules['grade_c_min'] ?? 71) }}"
                               class="w-full px-3 py-2 rounded-lg border border-amber-300 bg-amber-50/50 text-xs sm:text-sm font-bold text-amber-800 font-mono">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi Pedoman</label>
                    <textarea name="description" rows="2" class="w-full p-2.5 rounded-lg border border-slate-300 text-xs focus:outline-none focus:ring-2 focus:ring-slate-400">{{ old('description', $regulation->description) }}</textarea>
                </div>
            </div>

            <!-- Interactive Components -> Criteria (with SAW Weights) -> Questions Tree -->
            <div class="space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-slate-900">2. Review Komponen, Kriteria &amp; Pertanyaan (Skala 1&ndash;4)</h3>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <template x-if="isCustomUnnormalized">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button"
                                        @click="showNormalizeHelp = !showNormalizeHelp"
                                        :aria-expanded="showNormalizeHelp.toString()"
                                        title="Penjelasan penyesuaian total bobot"
                                        class="inline-flex items-center justify-center w-6 h-6 rounded-full border text-xs font-extrabold transition cursor-pointer"
                                        :class="showNormalizeHelp
                                            ? 'bg-[#2563EB] text-white border-[#2563EB] shadow-2xs'
                                            : 'bg-[#EEF4FF] text-[#1B4CB8] border-[#C9DCFE] hover:bg-[#C9DCFE]/70'">
                                    ?
                                </button>
                                <button type="button"
                                        @click="normalizeWeightsToOne()"
                                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-[#93B4FA] bg-[#EEF4FF] hover:bg-[#DCE8FE] text-[#1B4CB8] text-xs font-bold transition cursor-pointer">
                                    Sesuaikan Total ke 1.0000
                                </button>
                            </div>
                        </template>
                        <button type="button"
                                x-show="deletedComponents.length > 0"
                                @click="undoComponent()"
                                style="display: none;"
                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-900 text-xs font-bold transition cursor-pointer">
                            &#8634; Undo (<span x-text="deletedComponents.length"></span>)
                        </button>
                        <button type="button"
                                @click="addComponent()"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-gradient-to-r from-[#1B4CB8] to-[#2563EB] hover:from-[#0F327F] hover:to-[#1B4CB8] text-white text-xs font-bold transition shrink-0 cursor-pointer shadow-xs shadow-[#2563EB]/20">
                            + Tambah Komponen
                        </button>
                    </div>
                </div>

                <!-- Dedicated Help Box for Weight Normalization -->
                <div x-show="showNormalizeHelp && isCustomUnnormalized"
                     x-transition
                     @click.outside="showNormalizeHelp = false"
                     style="display: none;"
                     class="p-3.5 rounded-xl bg-[#F5F8FE] border border-[#C9DCFE] text-xs text-slate-700 space-y-1.5 shadow-2xs">
                    <div class="flex items-center justify-between gap-2 pb-1 border-b border-[#DCE5F6]">
                        <span class="font-bold text-[#051847]">Penyesuaian Total Bobot (1.0000)</span>
                        <button type="button"
                                @click="showNormalizeHelp = false"
                                class="text-[11px] font-semibold text-slate-400 hover:text-slate-700 cursor-pointer">
                            Tutup &times;
                        </button>
                    </div>
                    <p>
                        Total bobot input saat ini <strong class="font-mono" x-text="totalRawCriterionWeight.toFixed(4)"></strong> (syarat total bobot adalah <strong>1.0000</strong>).
                        Jika belum 1.0000, simulasi otomatis memakai Bobot Efektif agar total tetap 100%. Klik Sesuaikan Total ke 1.0000 bila ingin angka di kotak input disamakan langsung dengan Bobot Efektif.
                    </p>
                </div>

                <template x-for="(comp, cIdx) in components" :key="cIdx">
                    <div class="modern-card rounded-xl overflow-hidden border border-[#DCE5F6] shadow-2xs">
                        <!-- Level 1: Collapsible Component Header -->
                        <div @click="comp.expanded = !comp.expanded; if (comp.expanded) resizeAllTextareas()"
                             class="px-5 py-4 bg-white hover:bg-[#F5F8FE]/70 transition flex items-center justify-between gap-4 cursor-pointer select-none">
                            <div class="flex items-start sm:items-center gap-3.5 min-w-0">
                                <span class="w-8 h-8 rounded-lg bg-[#051847] text-white text-xs font-extrabold flex items-center justify-center shrink-0"
                                      x-text="cIdx + 1"></span>
                                <div class="min-w-0 space-y-0.5">
                                    <h4 class="text-sm font-bold text-[#051847] truncate"
                                        x-text="comp.name || '(Komponen tanpa nama)'"></h4>
                                    <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500">
                                        <span class="font-mono font-semibold text-[#1B4CB8]" x-text="comp.code || ('K-' + (cIdx + 1))"></span>
                                        <span>&bull;</span>
                                        <span x-text="(comp.criteria || []).length + ' Kriteria'"></span>
                                        <template x-if="(comp.criteria || []).length > 0">
                                            <span class="inline-flex items-center gap-1.5">
                                                <span>&bull;</span>
                                                <span class="font-semibold text-emerald-700" x-text="'Bobot: ' + componentNormalizedPct(comp) + '%'"></span>
                                            </span>
                                        </template>
                                        <template x-if="(comp.criteria || []).length === 0">
                                            <span class="inline-flex items-center gap-1.5">
                                                <span>&bull;</span>
                                                <span class="italic font-medium text-amber-700" x-text="(comp.assessment_note || '').trim() || 'Wajib isi keterangan komponen'"></span>
                                            </span>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-3 shrink-0">
                                <button type="button"
                                        x-show="components.length > 1"
                                        @click.stop="removeComponent(cIdx)"
                                        class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer">
                                    Hapus
                                </button>
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600">
                                    <span class="hidden sm:inline" x-text="comp.expanded ? 'Tutup Rincian' : 'Lihat Rincian Kriteria'"></span>
                                    <svg class="w-4 h-4 text-slate-500 transition-transform duration-200"
                                         :class="comp.expanded ? 'rotate-90' : ''"
                                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                    </svg>
                                </span>
                            </div>
                        </div>

                        <!-- Level 1 Body (Always in DOM via x-show so form inputs still submit) -->
                        <div x-show="comp.expanded"
                             x-transition
                             style="display: none;"
                             class="px-5 pb-5 pt-4 border-t border-[#DCE5F6] space-y-4 bg-white">
                            <input type="hidden" :name="`components[${cIdx}][weight]`" :value="comp.weight">

                            <!-- Component Fields -->
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                <div class="sm:col-span-3">
                                    <label class="block text-[11px] font-semibold text-slate-600 uppercase mb-1">Kode Komponen</label>
                                    <input type="text"
                                           :name="`components[${cIdx}][code]`"
                                           x-model="comp.code"
                                           class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-slate-50 text-xs font-mono font-bold">
                                </div>
                                <div class="sm:col-span-9">
                                    <label class="block text-[11px] font-semibold text-slate-600 uppercase mb-1">Nama Komponen BAN-PDM <span class="text-rose-500">*</span></label>
                                    <textarea rows="1"
                                              data-autoresize
                                              :name="`components[${cIdx}][name]`"
                                              x-model="comp.name"
                                              x-init="$nextTick(() => autoResize($el))"
                                              @input="autoResize($el)"
                                              @resize.window="autoResize($el)"
                                              required
                                              placeholder="Masukkan nama komponen penilaian..."
                                              class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-xs sm:text-sm font-semibold leading-relaxed resize-none overflow-hidden focus:outline-none focus:ring-2 focus:ring-slate-400"></textarea>
                                </div>
                            </div>

                            <!-- Component-level Required Physical Evidence Checklist (Editable & Deletable) -->
                            <div x-show="(comp.criteria || []).length > 0" class="p-3.5 rounded-lg bg-[#FFFDF5] border border-amber-200/80 space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-amber-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        <span class="text-[10px] font-bold text-amber-900 uppercase tracking-wide">Dokumen Bukti Fisik Komponen</span>
                                        <span class="px-1.5 py-0.2 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200"
                                              x-text="(comp.evidence_items || []).length + ' Item'"></span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <button type="button"
                                                x-show="(comp.deleted_evidence || []).length > 0"
                                                @click="undoEvidenceItem(comp)"
                                                style="display: none;"
                                                class="px-2 py-1 rounded-md border border-amber-300 bg-white hover:bg-amber-50 text-amber-800 text-[11px] font-semibold transition cursor-pointer">
                                            &#8634; Undo (<span x-text="(comp.deleted_evidence || []).length"></span>)
                                        </button>
                                        <button type="button"
                                                @click="addEvidenceItem(comp)"
                                                class="px-2.5 py-1 rounded-md bg-amber-100 hover:bg-amber-200/80 text-amber-900 text-[11px] font-semibold transition cursor-pointer">
                                            + Tambah Dokumen
                                        </button>
                                    </div>
                                </div>

                                <template x-if="(comp.evidence_items || []).length > 0">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        <template x-for="(item, eIdx) in comp.evidence_items" :key="eIdx">
                                            <div class="flex items-center gap-2 px-2.5 py-1.5 rounded-md bg-white border border-amber-200/80 focus-within:border-amber-400 focus-within:ring-1 focus-within:ring-amber-300">
                                                <span class="w-4 h-4 rounded bg-amber-100 text-amber-800 text-[10px] font-bold flex items-center justify-center shrink-0"
                                                      x-text="eIdx + 1"></span>
                                                <input type="text"
                                                       x-model="comp.evidence_items[eIdx].text"
                                                       @input="syncComponentEvidence(comp)"
                                                       placeholder="Nama dokumen bukti fisik..."
                                                       class="flex-1 min-w-0 bg-transparent text-xs text-slate-700 focus:outline-none">
                                                <button type="button"
                                                        @click="removeEvidenceItem(comp, eIdx)"
                                                        title="Hapus dokumen bukti ini"
                                                        class="p-0.5 text-slate-400 hover:text-rose-600 text-xs font-bold cursor-pointer shrink-0">
                                                    &times;
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                                <template x-if="(comp.evidence_items || []).length === 0">
                                    <p class="text-[11px] text-slate-400 italic"
                                       x-text="cIdx > 0 ? 'Dokumen bukti fisik pada komponen ini sudah tercakup di komponen sebelumnya. Klik &quot;+ Tambah Dokumen&quot; jika ingin menambah bukti khusus.' : 'Belum ada rincian dokumen bukti fisik. Klik &quot;+ Tambah Dokumen&quot; untuk menambahkan.'"></p>
                                </template>
                            </div>

                            <!-- Level 2: Criteria inside Component -->
                            <div class="space-y-2.5 pl-2 sm:pl-4 border-l-2 border-[#C9DCFE]">
                                <template x-if="(comp.criteria || []).length === 0">
                                    <div class="p-4 rounded-xl bg-[#FFFDF5] border border-amber-200 space-y-3">
                                        <div class="space-y-0.5">
                                            <label class="block text-xs font-bold text-amber-950">
                                                Keterangan / Sumber Penilaian Komponen <span class="text-rose-500">*</span>
                                            </label>
                                            <p class="text-[11px] text-amber-800/90">
                                                Wajib diisi karena komponen ini tidak memiliki kriteria penilaian SAW. Keterangan ini akan ditampilkan kepada Operator pada menu Simulasi Nilai dan Laporan.
                                            </p>
                                        </div>
                                        <input type="text"
                                               :name="`components[${cIdx}][assessment_note]`"
                                               x-model="comp.assessment_note"
                                               required
                                               maxlength="500"
                                               placeholder="Contoh: Diperhitungkan dari Hasil Analisis Asesmen Nasional"
                                               class="w-full px-3 py-2 rounded-lg border border-amber-300 bg-white text-xs sm:text-sm font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-400">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-amber-800 shrink-0">Isi Cepat:</span>
                                            <button type="button"
                                                    @click="comp.assessment_note = 'Diperhitungkan dari Hasil Analisis Asesmen Nasional'"
                                                    class="px-3 py-1 rounded-full bg-white hover:bg-amber-100 border border-amber-300 text-[11px] font-semibold text-amber-900 transition cursor-pointer">
                                                Diperhitungkan dari Hasil Analisis Asesmen Nasional
                                            </button>
                                        </div>
                                    </div>
                                </template>
                                <template x-for="(crit, kIdx) in comp.criteria" :key="kIdx">
                                    <div class="rounded-xl bg-[#F5F8FE]/60 border border-[#DCE5F6] overflow-hidden">
                                        <!-- Level 2: Collapsible Criterion Header -->
                                        <div @click="crit.expanded = !crit.expanded; if (crit.expanded) resizeAllTextareas()"
                                             class="px-4 py-3 bg-[#EEF4FF]/70 hover:bg-[#EEF4FF] transition flex items-center justify-between gap-3 cursor-pointer select-none">
                                            <div class="min-w-0 space-y-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="px-2 py-0.5 rounded-md bg-[#1B4CB8] text-white text-[11px] font-extrabold tracking-wide"
                                                          x-text="'Kriteria ' + (crit.code || ((cIdx + 1) + '.' + (kIdx + 1)))"></span>
                                                    <span x-show="!crit.expanded"
                                                          class="px-2 py-0.5 rounded-md text-[10px] font-mono font-semibold bg-white border border-[#C9DCFE] text-[#1B4CB8]"
                                                          x-text="(isCustomUnnormalized ? 'Bobot Efektif: ' : 'Bobot: ') + normalizedCriterionWeight(crit, comp).toFixed(4) + ' (' + criterionNormalizedPct(crit, comp) + '%)'"></span>
                                                    <span class="text-[11px] font-medium text-slate-500"
                                                          x-text="'• ' + (crit.questions || []).length + ' Pertanyaan'"></span>
                                                </div>
                                                <p x-show="!crit.expanded"
                                                   class="text-xs sm:text-sm font-bold text-[#051847] truncate"
                                                   x-text="crit.title || '(Belum ada pernyataan kriteria)'"></p>
                                            </div>

                                            <div class="flex items-center gap-3 shrink-0">
                                                <button type="button"
                                                        @click.stop="removeCriterion(cIdx, kIdx)"
                                                        class="text-xs font-medium text-rose-600 hover:underline cursor-pointer">
                                                    Hapus
                                                </button>
                                                <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-600">
                                                    <span class="hidden sm:inline" x-text="crit.expanded ? 'Tutup' : 'Rincian Pertanyaan'"></span>
                                                    <svg class="w-4 h-4 text-slate-500 transition-transform duration-200"
                                                         :class="crit.expanded ? 'rotate-90' : ''"
                                                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                                    </svg>
                                                </span>
                                            </div>
                                        </div>

                                        <!-- Level 2 Body -->
                                        <div x-show="crit.expanded"
                                             x-transition
                                             style="display: none;"
                                             class="p-4 pt-3 border-t border-[#C9DCFE] space-y-3 bg-white">
                                            <div class="p-3.5 rounded-xl bg-[#EEF4FF]/60 border border-[#B2CCFD] grid grid-cols-1 sm:grid-cols-12 gap-3">
                                                <div class="sm:col-span-2">
                                                    <label class="block text-[10px] font-bold text-[#1B4CB8] uppercase mb-1">Kode</label>
                                                    <input type="text"
                                                           :name="`components[${cIdx}][criteria][${kIdx}][code]`"
                                                           x-model="crit.code"
                                                           class="w-full px-2.5 py-1.5 rounded-lg border border-[#B2CCFD] bg-white text-xs font-mono font-bold text-[#051847]">
                                                </div>
                                                <div class="sm:col-span-7">
                                                    <label class="block text-[10px] font-bold text-[#1B4CB8] uppercase mb-1">Pernyataan Kriteria BAN-PDM <span class="text-rose-500">*</span></label>
                                                    <textarea rows="2"
                                                              data-autoresize
                                                              :name="`components[${cIdx}][criteria][${kIdx}][title]`"
                                                              x-model="crit.title"
                                                              x-init="$nextTick(() => autoResize($el))"
                                                              @input="autoResize($el)"
                                                              @resize.window="autoResize($el)"
                                                              required
                                                              placeholder="Pernyataan syarat penilaian..."
                                                              class="w-full p-2.5 rounded-lg border border-[#93B4FA] bg-white text-xs sm:text-sm font-bold text-[#051847] leading-relaxed resize-none overflow-hidden focus:outline-none focus:ring-2 focus:ring-[#2563EB]"></textarea>
                                                </div>
                                                <div class="sm:col-span-3">
                                                    <label class="block text-[10px] font-bold text-[#1B4CB8] uppercase mb-1">Bobot SAW (W<sub>j</sub>)</label>
                                                    <input type="number"
                                                           step="0.0001"
                                                           min="0"
                                                           max="100"
                                                           :name="`components[${cIdx}][criteria][${kIdx}][weight]`"
                                                           x-model="crit.weight"
                                                           placeholder="Auto 1/N"
                                                           :class="crit.weight === '' ? 'border-amber-300 bg-amber-50/50' : 'border-[#B2CCFD] bg-white'"
                                                           class="w-full px-2.5 py-1.5 rounded-lg border text-xs font-mono font-bold text-[#051847] focus:outline-none focus:ring-2 focus:ring-[#2563EB]">
                                                    <template x-if="isCustomUnnormalized && parseFloat(crit.weight) > 0">
                                                        <div class="mt-1 flex items-center justify-between gap-1 text-[10px] text-[#1B4CB8]">
                                                            <span>Efektif: <strong class="font-mono" x-text="normalizedCriterionWeight(crit, comp).toFixed(4)"></strong></span>
                                                            <button type="button"
                                                                    @click="normalizeWeightsToOne()"
                                                                    class="font-bold underline hover:text-[#051847] cursor-pointer">
                                                                Sesuaikan
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>

                                            <input type="hidden"
                                                   :name="`components[${cIdx}][criteria][${kIdx}][required_document_note]`"
                                                   :value="crit.required_document_note">

                                            <!-- Questions inside Criterion -->
                                            <div class="p-3 rounded-lg bg-white border border-slate-200 space-y-2.5">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <div>
                                                        <span class="text-xs font-bold text-slate-900">Pertanyaan / Sub-indikator Evaluasi (Skala 1&ndash;4)</span>
                                                        <span class="block text-[10px] text-slate-500">1 = Kurang &bull; 2 = Cukup Baik &bull; 3 = Baik &bull; 4 = Sangat Baik</span>
                                                    </div>
                                                    <div class="flex items-center gap-1.5">
                                                        <button type="button"
                                                                x-show="(crit.deleted_questions || []).length > 0"
                                                                @click="undoQuestion(cIdx, kIdx)"
                                                                style="display: none;"
                                                                class="px-2 py-1 rounded-md border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-semibold transition cursor-pointer">
                                                            &#8634; Undo (<span x-text="(crit.deleted_questions || []).length"></span>)
                                                        </button>
                                                        <button type="button"
                                                                @click="addQuestion(cIdx, kIdx)"
                                                                class="px-2.5 py-1 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition cursor-pointer">
                                                            + Tambah Pertanyaan
                                                        </button>
                                                    </div>
                                                </div>

                                                <div class="space-y-2">
                                                    <template x-for="(q, qIdx) in crit.questions" :key="qIdx">
                                                        <div class="flex items-start gap-2">
                                                            <span class="text-xs font-bold text-slate-400 pt-1.5 w-5 shrink-0" x-text="(qIdx + 1) + '.'"></span>
                                                            <div class="flex-1 space-y-1">
                                                                <input type="hidden"
                                                                       :name="`components[${cIdx}][criteria][${kIdx}][questions][${qIdx}][is_auto_generated]`"
                                                                       :value="q.is_auto_generated ? '1' : '0'">
                                                                <textarea rows="1"
                                                                          data-autoresize
                                                                          :name="`components[${cIdx}][criteria][${kIdx}][questions][${qIdx}][question_text]`"
                                                                          x-model="q.question_text"
                                                                          x-init="$nextTick(() => autoResize($el))"
                                                                          @input="autoResize($el)"
                                                                          @resize.window="autoResize($el)"
                                                                          required
                                                                          placeholder="Masukkan pertanyaan penilaian..."
                                                                          class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs leading-relaxed resize-none overflow-hidden focus:outline-none focus:ring-2 focus:ring-slate-400"></textarea>
                                                                <template x-if="q.is_auto_generated">
                                                                    <span class="inline-block text-[10px] font-semibold text-slate-600 bg-slate-100 px-1.5 py-0.2 rounded">
                                                                        Dibuat Otomatis dari Dokumen (Dapat Diedit)
                                                                    </span>
                                                                </template>
                                                            </div>
                                                            <button type="button"
                                                                    x-show="crit.questions.length > 1"
                                                                    @click="removeQuestion(cIdx, kIdx, qIdx)"
                                                                    title="Hapus Pertanyaan"
                                                                    class="p-1.5 text-slate-400 hover:text-rose-600 rounded-md text-xs font-bold cursor-pointer">
                                                                &times;
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="button"
                                            @click="addCriterion(cIdx)"
                                            class="px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition cursor-pointer shadow-2xs">
                                        + Tambah Kriteria di Komponen Ini
                                    </button>
                                    <button type="button"
                                            x-show="(comp.deleted_criteria || []).length > 0"
                                            @click="undoCriterion(cIdx)"
                                            style="display: none;"
                                            class="px-3 py-1.5 rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-900 text-xs font-semibold transition cursor-pointer shadow-2xs">
                                        &#8634; Undo Hapus Kriteria (<span x-text="(comp.deleted_criteria || []).length"></span>)
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Final Action Footer -->
            <div class="modern-card rounded-xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white/95 sticky bottom-4 z-20 shadow-lg shadow-[#051847]/10 border border-[#C9DCFE]">
                @if ($regulation->is_active)
                    <div class="text-xs text-slate-600">
                        <p class="font-bold text-[#051847]">Pedoman berstatus Disahkan &amp; Aktif</p>
                        <p class="text-[11px] text-slate-500">Perubahan akan langsung memperbarui pedoman aktif Operator &amp; kalkulasi prediksi SAW.</p>
                    </div>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 shrink-0">
                        <a href="{{ route('admin.regulations.index') }}"
                           class="px-4 py-2 rounded-xl border border-[#DCE5F6] bg-white hover:bg-[#EEF4FF] text-[#051847] font-semibold text-xs sm:text-sm text-center transition shadow-2xs">
                            Kembali
                        </a>
                        <button type="submit"
                                name="action"
                                value="save_draft"
                                class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-[#1B4CB8] to-[#2563EB] hover:from-[#0F327F] hover:to-[#1B4CB8] text-white font-bold text-xs sm:text-sm shadow-sm shadow-[#2563EB]/25 transition cursor-pointer">
                            Simpan Perubahan Pedoman
                        </button>
                    </div>
                @else
                    <div class="text-xs text-slate-600">
                        <p class="font-bold text-[#051847]">Siap untuk disahkan?</p>
                        <p class="text-[11px] text-slate-500">Setelah disahkan, aturan otomatis menjadi pedoman aktif Operator &amp; dasar kalkulasi prediksi SAW.</p>
                    </div>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 shrink-0">
                        <button type="submit"
                                name="action"
                                value="save_draft"
                                class="px-4 py-2 rounded-xl border border-[#DCE5F6] bg-white hover:bg-[#EEF4FF] text-[#051847] font-semibold text-xs sm:text-sm transition cursor-pointer shadow-2xs">
                            Simpan Perubahan Draft
                        </button>
                        <button type="submit"
                                name="action"
                                value="save_and_activate"
                                data-confirm="Sahkan dan aktifkan pedoman BAN-PDM ini sekarang? Aturan aktif sebelumnya pada jenjang ini otomatis masuk ke Riwayat Aturan."
                                data-confirm-title="Sahkan &amp; Aktifkan Pedoman"
                                data-confirm-button="Ya, Sahkan &amp; Aktifkan"
                                data-confirm-variant="success"
                                class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-[#1B4CB8] to-[#2563EB] hover:from-[#0F327F] hover:to-[#1B4CB8] text-white font-bold text-xs sm:text-sm shadow-sm shadow-[#2563EB]/25 transition cursor-pointer">
                            Sahkan &amp; Aktifkan Pedoman
                        </button>
                    </div>
                @endif
            </div>
        </form>
    </div>
@endsection
