<div>
    {{-- Header --}}
    <div class="page-header">
        <div>
            <h1 class="page-title">Gateway WhatsApp</h1>
            <p class="text-secondary text-sm mt-1">
                Konfigurasi server WhatsApp Gateway (<span class="mono">go-whatsapp-web-multidevice</span>)
            </p>
        </div>

        <button type="button" wire:click="testConnection" class="btn btn-secondary btn-md">
            <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
            </svg>
            <span>Cek koneksi server</span>
        </button>
    </div>

    {{-- Flash Notifications --}}
    @if (session()->has('success'))
        <div class="alert alert-success"><span>{{ session('success') }}</span></div>
    @endif
    @if (session()->has('info'))
        <div class="alert alert-info"><span>{{ session('info') }}</span></div>
    @endif
    @if (session()->has('error'))
        <div class="alert alert-error"><span>{{ session('error') }}</span></div>
    @endif

    {{-- Server Health Status Card --}}
    <div class="card" style="padding:20px;margin-bottom:24px;">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;">
            <div style="display:flex;align-items:center;gap:12px;">
                <div style="width:40px;height:40px;border-radius:var(--radius-md);display:flex;align-items:center;justify-content:center;border:1px solid var(--color-border);background:var(--color-bg);">
                    <span class="status-dot" style="width:10px;height:10px;background:{{ $isHealthy ? 'var(--color-success)' : 'var(--color-error)' }};"></span>
                </div>
                <div>
                    <h3 style="font-size:15px;font-weight:500;color:var(--color-text);">Status server gateway</h3>
                    <p style="font-size:13px;color:var(--color-text-secondary);margin-top:2px;">{{ $statusMessage }}</p>
                </div>
            </div>

            @if($isHealthy)
                <span class="badge badge-completed">Online & terhubung</span>
            @else
                <span class="badge badge-revision">Offline / bermasalah</span>
            @endif
        </div>
    </div>

    <div class="responsive-grid grid-cols-1 md:grid-cols-2 md:gap-6" style="margin-bottom:24px;">
        {{-- Configuration Form Card --}}
        <div class="card">
            <div class="card-header">
                <h3>Parameter server gateway</h3>
            </div>
            <div class="card-body">
                <form wire:submit.prevent="saveSettings" style="display:flex;flex-direction:column;gap:16px;">
                    <label style="display:flex;align-items:center;gap:8px;font-size:14px;cursor:pointer;">
                        <input type="checkbox" wire:model="enabled" style="width:16px;height:16px;accent-color:var(--color-primary);">
                        <span>Aktifkan WhatsApp Gateway</span>
                    </label>

                    <div class="form-group" style="margin:0;">
                        <label class="form-label">URL server gateway</label>
                        <input type="url" class="form-input" wire:model="url" placeholder="https://wagateway.surakana.my.id">
                    </div>

                    <div class="form-group" style="margin:0;">
                        <label class="form-label">HTTP Basic Auth (username:password)</label>
                        <input type="text" class="form-input mono" wire:model="auth" placeholder="admin:admin">
                    </div>

                    <div class="form-group" style="margin:0;">
                        <label class="form-label">ID perangkat WhatsApp</label>
                        <input type="text" class="form-input mono" wire:model="deviceId" placeholder="8a744703-b90a-4690-b911-b1b8f2523963">
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;align-items:end;">
                        <div class="form-group" style="margin:0;">
                            <label class="form-label">Timeout (detik)</label>
                            <input type="number" class="form-input tabular-nums" wire:model="timeout" min="5" max="120">
                        </div>

                        <label style="display:flex;align-items:center;gap:8px;height:38px;font-size:14px;cursor:pointer;">
                            <input type="checkbox" wire:model="verifySsl" style="width:16px;height:16px;accent-color:var(--color-primary);">
                            <span>Verifikasi SSL</span>
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary btn-md" style="width:100%;">
                        Simpan pengaturan gateway
                    </button>
                </form>
            </div>
        </div>

        {{-- Reconnect & Pairing Section Card --}}
        <div class="card">
            <div class="card-header">
                <h3>Tautkan ulang perangkat</h3>
            </div>
            <div class="card-body">
                <div style="display:flex;gap:8px;margin-bottom:16px;">
                    <button type="button" wire:click="$set('reconnectTab', 'qr')" class="btn {{ $reconnectTab === 'qr' ? 'btn-primary' : 'btn-secondary' }} btn-sm" style="flex:1;">
                        Pindai QR Code
                    </button>
                    <button type="button" wire:click="$set('reconnectTab', 'pairing')" class="btn {{ $reconnectTab === 'pairing' ? 'btn-primary' : 'btn-secondary' }} btn-sm" style="flex:1;">
                        Kode Pairing
                    </button>
                </div>

                @if($reconnectTab === 'qr')
                    <div style="text-align:center;padding:20px;background:var(--color-bg);border-radius:var(--radius-md);border:1px solid var(--color-border);">
                        <p style="font-size:13px;color:var(--color-text-secondary);margin-bottom:16px;">
                            Muat QR Code lalu pindai lewat menu Perangkat Tertaut di aplikasi WhatsApp ponsel Anda.
                        </p>

                        @if($qrCode)
                            <div style="margin-bottom:16px;">
                                @if(str_starts_with($qrCode, 'data:image') || str_starts_with($qrCode, 'http'))
                                    <img src="{{ $qrCode }}" alt="WhatsApp QR Code" style="max-width:200px;margin:0 auto;border-radius:var(--radius-md);border:1px solid var(--color-border);">
                                @else
                                    <div class="mono" style="font-size:12px;word-break:break-all;background:var(--color-surface);padding:12px;border-radius:var(--radius-md);border:1px solid var(--color-border);">
                                        {{ $qrCode }}
                                    </div>
                                @endif
                            </div>
                        @endif

                        <button type="button" wire:click="loadQrCode" class="btn btn-secondary btn-sm">
                            Muat / perbarui QR Code
                        </button>
                    </div>
                @else
                    <div style="padding:20px;background:var(--color-bg);border-radius:var(--radius-md);border:1px solid var(--color-border);">
                        <p style="font-size:13px;color:var(--color-text-secondary);margin-bottom:16px;">
                            Masukkan nomor WhatsApp untuk mendapatkan 8 digit kode penautan yang dimasukkan lewat menu Tautkan dengan nomor telepon.
                        </p>

                        <div class="form-group" style="margin-bottom:12px;">
                            <label class="form-label">Nomor WhatsApp</label>
                            <input type="text" class="form-input mono" wire:model="pairingPhone" placeholder="6285641574131">
                        </div>

                        <button type="button" wire:click="requestPairingCode" class="btn btn-primary btn-sm" style="width:100%;">
                            Minta kode pairing
                        </button>

                        @if($pairingCode)
                            <div style="text-align:center;padding:16px;margin-top:16px;background:var(--color-surface);border:1px dashed var(--color-primary);border-radius:var(--radius-md);">
                                <span style="font-size:12px;color:var(--color-text-secondary);display:block;margin-bottom:4px;">Kode penautan WhatsApp</span>
                                <strong class="mono" style="font-size:24px;font-weight:600;letter-spacing:0.16em;color:var(--color-primary);">{{ $pairingCode }}</strong>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Testing Section Card --}}
    <div class="card">
        <div class="card-header">
            <h3>Uji kirim pesan WhatsApp</h3>
        </div>
        <div class="card-body">
            <div style="display:flex;gap:20px;flex-wrap:wrap;">
                <div class="form-group" style="margin:0;flex:1;min-width:220px;">
                    <label class="form-label">Nomor tujuan</label>
                    <input type="text" class="form-input mono" wire:model="testPhone" placeholder="6285641574131">
                    <span style="font-size:12px;color:var(--color-neutral);margin-top:4px;display:block;">Mendukung format 08xx atau 628xx</span>
                </div>

                <div class="form-group" style="margin:0;flex:2;min-width:260px;">
                    <label class="form-label">Isi pesan uji coba</label>
                    <textarea class="form-textarea" wire:model="testMessage" rows="3"></textarea>
                </div>
            </div>

            <div style="display:flex;justify-content:flex-end;margin-top:16px;">
                <button type="button" wire:click="sendTestMessage" wire:loading.attr="disabled" class="btn btn-primary btn-md">
                    <span wire:loading.remove>Kirim pesan uji coba</span>
                    <span wire:loading>Mengirim...</span>
                </button>
            </div>
        </div>
    </div>
</div>
