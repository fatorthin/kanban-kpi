<div>
    <div class="page-header">
        <div>
            <h1 class="page-title">Dasbor</h1>
            <p class="text-secondary text-sm mt-1">
                @if(auth()->user()->isStaff())
                    Ringkasan kinerja dan progres tugas — {{ auth()->user()->name }}
                @else
                    Ringkasan beban kerja dan progres tugas tim
                @endif
            </p>
        </div>
        <a href="{{ route('kanban') }}" wire:navigate class="btn btn-secondary btn-md">
            <span>Buka Papan Kanban</span>
        </a>
    </div>

    {{-- ============================================== Stats Grid --}}
    <div class="stats-grid mb-6">
        <div class="stat-card">
            <div class="stat-label">
                <span class="status-dot" style="background:var(--color-primary);"></span>
                <span>Total tugas</span>
            </div>
            <div class="stat-value">{{ $stats['total'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">
                <span class="status-dot" style="background:var(--color-warning);"></span>
                <span>Dikerjakan</span>
            </div>
            <div class="stat-value">{{ $stats['in_progress'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">
                <span class="status-dot" style="background:var(--color-neutral);"></span>
                <span>Dalam review</span>
            </div>
            <div class="stat-value">{{ $stats['review'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">
                <span class="status-dot" style="background:var(--color-success);"></span>
                <span>Selesai</span>
            </div>
            <div class="stat-value">{{ $stats['completed'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">
                <span class="status-dot" style="background:var(--color-error);"></span>
                <span>Ambil alih</span>
            </div>
            <div class="stat-value">{{ $stats['takeovers'] }}</div>
        </div>
    </div>

    <div class="responsive-grid grid-cols-1 lg:grid-dashboard md:gap-6">

        {{-- ========================================= KPI Summary Card --}}
        <div class="card">
            <div class="card-header">
                <h3>Ringkasan KPI</h3>
                @if($latestReport)
                    <span class="ledger-tag">
                        {{ \Carbon\Carbon::createFromDate($latestReport->year, $latestReport->month)->translatedFormat('M Y') }}
                    </span>
                @endif
            </div>
            <div class="card-body">
                @if($latestReport)
                    <div style="padding-bottom:20px;margin-bottom:20px;border-bottom:1px solid var(--color-border);display:flex;align-items:baseline;justify-content:space-between;gap:12px;">
                        <div>
                            <div style="font-size:12px;color:var(--color-neutral);margin-bottom:4px;">Skor akhir (NAK)</div>
                            <div class="kpi-score-large" style="color:var(--color-primary);">
                                {{ number_format($latestReport->final_kpi_score, 1) }}
                            </div>
                        </div>
                        <span class="ledger-tag">{{ number_format($latestReport->total_load_points) }} poin beban</span>
                    </div>

                    <div style="display:flex;flex-direction:column;gap:16px;">
                        @foreach([
                            'productivity_score' => 'Produktivitas (S_prod)',
                            'quality_score'      => 'Kualitas (S_qual)',
                            'timeliness_score'   => 'Ketepatan waktu (S_time)',
                            'subjective_score'   => 'Penilaian subjektif (S_subj)',
                        ] as $key => $label)
                            <div>
                                <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px;">
                                    <span style="color:var(--color-text-secondary);">{{ $label }}</span>
                                    <span class="mono" style="font-weight:500;color:var(--color-text);">{{ number_format($latestReport->$key ?? 0, 1) }}</span>
                                </div>
                                <div class="kpi-bar-track">
                                    <div class="kpi-bar-fill" style="width:{{ min(100, $latestReport->$key ?? 0) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div style="text-align:center;padding:36px 0;">
                        <div style="width:44px;height:44px;border-radius:var(--radius-md);background:var(--color-surface-raised);border:1px solid var(--color-border);display:flex;align-items:center;justify-content:center;margin:0 auto 12px;">
                            <svg style="width:18px;height:18px;color:var(--color-neutral);" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                            </svg>
                        </div>
                        <p style="font-size:14px;color:var(--color-text-secondary);font-weight:500;">Belum ada laporan KPI</p>
                        <p style="font-size:12px;color:var(--color-neutral);margin-top:4px;">Laporan bulanan akan terbit pada awal bulan berikutnya</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- ========================================= Recent Tasks --}}
        <div class="card">
            <div class="card-header">
                <h3>Tugas terbaru</h3>
                <a href="{{ route('kanban') }}" wire:navigate class="btn btn-ghost btn-sm">Lihat semua</a>
            </div>
            <div>
                @php
                    $badgeMap = [
                        'New'         => ['badge-new', 'Baru'],
                        'In_Progress' => ['badge-progress', 'Dikerjakan'],
                        'Review'      => ['badge-review', 'Review'],
                        'Revision'    => ['badge-revision', 'Revisi'],
                        'Completed'   => ['badge-completed', 'Selesai'],
                    ];
                @endphp
                @forelse($recentTasks as $task)
                    @php [$badgeClass, $statusLabel] = $badgeMap[$task->status] ?? ['badge-review', str_replace('_', ' ', $task->status)]; @endphp
                    <div class="list-item">
                        <div style="flex:1;min-width:0;">
                            <div style="font-size:14px;font-weight:500;color:var(--color-text);line-height:1.4;">
                                {{ $task->title }}
                            </div>
                            <div style="font-size:12px;color:var(--color-text-secondary);margin-top:2px;">
                                <span>{{ $task->client?->name ?? 'Internal' }}</span> · <span>{{ $task->pic?->name ?? '—' }}</span>
                            </div>
                        </div>
                        <span class="ledger-tag">{{ $task->difficulty_points }} pts</span>
                        <span class="badge {{ $badgeClass }}" style="flex-shrink:0;">
                            {{ $statusLabel }}
                        </span>
                    </div>
                @empty
                    <div style="padding:40px 24px;text-align:center;color:var(--color-neutral);font-size:13px;">
                        Belum ada tugas. Mulai dengan membuat tugas di papan Kanban
                    </div>
                @endforelse
            </div>
        </div>

    </div>
</div>
