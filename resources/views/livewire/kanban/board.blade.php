<div wire:poll.5s.visible>
    {{-- ================================================================ Header --}}
    <div class="page-header">
        <div>
            <h1 class="page-title">Papan Kanban</h1>
            <p class="text-secondary text-sm mt-1">Geser kartu antar kolom untuk memperbarui status pengerjaan tugas</p>
        </div>
        <div class="flex gap-2">
            @if (auth()->user()->isManager() || auth()->user()->isDirector())
                <button type="button" class="btn btn-primary btn-md" id="btn-create-task" wire:click="$set('showForm', true)">
                    <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Tugas baru</span>
                </button>
            @endif
        </div>
    </div>

    {{-- ================================================================ Filters --}}
    <div class="flex-responsive" style="display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap;align-items:center;">
        <div class="w-full-mobile" style="position:relative;flex:1;min-width:220px;max-width:320px;">
            <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--color-neutral);pointer-events:none;">
                <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width:16px;height:16px;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
            </span>
            <input type="text" class="form-input w-full-mobile" placeholder="Cari tugas, klien, atau PIC"
                   style="padding-left:36px;padding-right:34px;"
                   wire:model.live.debounce.300ms="search">

            @if($search)
                <button type="button"
                        style="position:absolute;right:10px;top:50%;transform:translateY(-50%);color:var(--color-neutral);background:none;border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;padding:0;"
                        wire:click="resetSearch"
                        title="Bersihkan pencarian"
                        aria-label="Bersihkan pencarian">
                    <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width:16px;height:16px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            @endif
        </div>

        <select class="form-select w-full-mobile" style="width:auto;" wire:model.live="filterType">
            <option value="">Semua tipe</option>
            <option value="Client">Klien</option>
            <option value="Internal">Internal</option>
        </select>

        @if (auth()->user()->isManager() || auth()->user()->isDirector())
            <select class="form-select w-full-mobile" style="width:auto;" wire:model.live="filterPic">
                <option value="">Semua staf</option>
                @foreach ($staff as $s)
                    <option value="{{ $s->id }}">{{ $s->name }}{{ $s->id === auth()->id() ? ' (Saya)' : '' }}</option>
                @endforeach
            </select>
        @endif
    </div>

    {{-- ================================================================ Board --}}
    @php
        $columnDots = [
            'New'         => 'var(--color-primary)',
            'In_Progress' => 'var(--color-warning)',
            'Review'      => 'var(--color-neutral)',
            'Revision'    => 'var(--color-error)',
            'Completed'   => 'var(--color-success)',
        ];
        $columnLabels = [
            'New'         => 'Baru',
            'In_Progress' => 'Dikerjakan',
            'Review'      => 'Review',
            'Revision'    => 'Revisi',
            'Completed'   => 'Selesai',
        ];
    @endphp

    <div class="kanban-board" x-data="{
        initSortable() {
            document.querySelectorAll('.kanban-cards').forEach(el => {
                if (el.sortableInstance) el.sortableInstance.destroy();
                el.sortableInstance = new Sortable(el, {
                    group: 'kanban',
                    animation: 150,
                    ghostClass: 'kanban-card-ghost',
                    onEnd: (evt) => {
                        if (evt.from === evt.to && evt.oldIndex === evt.newIndex) return;

                        let taskId = evt.item.dataset.taskId;
                        let newStatus = evt.to.dataset.status;

                        let newOrder = Array.from(evt.to.children)
                            .filter(child => child.dataset && child.dataset.taskId)
                            .map(child => child.dataset.taskId);

                        if (taskId && newStatus) {
                            $wire.updateTaskOrder(taskId, newStatus, newOrder);
                        }
                    }
                });
            });
        }
    }" x-init="initSortable();
    Livewire.hook('morph.updated', () => {
        initSortable();
    });">
        @foreach ($statuses as $status)
            @php $columnTasks = $tasks[$status] ?? collect(); @endphp
            <div class="kanban-column" id="col-{{ strtolower(str_replace('_', '-', $status)) }}">
                <div class="kanban-column-header">
                    <span class="kanban-column-title">
                        <span class="status-dot" style="background:{{ $columnDots[$status] }};"></span>
                        <span>{{ $columnLabels[$status] }}</span>
                    </span>
                    <span class="kanban-column-count">{{ $totalCounts[$status] }}</span>
                </div>
                <div class="kanban-cards" data-status="{{ $status }}">
                    @forelse($columnTasks as $task)
                        <div class="kanban-card {{ $task->is_takeover ? 'is-takeover' : '' }}" id="task-card-{{ $task->id }}" data-task-id="{{ $task->id }}" wire:click="$dispatch('openTask', { taskId: {{ $task->id }} })">

                            @if ($task->is_takeover || $task->unread_messages_count > 0)
                                <div style="display:flex;align-items:center;gap:6px;margin-bottom:8px;flex-wrap:wrap;">
                                    @if ($task->unread_messages_count > 0)
                                        <span class="badge badge-new">
                                            {{ $task->unread_messages_count }} pesan baru
                                        </span>
                                    @endif

                                    @if ($task->is_takeover)
                                        <span class="badge badge-takeover">
                                            <svg style="width:12px;height:12px;" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                                            </svg>
                                            <span>Ambil alih</span>
                                        </span>
                                    @endif
                                </div>
                            @endif

                            <div class="kanban-card-title">{{ $task->title }}</div>

                            <div class="kanban-card-meta">
                                @if ($task->client)
                                    <div class="kanban-card-meta-item">
                                        <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21" />
                                        </svg>
                                        <span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $task->client->name }}</span>
                                    </div>
                                @endif
                                <div class="kanban-card-meta-item">
                                    <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                                    </svg>
                                    <span>{{ $task->pic?->name ?? '—' }}</span>
                                </div>
                                <div class="kanban-card-meta-item">
                                    <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                    </svg>
                                    <span class="tabular-nums" style="{{ $task->deadline->isPast() && $task->status !== 'Completed' ? 'color:var(--color-error);font-weight:500;' : '' }}">
                                        {{ $task->deadline->format('d M Y') }}
                                    </span>
                                </div>
                            </div>

                            <div style="display:flex;align-items:center;gap:6px;margin-top:10px;">
                                <span class="ledger-tag">{{ $task->difficulty_points }} pts</span>
                                <span class="ledger-tag">{{ $task->revision_count }}x rev</span>
                            </div>

                            {{-- Action buttons --}}
                            <div class="kanban-card-actions" wire:click.stop>
                                @if ($task->isTakeoverEligible() && auth()->id() !== $task->pic_id)
                                    <button type="button" class="btn btn-danger btn-sm" id="btn-takeover-{{ $task->id }}" wire:click="takeoverTask({{ $task->id }})">
                                        Ambil alih
                                    </button>
                                @endif

                                @if (auth()->user()->isStaff() && $task->pic_id === auth()->id())
                                    @if ($task->status === 'New')
                                        <button type="button" class="btn btn-secondary btn-sm" wire:click="moveTask({{ $task->id }}, 'In_Progress')">Mulai</button>
                                    @elseif($task->status === 'In_Progress')
                                        <button type="button" class="btn btn-secondary btn-sm" wire:click="moveTask({{ $task->id }}, 'Review')">Kirim review</button>
                                    @elseif($task->status === 'Revision')
                                        <button type="button" class="btn btn-secondary btn-sm" wire:click="moveTask({{ $task->id }}, 'In_Progress')">Kerjakan ulang</button>
                                    @endif
                                @endif

                                @if ((auth()->user()->isManager() || auth()->user()->isDirector()) && in_array($task->status, ['Review']))
                                    <button type="button" class="btn btn-secondary btn-sm" wire:click="moveTask({{ $task->id }}, 'Completed')">Setujui</button>
                                    <button type="button" class="btn btn-danger btn-sm" wire:click="moveTask({{ $task->id }}, 'Revision')">Revisi</button>
                                @endif

                                @if (auth()->user()->isDirector() && $task->status !== 'Completed')
                                    <button type="button" class="btn btn-ghost btn-sm" style="color:var(--color-error);"
                                            wire:click="deleteTask({{ $task->id }})"
                                            wire:confirm="Hapus tugas ini secara permanen?">
                                        <svg style="width:14px;height:14px;" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                        </svg>
                                        <span>Hapus</span>
                                    </button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div style="text-align:center;padding:32px 8px;color:var(--color-neutral);font-size:13px;">
                            Tidak ada tugas
                        </div>
                    @endforelse

                    @if($hasMore[$status])
                    <div style="padding:8px 0;text-align:center;">
                        <button type="button" class="btn btn-secondary btn-sm" style="width:100%;"
                                wire:click="loadMore('{{ $status }}')">
                            Muat lebih banyak
                        </button>
                    </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    {{-- ================================================================ Task Slide-over --}}
    @livewire('kanban.task-slide-over', [], key('task-slide-over-singleton'))

    {{-- ================================================================ Create Task Modal --}}
    @if ($showForm)
        <div class="modal-backdrop">
            <div class="modal" id="modal-create-task">
                <div class="modal-header">
                    <h2>{{ $editingTaskId ? 'Edit tugas' : 'Buat tugas baru' }}</h2>
                    <button type="button" class="btn btn-ghost btn-sm" wire:click="closeForm" aria-label="Tutup">
                        <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div class="modal-body" style="max-height:70vh;overflow-y:auto;">
                    {{-- Reference selector --}}
                    <div class="form-group" x-data="{ open: false }" @click.away="open = false">
                        <label class="form-label">Referensi tugas (opsional)</label>
                        <div style="position:relative;">
                            <div @click="open = !open; if(open) setTimeout(() => $refs.refSearchInput.focus(), 100)"
                                 class="form-select"
                                 style="cursor:pointer;display:flex;justify-content:space-between;align-items:center;">
                                <span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:90%;">
                                    @php $selectedRef = $references->firstWhere('id', $formRefId); @endphp
                                    {{ $selectedRef ? $selectedRef->title : 'Pilih dari pustaka SOP' }}
                                </span>
                                <svg style="width:14px;height:14px;color:var(--color-neutral);" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                </svg>
                            </div>

                            <div x-show="open"
                                 style="position:absolute;top:100%;left:0;right:0;z-index:100;margin-top:4px;background:var(--color-surface);border:1px solid var(--color-border-strong);border-radius:var(--radius-md);box-shadow:var(--shadow-dropdown);padding:8px;display:none;">
                                <div style="margin-bottom:8px;position:relative;">
                                    <svg style="position:absolute;left:10px;top:50%;transform:translateY(-50%);width:14px;height:14px;color:var(--color-neutral);" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                                    </svg>
                                    <input type="text"
                                           x-ref="refSearchInput"
                                           class="form-input"
                                           placeholder="Cari referensi"
                                           wire:model.live.debounce.300ms="referenceSearch"
                                           style="min-height:34px;font-size:13px;padding-left:32px;">
                                </div>

                                <div style="max-height:200px;overflow-y:auto;">
                                    <div @click="$wire.set('formRefId', null); open = false;"
                                         class="dropdown-item"
                                         style="padding:8px 12px;font-size:13px;cursor:pointer;border-radius:var(--radius-sm);color:var(--color-text-secondary);">
                                        Tanpa referensi
                                    </div>
                                    @foreach ($references as $ref)
                                        <div @click="$wire.loadReference({{ $ref->id }}); $wire.set('formRefId', {{ $ref->id }}); open = false;"
                                             class="dropdown-item {{ $formRefId == $ref->id ? 'is-selected' : '' }}"
                                             style="padding:8px 12px;font-size:13px;cursor:pointer;border-radius:var(--radius-sm);display:flex;justify-content:space-between;align-items:center;">
                                            <span style="font-weight:{{ $formRefId == $ref->id ? '500' : '400' }};color:var(--color-text);">
                                                {{ $ref->title }}
                                            </span>
                                        </div>
                                    @endforeach

                                    @if($references->isEmpty())
                                        <div style="padding:16px;text-align:center;font-size:12px;color:var(--color-neutral);">
                                            Referensi tidak ditemukan
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Judul tugas *</label>
                        <input type="text" class="form-input" wire:model="formTitle" placeholder="Contoh: SPT Masa PPN April">
                        @error('formTitle')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">Deskripsi / SOP</label>
                        <textarea class="form-textarea" wire:model="formDesc" placeholder="Catatan instruksi atau SOP pengerjaan"></textarea>
                    </div>

                    <div class="responsive-grid grid-cols-1 md:grid-cols-2" style="gap:12px;">
                        <div class="form-group">
                            <label class="form-label">Tipe *</label>
                            <select class="form-select" wire:model.live="formType">
                                <option value="Client">Klien</option>
                                <option value="Internal">Internal</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Poin kesulitan *</label>
                            <input type="number" class="form-input tabular-nums" wire:model="formPoints" min="0">
                            @error('formPoints')
                                <span class="form-error">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    @if($formType === 'Client')
                    <div class="form-group" x-data="{ open: false }" @click.away="open = false">
                        <label class="form-label">Klien</label>
                        <div style="position:relative;">
                            <div @click="open = !open; if(open) setTimeout(() => $refs.clientSearchInput.focus(), 100)"
                                 class="form-select"
                                 style="cursor:pointer;display:flex;justify-content:space-between;align-items:center;">
                                <span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:90%;">
                                    @php $selectedClient = $clients->firstWhere('id', $formClientId); @endphp
                                    {{ $selectedClient ? $selectedClient->name : 'Pilih klien' }}
                                </span>
                                <svg style="width:14px;height:14px;color:var(--color-neutral);" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                </svg>
                            </div>

                            <div x-show="open"
                                 style="position:absolute;top:100%;left:0;right:0;z-index:100;margin-top:4px;background:var(--color-surface);border:1px solid var(--color-border-strong);border-radius:var(--radius-md);box-shadow:var(--shadow-dropdown);padding:8px;display:none;">
                                <div style="margin-bottom:8px;position:relative;">
                                    <svg style="position:absolute;left:10px;top:50%;transform:translateY(-50%);width:14px;height:14px;color:var(--color-neutral);" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                                    </svg>
                                    <input type="text"
                                           x-ref="clientSearchInput"
                                           class="form-input"
                                           placeholder="Cari klien"
                                           wire:model.live.debounce.300ms="clientSearch"
                                           style="min-height:34px;font-size:13px;padding-left:32px;">
                                </div>

                                <div style="max-height:200px;overflow-y:auto;">
                                    <div @click="$wire.set('formClientId', null); open = false;"
                                         class="dropdown-item"
                                         style="padding:8px 12px;font-size:13px;cursor:pointer;border-radius:var(--radius-sm);color:var(--color-text-secondary);">
                                        Tanpa klien
                                    </div>
                                    @foreach ($clients as $client)
                                        <div @click="$wire.set('formClientId', {{ $client->id }}); open = false;"
                                             class="dropdown-item {{ $formClientId == $client->id ? 'is-selected' : '' }}"
                                             style="padding:8px 12px;font-size:13px;cursor:pointer;border-radius:var(--radius-sm);display:flex;justify-content:space-between;align-items:center;">
                                            <span style="font-weight:{{ $formClientId == $client->id ? '500' : '400' }};color:var(--color-text);">
                                                {{ $client->name }}
                                            </span>
                                            <span class="mono" style="font-size:11px;color:var(--color-neutral);">{{ $client->code }}</span>
                                        </div>
                                    @endforeach

                                    @if($clients->isEmpty())
                                        <div style="padding:16px;text-align:center;font-size:12px;color:var(--color-neutral);">
                                            Klien tidak ditemukan
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @error('formClientId') <span class="form-error">{{ $message }}</span> @enderror
                    </div>
                    @endif

                    <div class="form-group">
                        <label class="form-label">PIC *</label>
                        <select class="form-select" wire:model="formPicId">
                            <option value="">Pilih staf</option>
                            @foreach ($staff as $s)
                                <option value="{{ $s->id }}">{{ $s->name }}{{ $s->id === auth()->id() ? ' (Saya)' : '' }}</option>
                            @endforeach
                        </select>
                        @error('formPicId')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Tenggat waktu *</label>
                        <input type="datetime-local" class="form-input" wire:model="formDeadline">
                        @error('formDeadline')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-md" wire:click="closeForm">Batal</button>
                    <button type="button" class="btn btn-primary btn-md" id="btn-save-task" wire:click="saveTask">Simpan tugas</button>
                </div>
            </div>
        </div>
    @endif

    {{-- ================================================================ Takeover Modal --}}
    @if ($showTakeoverModal)
        <div class="modal-backdrop">
            <div class="modal" style="max-width:420px;">
                <div class="modal-header">
                    <h2>Ambil alih & alihkan PIC</h2>
                    <button type="button" class="btn btn-ghost btn-sm" wire:click="$set('showTakeoverModal', false)" aria-label="Tutup">
                        <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div class="modal-body">
                    <p style="font-size:13px;color:var(--color-text-secondary);margin-bottom:16px;">
                        Tugas ini telah melewati batas tenggat waktu. Pilih staf yang akan mengambil alih penyelesaian tugas.
                    </p>
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">PIC penerima *</label>
                        <select class="form-select" wire:model="takeoverPicId">
                            <option value="">Pilih penerima</option>
                            <optgroup label="Aksi cepat">
                                <option value="{{ auth()->id() }}">Ambil alih untuk saya sendiri</option>
                            </optgroup>
                            @if($staff->count() > 0)
                            <optgroup label="Delegasikan ke staf">
                                @foreach ($staff as $s)
                                    <option value="{{ $s->id }}">{{ $s->name }}</option>
                                @endforeach
                            </optgroup>
                            @endif
                        </select>
                        @error('takeoverPicId') <span class="form-error">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-md" wire:click="$set('showTakeoverModal', false)">Batal</button>
                    <button type="button" class="btn btn-primary btn-md" wire:click="confirmTakeover">Konfirmasi ambil alih</button>
                </div>
            </div>
        </div>
    @endif
</div>
