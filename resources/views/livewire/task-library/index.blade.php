<div>
    <div class="page-header">
        <div>
            <h1 class="page-title">Pustaka tugas</h1>
            <p class="text-secondary text-sm mt-1">Kelola templat tugas standar, SOP, dan poin bawaan</p>
        </div>
        <button type="button" class="btn btn-primary btn-md w-full-mobile" id="btn-add-task-ref" wire:click="$set('showForm', true)">
            <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Tambah referensi</span>
        </button>
    </div>

    {{-- Search --}}
    <div style="margin-bottom:16px;">
        <input type="text" class="form-input w-full-mobile" style="max-width:320px;" wire:model.live="search" placeholder="Cari referensi tugas">
    </div>

    {{-- Table --}}
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Judul</th>
                    <th>Tipe</th>
                    <th>Divisi</th>
                    <th>Poin bawaan</th>
                    <th style="width:140px;text-align:right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($refs as $ref)
                <tr>
                    <td>
                        <div style="font-weight:500;">{{ $ref->title }}</div>
                        @if($ref->description)
                        <div class="text-xs text-muted" style="margin-top:2px;max-width:420px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                            {{ $ref->description }}
                        </div>
                        @endif
                    </td>
                    <td><span class="badge {{ $ref->task_type === 'Client' ? 'badge-new' : 'badge-progress' }}">{{ $ref->task_type === 'Client' ? 'Klien' : 'Internal' }}</span></td>
                    <td style="color:var(--color-text-secondary);">{{ $ref->division?->name ?? '—' }}</td>
                    <td><span class="ledger-tag">{{ $ref->default_difficulty_points }} pts</span></td>
                    <td style="text-align:right;">
                        <div style="display:flex;gap:6px;justify-content:flex-end;">
                            <button type="button" class="btn btn-ghost btn-sm" wire:click="edit({{ $ref->id }})">Edit</button>
                            <button type="button" class="btn btn-danger btn-sm" wire:click="delete({{ $ref->id }})" wire:confirm="Hapus referensi tugas ini?">Hapus</button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" style="text-align:center;color:var(--color-neutral);padding:40px;">Tidak ada referensi tugas</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Form Modal --}}
    @if($showForm)
    <div class="modal-backdrop">
        <div class="modal" id="modal-task-ref-form">
            <div class="modal-header">
                <h2>{{ $editingId ? 'Edit referensi' : 'Referensi tugas baru' }}</h2>
                <button type="button" class="btn btn-ghost btn-sm" wire:click="$set('showForm', false)" aria-label="Tutup">
                    <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Judul *</label>
                    <input type="text" class="form-input" wire:model="title" placeholder="Contoh: SPT Tahunan Badan">
                    @error('title')<span class="form-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label">SOP / Deskripsi</label>
                    <textarea class="form-textarea" wire:model="desc" placeholder="Langkah standar pengerjaan"></textarea>
                </div>
                <div class="responsive-grid grid-cols-1 md:grid-cols-2" style="gap:12px;">
                    <div class="form-group">
                        <label class="form-label">Tipe *</label>
                        <select class="form-select" wire:model="type">
                            <option value="Client">Klien</option>
                            <option value="Internal">Internal</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Divisi</label>
                        <select class="form-select" wire:model="divisionId">
                            <option value="">Semua divisi</option>
                            @foreach($divisions as $div)
                                <option value="{{ $div->id }}">{{ $div->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Poin bawaan *</label>
                        <input type="number" class="form-input tabular-nums" wire:model="points" min="0">
                        @error('points')<span class="form-error">{{ $message }}</span>@enderror
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-md" wire:click="$set('showForm', false)">Batal</button>
                <button type="button" class="btn btn-primary btn-md" id="btn-save-ref" wire:click="save">Simpan</button>
            </div>
        </div>
    </div>
    @endif
</div>
