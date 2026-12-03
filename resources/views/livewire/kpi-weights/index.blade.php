<div>
    {{-- Header --}}
    <div class="page-header">
        <div>
            <h1 class="page-title">Pengaturan bobot KPI</h1>
            <p class="text-secondary text-sm mt-1">
                Atur komposisi persentase bobot Production, Quality, Timeliness, dan Penilaian Subjektif
            </p>
        </div>

        <button type="button" wire:click="openPeriodModal()" class="btn btn-primary btn-md">
            <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Tambah bobot periode</span>
        </button>
    </div>

    {{-- Flash Notifications --}}
    @if (session()->has('success'))
        <div class="alert alert-success">
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if (session()->has('error'))
        <div class="alert alert-error">
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- Global Default Weights Card --}}
    <div class="card" style="margin-bottom:24px;">
        <div class="card-header">
            <h3>Bobot standar global (default)</h3>
            <span class="ledger-tag">Total wajib 100%</span>
        </div>
        <div class="card-body">
            <p style="font-size:13px;color:var(--color-text-secondary);margin-bottom:20px;">
                Bobot ini dipakai otomatis saat menghitung laporan KPI bulanan bila tidak ada konfigurasi khusus untuk periode tersebut. Total keempat komponen harus tepat 100%.
            </p>

            <form wire:submit.prevent="saveDefaultWeights">
                <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(180px, 1fr));gap:16px;margin-bottom:20px;">
                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Bobot produksi (%)</label>
                        <input type="number" step="0.1" min="0" max="100" class="form-input tabular-nums" wire:model.live="defaultProduction">
                        <span style="font-size:12px;color:var(--color-neutral);margin-top:4px;display:block;">Skor poin tugas selesai</span>
                    </div>

                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Bobot kualitas (%)</label>
                        <input type="number" step="0.1" min="0" max="100" class="form-input tabular-nums" wire:model.live="defaultQuality">
                        <span style="font-size:12px;color:var(--color-neutral);margin-top:4px;display:block;">Persentase bebas revisi</span>
                    </div>

                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Bobot ketepatan (%)</label>
                        <input type="number" step="0.1" min="0" max="100" class="form-input tabular-nums" wire:model.live="defaultTimeliness">
                        <span style="font-size:12px;color:var(--color-neutral);margin-top:4px;display:block;">Ketepatan waktu tenggat</span>
                    </div>

                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Bobot subjektif (%)</label>
                        <input type="number" step="0.1" min="0" max="100" class="form-input tabular-nums" wire:model.live="defaultSubjective">
                        <span style="font-size:12px;color:var(--color-neutral);margin-top:4px;display:block;">Evaluasi diri & atasan</span>
                    </div>
                </div>

                @php
                    $defaultTotal = $defaultProduction + $defaultQuality + $defaultTimeliness + $defaultSubjective;
                    $isDefaultValid = abs($defaultTotal - 100.0) < 0.01;
                @endphp

                <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 16px;background:var(--color-bg);border-radius:var(--radius-md);border:1px solid var(--color-border);flex-wrap:wrap;gap:12px;">
                    <div style="font-size:13px;display:flex;align-items:center;gap:8px;">
                        <span style="color:var(--color-text-secondary);">Total bobot:</span>
                        <span class="mono" style="font-size:15px;font-weight:600;color:{{ $isDefaultValid ? 'var(--color-success)' : 'var(--color-error)' }};">
                            {{ number_format($defaultTotal, 1) }}%
                        </span>
                        @if(!$isDefaultValid)
                            <span style="font-size:12px;color:var(--color-error);">Total harus tepat 100%</span>
                        @endif
                    </div>

                    <button type="submit" class="btn btn-primary btn-md" {{ !$isDefaultValid ? 'disabled' : '' }}>
                        Simpan bobot standar
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Period Specific Weights Card & Table --}}
    <div class="card" style="overflow:hidden;">
        <div class="card-header">
            <h3>Konfigurasi bobot khusus periode bulanan</h3>
        </div>

        <div class="table-wrapper" style="border:none;border-radius:0;">
            <table>
                <thead>
                    <tr>
                        <th>Periode</th>
                        <th style="text-align:center;">Produksi</th>
                        <th style="text-align:center;">Kualitas</th>
                        <th style="text-align:center;">Ketepatan</th>
                        <th style="text-align:center;">Subjektif</th>
                        <th style="text-align:center;">Total</th>
                        <th style="text-align:right;width:140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($periodSettings as $setting)
                        @php
                            $pTotal = $setting->production_weight + $setting->quality_weight + $setting->timeliness_weight + $setting->subjective_weight;
                        @endphp
                        <tr>
                            <td style="font-weight:500;">
                                {{ $months[$setting->month] ?? $setting->month }} {{ $setting->year }}
                            </td>
                            <td style="text-align:center;">{{ number_format($setting->production_weight, 1) }}%</td>
                            <td style="text-align:center;">{{ number_format($setting->quality_weight, 1) }}%</td>
                            <td style="text-align:center;">{{ number_format($setting->timeliness_weight, 1) }}%</td>
                            <td style="text-align:center;">{{ number_format($setting->subjective_weight, 1) }}%</td>
                            <td style="text-align:center;">
                                <span class="badge {{ abs($pTotal - 100.0) < 0.01 ? 'badge-completed' : 'badge-revision' }}">
                                    {{ number_format($pTotal, 1) }}%
                                </span>
                            </td>
                            <td style="text-align:right;">
                                <div style="display:flex;align-items:center;justify-content:flex-end;gap:6px;">
                                    <button type="button" wire:click="openPeriodModal({{ $setting->id }})" class="btn btn-ghost btn-sm">Edit</button>
                                    <button type="button" wire:click="deletePeriodWeight({{ $setting->id }})" wire:confirm="Hapus bobot khusus periode ini?" class="btn btn-ghost btn-sm" style="color:var(--color-error);">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center;padding:40px;color:var(--color-neutral);">
                                Belum ada penyesuaian bobot khusus per bulan. Semua laporan KPI memakai bobot standar global.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Period Weight Modal --}}
    @if($showPeriodModal)
        <div class="modal-backdrop">
            <div class="modal">
                <div class="modal-header">
                    <h3>{{ $editingId ? 'Edit bobot periode' : 'Tambah bobot periode' }}</h3>
                    <button type="button" wire:click="closeModal" class="btn btn-ghost btn-sm" aria-label="Tutup">
                        <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="modal-body">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px;">
                        <div class="form-group" style="margin:0;">
                            <label class="form-label">Bulan</label>
                            <select class="form-select" wire:model="selectedMonth">
                                @foreach($months as $num => $name)
                                    <option value="{{ $num }}">{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group" style="margin:0;">
                            <label class="form-label">Tahun</label>
                            <select class="form-select" wire:model="selectedYear">
                                @for($y = date('Y'); $y >= date('Y') - 2; $y--)
                                    <option value="{{ $y }}">{{ $y }}</option>
                                @endfor
                            </select>
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px;">
                        <div class="form-group" style="margin:0;">
                            <label class="form-label">Produksi (%)</label>
                            <input type="number" step="0.1" class="form-input tabular-nums" wire:model.live="periodProduction">
                        </div>

                        <div class="form-group" style="margin:0;">
                            <label class="form-label">Kualitas (%)</label>
                            <input type="number" step="0.1" class="form-input tabular-nums" wire:model.live="periodQuality">
                        </div>

                        <div class="form-group" style="margin:0;">
                            <label class="form-label">Ketepatan (%)</label>
                            <input type="number" step="0.1" class="form-input tabular-nums" wire:model.live="periodTimeliness">
                        </div>

                        <div class="form-group" style="margin:0;">
                            <label class="form-label">Subjektif (%)</label>
                            <input type="number" step="0.1" class="form-input tabular-nums" wire:model.live="periodSubjective">
                        </div>
                    </div>

                    @php
                        $modalTotal = $periodProduction + $periodQuality + $periodTimeliness + $periodSubjective;
                    @endphp
                    <div style="padding:10px 14px;background:var(--color-bg);border:1px solid var(--color-border);border-radius:var(--radius-md);font-size:13px;display:flex;align-items:center;justify-content:space-between;">
                        <span style="color:var(--color-text-secondary);">Total persentase</span>
                        <span class="mono" style="font-weight:600;color:{{ abs($modalTotal - 100.0) < 0.01 ? 'var(--color-success)' : 'var(--color-error)' }};">
                            {{ number_format($modalTotal, 1) }}%
                        </span>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" wire:click="closeModal" class="btn btn-secondary btn-md">Batal</button>
                    <button type="button" wire:click="savePeriodWeights" class="btn btn-primary btn-md" {{ abs($modalTotal - 100.0) >= 0.01 ? 'disabled' : '' }}>
                        Simpan bobot periode
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
