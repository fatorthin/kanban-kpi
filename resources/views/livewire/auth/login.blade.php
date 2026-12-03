<div style="min-height:100vh;display:flex;align-items:center;justify-content:center;background:var(--color-bg);padding:24px;position:relative;">
    {{-- Theme Toggle --}}
    <div style="position:absolute;top:24px;right:24px;">
        <button type="button" @click="toggleDarkMode" class="notification-bell-btn" title="Ubah mode tampilan" aria-label="Ubah mode tampilan">
            <svg x-show="!darkMode" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width:16px;height:16px;">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z" />
            </svg>
            <svg x-show="darkMode" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width:16px;height:16px;display:none;">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m0 13.5V21m9.75-9h-2.25m-13.5 0H3m15.364-6.364-1.591 1.591M6.756 17.244l-1.591 1.591m12.728 0-1.591-1.591M6.756 6.756 5.165 5.165M12 7.5a4.5 4.5 0 1 0 0 9 4.5 4.5 0 0 0 0-9Z" />
            </svg>
        </button>
    </div>

    <div style="width:100%;max-width:400px;">
        {{-- Logo --}}
        <div style="margin-bottom:32px;">
            <div class="brand-mark" style="margin-bottom:12px;">
                <span class="brand-mark-glyph" aria-hidden="true">
                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h10M4 18h14" />
                    </svg>
                </span>
                <span class="brand-mark-name">RafaTax <span class="brand-mark-tag">KPI</span></span>
            </div>
            <h1 style="font-size:24px;font-weight:500;letter-spacing:-0.02em;color:var(--color-text);line-height:1.2;">
                Masuk ke akun Anda
            </h1>
            <p style="margin-top:6px;font-size:14px;color:var(--color-text-secondary);">
                Sistem pengelolaan tugas konsultan pajak dan perhitungan KPI
            </p>
        </div>

        {{-- Card --}}
        <div class="card">
            <div class="card-body">
                <form wire:submit="authenticate">
                    <div class="form-group">
                        <label class="form-label" for="email">Alamat email</label>
                        <input id="email" type="email" class="form-input" wire:model="email"
                               placeholder="nama@perusahaan.com" autocomplete="email">
                        @error('email')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="password">Kata sandi</label>
                        <input id="password" type="password" class="form-input" wire:model="password"
                               placeholder="••••••••" autocomplete="current-password">
                        @error('password')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:20px;">
                        <input id="remember" type="checkbox" wire:model="remember"
                               style="width:16px;height:16px;accent-color:var(--color-primary);">
                        <label for="remember" style="font-size:13px;color:var(--color-text-secondary);cursor:pointer;">
                            Ingat saya
                        </label>
                    </div>

                    <button type="submit" id="btn-login" class="btn btn-primary btn-md" style="width:100%;"
                            wire:loading.attr="disabled">
                        <span wire:loading.remove>Masuk</span>
                        <span wire:loading>Memproses...</span>
                    </button>
                </form>

                <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--color-border);">
                    <p class="mono" style="font-size:12px;color:var(--color-neutral);line-height:1.6;">
                        Akun demo: director@kpi.test / manager@kpi.test / staff@kpi.test<br>
                        Kata sandi: password
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
