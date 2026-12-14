@extends('layouts.gridvoice')

@section('title', 'Database')

@push('page-styles')
<link rel="stylesheet" href="{{ asset('assets/gridvoice/database.css') }}">
<style>
.db-page{width:100%}
.db-heading{display:flex;justify-content:space-between;align-items:center;margin-bottom:24px}
.db-heading h1{font-size:28px;font-weight:700;color:#292524}
.db-eyebrow{color:#78716c;font-size:13px;margin-bottom:6px}
.db-summary{display:flex;flex-wrap:wrap;gap:12px;margin-bottom:20px}
.db-summary-card{background:#fff;border:1px solid #e7e5e4;border-radius:12px;padding:16px 20px;min-width:145px}
.db-summary-card span{display:block;color:#78716c;font-size:13px}
.db-summary-card strong{display:block;font-size:23px;margin-top:5px;color:#292524}
.db-filter-panel{background:#fff;border:1px solid #e7e5e4;border-radius:12px;padding:18px;margin-bottom:20px}
.db-filter-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px}
.db-filter-grid label{display:block;font-size:12px;color:#57534e;margin-bottom:6px}
.db-filter-grid input,.db-filter-grid select{width:100%;border:1px solid #d6d3d1;border-radius:7px;padding:9px 10px;background:#fff}
.db-filter-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:16px}
.db-search-btn{border:0;background:#fd7e14;color:#fff;border-radius:7px;padding:9px 24px;font-weight:600;cursor:pointer}
.db-search-btn:hover{background:#ea6f0a}
.db-reset-btn{border:1px solid #d6d3d1;background:#fff;color:#57534e;border-radius:7px;padding:9px 24px;cursor:pointer}
.db-reset-btn:hover{background:#fafaf9}
.db-result-count{color:#78716c;font-size:13px;margin:0 0 10px}
.db-table-wrap{overflow-x:auto;background:#fff;border:1px solid #e7e5e4;border-radius:12px}
.db-table{width:100%;border-collapse:collapse;min-width:850px}
.db-table th{background:#fafaf9;text-align:left;color:#57534e;font-size:12px;padding:13px 14px;white-space:nowrap}
.db-table td{padding:14px;border-top:1px solid #f0eeec;font-size:13px;color:#44403c;white-space:nowrap}
.db-tier{display:inline-block;padding:4px 9px;border-radius:20px;font-size:11px;background:#f5f5f4}
.db-actions{display:flex;gap:6px}
.db-detail-btn{border:1px solid #fd7e14;color:#c2410c;border-radius:6px;padding:6px 10px;background:#fff7ed;cursor:pointer}
.db-disabled-btn{border:1px solid #e7e5e4;color:#a8a29e;border-radius:6px;padding:6px 9px;background:#fafaf9}
.db-empty{text-align:center;padding:30px;color:#78716c}
.db-note{white-space:pre-line;font-weight:400}
.db-link{color:inherit;text-decoration:underline;word-break:break-all}
.db-platform-switcher {
    margin-bottom: 20px;
    padding-bottom: 16px;
    border-bottom: 1px solid #e7e5e4;
}

.db-platform-switcher p {
    font-size: 13px;
    font-weight: 600;
    color: #57534e;
    margin-bottom: 10px;
}

#db-platform-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.db-platform-btn {
    padding: 8px 18px;
    border: 1px solid #d6d3d1;
    border-radius: 7px;
    background: #fff;
    color: #57534e;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all .2s ease;
}

.db-platform-btn:hover {
    border-color: #fd7e14;
    color: #c2410c;
    background: #fff7ed;
}

.db-platform-btn.active {
    background: #fd7e14;
    border-color: #fd7e14;
    color: #fff;
}

.db-modal-content {
    display: block !important;
}

.db-platform-switcher,
.db-main-info,
.db-contact-info {
    width: 100%;
    max-width: 100%;
}
</style>
@endpush

@section('content')
@if (session('success'))
    <div style="background:#e7f5ed;border:1px solid #bfe3cd;border-radius:8px;padding:12px 16px;margin-bottom:16px;">{{ session('success') }}</div>
@endif
<div class="db-page">
    <div class="db-heading">
        <div>
            <p class="db-eyebrow">Home / Database</p>
            <h1>Database</h1>
        </div>
    </div>

    <div class="db-summary">
        <div class="db-summary-card"><span>Total KOL</span><strong>{{ $totals['total'] }}</strong></div>
        <div class="db-summary-card"><span>Instagram</span><strong>{{ $totals['instagram'] }}</strong></div>
        <div class="db-summary-card"><span>TikTok</span><strong>{{ $totals['tiktok'] }}</strong></div>
        <div class="db-summary-card"><span>YouTube</span><strong>{{ $totals['youtube'] }}</strong></div>
        <div class="db-summary-card"><span>Threads</span><strong>{{ $totals['threads'] }}</strong></div>
        <div class="db-summary-card"><span>X</span><strong>{{ $totals['x'] }}</strong></div>
    </div>

    <form class="db-filter-panel" id="db-filter-form">
        <div class="db-filter-grid">
            <div><label for="filter-platform">Platform</label>
                <select id="filter-platform">
                    <option value="">All Platforms</option>
                    <option>Instagram</option><option>TikTok</option><option>Youtube</option><option>Threads</option><option>X</option>
                </select>
            </div>
            <div><label for="filter-name">Nama KOL</label><input id="filter-name" placeholder="Cari nama..."></div>
            <div><label for="filter-username">Username</label><input id="filter-username" placeholder="Cari username..."></div>
            <div><label for="filter-tier">Tier</label>
                <select id="filter-tier">
                    <option value="">All Tiers</option><option>Nano</option><option>Micro</option><option>Macro</option><option>Mega</option>
                </select>
            </div>
            <div><label for="filter-gender">Gender</label>
                <select id="filter-gender">
                    <option value="">All Gender</option><option>Female</option><option>Male</option><option>Company</option>
                </select>
            </div>
            <div><label for="filter-category">Kategori</label><input id="filter-category" placeholder="Cari kategori..."></div>
            <div><label for="filter-location">Lokasi</label><input id="filter-location" placeholder="Cari lokasi..."></div>
        </div>

        <div class="db-filter-actions">
            <button type="submit" class="db-search-btn">Search</button>
            <button type="reset" class="db-reset-btn">Reset</button>
        </div>
    </form>

    <p class="db-result-count" id="db-count">Menampilkan {{ $influencers->firstItem() }}–{{ $influencers->lastItem() }} dari {{ $influencers->total() }} KOL (halaman {{ $influencers->currentPage() }} dari {{ $influencers->lastPage() }})</p>

    <div class="db-table-wrap">
        <table class="db-table">
            <thead>
                <tr>
                    <th>Nama KOL</th><th>Platform</th><th>Username</th>
                    <th>Followers</th><th>Tier</th><th>Gender</th>
                    <th>Kategori</th><th>Lokasi</th><th>Input Date</th><th>Action</th>
                </tr>
            </thead>
            <tbody id="db-table-body">
                @foreach($creators as $c)
                <tr
                    data-name="{{ $c['name'] }}"
                    data-platform="{{ $c['platform'] }}"
                    data-username="{{ $c['username'] }}"
                    data-link="{{ $c['link'] }}"
                    data-followers="{{ $c['followers'] }}"
                    data-tier="{{ $c['tier'] }}"
                    data-gender="{{ $c['gender'] }}"
                    data-location="{{ $c['location'] }}"
                    data-input-date="{{ $c['input_date'] }}"
                    data-birth="{{ $c['birth'] }}"
                    data-age="{{ $c['age'] }}"
                    data-er="{{ $c['er'] }}"
                    data-category="{{ $c['category'] }}"
                    data-cat1-main="{{ $c['cat1_main'] }}"
                    data-cat1-sub="{{ $c['cat1_sub'] }}"
                    data-cat2-main="{{ $c['cat2_main'] }}"
                    data-cat2-sub="{{ $c['cat2_sub'] }}"
                    data-cp="{{ $c['cp'] }}"
                    data-phone="{{ $c['phone'] }}"
                    data-note="{{ $c['note'] }}"
                    data-source="{{ $c['source'] }}"
                    data-relation="{{ $c['relation'] }}"
                    data-relation-id="{{ $c['relation_id'] }}"
                    data-rate-note="{{ $c['rate_note'] }}"
                    data-ratecard="{{ json_encode($c['ratecard']) }}"
                >
                    <td><strong>{{ $c['name'] }}</strong></td>
                    <td>{{ $c['platform'] }}</td>
                    <td>
                        <a href="{{ $c['link'] }}" target="_blank" rel="noopener noreferrer">
                            {{ '@' . $c['username'] }}
                        </a>
                    </td>
                    <td>{{ $c['followers'] !== null ? number_format($c['followers']) : '-' }}</td>
                    <td><span class="db-tier {{ strtolower($c['tier'] ?: '') }}">{{ $c['tier'] ?: '-' }}</span></td>
                    <td>{{ $c['gender'] }}</td>
                    <td>{{ $c['category'] }}</td>
                    <td>{{ $c['location'] }}</td>
                    <td>{{ $c['input_date'] }}</td>
                    <td>
                        <div class="db-actions">
                            <button type="button" class="db-detail-btn" data-detail>Detail</button>
                            <button type="button" class="db-list-btn" disabled>List Project</button>
                            <button type="button" class="db-add-btn" disabled>Add to Project</button>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div id="db-empty" class="db-empty" hidden>Data KOL tidak ditemukan.</div>
    </div>
        <div class="db-pagination">
            {{ $influencers->links() }}
        </div>

    <div class="db-modal" id="db-modal" hidden>
        <div class="db-modal-card">

            <div class="db-modal-header">
                <h2>▣ Talent Detail</h2>
                <button type="button" class="db-modal-close" id="db-close">&times;</button>
            </div>

            <div class="db-modal-content">

    <div class="db-platform-switcher" id="db-platform-switcher" hidden>
        <p>Platform Accounts</p>
        <div id="db-platform-buttons"></div>
    </div>

    <section class="db-main-info">
                    <h3>INFORMASI UTAMA</h3>

                    <div class="db-info-item">
                        <span>Nama Lengkap:</span>
                        <strong id="detail-name">-</strong>
                    </div>

                    <div class="db-info-item">
                        <span>Platform & Username:</span>
                        <strong>
                            <span id="detail-platform">-</span>
                            <span id="detail-username">-</span>
                        </strong>
                    </div>

                    <div class="db-info-item">
                        <span>Link Profil:</span>
                        <strong><a id="detail-link" class="db-link" target="_blank" rel="noopener noreferrer">-</a></strong>
                    </div>

                    <div class="db-info-columns">
                        <div class="db-info-item">
                            <span>Followers:</span>
                            <strong id="detail-followers">-</strong>
                        </div>
                        <div class="db-info-item">
                            <span>Tier:</span>
                            <strong id="detail-tier">-</strong>
                        </div>
                        <div class="db-info-item">
                            <span>Gender:</span>
                            <strong id="detail-gender">-</strong>
                        </div>
                        <div class="db-info-item">
                            <span>Location:</span>
                            <strong id="detail-location">-</strong>
                        </div>
                    </div>

                    <div class="db-info-columns">
                        <div class="db-info-item">
                            <span>ER:</span>
                            <strong id="detail-er">-</strong>
                        </div>
                        <div class="db-info-item">
                            <span>Tanggal Lahir / Usia:</span>
                            <strong id="detail-birth">-</strong>
                        </div>
                    </div>

                    <div class="db-info-item">
                        <span>Kategori 1:</span>
                        <strong id="detail-cat1">-</strong>
                    </div>

                    <div class="db-info-item">
                        <span>Kategori 2:</span>
                        <strong id="detail-cat2">-</strong>
                    </div>

                    <div class="db-info-item">
                        <span>Input Date:</span>
                        <strong id="detail-input-date">-</strong>
                    </div>

                    <div class="db-info-item">
                        <span>Sumber Data:</span>
                        <strong id="detail-source">-</strong>
                    </div>

                    <div class="db-info-item">
                        <span>Relasi Platform Lain:</span>
                        <strong id="detail-relation">-</strong>
                    </div>

                    <div class="db-info-item">
                        <span>Catatan Tambahan:</span>
                        <strong class="db-note" id="detail-note">-</strong>
                    </div>
                </section>

                <section class="db-contact-info">
                    <h3>CONTACT PERSON (CP)</h3>

                    <div class="db-contact-card">
                        <p>Nama: <strong id="detail-cp">-</strong></p>
                        <p>No HP: <strong id="detail-phone">-</strong></p>
                    </div>

                    <h3 class="db-rate-heading">ESTIMASI RATECARD</h3>

                    <div class="db-rate-card" id="detail-ratecard">
                        <!-- diisi lewat JS sesuai platform -->
                    </div>

                    <div class="db-info-item">
                        <span>Catatan Rate:</span>
                        <strong class="db-note" id="detail-rate-note">-</strong>
                    </div>
                </section>

            </div>

            <div class="db-modal-footer">
                <button type="button" id="db-close-footer">Tutup</button>
            </div>

        </div>
    </div>

</div>
@endsection

@push('page-scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('db-filter-form');
    const count = document.getElementById('db-count');

    const filters = {
        platform: document.getElementById('filter-platform'),
        name: document.getElementById('filter-name'),
        username: document.getElementById('filter-username'),
        tier: document.getElementById('filter-tier'),
        gender: document.getElementById('filter-gender'),
        category: document.getElementById('filter-category'),
        location: document.getElementById('filter-location')
    };

    const rows = Array.from(document.querySelectorAll('#db-table-body tr'));
    const emptyMessage = document.getElementById('db-empty');

    // Filter dijalankan saat tombol Search ditekan (atau Enter di kolom input)
    function applyFilters() {
        const text = key => filters[key].value.toLowerCase().trim();
        let visibleCount = 0;

        rows.forEach(row => {
            const d = row.dataset;


            const categories = [d.category, d.cat1Main, d.cat1Sub, d.cat2Main, d.cat2Sub].join(' ').toLowerCase();

            const matches =
                (!filters.platform.value || d.platform === filters.platform.value) &&
                d.name.toLowerCase().includes(text('name')) &&
                d.username.toLowerCase().includes(text('username')) &&
                (!filters.tier.value || d.tier === filters.tier.value) &&
                (!filters.gender.value || d.gender === filters.gender.value) &&
                categories.includes(text('category')) &&
                d.location.toLowerCase().includes(text('location'));

            row.hidden = !matches;
            if (matches) visibleCount++;
        });

        count.textContent = 'Menampilkan ' + visibleCount + ' dari ' + rows.length + ' baris di halaman ini';
        emptyMessage.hidden = visibleCount !== 0;
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        applyFilters();
    });


    form.addEventListener('reset', function () {
        setTimeout(applyFilters, 0);
    });

    const modal = document.getElementById('db-modal');

    function closeModal() {
        modal.hidden = true;
    }


    function clean(value) {
        return value && value !== '-' ? value : '';
    }

    function setDetail(id, value) {
        document.getElementById(id).textContent = clean(value) || '-';
    }

    function joinParts(main, sub) {
        return [clean(main), clean(sub)].filter(Boolean).join(' - ');
    }


    function safeUrl(url) {
        if (!url) return '';
        url = url.trim();
        if (/^[a-z][a-z0-9+.-]*:/i.test(url) && !/^https?:/i.test(url)) return '';
        return /^https?:\/\//i.test(url) ? url : 'https://' + url.replace(/^\/+/, '');
    }


    function rupiah(value) {
        return /^\d+$/.test(String(value))
            ? 'Rp ' + Number(value).toLocaleString('id-ID')
            : String(value);
    }

    function addRateRow(list, label, value) {
        if (value === null || value === undefined || value === '') return;
        const item = document.createElement('div');
        const name = document.createElement('span');
        const amount = document.createElement('strong');

        name.textContent = label + ':';
        amount.textContent = value;

        item.append(name, amount);
        list.appendChild(item);
    }

    function renderAccount(row) {
    const d = row.dataset;

    setDetail('detail-name', d.name);
    setDetail('detail-platform', d.platform);
    setDetail('detail-username', '@' + d.username);

    const link = document.getElementById('detail-link');
    const url = safeUrl(d.link);

    if (url) {
        link.href = url;
        link.textContent = url;
    } else {
        link.removeAttribute('href');
        link.textContent = '-';
    }

    setDetail('detail-followers', d.followers
        ? Number(d.followers).toLocaleString('id-ID')
        : ''
    );

    setDetail('detail-tier', d.tier);
    setDetail('detail-gender', d.gender);
    setDetail('detail-location', d.location);
    setDetail('detail-er', d.er);

    setDetail(
        'detail-birth',
        [clean(d.birth), clean(d.age) ? '(' + d.age + ' th)' : '']
            .filter(Boolean).join(' ')
    );

    setDetail('detail-cat1', joinParts(d.cat1Main, d.cat1Sub));
    setDetail('detail-cat2', joinParts(d.cat2Main, d.cat2Sub));
    setDetail('detail-input-date', d.inputDate);
    setDetail('detail-source', d.source);

    setDetail(
        'detail-relation',
        [clean(d.relation), clean(d.relationId) ? '(ID ' + d.relationId + ')' : '']
            .filter(Boolean).join(' ')
    );

    setDetail('detail-note', d.note);
    setDetail('detail-cp', d.cp);
    setDetail('detail-phone', d.phone);

    const list = document.getElementById('detail-ratecard');
    list.replaceChildren();

    let ratecard = {};

    try {
        ratecard = JSON.parse(d.ratecard || '{}');
    } catch (error) {
        ratecard = {};
    }

    const entries = Object.entries(ratecard)
        .filter(([, price]) => price !== null && price !== '');

    entries.forEach(([label, price]) => {
        addRateRow(list, label, rupiah(price));
    });

    if (!entries.length) {
        addRateRow(list, 'Ratecard', '-');
    }

    setDetail('detail-rate-note', d.rateNote);
}


function openDetail(row) {
    const relationId = row.dataset.relationId;

    const relatedRows = relationId
        ? rows.filter(candidate =>
            candidate.dataset.relationId === relationId
        )
        : [row];

    const switcher = document.getElementById('db-platform-switcher');
    const buttonsContainer = document.getElementById('db-platform-buttons');

    buttonsContainer.replaceChildren();

    if (relatedRows.length > 1) {
        switcher.hidden = false;

        relatedRows.forEach(account => {
            const button = document.createElement('button');

            button.type = 'button';
            button.className = 'db-platform-btn';
            button.textContent = account.dataset.platform;

            if (account === row) {
                button.classList.add('active');
            }

            button.addEventListener('click', function () {
                buttonsContainer.querySelectorAll('.db-platform-btn')
                    .forEach(btn => btn.classList.remove('active'));

                button.classList.add('active');

                renderAccount(account);
            });

            buttonsContainer.appendChild(button);
        });
    } else {
        switcher.hidden = true;
    }

    renderAccount(row);

    modal.hidden = false;
}

document.querySelectorAll('[data-detail]').forEach(button => {

    button.addEventListener('click', function () {
        openDetail(this.closest('tr'));
    });
});
    document.getElementById('db-close').addEventListener('click', closeModal);
    document.getElementById('db-close-footer').addEventListener('click', closeModal);

    modal.addEventListener('click', function (event) {
        if (event.target === modal) closeModal();
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeModal();
    });
});
</script>
@endpush
