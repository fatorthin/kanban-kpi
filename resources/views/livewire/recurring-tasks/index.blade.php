<div>
    <div class="page-header">
        <div>
            <h1 class="page-title">Tugas berulang</h1>
            <p class="text-secondary text-sm mt-1">Kelola jadwal tugas otomatis dan aturan penugasan</p>
        </div>
        @if(auth()->user()->isManager() || auth()->user()->isDirector())
        <button type="button" class="btn btn-primary btn-md w-full-mobile" id="btn-add-recurring" wire:click="$set('showForm', true)">
            <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Tambah jadwal</span>
        </button>
        @endif
    </div>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Referensi / Judul</th>
                    <th class="hidden-mobile">Klien</th>
                    <th class="hidden-mobile">PIC</th>
                    <th>Jadwal</th>
                    <th>Status</th>
                    @if(auth()->user()->isManager() || auth()->user()->isDirector())
                    <th style="width:100px;text-align:right;">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($recurringTasks as $task)
                <tr>
                    <td>
                        <div style="font-weight:500;">{{ $task->taskReference->title }}</div>
                    </td>
                    <td class="hidden-mobile" style="color:var(--color-text-secondary);">{{ $task->client?->name ?? 'Internal' }}</td>
                    <td class="hidden-mobile">
                        <div style="display:flex;align-items:center;gap:8px;">
                            <div style="width:24px;height:24px;border-radius:var(--radius-full);background:var(--color-surface-raised);border:1px solid var(--color-border);color:var(--color-text);display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:500;">
                                {{ strtoupper(substr($task->pic?->name ?? 'U', 0, 2)) }}
                            </div>
                            <span>{{ $task->pic?->name ?? '—' }}</span>
                        </div>
                    </td>
                    <td>
                        <span class="badge badge-new">{{ $task->frequency }}</span>
                        @if($task->frequency === 'Monthly' && $task->day_of_month)
                            <span class="mono text-xs text-muted" style="margin-left:6px;">tgl {{ $task->day_of_month }}</span>
                        @endif
                    </td>
                    <td>
                        <button type="button" class="badge {{ $task->is_active ? 'badge-completed' : 'badge-review' }}" style="cursor:pointer;"
                                wire:click="toggle({{ $task->id }})">
                            {{ $task->is_active ? 'Aktif' : 'Dijeda' }}
                        </button>
                    </td>
                    @if(auth()->user()->isManager() || auth()->user()->isDirector())
                    <td style="text-align:right;">
                        <button type="button" class="btn btn-ghost btn-sm" wire:click="$set('editingId', {{ $task->id }}); $set('showForm', true)">Edit</button>
                    </td>
                    @endif
                </tr>
                @empty
                <tr><td colspan="{{ (auth()->user()->isManager() || auth()->user()->isDirector()) ? '6' : '5' }}" style="text-align:center;color:var(--color-neutral);padding:40px;">Tidak ada jadwal tugas berulang</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($showForm)
    <div class="modal-backdrop">
        <div class="modal" id="modal-recurring-form">
            <div class="modal-header">
                <h2>{{ $editingId ? 'Edit jadwal' : 'Jadwal baru' }}</h2>
                <button type="button" class="btn btn-ghost btn-sm" wire:click="$set('showForm', false)" aria-label="Tutup">
                    <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Referensi tugas *</label>
                    <select class="form-select" wire:model.live="refId">
                        <option value="">Pilih referensi</option>
                        @foreach($references as $ref)
                            <option value="{{ $ref->id }}">{{ $ref->title }}</option>
                        @endforeach
                    </select>
                    @error('refId')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                @php $selectedRef = $references->firstWhere('id', $refId); @endphp

                @if($selectedRef && $selectedRef->task_type === 'Client')
                <div class="form-group">
                    <label class="form-label">Klien *</label>
                    <select class="form-select" wire:model="clientId">
                        <option value="">Pilih klien</option>
                        @foreach($clients as $client)
                            <option value="{{ $client->id }}">{{ $client->name }}</option>
                        @endforeach
                    </select>
                    @error('clientId')<span class="form-error">{{ $message }}</span>@enderror
                </div>
                @endif

                <div class="form-group">
                    <label class="form-label">PIC *</label>
                    <select class="form-select" wire:model="picId">
                        <option value="">Pilih staf</option>
                        @foreach($staff as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                    @error('picId')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="responsive-grid grid-cols-1 md:grid-cols-2" style="gap:12px;">
                    <div class="form-group">
                        <label class="form-label">Frekuensi *</label>
                        <select class="form-select" wire:model.live="frequency">
                            <option value="Daily">Harian</option>
                            <option value="Weekly">Mingguan</option>
                            <option value="Monthly">Bulanan</option>
                            <option value="Yearly">Tahunan</option>
                        </select>
                    </div>
                    @if($frequency === 'Monthly')
                    <div class="form-group">
                        <label class="form-label">Tanggal setiap bulan *</label>
                        <input type="number" class="form-input tabular-nums" wire:model="dayOfMonth" min="1" max="31">
                        @error('dayOfMonth')<span class="form-error">{{ $message }}</span>@enderror
                    </div>
                    @endif
                </div>

                <label style="display:flex;align-items:center;gap:8px;font-size:14px;cursor:pointer;">
                    <input type="checkbox" id="is_active" wire:model="isActive" style="width:16px;height:16px;accent-color:var(--color-primary);">
                    <span>Jadwal aktif</span>
                </label>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-md" wire:click="$set('showForm', false)">Batal</button>
                <button type="button" class="btn btn-primary btn-md" id="btn-save-recurring" wire:click="save">Simpan jadwal</button>
            </div>
        </div>
    </div>
    @endif
</div>
