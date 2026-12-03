<div>
    <div class="page-header">
        <div>
            <h1 class="page-title">Laporan KPI</h1>
            <p class="text-secondary text-sm mt-1">Rekap skor kinerja bulanan dan peringkat staf</p>
        </div>
        @if(auth()->user()->isDirector())
            <button type="button" class="btn btn-primary btn-md w-full-mobile" wire:click="generateReports" wire:loading.attr="disabled">
                <svg wire:loading.remove fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                </svg>
                <span wire:loading.remove>Hitung ulang periode</span>
                <span wire:loading>Memproses...</span>
            </button>
        @endif
    </div>

    {{-- Period selector --}}
    <div class="flex-responsive" style="display:flex;gap:12px;margin-bottom:24px;flex-wrap:wrap;">
        <div class="w-full-mobile">
            <label class="form-label">Bulan</label>
            <select class="form-select w-full-mobile" wire:model.live="month" style="width:auto;min-width:150px;">
                @foreach(range(1,12) as $m)
                    <option value="{{ $m }}">{{ \Carbon\Carbon::createFromDate(null, $m)->translatedFormat('F') }}</option>
                @endforeach
            </select>
        </div>
        <div class="w-full-mobile">
            <label class="form-label">Tahun</label>
            <select class="form-select w-full-mobile" wire:model.live="year" style="width:auto;min-width:110px;">
                @foreach(range(now()->year, now()->year - 2) as $y)
                    <option value="{{ $y }}">{{ $y }}</option>
                @endforeach
            </select>
        </div>
    </div>

    @if($reports->isEmpty())
    <div class="card" style="text-align:center;padding:48px 24px;">
        <div style="width:44px;height:44px;border-radius:var(--radius-md);background:var(--color-surface-raised);border:1px solid var(--color-border);display:flex;align-items:center;justify-content:center;margin:0 auto 12px;">
            <svg style="width:18px;height:18px;color:var(--color-neutral);" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
            </svg>
        </div>
        <p style="font-size:14px;font-weight:500;color:var(--color-text);">Belum ada laporan KPI untuk periode ini</p>
        <p class="text-xs text-muted mt-1">Laporan dihasilkan otomatis setiap tanggal 1</p>
    </div>
    @else
    {{-- Ranking table --}}
    <div class="card" style="margin-bottom:24px;overflow:hidden;">
        <div class="card-header">
            <h3>Peringkat kinerja — {{ \Carbon\Carbon::createFromDate($year, $month)->translatedFormat('F Y') }}</h3>
            <span class="ledger-tag">{{ $reports->count() }} staf</span>
        </div>
        <div class="table-wrapper" style="border:none;border-radius:0;">
            <table>
                <thead>
                    <tr>
                        <th style="width:56px;">Peringkat</th>
                        <th>Staf</th>
                        <th>Produktivitas</th>
                        <th>Kualitas</th>
                        <th>Ketepatan</th>
                        <th>Subjektif</th>
                        <th>Skor NAK</th>
                        <th>Poin beban</th>
                        <th style="width:90px;"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($reports as $i => $report)
                    <tr>
                        <td class="mono" style="color:{{ $i < 3 ? 'var(--color-primary)' : 'var(--color-neutral)' }};font-weight:500;">
                            #{{ $i + 1 }}
                        </td>
                        <td style="font-weight:500;">{{ $report->user?->name }}</td>
                        <td>{{ number_format($report->productivity_score, 1) }}</td>
                        <td>{{ number_format($report->quality_score, 1) }}</td>
                        <td>{{ number_format($report->timeliness_score, 1) }}</td>
                        <td>{{ number_format($report->subjective_score ?? 0, 1) }}</td>
                        <td>
                            <span style="font-weight:600;color:{{ $report->final_kpi_score >= 70 ? 'var(--color-success)' : ($report->final_kpi_score >= 50 ? 'var(--color-warning)' : 'var(--color-error)') }};">
                                {{ number_format($report->final_kpi_score, 1) }}
                            </span>
                        </td>
                        <td><span class="ledger-tag">{{ number_format($report->total_load_points) }} pts</span></td>
                        <td style="text-align:right;">
                            <button type="button" class="btn btn-ghost btn-sm" wire:click="$set('selectedUserId', {{ $report->user_id }})">Detail</button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Drill-down --}}
    @if($detail)
    <div class="card">
        <div class="card-header">
            <h3>{{ $detail->user?->name }} — Rincian kinerja</h3>
            <button type="button" class="btn btn-ghost btn-sm" wire:click="$set('selectedUserId', null)" aria-label="Tutup detail">
                <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
                <span>Tutup</span>
            </button>
        </div>
        <div class="card-body">
            <div style="display:flex;align-items:baseline;justify-content:space-between;flex-wrap:wrap;gap:16px;padding-bottom:20px;margin-bottom:20px;border-bottom:1px solid var(--color-border);">
                <div>
                    <div style="font-size:12px;color:var(--color-neutral);margin-bottom:4px;">Skor akhir (NAK)</div>
                    <div class="kpi-score-large" style="color:var(--color-primary);">{{ number_format($detail->final_kpi_score, 2) }}</div>
                </div>
                <span class="ledger-tag">{{ number_format($detail->total_load_points) }} poin beban</span>
            </div>

            <div class="responsive-grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 md:gap-6" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(160px, 1fr));gap:16px;">
                @foreach([
                    'productivity_score' => ['S_prod', 'Produktivitas'],
                    'quality_score'      => ['S_qual', 'Kualitas'],
                    'timeliness_score'   => ['S_time', 'Ketepatan waktu'],
                    'subjective_score'   => ['S_subj', 'Penilaian subjektif'],
                ] as $field => [$code, $label])
                <div style="padding:16px;background:var(--color-bg);border:1px solid var(--color-border);border-radius:var(--radius-md);">
                    <div style="font-size:12px;color:var(--color-text-secondary);">{{ $label }}</div>
                    <div style="display:flex;align-items:baseline;justify-content:space-between;margin-top:6px;margin-bottom:10px;">
                        <span class="tabular-nums" style="font-size:24px;font-weight:500;color:var(--color-text);">{{ number_format($detail->$field ?? 0, 1) }}</span>
                        <span class="mono" style="font-size:11px;color:var(--color-neutral);">{{ $code }}</span>
                    </div>
                    <div class="kpi-bar-track">
                        <div class="kpi-bar-fill" style="width:{{ min(100, $detail->$field ?? 0) }}%"></div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif
    @endif
</div>
