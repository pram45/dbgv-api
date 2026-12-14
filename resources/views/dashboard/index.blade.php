@extends('layouts.gridvoice')

@section('title', 'Dashboard — GridVoice Database')

@php
    $projectRoute = \Illuminate\Support\Facades\Route::has('database.index') ? route('database.index') : url('/database');
    $bulan = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
@endphp

@section('content')
<section class="gv-page" data-page="dashboard">
    <header class="gv-page-head" style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:16px;">
        <div>
            <h1 style="margin:0 0 4px;">Dashboard</h1>
            <p style="margin:0;color:#666;">Overview performa database talent &amp; project.</p>
        </div>
        <a class="gv-btn gv-btn--ghost" href="{{ route('dashboard.preview') }}" style="display:inline-block;padding:8px 14px;border:1px solid #d0d0d0;border-radius:6px;text-decoration:none;color:#333;">Refresh</a>
    </header>

    <div class="gv-stats" style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:16px;">
        <div class="gv-stat-card" style="background:#fff;border:1px solid #e5e5e5;border-radius:8px;padding:16px;">
            <p class="gv-stat-label" style="margin:0 0 4px;color:#666;font-size:13px;">Total Talent</p>
            <p class="gv-stat-value" style="margin:0;font-size:24px;font-weight:700;">{{ number_format($totalTalent, 0, ',', '.') }}</p>
            <p class="gv-stat-note" style="margin:4px 0 0;color:#888;font-size:12px;">Terdaftar di database.</p>
        </div>
        <div class="gv-stat-card" style="background:#fff;border:1px solid #e5e5e5;border-radius:8px;padding:16px;">
            <p class="gv-stat-label" style="margin:0 0 4px;color:#666;font-size:13px;">Platform Aktif</p>
            <p class="gv-stat-value" style="margin:0;font-size:24px;font-weight:700;">{{ $platformActive }}</p>
            <p class="gv-stat-note" style="margin:4px 0 0;color:#888;font-size:12px;">Platform dengan talent terdaftar.</p>
        </div>
        <div class="gv-stat-card" style="background:#fff;border:1px solid #e5e5e5;border-radius:8px;padding:16px;">
            <p class="gv-stat-label" style="margin:0 0 4px;color:#666;font-size:13px;">Total Akun</p>
            <p class="gv-stat-value" style="margin:0;font-size:24px;font-weight:700;">{{ number_format($totalAccounts, 0, ',', '.') }}</p>
            <p class="gv-stat-note" style="margin:4px 0 0;color:#888;font-size:12px;">Akun aktif semua platform.</p>
        </div>
        <div class="gv-stat-card" style="background:#fff;border:1px solid #e5e5e5;border-radius:8px;padding:16px;">
            <p class="gv-stat-label" style="margin:0 0 4px;color:#666;font-size:13px;">ER Rata-rata</p>
            <p class="gv-stat-value" style="margin:0;font-size:24px;font-weight:700;">{{ $avgEr !== null ? number_format($avgEr, 2, ',', '.') . '%' : '—' }}</p>
            <p class="gv-stat-note" style="margin:4px 0 0;color:#888;font-size:12px;">Rata-rata semua akun yang sudah diukur.</p>
        </div>
    </div>

    <div class="gv-grid-2" style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px;">
        <div class="gv-card" style="background:#fff;border:1px solid #e5e5e5;border-radius:8px;padding:16px;">
            <h2 style="margin:0 0 4px;">Tren Pertumbuhan</h2>
            <p class="gv-muted" style="margin:0 0 12px;color:#666;font-size:13px;">Total talent per bulan (12 bulan terakhir, berdasarkan tanggal input).</p>
            <div id="gvo-chart" class="gv-chart" role="img" aria-label="Grafik tren pertumbuhan talent">
                @foreach ($months as $key => $count)
                    @php
                        [$y, $m] = explode('-', $key);
                        $label = $bulan[(int) $m] . ' ' . $y;
                        $width = $growthMax > 0 ? round($count / $growthMax * 100) : 0;
                    @endphp
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;">
                        <span style="width:64px;flex-shrink:0;font-size:13px;">{{ $label }}</span>
                        <div style="flex:1;background:#f1f1f1;border-radius:4px;overflow:hidden;">
                            <div style="width:{{ $width }}%;height:14px;background:#FD7E14;border-radius:4px;"></div>
                        </div>
                        <span style="width:44px;text-align:right;font-size:13px;">{{ number_format($count, 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="gv-card" style="background:#fff;border:1px solid #e5e5e5;border-radius:8px;padding:16px;">
            <h2 style="margin:0 0 4px;">Platform Teratas</h2>
            <p class="gv-muted" style="margin:0 0 12px;color:#666;font-size:13px;">Berdasarkan jumlah akun terdaftar.</p>
            <ul id="gvo-platforms" class="gv-platform-list" style="list-style:none;margin:0;padding:0;">
                @foreach ($platformCounts as $platform => $count)
                    <li style="display:flex;justify-content:space-between;gap:8px;padding:8px 0;border-bottom:1px solid #f0f0f0;">
                        <span>{{ $platform }}</span>
                        <strong>{{ number_format($count, 0, ',', '.') }} akun</strong>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="gv-card gv-card--table" style="background:#fff;border:1px solid #e5e5e5;border-radius:8px;padding:16px;">
        <div class="gv-card-head" style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px;">
            <div>
                <h2 style="margin:0 0 4px;">Talent Terbaru</h2>
                <p class="gv-muted" style="margin:0;color:#666;font-size:13px;">10 talent terakhir yang masuk database.</p>
            </div>
            <a class="gv-btn gv-btn--ghost" href="{{ $projectRoute }}" style="display:inline-block;padding:8px 14px;border:1px solid #d0d0d0;border-radius:6px;text-decoration:none;color:#333;">Lihat Database</a>
        </div>
        <div class="gv-table-wrap" style="overflow-x:auto;">
            <table class="gv-table" style="width:100%;border-collapse:collapse;font-size:14px;">
                <thead>
                    <tr>
                        <th style="text-align:left;padding:8px;border-bottom:2px solid #e5e5e5;">Talent</th>
                        <th style="text-align:left;padding:8px;border-bottom:2px solid #e5e5e5;">Platform</th>
                        <th style="text-align:left;padding:8px;border-bottom:2px solid #e5e5e5;">Category</th>
                        <th style="text-align:left;padding:8px;border-bottom:2px solid #e5e5e5;">Followers</th>
                        <th style="text-align:left;padding:8px;border-bottom:2px solid #e5e5e5;">Status</th>
                    </tr>
                </thead>
                <tbody id="gvo-list">
                    @foreach ($latest as $row)
                        <tr>
                            <td style="padding:8px;border-bottom:1px solid #f0f0f0;">{{ $row['name'] }}</td>
                            <td style="padding:8px;border-bottom:1px solid #f0f0f0;">{{ $row['platform'] }}</td>
                            <td style="padding:8px;border-bottom:1px solid #f0f0f0;">{{ $row['category'] !== '' ? $row['category'] : '—' }}</td>
                            <td style="padding:8px;border-bottom:1px solid #f0f0f0;">{{ number_format($row['followers'], 0, ',', '.') }}</td>
                            <td style="padding:8px;border-bottom:1px solid #f0f0f0;"><span class="gv-badge gv-badge--active" style="display:inline-block;padding:3px 9px;border-radius:999px;background:#e7f5ed;color:#146c43;font-size:12px;font-weight:600;">Active</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
