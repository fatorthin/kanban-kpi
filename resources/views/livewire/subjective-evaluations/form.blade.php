<div>
    {{-- Header --}}
    <div class="page-header">
        <div style="display:flex;align-items:center;gap:12px;">
            <a href="{{ route('subjective-evaluations.index') }}" wire:navigate class="btn btn-secondary btn-sm" style="width:34px;height:34px;padding:0;" aria-label="Kembali">
                <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                </svg>
            </a>
            <div>
                <h1 class="page-title">Lembar penilaian subjektif</h1>
                <p class="text-secondary text-sm mt-1">
                    {{ $evaluation->user->name }} ({{ $evaluation->user->division->name ?? 'Tanpa divisi' }}) · Periode <span class="mono">{{ $evaluation->month }}/{{ $evaluation->year }}</span>
                </p>
            </div>
        </div>

        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <button type="button" onclick="window.print()" class="btn btn-secondary btn-sm">
                <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
                </svg>
                <span>Cetak</span>
            </button>

            @if($canEditSelf && $evaluation->self_status !== 'Submitted')
                <button type="button" wire:click="saveSelfAssessment(true)" class="btn btn-primary btn-sm">
                    Kirim penilaian mandiri
                </button>
            @endif

            @if($canEditManager && $evaluation->manager_status !== 'Submitted')
                <button type="button" wire:click="saveManagerAssessment(true)" class="btn btn-primary btn-sm">
                    Simpan penilaian atasan
                </button>
            @endif
        </div>
    </div>

    {{-- Flash Notifications --}}
    @if (session()->has('success'))
        <div class="alert alert-success"><span>{{ session('success') }}</span></div>
    @endif
    @if (session()->has('error'))
        <div class="alert alert-error"><span>{{ session('error') }}</span></div>
    @endif

    {{-- Summary Card --}}
    <div class="card" style="padding:20px;margin-bottom:24px;">
        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(220px, 1fr));gap:20px;align-items:center;">
            <div>
                <span style="font-size:12px;color:var(--color-neutral);display:block;margin-bottom:6px;">Status penilaian mandiri</span>
                @if($evaluation->self_status === 'Submitted')
                    <span class="badge badge-completed">Selesai dikirim</span>
                @else
                    <span class="badge badge-review">Belum dikirim</span>
                @endif
            </div>

            <div>
                <span style="font-size:12px;color:var(--color-neutral);display:block;margin-bottom:6px;">Status penilaian atasan</span>
                @if($evaluation->manager_status === 'Submitted')
                    <span class="badge badge-completed">Dinilai oleh {{ $evaluation->evaluator->name ?? 'Atasan' }}</span>
                @else
                    <span class="badge badge-review">Belum dinilai</span>
                @endif
            </div>

            <div>
                <span style="font-size:12px;color:var(--color-neutral);display:block;margin-bottom:4px;">Skor akhir subjektif</span>
                <div style="display:flex;align-items:baseline;gap:4px;">
                    <span class="tabular-nums" style="font-size:24px;font-weight:500;color:var(--color-primary);">
                        {{ $evaluation->final_subjective_score ? number_format($evaluation->final_subjective_score, 2) : '—' }}
                    </span>
                    <span class="mono" style="font-size:13px;color:var(--color-neutral);">/ 5.00</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Assessment Comparison Table --}}
    <div class="card" style="margin-bottom:24px;overflow:hidden;">
        <div class="table-wrapper" style="border:none;border-radius:0;">
            <table>
                <thead>
                    <tr>
                        <th style="width:52px;text-align:center;border-right:1px solid var(--color-border);">No</th>
                        <th style="border-right:1px solid var(--color-border);">Indikator penilaian</th>
                        <th style="width:180px;text-align:center;border-right:1px solid var(--color-border);">Penilaian mandiri</th>
                        <th style="width:180px;text-align:center;">Penilaian atasan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($categories as $category)
                        <tr style="background:var(--color-bg);">
                            <td class="mono" style="text-align:center;border-right:1px solid var(--color-border);font-weight:600;">
                                {{ $category->code }}.
                            </td>
                            <td colspan="3" style="font-size:14px;font-weight:600;">
                                {{ $category->name }}
                            </td>
                        </tr>

                        @foreach($category->criteria as $criterion)
                            <tr style="background:var(--color-surface-raised);">
                                <td class="mono" style="text-align:center;border-right:1px solid var(--color-border);font-weight:500;">
                                    {{ $criterion->number }}
                                </td>
                                <td colspan="3" style="font-weight:500;color:var(--color-text);">
                                    {{ $criterion->name }}
                                </td>
                            </tr>

                            @foreach($criterion->indicators as $indicator)
                                <tr>
                                    <td class="mono" style="text-align:center;border-right:1px solid var(--color-border);color:var(--color-neutral);">
                                        {{ $indicator->letter }}.
                                    </td>
                                    <td style="border-right:1px solid var(--color-border);line-height:1.5;">
                                        {{ $indicator->statement }}
                                    </td>

                                    <td style="text-align:center;border-right:1px solid var(--color-border);vertical-align:middle;">
                                        @if($canEditSelf && $evaluation->self_status !== 'Submitted')
                                            <select class="form-select" wire:model.defer="selfScores.{{ $indicator->id }}" style="min-height:34px;padding:4px 8px;font-size:13px;">
                                                <option value="">Pilih nilai</option>
                                                <option value="5">5 - Sangat baik</option>
                                                <option value="4">4 - Baik</option>
                                                <option value="3">3 - Cukup</option>
                                                <option value="2">2 - Kurang</option>
                                                <option value="1">1 - Sangat kurang</option>
                                            </select>
                                        @else
                                            <span class="mono" style="font-weight:500;">
                                                {{ $selfScores[$indicator->id] ?? '—' }}
                                            </span>
                                        @endif
                                    </td>

                                    <td style="text-align:center;vertical-align:middle;">
                                        @if($canEditManager && $evaluation->manager_status !== 'Submitted')
                                            <select class="form-select" wire:model.defer="managerScores.{{ $indicator->id }}" style="min-height:34px;padding:4px 8px;font-size:13px;">
                                                <option value="">Pilih nilai</option>
                                                <option value="5">5 - Sangat baik</option>
                                                <option value="4">4 - Baik</option>
                                                <option value="3">3 - Cukup</option>
                                                <option value="2">2 - Kurang</option>
                                                <option value="1">1 - Sangat kurang</option>
                                            </select>
                                        @else
                                            <span class="mono" style="font-weight:500;">
                                                {{ $managerScores[$indicator->id] ?? '—' }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    @endforeach

                    <tr style="background:var(--color-bg);border-top:1px solid var(--color-border-strong);">
                        <td colspan="2" style="text-align:right;border-right:1px solid var(--color-border);font-weight:500;color:var(--color-text-secondary);">
                            Rata-rata skor
                        </td>
                        <td class="mono" style="text-align:center;border-right:1px solid var(--color-border);font-size:15px;font-weight:600;">
                            {{ $evaluation->average_self_score ? number_format($evaluation->average_self_score, 2) : '—' }}
                        </td>
                        <td class="mono" style="text-align:center;font-size:15px;font-weight:600;color:var(--color-primary);">
                            {{ $evaluation->average_manager_score ? number_format($evaluation->average_manager_score, 2) : '—' }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Manager Feedback Notes --}}
    <div class="card" style="padding:20px;margin-bottom:24px;">
        <h3 style="font-size:14px;font-weight:500;margin-bottom:10px;">Catatan atasan</h3>
        @if($canEditManager && $evaluation->manager_status !== 'Submitted')
            <textarea class="form-textarea" wire:model.defer="notes" rows="3" placeholder="Masukkan ulasan atau catatan pengembangan staf"></textarea>
            <div style="display:flex;justify-content:flex-end;margin-top:12px;">
                <button type="button" wire:click="saveManagerAssessment(false)" class="btn btn-secondary btn-sm">
                    Simpan draf penilaian
                </button>
            </div>
        @else
            <p style="font-size:13px;color:var(--color-text-secondary);">
                {{ $evaluation->notes ?: 'Tidak ada catatan khusus dari atasan.' }}
            </p>
        @endif
    </div>

    @if($canEditSelf && $evaluation->self_status !== 'Submitted')
        <div style="display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap;">
            <button type="button" wire:click="saveSelfAssessment(false)" class="btn btn-secondary btn-md">
                Simpan draf
            </button>
            <button type="button" wire:click="saveSelfAssessment(true)" class="btn btn-primary btn-md">
                Kirim penilaian mandiri
            </button>
        </div>
    @endif
</div>
