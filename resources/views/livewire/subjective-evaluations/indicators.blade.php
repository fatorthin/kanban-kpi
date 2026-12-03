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
                <h1 class="page-title">Master indikator penilaian</h1>
                <p class="text-secondary text-sm mt-1">
                    Kelola kategori, kriteria, dan indikator penilaian kompetensi dasar (RAFA)
                </p>
            </div>
        </div>
    </div>

    @if (session()->has('success'))
        <div class="alert alert-success"><span>{{ session('success') }}</span></div>
    @endif

    <div style="display:flex;flex-direction:column;gap:20px;">
        @foreach($categories as $category)
            <div class="card" style="overflow:hidden;">
                <div class="card-header" style="background:var(--color-bg);">
                    <h3>{{ $category->code }}. {{ $category->name }}</h3>
                </div>

                <div>
                    @foreach($category->criteria as $criterion)
                        <div style="padding:20px 24px;border-bottom:1px solid var(--color-border);">
                            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;gap:12px;">
                                <h4 style="font-size:14px;font-weight:500;color:var(--color-text);">
                                    {{ $criterion->number }}. {{ $criterion->name }}
                                </h4>
                                <button type="button" wire:click="openCreateModal({{ $criterion->id }})" class="btn btn-ghost btn-sm" style="color:var(--color-primary);">
                                    + Tambah indikator
                                </button>
                            </div>

                            <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:8px;">
                                @forelse($criterion->indicators as $indicator)
                                    <li style="padding:10px 14px;border:1px solid var(--color-border);border-radius:var(--radius-md);background:var(--color-bg);display:flex;align-items:center;justify-content:space-between;gap:12px;">
                                        <div style="display:flex;align-items:flex-start;gap:8px;font-size:13px;">
                                            <span class="mono" style="font-weight:500;color:var(--color-neutral);">{{ $indicator->letter }}.</span>
                                            <span style="color:var(--color-text);">{{ $indicator->statement }}</span>
                                        </div>
                                        <div style="display:flex;align-items:center;gap:6px;flex-shrink:0;">
                                            <button type="button" wire:click="openEditModal({{ $indicator->id }})" class="btn btn-ghost btn-sm">
                                                Edit
                                            </button>
                                            <button type="button" wire:click="deleteIndicator({{ $indicator->id }})" wire:confirm="Yakin ingin menghapus indikator ini?" class="btn btn-ghost btn-sm" style="color:var(--color-error);">
                                                Hapus
                                            </button>
                                        </div>
                                    </li>
                                @empty
                                    <li style="font-size:13px;color:var(--color-neutral);">Belum ada indikator untuk kriteria ini</li>
                                @endforelse
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    {{-- Indicator Modal --}}
    @if($showIndicatorModal)
        <div class="modal-backdrop">
            <div class="modal" style="max-width:480px;">
                <div class="modal-header">
                    <h3>{{ $editingIndicatorId ? 'Edit indikator' : 'Tambah indikator baru' }}</h3>
                    <button type="button" wire:click="closeModal" class="btn btn-ghost btn-sm" aria-label="Tutup">
                        <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">Huruf poin (contoh: a, b, c)</label>
                        <input type="text" class="form-input mono" wire:model.defer="letter">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Pernyataan indikator</label>
                        <textarea class="form-textarea" wire:model.defer="statement" rows="3"></textarea>
                    </div>

                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Urutan</label>
                        <input type="number" class="form-input tabular-nums" wire:model.defer="sortOrder">
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" wire:click="closeModal" class="btn btn-secondary btn-md">Batal</button>
                    <button type="button" wire:click="saveIndicator" class="btn btn-primary btn-md">Simpan</button>
                </div>
            </div>
        </div>
    @endif
</div>
