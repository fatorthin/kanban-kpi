<div>
    <div class="page-header">
        <div>
            <h1 class="page-title">Pengali grade</h1>
            <p class="text-secondary text-sm mt-1">Atur pengali poin produktivitas untuk setiap grade klien</p>
        </div>
        <button type="button" class="btn btn-primary btn-md" wire:click="$set('showAddForm', true)">
            <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Tambah grade</span>
        </button>
    </div>

    @if($showAddForm)
    <div class="card" style="margin-bottom:24px;padding:20px;border-color:var(--color-primary);">
        <h3 style="font-size:15px;font-weight:500;margin-bottom:16px;">Tambah grade baru</h3>
        <div class="flex-responsive" style="display:flex;gap:16px;align-items:flex-end;">
            <div style="flex:1;">
                <label class="form-label">Nama grade (contoh: H)</label>
                <input type="text" class="form-input mono" wire:model="newGrade" placeholder="H">
                @error('newGrade') <span class="form-error">{{ $message }}</span> @enderror
            </div>
            <div style="flex:1;">
                <label class="form-label">Nilai pengali</label>
                <input type="number" step="0.1" class="form-input tabular-nums" wire:model="newMultiplier">
                @error('newMultiplier') <span class="form-error">{{ $message }}</span> @enderror
            </div>
            <div style="display:flex;gap:8px;">
                <button type="button" class="btn btn-primary btn-md" wire:click="create">Simpan grade</button>
                <button type="button" class="btn btn-secondary btn-md" wire:click="$set('showAddForm', false)">Batal</button>
            </div>
        </div>
    </div>
    @endif

    <div class="card" style="overflow:hidden;">
        <div class="table-wrapper" style="border:none;border-radius:0;">
            <table>
                <thead>
                    <tr>
                        <th>Grade</th>
                        <th>Pengali saat ini</th>
                        <th style="width:200px;text-align:right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($multipliers as $m)
                    <tr>
                        <td style="font-weight:500;">Grade {{ $m->grade }}</td>
                        <td>
                            @if($editingId === $m->id)
                                <div style="display:flex;align-items:center;gap:8px;">
                                    <input type="number" step="0.1" class="form-input tabular-nums" style="width:100px;min-height:32px;padding:4px 8px;" wire:model="multiplierValue">
                                    <span class="mono text-xs text-muted">x</span>
                                </div>
                                @error('multiplierValue') <span class="form-error">{{ $message }}</span> @enderror
                            @else
                                <span class="ledger-tag">
                                    {{ number_format($m->multiplier, 2) }}x
                                </span>
                            @endif
                        </td>
                        <td style="text-align:right;">
                            @if($editingId === $m->id)
                                <div style="display:flex;gap:6px;justify-content:flex-end;">
                                    <button type="button" class="btn btn-primary btn-sm" wire:click="save">Simpan</button>
                                    <button type="button" class="btn btn-secondary btn-sm" wire:click="cancel">Batal</button>
                                </div>
                            @else
                                <div style="display:flex;gap:6px;justify-content:flex-end;">
                                    <button type="button" class="btn btn-ghost btn-sm" wire:click="edit({{ $m->id }})">Ubah nilai</button>
                                    <button type="button" class="btn btn-danger btn-sm" wire:click="delete({{ $m->id }})" wire:confirm="Yakin ingin menghapus grade ini?">Hapus</button>
                                </div>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div style="margin-top:24px;padding:16px 20px;background:var(--color-surface);border:1px solid var(--color-border);border-radius:var(--radius-lg);display:flex;gap:14px;align-items:flex-start;">
        <div style="width:36px;height:36px;border-radius:var(--radius-md);background:var(--color-primary-soft);color:var(--color-primary);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width:18px;height:18px;">
                <path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
            </svg>
        </div>
        <div>
            <h4 style="font-size:14px;font-weight:500;margin-bottom:4px;">Informasi perhitungan</h4>
            <p style="font-size:13px;color:var(--color-text-secondary);line-height:1.6;">
                Pengali memberi bobot lebih pada klien dengan grade lebih tinggi. Sistem otomatis mengalikan poin kesulitan tugas dengan pengali grade klien terkait.
            </p>
            <div class="ledger-tag" style="margin-top:8px;">
                Poin akhir = Poin kesulitan × Pengali grade
            </div>
        </div>
    </div>
</div>
