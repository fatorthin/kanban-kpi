<div>
    <div class="page-header">
        <div>
            <h1 class="page-title">Pemantauan beban kerja</h1>
            <p class="text-secondary text-sm mt-1">Distribusi poin beban dan daftar tugas aktif per staf</p>
        </div>
    </div>

    @if($staff->isEmpty())
        <div class="card" style="text-align:center;padding:48px 24px;">
            <div style="width:44px;height:44px;border-radius:var(--radius-md);background:var(--color-surface-raised);border:1px solid var(--color-border);display:flex;align-items:center;justify-content:center;margin:0 auto 12px;">
                <svg style="width:18px;height:18px;color:var(--color-neutral);" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                </svg>
            </div>
            <p style="font-size:14px;font-weight:500;color:var(--color-text);">Belum ada staf untuk dipantau</p>
            <p class="text-xs text-muted mt-1">Tidak ada anggota tim yang berada di bawah pengawasan Anda</p>
        </div>
    @else
        <div class="responsive-grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3" style="gap:20px;align-items:stretch;">
            @foreach($staff as $member)
                @php
                    $percentage = min(100, ($member->load_points / 150) * 100);
                    $barColor = 'var(--color-primary)';
                    if ($member->load_points >= 100) $barColor = 'var(--color-warning)';
                    if ($member->load_points >= 150) $barColor = 'var(--color-error)';
                @endphp
                <div class="card" style="display:flex;flex-direction:column;height:100%;padding:20px;">
                    {{-- Profile Header --}}
                    <div style="display:flex;align-items:center;gap:12px;margin-bottom:20px;">
                        <div style="width:40px;height:40px;border-radius:var(--radius-md);background:var(--color-surface-raised);border:1px solid var(--color-border);color:var(--color-text);display:flex;align-items:center;justify-content:center;font-weight:500;font-size:13px;flex-shrink:0;">
                            {{ strtoupper(substr($member->name, 0, 2)) }}
                        </div>
                        <div style="min-width:0;">
                            <div style="font-weight:500;color:var(--color-text);font-size:15px;line-height:1.3;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $member->name }}</div>
                            <div style="font-size:12px;color:var(--color-text-secondary);margin-top:2px;">{{ $member->position_name ?: 'Staf' }}</div>
                        </div>
                    </div>

                    {{-- Load Stats --}}
                    <div style="background:var(--color-bg);border:1px solid var(--color-border);border-radius:var(--radius-md);padding:16px;margin-bottom:20px;">
                        <div style="display:flex;justify-content:space-between;align-items:flex-end;margin-bottom:12px;">
                            <div>
                                <div style="font-size:12px;color:var(--color-neutral);margin-bottom:4px;">Total beban</div>
                                <div style="display:flex;align-items:baseline;gap:4px;">
                                    <span class="tabular-nums" style="font-size:28px;font-weight:500;color:var(--color-text);line-height:1;">{{ $member->load_points }}</span>
                                    <span style="font-size:13px;color:var(--color-text-secondary);">pts</span>
                                </div>
                            </div>
                            <div style="text-align:right;">
                                <div style="font-size:12px;color:var(--color-neutral);margin-bottom:4px;">Tugas aktif</div>
                                <div class="tabular-nums" style="font-size:20px;font-weight:500;color:var(--color-text);line-height:1;">{{ $member->task_count }}</div>
                            </div>
                        </div>

                        <div class="kpi-bar-track">
                            <div style="height:100%;width:{{ $percentage }}%;background:{{ $barColor }};border-radius:var(--radius-full);"></div>
                        </div>
                        <div style="display:flex;justify-content:space-between;margin-top:8px;font-size:11px;color:var(--color-neutral);">
                            <span>Ringan</span>
                            <span>Sedang</span>
                            <span>Berat</span>
                        </div>
                    </div>

                    {{-- Task Breakdown --}}
                    <div style="flex:1;">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                            <div style="font-size:13px;font-weight:500;color:var(--color-text);">Rincian tugas</div>
                            <span class="ledger-tag">5 teratas</span>
                        </div>

                        <div style="display:flex;flex-direction:column;gap:8px;">
                            @forelse($member->assignedTasks->take(5) as $task)
                                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;padding:8px 12px;background:var(--color-bg);border:1px solid var(--color-border);border-radius:var(--radius-md);">
                                    <div style="display:flex;flex-direction:column;min-width:0;">
                                        <span style="font-size:13px;font-weight:500;color:var(--color-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                            {{ $task->title }}
                                        </span>
                                        <span style="font-size:12px;color:var(--color-text-secondary);">{{ $task->client?->name ?? 'Internal' }}</span>
                                    </div>
                                    <span class="ledger-tag" style="flex-shrink:0;">{{ $task->difficulty_points }} pts</span>
                                </div>
                            @empty
                                <div style="text-align:center;padding:24px 12px;border:1px dashed var(--color-border);border-radius:var(--radius-md);font-size:12px;color:var(--color-neutral);">
                                    Tidak ada tugas aktif
                                </div>
                            @endforelse

                            @if($member->assignedTasks->count() > 5)
                                <div style="font-size:12px;color:var(--color-text-secondary);text-align:center;padding-top:8px;border-top:1px solid var(--color-border);">
                                    +{{ $member->assignedTasks->count() - 5 }} tugas aktif lainnya
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
