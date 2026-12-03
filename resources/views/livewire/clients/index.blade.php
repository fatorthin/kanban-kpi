<div>
    <div class="page-header">
        <div>
            <h1 class="page-title">Data klien</h1>
            <p class="text-secondary text-sm mt-1">Kelola daftar klien dan klasifikasi grade layanan</p>
        </div>
        <button type="button" class="btn btn-primary btn-md w-full-mobile" id="btn-add-client" wire:click="$set('showForm', true)">
            <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Tambah klien</span>
        </button>
    </div>

    <div style="margin-bottom:16px;">
        <input type="text" class="form-input w-full-mobile" style="max-width:320px;" wire:model.live="search" placeholder="Cari klien atau kode">
    </div>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Klien</th>
                    <th>Kode</th>
                    <th>Grade</th>
                    <th>Tugas</th>
                    <th style="width:140px;text-align:right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($clients as $client)
                <tr>
                    <td style="font-weight:500;">{{ $client->name }}</td>
                    <td class="mono" style="font-size:13px;">{{ $client->code }}</td>
                    <td>
                        <span class="badge badge-grade-{{ strtolower($client->grade) }}">Grade {{ $client->grade }}</span>
                    </td>
                    <td style="color:var(--color-text-secondary);">{{ $client->tasks_count }} tugas</td>
                    <td style="text-align:right;">
                        <div style="display:flex;gap:6px;justify-content:flex-end;">
                            <button type="button" class="btn btn-ghost btn-sm" wire:click="edit({{ $client->id }})">Edit</button>
                            <button type="button" class="btn btn-danger btn-sm" wire:click="delete({{ $client->id }})" wire:confirm="Hapus klien ini?">Hapus</button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" style="text-align:center;color:var(--color-neutral);padding:40px;">Tidak ada data klien</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($showForm)
    <div class="modal-backdrop">
        <div class="modal" id="modal-client-form">
            <div class="modal-header">
                <h2>{{ $editingId ? 'Edit klien' : 'Klien baru' }}</h2>
                <button type="button" class="btn btn-ghost btn-sm" wire:click="$set('showForm', false)" aria-label="Tutup">
                    <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nama klien *</label>
                    <input type="text" class="form-input" wire:model="name">
                    @error('name')<span class="form-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Kode klien *</label>
                    <input type="text" class="form-input mono" wire:model="code" placeholder="Contoh: PT-ABC">
                    @error('code')<span class="form-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Grade *</label>
                    <select class="form-select" wire:model="grade">
                        @foreach($grades as $g)
                            <option value="{{ $g }}">Grade {{ $g }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-md" wire:click="$set('showForm', false)">Batal</button>
                <button type="button" class="btn btn-primary btn-md" id="btn-save-client" wire:click="save">Simpan</button>
            </div>
        </div>
    </div>
    @endif
</div>
