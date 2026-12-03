<div>
    {{-- Header --}}
    <div class="page-header">
        <div>
            <h1 class="page-title">Penilaian subjektif kinerja</h1>
            <p class="text-secondary text-sm mt-1">
                Evaluasi kompetensi dasar bulanan (penilaian mandiri dan penilaian atasan)
            </p>
        </div>

        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            @if(auth()->user()->isDirector() || auth()->user()->isManager())
                <a href="{{ route('subjective-evaluations.indicators') }}" wire:navigate class="btn btn-secondary btn-md">
                    <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75" />
                    </svg>
                    <span>Master indikator</span>
                </a>

                <button type="button" wire:click="generateSessions" wire:loading.attr="disabled" class="btn btn-primary btn-md">
                    <svg wire:loading.remove fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span wire:loading.remove>Buka sesi bulan ini</span>
                    <span wire:loading>Memproses...</span>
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

    {{-- Filter Options --}}
    <div class="flex-responsive" style="display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap;align-items:flex-end;">
        <div class="w-full-mobile">
            <label class="form-label">Bulan</label>
            <select class="form-select w-full-mobile" wire:model.live="selectedMonth" style="width:auto;min-width:140px;">
                @foreach($months as $num => $name)
                    <option value="{{ $num }}">{{ $name }}</option>
                @endforeach
            </select>
        </div>

        <div class="w-full-mobile">
            <label class="form-label">Tahun</label>
            <select class="form-select w-full-mobile" wire:model.live="selectedYear" style="width:auto;min-width:100px;">
                @for($y = date('Y'); $y >= date('Y') - 2; $y--)
                    <option value="{{ $y }}">{{ $y }}</option>
                @endfor
            </select>
        </div>

        <div class="w-full-mobile" style="flex:1;min-width:220px;max-width:320px;">
            <label class="form-label">Pencarian</label>
            <input type="text" class="form-input w-full-mobile" wire:model.live.debounce.300ms="search" placeholder="Cari nama staf">
        </div>
    </div>

    {{-- Table Card --}}
    <div class="card" style="overflow:hidden;">
        <div class="table-wrapper" style="border:none;border-radius:0;">
            <table>
                <thead>
                    <tr>
                        <th>Pegawai</th>
                        <th>Penilai</th>
                        <th style="text-align:center;">Penilaian mandiri</th>
                        <th style="text-align:center;">Penilaian atasan</th>
                        <th style="text-align:center;">Rata-rata mandiri</th>
                        <th style="text-align:center;">Rata-rata atasan</th>
                        <th style="text-align:center;">Skor akhir</th>
                        <th style="text-align:right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($evaluations as $eval)
                        <tr>
                            <td>
                                <div style="font-weight:500;color:var(--color-text);">{{ $eval->user->name }}</div>
                                <div style="font-size:12px;color:var(--color-text-secondary);">{{ $eval->user->division->name ?? 'Tanpa divisi' }}</div>
                            </td>
                            <td style="color:var(--color-text-secondary);">
                                {{ $eval->evaluator->name ?? 'Belum ditentukan' }}
                            </td>
                            <td style="text-align:center;">
                                @if($eval->self_status === 'Submitted')
                                    <span class="badge badge-completed">Selesai</span>
                                @else
                                    <span class="badge badge-review">Draf</span>
                                @endif
                            </td>
                            <td style="text-align:center;">
                                @if($eval->manager_status === 'Submitted')
                                    <span class="badge badge-completed">Selesai</span>
                                @else
                                    <span class="badge badge-review">Draf</span>
                                @endif
                            </td>
                            <td style="text-align:center;">
                                {{ $eval->average_self_score ? number_format($eval->average_self_score, 2) : '—' }}
                            </td>
                            <td style="text-align:center;">
                                {{ $eval->average_manager_score ? number_format($eval->average_manager_score, 2) : '—' }}
                            </td>
                            <td style="text-align:center;font-weight:600;color:var(--color-primary);">
                                {{ $eval->final_subjective_score ? number_format($eval->final_subjective_score, 2) : '—' }}
                            </td>
                            <td style="text-align:right;">
                                <a href="{{ route('subjective-evaluations.show', $eval->id) }}" wire:navigate class="btn btn-ghost btn-sm" style="color:var(--color-primary);">
                                    @if(auth()->id() === $eval->user_id && $eval->self_status !== 'Submitted')
                                        Isi mandiri
                                    @elseif((auth()->user()->isDirector() || auth()->id() === $eval->evaluator_id) && $eval->manager_status !== 'Submitted')
                                        Nilai staf
                                    @else
                                        Lihat lembar
                                    @endif
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align:center;padding:48px 24px;color:var(--color-text-secondary);">
                                Belum ada sesi penilaian subjektif untuk periode {{ $selectedMonth }}/{{ $selectedYear }}.
                                @if(auth()->user()->isDirector() || auth()->user()->isManager())
                                    <div style="font-size:12px;color:var(--color-neutral);margin-top:6px;">
                                        Klik tombol Buka sesi bulan ini untuk memulai.
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($evaluations->hasPages())
            <div style="padding:0 24px 20px;">
                {{ $evaluations->links('livewire.pagination-links') }}
            </div>
        @endif
    </div>
</div>
