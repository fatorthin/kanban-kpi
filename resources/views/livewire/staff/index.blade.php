<div>
    <div class="page-header">
        <div>
            <h1 class="page-title">Manajemen pengguna</h1>
            <p class="text-secondary text-sm mt-1">Kelola akun pengguna, peran, divisi, dan struktur atasan</p>
        </div>
        <button type="button" class="btn btn-primary btn-md w-full-mobile" id="btn-add-staff" wire:click="$set('showForm', true)">
            <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Tambah pengguna</span>
        </button>
    </div>

    <div style="margin-bottom:16px;">
        <input type="text" class="form-input w-full-mobile" style="max-width:320px;" wire:model.live="search" placeholder="Cari nama atau email">
    </div>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Nama & Jabatan</th>
                    <th>Email</th>
                    <th>WhatsApp</th>
                    <th>Peran</th>
                    <th>Divisi</th>
                    <th>Atasan</th>
                    <th>Status</th>
                    <th style="width:90px;text-align:right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div style="width:32px;height:32px;border-radius:var(--radius-full);background:var(--color-surface-raised);border:1px solid var(--color-border);color:var(--color-text);display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:500;flex-shrink:0;">
                                {{ strtoupper(substr($user->name, 0, 2)) }}
                            </div>
                            <div style="flex:1;min-width:0;">
                                <div style="font-weight:500;">{{ $user->name }}</div>
                                <div style="font-size:12px;color:var(--color-text-secondary);">{{ $user->position_name ?: '—' }}</div>
                            </div>
                        </div>
                    </td>
                    <td style="color:var(--color-text-secondary);">{{ $user->email }}</td>
                    <td class="mono" style="font-size:13px;color:var(--color-text-secondary);">{{ $user->whatsapp_number ?: '—' }}</td>
                    <td>
                        @php $roleColors = ['director'=>'badge-revision','manager'=>'badge-review','staff'=>'badge-new']; @endphp
                        <span class="badge {{ $roleColors[$user->roles->first()?->name ?? 'staff'] ?? 'badge-new' }}">
                            {{ ucfirst($user->roles->first()?->name ?? '—') }}
                        </span>
                    </td>
                    <td style="color:var(--color-text-secondary);">{{ $user->division?->name ?? '—' }}</td>
                    <td style="color:var(--color-text-secondary);">
                        @if($user->hasAnyRole(['staff', 'manager']))
                            {{ $user->managers->pluck('name')->implode(', ') ?: '—' }}
                        @else
                            —
                        @endif
                    </td>
                    <td>
                        <button type="button" wire:click="toggleActive({{ $user->id }})"
                                class="badge {{ $user->is_active ? 'badge-completed' : 'badge-revision' }}"
                                style="cursor:pointer;">
                            {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                        </button>
                    </td>
                    <td style="text-align:right;">
                        <button type="button" class="btn btn-ghost btn-sm" wire:click="edit({{ $user->id }})">Edit</button>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" style="text-align:center;color:var(--color-neutral);padding:40px;">Tidak ada data pengguna</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($showForm)
    <div class="modal-backdrop">
        <div class="modal" id="modal-staff-form">
            <div class="modal-header">
                <h2>{{ $editingId ? 'Edit pengguna' : 'Tambah pengguna' }}</h2>
                <button type="button" class="btn btn-ghost btn-sm" wire:click="$set('showForm', false)" aria-label="Tutup">
                    <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="modal-body" style="max-height:70vh;overflow-y:auto;">
                <div class="responsive-grid grid-cols-1 md:grid-cols-2" style="gap:12px;">
                    <div class="form-group">
                        <label class="form-label">Nama *</label>
                        <input type="text" class="form-input" wire:model="name">
                        @error('name')<span class="form-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jabatan</label>
                        <input type="text" class="form-input" wire:model="positionName" placeholder="Contoh: Senior Accountant">
                        @error('positionName')<span class="form-error">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Email *</label>
                    <input type="email" class="form-input" wire:model="email">
                    @error('email')<span class="form-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Nomor WhatsApp</label>
                    <div style="display:flex;">
                        <span class="mono" style="background:var(--color-bg);border:1px solid var(--color-border-strong);border-right:none;padding:0 12px;border-radius:var(--radius-md) 0 0 var(--radius-md);font-size:13px;color:var(--color-neutral);font-weight:500;display:flex;align-items:center;">+62</span>
                        <input type="text" class="form-input mono" style="border-top-left-radius:0;border-bottom-left-radius:0;" wire:model="whatsappNumber" placeholder="8123456789">
                    </div>
                    @error('whatsappNumber')<span class="form-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Kata sandi {{ $editingId ? '(kosongkan jika tidak diubah)' : '*' }}</label>
                    <input type="password" class="form-input" wire:model="password">
                    @error('password')<span class="form-error">{{ $message }}</span>@enderror
                </div>
                <div class="responsive-grid grid-cols-1 md:grid-cols-2" style="gap:12px;">
                    <div class="form-group">
                        <label class="form-label">Peran *</label>
                        <select class="form-select" wire:model.live="role">
                            <option value="staff">Staff</option>
                            <option value="manager">Manager</option>
                            <option value="director">Director</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Divisi</label>
                        <select class="form-select" wire:model="divisionId">
                            <option value="">Tanpa divisi</option>
                            @foreach($divisions as $div)
                                <option value="{{ $div->id }}">{{ $div->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @if(in_array($role, ['staff', 'manager']))
                <div class="form-group">
                    <label class="form-label">Atasan langsung</label>
                    <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(150px, 1fr));gap:8px;background:var(--color-bg);padding:12px;border:1px solid var(--color-border);border-radius:var(--radius-md);max-height:150px;overflow-y:auto;">
                        @foreach($managers as $m)
                            @if($m->id !== $editingId)
                            <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer;">
                                <input type="checkbox" wire:model="managerIds" value="{{ $m->id }}" style="accent-color:var(--color-primary);">
                                <span>{{ $m->name }}</span>
                            </label>
                            @endif
                        @endforeach
                    </div>
                    @error('managerIds')<span class="form-error">{{ $message }}</span>@enderror
                </div>
                @endif

                <label style="display:flex;align-items:center;gap:8px;font-size:14px;cursor:pointer;">
                    <input type="checkbox" wire:model="isActive" style="width:16px;height:16px;accent-color:var(--color-primary);">
                    <span>Akun aktif</span>
                </label>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-md" wire:click="$set('showForm', false)">Batal</button>
                <button type="button" class="btn btn-primary btn-md" id="btn-save-staff" wire:click="save">Simpan pengguna</button>
            </div>
        </div>
    </div>
    @endif
</div>
