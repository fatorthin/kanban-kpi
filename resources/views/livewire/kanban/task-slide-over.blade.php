<div>
    <script>
        if (!window.taskVoiceRecorder) {
            window.taskVoiceRecorder = function ($wire) {
                return {
                    recording: false,
                    uploading: false,
                    seconds: 0,
                    maxSeconds: 180,
                    mediaRecorder: null,
                    stream: null,
                    chunks: [],
                    timer: null,
                    discarded: false,

                    formatTime(totalSeconds) {
                        const mins = Math.floor(totalSeconds / 60);
                        const secs = totalSeconds % 60;
                        return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
                    },

                    notifyError(message) {
                        window.dispatchEvent(new CustomEvent('notify', {
                            detail: { type: 'error', message }
                        }));
                    },

                    async startRecording() {
                        if (this.recording || this.uploading) return;

                        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || typeof MediaRecorder === 'undefined') {
                            this.notifyError('Browser atau koneksi (non-HTTPS) tidak mendukung perekaman suara.');
                            return;
                        }

                        try {
                            const stream = await navigator.mediaDevices.getUserMedia({
                                audio: {
                                    channelCount: 1,
                                    echoCancellation: true,
                                    noiseSuppression: true,
                                    autoGainControl: true,
                                }
                            });

                            const candidates = [
                                'audio/webm;codecs=opus',
                                'audio/ogg;codecs=opus',
                                'audio/webm',
                                'audio/mp4',
                            ];
                            const supportedMime = candidates.find(type => MediaRecorder.isTypeSupported(type)) || '';
                            const options = { audioBitsPerSecond: 24000 };
                            if (supportedMime) {
                                options.mimeType = supportedMime;
                            }

                            let recorder;
                            try {
                                recorder = new MediaRecorder(stream, options);
                            } catch (e) {
                                recorder = new MediaRecorder(stream);
                            }

                            this.stream = stream;
                            this.mediaRecorder = recorder;
                            this.chunks = [];
                            this.seconds = 0;
                            this.discarded = false;
                            this.recording = true;

                            recorder.ondataavailable = (event) => {
                                if (event.data && event.data.size > 0) {
                                    this.chunks.push(event.data);
                                }
                            };

                            recorder.onstop = () => {
                                this.cleanupStream();

                                if (this.discarded || this.chunks.length === 0) {
                                    this.chunks = [];
                                    this.seconds = 0;
                                    return;
                                }

                                const duration = Math.max(1, this.seconds);
                                const rawMime = (recorder.mimeType || supportedMime || 'audio/webm').split(';')[0];
                                const ext = rawMime.includes('ogg') ? 'ogg' : (rawMime.includes('mp4') ? 'm4a' : 'webm');
                                const blob = new Blob(this.chunks, { type: rawMime });
                                this.chunks = [];
                                this.seconds = 0;

                                if (blob.size === 0) {
                                    this.notifyError('Rekaman suara kosong.');
                                    return;
                                }

                                if (blob.size > 2 * 1024 * 1024) {
                                    this.notifyError('Ukuran voice note melebihi batas 2 MB.');
                                    return;
                                }

                                const file = new File([blob], `voice-note-${Date.now()}.${ext}`, { type: rawMime });
                                this.uploading = true;

                                $wire.upload(
                                    'voiceNote',
                                    file,
                                    () => {
                                        $wire.sendVoiceNote(duration)
                                            .catch(() => this.notifyError('Gagal menyimpan voice note.'))
                                            .finally(() => {
                                                this.uploading = false;
                                            });
                                    },
                                    () => {
                                        this.uploading = false;
                                        this.notifyError('Gagal mengunggah voice note.');
                                    }
                                );
                            };

                            recorder.start(250);
                            this.timer = setInterval(() => {
                                this.seconds++;
                                if (this.seconds >= this.maxSeconds) {
                                    this.stopAndSend();
                                }
                            }, 1000);
                        } catch (err) {
                            this.cleanupStream();
                            this.recording = false;
                            this.notifyError('Izin mikrofon ditolak atau mikrofon tidak ditemukan.');
                        }
                    },

                    stopAndSend() {
                        if (!this.recording || !this.mediaRecorder) return;
                        this.discarded = false;
                        this.recording = false;
                        if (this.mediaRecorder.state !== 'inactive') {
                            this.mediaRecorder.stop();
                        }
                    },

                    cancelRecording() {
                        this.discarded = true;
                        this.recording = false;
                        if (this.mediaRecorder && this.mediaRecorder.state !== 'inactive') {
                            this.mediaRecorder.stop();
                        } else {
                            this.cleanupStream();
                        }
                    },

                    cleanupStream() {
                        if (this.timer) {
                            clearInterval(this.timer);
                            this.timer = null;
                        }
                        if (this.stream) {
                            this.stream.getTracks().forEach(track => track.stop());
                            this.stream = null;
                        }
                        this.mediaRecorder = null;
                    },

                    destroy() {
                        this.discarded = true;
                        this.recording = false;
                        this.cleanupStream();
                    }
                };
            };
        }
    </script>

    @if($isOpen && $task)
    @php
        $badgeMap = [
            'New'         => ['badge-new', 'Baru'],
            'In_Progress' => ['badge-progress', 'Dikerjakan'],
            'Review'      => ['badge-review', 'Review'],
            'Revision'    => ['badge-revision', 'Revisi'],
            'Completed'   => ['badge-completed', 'Selesai'],
        ];
        [$badgeClass, $statusLabel] = $badgeMap[$task->status] ?? ['badge-review', str_replace('_', ' ', $task->status)];
    @endphp
    <div class="slideover-backdrop"></div>
    <div class="slideover-panel" id="slideover-task-{{ $task->id }}">
        <div class="slideover-header">
            <div style="flex:1;min-width:0;">
                <h2 style="font-size:16px;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:var(--color-text);">
                    {{ $task->title }}
                </h2>
                <span class="badge {{ $badgeClass }}" style="margin-top:6px;">
                    {{ $statusLabel }}
                </span>
            </div>
            <button type="button" class="btn btn-ghost btn-sm" wire:click="close" aria-label="Tutup panel">
                <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="slideover-body">
            {{-- Meta Info --}}
            <div class="responsive-grid grid-cols-2" style="gap:16px;margin-bottom:24px;padding-bottom:20px;border-bottom:1px solid var(--color-border);">
                <div>
                    <div style="font-size:12px;color:var(--color-neutral);margin-bottom:4px;">Klien</div>
                    <div style="font-size:14px;font-weight:500;">{{ $task->client?->name ?? 'Internal' }}</div>
                </div>
                <div>
                    <div style="font-size:12px;color:var(--color-neutral);margin-bottom:4px;">Tipe</div>
                    <div style="font-size:14px;font-weight:500;">{{ $task->task_type === 'Client' ? 'Klien' : 'Internal' }}</div>
                </div>
                <div>
                    <div style="font-size:12px;color:var(--color-neutral);margin-bottom:4px;">PIC</div>
                    <div style="font-size:14px;font-weight:500;">{{ $task->pic?->name ?? '—' }}</div>
                    @if($task->is_takeover && $task->originalPic)
                    <div style="font-size:12px;color:var(--color-error);margin-top:2px;">
                        PIC awal: {{ $task->originalPic->name }}
                    </div>
                    @endif
                </div>
                <div>
                    <div style="font-size:12px;color:var(--color-neutral);margin-bottom:4px;">Manajer</div>
                    <div style="font-size:14px;font-weight:500;">{{ $task->manager?->name ?? '—' }}</div>
                </div>
                <div>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
                        <div style="font-size:12px;color:var(--color-neutral);">Tenggat waktu</div>
                        @if(auth()->user()->isDirector() && !$isEditingDeadline)
                            <button type="button" class="btn btn-ghost btn-sm" style="height:22px;padding:0 6px;font-size:12px;color:var(--color-primary);" wire:click="editDeadline">Ubah</button>
                        @endif
                    </div>

                    @if($isEditingDeadline)
                        <div style="display:flex;flex-direction:column;gap:8px;">
                            <input type="datetime-local" class="form-input" style="font-size:13px;padding:4px 8px;min-height:32px;" wire:model="newDeadline">
                            <div style="display:flex;gap:6px;">
                                <button type="button" class="btn btn-primary btn-sm" style="flex:1;" wire:click="saveDeadline">Simpan</button>
                                <button type="button" class="btn btn-secondary btn-sm" style="flex:1;" wire:click="cancelEditDeadline">Batal</button>
                            </div>
                            @error('newDeadline') <span class="form-error">{{ $message }}</span> @enderror
                        </div>
                    @else
                        <div class="tabular-nums" style="font-size:14px;font-weight:500;{{ $task->deadline->isPast() && $task->status !== 'Completed' ? 'color:var(--color-error);' : '' }}">
                            {{ $task->deadline->format('d M Y, H:i') }}
                        </div>
                    @endif
                </div>
                <div>
                    <div style="font-size:12px;color:var(--color-neutral);margin-bottom:4px;">Poin beban</div>
                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                        <span class="ledger-tag">{{ $task->difficulty_points }} pts</span>
                        @if($task->is_takeover)
                            <span style="font-size:12px;color:var(--color-success);font-weight:500;">+20% bonus</span>
                        @endif
                    </div>
                </div>
            </div>

            @if($task->revision_count > 0)
            <div class="alert alert-error" style="margin-bottom:20px;">
                <svg style="width:16px;height:16px;flex-shrink:0;" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                </svg>
                <span class="tabular-nums">Direvisi {{ $task->revision_count }}x — Penalti kualitas: -{{ $task->revision_count * 15 }} poin</span>
            </div>
            @endif

            {{-- SOP / Description --}}
            @if($task->description)
            <div style="margin-bottom:24px;">
                <h4 style="font-size:13px;font-weight:500;color:var(--color-text-secondary);margin-bottom:8px;">SOP / Deskripsi</h4>
                <div style="font-size:14px;line-height:1.65;color:var(--color-text);background:var(--color-bg);border:1px solid var(--color-border);border-radius:var(--radius-md);padding:12px 14px;">
                    {!! nl2br(e($task->description)) !!}
                </div>
            </div>
            @endif

            {{-- Chat --}}
            <div>
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
                    <h4 style="font-size:13px;font-weight:500;color:var(--color-text-secondary);">Diskusi</h4>
                    <span class="ledger-tag">{{ $task->messages->count() }} pesan</span>
                </div>
                <div class="chat-messages" id="chat-messages-{{ $task->id }}">
                    @forelse($task->messages as $msg)
                    @php $isOwn = $msg->user_id === auth()->id(); @endphp
                    <div class="chat-bubble {{ $isOwn ? 'own' : '' }}">
                        <div class="chat-avatar">{{ strtoupper(substr($msg->user?->name ?? 'U', 0, 2)) }}</div>
                        <div class="chat-content">
                            @if(!$isOwn)
                            <div class="chat-sender">{{ $msg->user?->name }}</div>
                            @endif
                            <div class="chat-text">
                                @if($msg->isVoiceNote())
                                    <div style="display:flex;flex-direction:column;gap:6px;">
                                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:12px;font-weight:500;color:var(--color-text-secondary);">
                                            <span style="display:inline-flex;align-items:center;gap:6px;">
                                                <svg style="width:14px;height:14px;color:var(--color-primary);" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 0 0 6-6v-1.5m-6 7.5a6 6 0 0 1-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 0 1-3-3V4.5a3 3 0 1 1 6 0v8.25a3 3 0 0 1-3 3Z" />
                                                </svg>
                                                <span>Voice Note</span>
                                            </span>
                                            <span class="mono">{{ $msg->formattedDuration() }}</span>
                                        </div>
                                        <audio controls preload="metadata" src="{{ route('task-messages.voice', $msg) }}"
                                               style="width:100%;min-width:200px;max-width:250px;height:36px;display:block;"></audio>
                                        @if($msg->message)
                                            <div style="margin-top:2px;">{{ $msg->message }}</div>
                                        @endif
                                    </div>
                                @else
                                    {{ $msg->message }}
                                @endif
                            </div>
                            <div class="tabular-nums" style="font-size:11px;color:var(--color-neutral);margin-top:4px;{{ $isOwn ? 'text-align:right;' : '' }}">
                                {{ $msg->created_at->format('H:i') }}
                            </div>
                        </div>
                    </div>
                    @empty
                    <div style="text-align:center;font-size:13px;color:var(--color-neutral);padding:20px 0;">Belum ada pesan</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Chat input --}}
        <div class="slideover-footer" x-data="taskVoiceRecorder($wire)" wire:key="slideover-footer-{{ $task->id }}">
            <div x-show="!recording && !uploading">
                <div class="chat-input-row" style="display:flex;align-items:center;gap:8px;">
                    <input type="text" class="form-input" wire:model="newMessage"
                           placeholder="Tulis pesan" id="chat-input-{{ $task->id }}"
                           wire:keydown.enter.prevent="sendMessage"
                           style="flex:1;min-width:0;height:38px;padding:8px 12px;">
                    <button type="button" class="btn btn-secondary btn-md chat-voice-btn" @click="startRecording()"
                            id="btn-record-voice" title="Rekam pesan suara (maks. 3 menit)" aria-label="Rekam pesan suara"
                            style="width:38px;height:38px;padding:0;flex-shrink:0;">
                        <svg style="width:16px;height:16px;" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 0 0 6-6v-1.5m-6 7.5a6 6 0 0 1-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 0 1-3-3V4.5a3 3 0 1 1 6 0v8.25a3 3 0 0 1-3 3Z" />
                        </svg>
                    </button>
                    <button type="button" class="btn btn-primary btn-md" wire:click="sendMessage" id="btn-send-msg" style="flex-shrink:0;">Kirim</button>
                </div>
            </div>

            <div x-show="recording" x-cloak style="display:none;">
                <div class="chat-recording-bar" style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:4px 10px;min-height:38px;border:1px solid color-mix(in srgb,var(--color-error) 35%,transparent);background:color-mix(in srgb,var(--color-error) 6%,transparent);border-radius:var(--radius-md);">
                    <div style="display:flex;align-items:center;gap:8px;min-width:0;">
                        <span class="animate-pulse" style="width:8px;height:8px;border-radius:9999px;background:var(--color-error);flex-shrink:0;"></span>
                        <span class="mono" style="font-size:13px;font-weight:500;color:var(--color-error);"
                              x-text="`Merekam ${formatTime(seconds)} / ${formatTime(maxSeconds)}`"></span>
                    </div>
                    <div style="display:flex;align-items:center;gap:6px;flex-shrink:0;">
                        <button type="button" class="btn btn-secondary btn-sm" @click="cancelRecording()" id="btn-cancel-voice">Batal</button>
                        <button type="button" class="btn btn-primary btn-sm" @click="stopAndSend()" id="btn-send-voice">Kirim suara</button>
                    </div>
                </div>
            </div>

            <div x-show="uploading" x-cloak style="display:none;">
                <div class="chat-uploading-bar" style="display:flex;align-items:center;justify-content:center;gap:8px;padding:8px 12px;min-height:38px;border:1px solid var(--color-border);background:var(--color-bg);border-radius:var(--radius-md);font-size:13px;color:var(--color-text-secondary);">
                    <span>Mengunggah pesan suara...</span>
                </div>
            </div>

            @error('voiceNote')
                <div class="form-error">{{ $message }}</div>
            @enderror
        </div>
    </div>
    @endif
</div>
