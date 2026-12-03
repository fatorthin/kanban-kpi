<div>
    <div class="page-header">
        <div>
            <h1 class="page-title">Log aktivitas</h1>
            <p class="text-secondary text-sm mt-1">Catatan audit aktivitas sistem dan perpindahan tugas</p>
        </div>
    </div>

    <div style="margin-bottom:16px;">
        <input type="text" class="form-input w-full-mobile" style="max-width:320px;" wire:model.live="search" placeholder="Cari aktivitas atau tipe log">
    </div>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Pelaku</th>
                    <th>Aktivitas</th>
                    <th>Objek</th>
                    <th style="text-align:right;">Detail</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                <tr>
                    <td style="font-size:13px;color:var(--color-text-secondary);white-space:nowrap;">
                        <div style="font-weight:500;color:var(--color-text);">{{ $log->created_at->format('d M Y') }}</div>
                        <div class="mono" style="font-size:12px;color:var(--color-neutral);">{{ $log->created_at->format('H:i') }}</div>
                    </td>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div style="width:30px;height:30px;border-radius:var(--radius-full);background:var(--color-surface-raised);border:1px solid var(--color-border);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                <span style="font-size:11px;font-weight:500;color:var(--color-text-secondary);">
                                    {{ strtoupper(substr($log->causer?->name ?? 'S', 0, 1)) }}
                                </span>
                            </div>
                            <div>
                                <div style="font-weight:500;font-size:13px;color:var(--color-text);line-height:1.3;">
                                    {{ $log->causer?->name ?? 'Sistem' }}
                                </div>
                                <div style="font-size:12px;color:var(--color-text-secondary);">
                                    {{ $log->causer?->division?->name ?? ($log->causer?->roles->first()?->name ?? 'Otomatis') }}
                                </div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div style="font-size:13px;color:var(--color-text);">
                            {{ $log->description }}
                        </div>
                    </td>
                    <td>
                        <span class="ledger-tag">
                            {{ class_basename($log->subject_type) }} #{{ $log->subject_id }}
                        </span>
                    </td>
                    <td style="text-align:right;">
                        @if($log->properties->count() > 0)
                            <button type="button" class="btn btn-ghost btn-sm" style="height:28px;font-size:12px;"
                                    title="{{ json_encode($log->properties) }}">
                                Detail JSON
                            </button>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" style="text-align:center;color:var(--color-neutral);padding:40px;">Tidak ada log aktivitas ditemukan</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $logs->links('livewire.pagination-links', data: ['scrollTo' => false]) }}
</div>
