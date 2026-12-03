<div x-data="{ open: false }" style="position:relative;">
    {{-- Bell Icon --}}
    <button type="button" @click="open = !open" class="notification-bell-btn" id="btn-notifications" aria-label="Notifikasi">
        <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width:16px;height:16px;">
            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
        </svg>
        @if($unreadCount > 0)
            <span class="notification-badge">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
        @endif
    </button>

    {{-- Dropdown --}}
    <div x-show="open"
         @click.away="open = false"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         class="notification-dropdown"
         style="display: none;">

        <div class="notification-header">
            <h3>Notifikasi</h3>
            @if($unreadCount > 0)
                <span class="ledger-tag" style="color:var(--color-primary);border-color:color-mix(in srgb,var(--color-primary) 25%,transparent);background:var(--color-primary-soft);">
                    {{ $unreadCount }} baru
                </span>
            @else
                <span class="ledger-tag">Terbaca</span>
            @endif
        </div>

        {{-- Mark all read button --}}
        @if($unreadCount > 0)
        <div style="padding:8px 16px;border-bottom:1px solid var(--color-border);display:flex;justify-content:flex-end;">
            <button type="button" wire:click="markAllRead" id="btn-mark-all-read" class="btn btn-ghost btn-sm" style="height:28px;font-size:12px;color:var(--color-primary);">
                <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width:14px;height:14px;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z" />
                </svg>
                <span>Tandai sudah dibaca</span>
            </button>
        </div>
        @endif

        <div class="notification-list">
            @forelse($activities as $activity)
                @php $isUnread = !$activity->is_read; @endphp
                <div class="notification-item {{ $isUnread ? 'unread' : '' }}">
                    <div class="notification-item-avatar">
                        {{ strtoupper(substr($activity->causer?->name ?? 'S', 0, 1)) }}
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div class="notification-item-text">
                            {{ $activity->description }}
                        </div>
                        <div class="notification-item-time">
                            {{ $activity->created_at->diffForHumans() }} · {{ $activity->causer?->name ?? 'Sistem' }}
                        </div>
                    </div>
                    @if($isUnread)
                        <span class="status-dot" style="background:var(--color-primary);margin-top:6px;"></span>
                    @endif
                </div>
            @empty
                <div style="padding:32px 16px;text-align:center;">
                    <p style="font-size:13px;color:var(--color-neutral);">Belum ada aktivitas baru</p>
                </div>
            @endforelse
        </div>

        <div class="notification-footer">
            <a href="{{ route('activity-logs') }}" wire:navigate>Lihat semua aktivitas</a>
        </div>
    </div>
</div>
