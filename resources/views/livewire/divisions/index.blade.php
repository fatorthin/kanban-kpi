<div>
    <div class="page-header">
        <div>
            <h1 class="page-title">Divisi</h1>
            <p class="text-secondary text-sm mt-1">Kelola divisi dan departemen perusahaan</p>
        </div>
        <button type="button" class="btn btn-primary btn-md w-full-mobile" wire:click="$set('showForm', true)">
            <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Tambah divisi</span>
        </button>
    </div>

    <div style="margin-bottom:16px;">
        <input type="text" class="form-input w-full-mobile" style="max-width:320px;" wire:model.live="search" placeholder="Cari divisi">
    </div>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Nama divisi</th>
                    <th>Jumlah pengguna</th>
                    <th style="width:140px;text-align:right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($divisions as $div)
                <tr>
                    <td style="font-weight:500;">{{ $div->name }}</td>
                    <td style="color:var(--color-text-secondary);">{{ $div->users_count }} pengguna</td>
                    <td style="text-align:right;">
                        <div style="display:flex;gap:6px;justify-content:flex-end;">
                            <button type="button" class="btn btn-ghost btn-sm" wire:click="edit({{ $div->id }})">Edit</button>
                            @if($div->users_count === 0)
                                <button type="button" class="btn btn-danger btn-sm" wire:click="delete({{ $div->id }})" wire:confirm="Hapus divisi ini?">Hapus</button>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="3" style="text-align:center;color:var(--color-neutral);padding:40px;">Tidak ada data divisi</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($showForm)
    <div class="modal-backdrop">
        <div class="modal" style="max-width:420px;">
            <div class="modal-header">
                <h2>{{ $editingId ? 'Edit divisi' : 'Tambah divisi' }}</h2>
                <button type="button" class="btn btn-ghost btn-sm" wire:click="$set('showForm', false)" aria-label="Tutup">
                    <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Nama divisi *</label>
                    <input type="text" class="form-input" wire:model="name" placeholder="Contoh: Accounting">
                    @error('name')<span class="form-error">{{ $message }}</span>@enderror
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-md" wire:click="$set('showForm', false)">Batal</button>
                <button type="button" class="btn btn-primary btn-md" wire:click="save">Simpan divisi</button>
            </div>
        </div>
    </div>
    @endif
</div>
