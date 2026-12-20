'use strict';

const main = document.querySelector('main');
const dialog = document.querySelector('dialog');
const statuses = ['Menunggu Verifikasi','Disetujui','Ditolak','Perlu Revisi','Menunggu Keputusan'];
const types = ['Pengeluaran','Pendapatan','Program/Kegiatan'];
let state;
const isAdmin = () => state.role === 'Admin';

async function api(action, data = {}) {

    const headers = {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector(
            'meta[name=csrf-token]'
        ).content
    };

    const config = {
        method: action ? 'POST' : 'GET',
        headers: headers
    };

    if (action) {

        if (data instanceof FormData) {

            data.set('action', action);
            config.body = data;

        } else {

            headers['Content-Type'] = 'application/json';

            config.body = JSON.stringify({
                ...data,
                action
            });

        }
    }

    const res = await fetch(
        action ? '/action' : '/data',
        config
    );

    if (res.status === 401) {
        location.href = '/login';
        throw Error('Silakan masuk kembali.');
    }

    const result = await res.json();

    if (!res.ok) {
        throw Error(
            Object.values(result.errors || {}).flat()[0] ||
            result.message ||
            'Gagal menyimpan'
        );
    }

    return result;
}
let filters = {};
let page = 1;
let lastView = '';
let noticeTimer;
const esc = value => String(value ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
const money = value => 'Rp ' + Number(value).toLocaleString('id-ID');
const formatDate = value => new Date(value + 'T12:00:00').toLocaleDateString('id-ID', {day:'numeric', month:'short', year:'numeric'});
const today = () => new Date().toLocaleDateString('sv-SE');
const statusClass = value => ['wait','good','bad','revision','wait'][statuses.indexOf(value)] || '';
const typeClass = value => ['expense','income','program'][types.indexOf(value)] || '';
const pill = (value, style) => '<span class="pill ' + style + '">' + esc(value) + '</span>';
const button = (label, css = '', extra = '') => '<button class="btn ' + css + '" ' + extra + '>' + label + '</button>';
const link = (label, href, css = '') => '<a class="btn ' + css + '" href="' + href + '">' + label + '</a>';
const heading = (title, description, action = '') => '<div class="heading"><div><h1>' + title + '</h1><p class="subtitle">' + description + '</p></div>' + action + '</div>';
const cardHead = (title, sub = '', action = '') => '<div class="card-head"><div><h2>' + title + '</h2>' + (sub ? '<p class="subtitle">' + sub + '</p>' : '') + '</div>' + action + '</div>';
const detailList = rows => '<dl class="details">' + rows.map(([label, value]) => '<dt>' + label + '</dt><dd>' + esc(value) + '</dd>').join('') + '</dl>';
const field = (label, name, value = '', type = 'text', extra = '') => '<label>' + label + '<input type="' + type + '" name="' + name + '" value="' + esc(value) + '" ' + extra + '></label>';
const options = (values, selected) => values.map(value => '<option' + (value === selected ? ' selected' : '') + '>' + esc(value) + '</option>').join('');
const select = (label, name, values, selected) => '<label>' + label + '<select name="' + name + '">' + options(values, selected) + '</select></label>';
const toggle = (label, name, value) => '<label class="switch">' + label + '<input type="checkbox" name="' + name + '"' + (value ? ' checked' : '') + '></label>';
const requestLink = (label, mode, id, css = '') => link(label, '#' + mode + '/' + encodeURIComponent(id), css);

function notify(message) {
    clearTimeout(noticeTimer);
    document.querySelector('#notice').textContent = message;
    noticeTimer = setTimeout(() => { document.querySelector('#notice').textContent = ''; }, 4500);
}

const navGroups = [
    [
        ['dashboard', 'Dashboard', '<rect x="3" y="3" width="7" height="7" rx=".5"/><rect x="14" y="3" width="7" height="7" rx=".5"/><rect x="3" y="14" width="7" height="7" rx=".5"/><rect x="14" y="14" width="7" height="7" rx=".5"/>'],
        ['pendapatan', 'Pendapatan', '<path d="M3 12h18M12 3v18"/>'],
        ['pengeluaran', 'Pengeluaran', '<path d="M4 5h16M4 12h16M4 19h16"/>'],
        ['antrean', 'Manajemen Pengajuan', '<path d="m12 3 9 5-9 5-9-5Zm9 9-9 5-9-5m18 4-9 5-9-5"/>']
    ],
    [
        ['laporan', 'Laporan', '<path d="M4 20v-6m8 6V4m8 16V9"/>'],
        ['pengguna', 'Pengguna', '<circle cx="12" cy="7" r="4"/><path d="M4 21v-2a4 4 0 0 1 4-4h8a4 4 0 0 1 4 4v2"/>'],
        ['pengaturan', 'Pengaturan', '<path d="m10 2-.6 2.6-1.8 1-2.5-.8-2 3.5 1.9 1.8v2L3.1 14l2 3.5 2.5-.8 1.8 1 .6 2.6h4l.6-2.6 1.8-1 2.5.8 2-3.5-1.9-1.9v-2l1.9-1.8-2-3.5-2.5.8-1.8-1L14 2h-4Z" transform="translate(0 1)"/><circle cx="12" cy="12" r="3"/>']
    ]
];

const titles = {
    dashboard: 'Dashboard Admin',
    pendapatan: 'Pendapatan',
    pengeluaran: 'Pengeluaran',
    antrean: 'Antrean Pengajuan',
    detail: 'Detail Pengajuan',
    verifikasi: 'Verifikasi Pengajuan',
    laporan: 'Laporan',
    'laba-rugi': 'Laporan Laba Rugi',
    pengguna: 'Pengguna',
    pengaturan: 'Pengaturan',
    profil: 'Profil Admin',
    akun: 'Akun Saya'
};
function route() {
    const [section, rawId] = location.hash.slice(1).split('/');
    if (!isAdmin() && ['verifikasi','pengguna','pengaturan'].includes(section)) return ['dashboard',''];
    if (Object.hasOwn(titles, section)) return [section, rawId || ''];
    const aliases = {transaksi:'antrean', laporan:'laporan', pengaturan:'pengaturan', pengguna:'pengguna',
        profil:'profil', akun:'akun', antrean:'antrean', verifikasi:'verifikasi'};
    return [aliases[location.pathname.split('/')[1]] || 'dashboard', ''];
}

function metrics(rows) {
    const counters = [
        ['Total Pengajuan', rows.length, 'good', '▤'],
        [statuses[0], rows.filter(r => r.status === statuses[0]).length, 'wait', '◷'],
        [statuses[1], rows.filter(r => r.status === statuses[1]).length, 'good', '✓'],
        [statuses[2], rows.filter(r => r.status === statuses[2]).length, 'bad', '×']
    ];
    return '<div class="cards">' + counters.map(([label,count,kind,icon]) =>
        '<article class="card stat"><span class="stat-icon ' + kind + '" aria-hidden="true">' + icon +
        '</span><div><small>' + label + '</small><strong>' + count + '</strong></div></article>').join('') + '</div>';
}


function chart(rows, bars) {
    // Memasang CSS animasi satu kali
    if (!document.getElementById('chart-motion-style')) {
        const style = document.createElement('style');
        style.id = 'chart-motion-style';

        style.textContent = `
            @keyframes drawChartLine {
                to {
                    stroke-dashoffset: 0;
                }
            }

            @keyframes showChartArea {
                from { opacity: 0; }
                to { opacity: 1; }
            }

            @keyframes showChartPoint {
                from {
                    opacity: 0;
                    transform: scale(0);
                }
                to {
                    opacity: 1;
                    transform: scale(1);
                }
            }

            @keyframes growChartBar {
                from { transform: scaleY(0); }
                to { transform: scaleY(1); }
            }

            .chart-line {
                stroke-dasharray: 1000;
                stroke-dashoffset: 1000;
                animation: drawChartLine 2s ease-out forwards;
            }

            .chart-area {
                opacity: 0;
                animation: showChartArea 1s ease .8s forwards;
            }

            .chart-point {
                opacity: 0;
                transform-box: fill-box;
                transform-origin: center;
                animation: showChartPoint .4s ease forwards;
            }

            .chart-bar {
                transform-box: fill-box;
                transform-origin: bottom;
                animation: growChartBar .8s ease-out forwards;
            }

            @media (prefers-reduced-motion: reduce) {
                .chart-line,
                .chart-area,
                .chart-point,
                .chart-bar {
                    animation: none;
                    opacity: 1;
                    stroke-dashoffset: 0;
                    transform: none;
                }
            }
        `;

        document.head.appendChild(style);
    }

    const months = [
        'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
    ];

    const counts = months.map((_, i) =>
        rows.filter(r => Number(r.date.slice(5, 7)) === i + 1).length
    );

    const max = Math.max(4, Math.ceil(Math.max(...counts) / 4) * 4);
    const x = i => 41 + i * 47;
    const y = count => 126 - 104 * count / max;

    const grid = [0, 1, 2, 3, 4].map(i =>
        '<path d="M29 ' + y(max * i / 4) + 'H580" stroke="#e6ece7"/>' +
        '<text x="3" y="' + (y(max * i / 4) + 4) + '">' +
        (max * i / 4) + '</text>'
    ).join('');

    const points = counts.map((n, i) =>
        x(i) + ',' + y(n)
    ).join(' ');

    const plot = bars
        ? counts.map((n, i) =>
            '<rect class="chart-bar" style="animation-delay:' + (i * 0.08) + 's" ' +
            'x="' + (x(i) - 12) + '" y="' + y(n) +
            '" width="24" height="' + (126 - y(n)) +
            '" rx="3" fill="' + (i === 11 ? '#14753d' : '#92cf9c') + '">' +
            '<title>' + months[i] + ': ' + n + '</title></rect>'
        ).join('')
        : '<polygon class="chart-area" points="' +
            x(0) + ',126 ' + points + ' ' + x(11) +
            ',126" fill="#e2f5e8"/>' +

            '<polyline class="chart-line" points="' + points +
            '" fill="none" stroke="#168048" stroke-width="3" ' +
            'stroke-linecap="round" stroke-linejoin="round"/>' +

            counts.map((n, i) =>
                '<circle class="chart-point" style="animation-delay:' +
                (0.5 + i * 0.12) + 's" cx="' + x(i) +
                '" cy="' + y(n) + '" r="3" fill="#168048">' +
                '<title>' + months[i] + ': ' + n + '</title></circle>'
            ).join('');

    return '<svg class="chart" viewBox="0 0 590 152" ' +
        'role="img" aria-label="Pengajuan bulanan. ' +
        months.map((m, i) => m + ' ' + counts[i]).join(', ') +
        '">' + grid + plot +
        months.map((m, i) =>
            '<text x="' + x(i) + '" y="146" text-anchor="middle">' +
            m + '</text>'
        ).join('') +
        '</svg>';
}


function distribution(rows, byStatus) {
    const categories = byStatus ? [statuses[1],statuses[0],statuses[2],statuses[3]] : ['Pendapatan','Pengeluaran','Program/Kegiatan'];
    const colors = byStatus ? ['#118046','#e8b950','#d96464','#9a72cf'] : ['#118046','#61bb7a','#a9dfa7'];
    let start = 0;
    const counts = categories.map(value => rows.filter(r => r[byStatus ? 'status' : 'type'] === value).length);
    const segments = counts.map((count,i) => {
        const end = start + count / (rows.length || 1) * 100;
        const segment = colors[i] + ' ' + start + '% ' + end + '%';
        start = end;
        return segment;
    });
    return '<div class="distribution"><div class="donut" style="background:' +
        (rows.length ? 'conic-gradient(' + segments.join(',') + ')' : '#e9efea') +
        '"><div><strong>' + rows.length + '</strong><small>Pengajuan</small></div></div><div class="legend">' +
        categories.map((label,i) => '<span><i class="dot" style="background:' + colors[i] + '"></i>' + label + ' · <b>' + counts[i] + '</b></span>').join('') + '</div></div>';
}

function table(headers, rows) {
    return '<div class="table-scroll"><table><thead><tr>' + headers.map(value => '<th scope="col">' + value + '</th>').join('') +
        '</tr></thead><tbody>' + (rows.length ? rows.map(row => '<tr>' + row.map(value => '<td>' + value + '</td>').join('') + '</tr>').join('') :
            '<tr><td class="empty" colspan="' + headers.length + '">Tidak ada data yang cocok.</td></tr>') + '</tbody></table></div>';
}

function requestTable(rows, action = 'detail') {
    return table(['No. Pengajuan','Nama Pengaju','Program / Kegiatan','Jenis','Nominal','Tanggal','Status','Aksi'],
        rows.map(r => [esc(r.id), esc(r.name), esc(r.program), pill(r.type,typeClass(r.type)), money(r.amount),
            formatDate(r.date), pill(r.status,statusClass(r.status)), requestLink(action === 'detail' ? 'Detail' : 'Verifikasi', action, r.id)]));
}

function paginate(rows, render, perPage = 8) {
    const totalPages = Math.max(1, Math.ceil(rows.length / perPage));
    page = Math.min(page, totalPages);
    const start = (page - 1) * perPage;
    return render(rows.slice(start,start+perPage)) + '<div class="pagination"><small class="muted">' +
        (rows.length ? 'Menampilkan ' + (start+1) + '–' + Math.min(start+perPage,rows.length) + ' dari ' + rows.length : '0 data') +
        '</small><div class="actions">' + button('‹', '', 'data-page="' + (page-1) + '" aria-label="Halaman sebelumnya" ' + (page===1?'disabled':'')) +
        '<small>' + page + ' / ' + totalPages + '</small>' + button('›', '', 'data-page="' + (page+1) + '" aria-label="Halaman berikutnya" ' + (page===totalPages?'disabled':'')) + '</div></div>';
}

function filteredRequests() {
    return state.requests.filter(r => {
        const q = (filters.q || '').trim().toLowerCase();
        return (!q || [r.id,r.name,r.program,r.title].some(v => String(v ?? '').toLowerCase().includes(q))) &&
            (!types.includes(filters.type) || r.type === filters.type) &&
            (!statuses.includes(filters.status) || r.status === filters.status) &&
            (!filters.start || r.date >= filters.start) && (!filters.end || r.date <= filters.end);
    });
}


function requestFilters(report) {

    // Filter halaman laporan tetap seperti sebelumnya
    if (report) {
        return '<form class="filters" id="filters">' +
            select('Jenis pengajuan', 'type',
                ['Semua jenis', ...types], filters.type) +

            select('Status', 'status',
                ['Semua status', ...statuses], filters.status) +

            field('Dari', 'start', filters.start, 'date') +
            field('Sampai', 'end', filters.end, 'date') +

            button('Terapkan', 'primary', 'type="submit"') +
            button('Reset', '', 'type="button" data-reset') +
        '</form>';
    }

    // Filter khusus Manajemen Pengajuan
    return `
        <form id="filters" class="management-filter-form">

        <div class="management-filter-bar"
            style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;width:100%">

               <div style="flex:1;min-width:200px">
                    <input
                        type="search"
                        name="q"
                        placeholder="Cari nama, program, atau nomor..."
                        value="${esc(filters.q)}"
                        aria-label="Cari pengajuan"
                        style="width:100%;height:38px">
                </div>

                <div style="flex:0 0 230px">
                    <select name="status"
                            aria-label="Status pengajuan"
                            style="width:100%;height:38px">
                        ${options(
                            ['Semua status', ...statuses],
                            filters.status
                        )}
                    </select>
                </div>

                <button type="submit"
                        class="btn primary"
                        style="background:#227345;height:38px">
                    Cari
                </button>

                <button type="button"
                        class="btn"
                        data-toggle-filter
                        aria-expanded="false"
                        aria-controls="advanced-filter"
                        style="background:#E8F2EC;color:#227345;border:1px solid #C5D9CC;height:38px">

                    <svg width="16" height="16"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.8">
                        <path d="M4 7h16M7 12h10M10 17h4"/>
                    </svg>

                    Filter
                </button>

                <button type="button"
                        class="btn"
                        data-reset
                        style="background:#FFFFFF;color:#647269;height:38px">
                    Reset
                </button>

            </div>

            <div id="advanced-filter"
                 class="management-filter-panel"
                 hidden
                 style="margin-top:12px;padding:16px;background:#F5F8F6;border:1px solid #DFE6E1;border-radius:8px">

                <strong style="font-size:14px;color:#26332B">
                    Filter Tambahan
                </strong>

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-top:12px">

                    ${select(
                        'Jenis pengajuan',
                        'type',
                        ['Semua jenis', ...types],
                        filters.type
                    )}

                    ${field(
                        'Dari tanggal',
                        'start',
                        filters.start,
                        'date'
                    )}

                    ${field(
                        'Sampai tanggal',
                        'end',
                        filters.end,
                        'date'
                    )}

                </div>

                <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:14px">

                    <button type="button"
                            class="btn"
                            data-toggle-filter>
                        Tutup
                    </button>

                    <button type="submit"
                            class="btn primary"
                            style="background:#227345">
                        Terapkan Filter
                    </button>

                </div>

            </div>

        </form>
    `;
}


function budgetMonitoring() {
    if (!isAdmin()) return '';

    const budget = state.budget || {};
    const accounts = Array.isArray(budget.accounts)
        ? budget.accounts
        : [];

    const total = Number(budget.total || 0);
    const actual = Number(budget.actual || 0);
    const remaining = Number(budget.remaining || 0);
    const percent = Number(budget.percent || 0);

    // Ringkasan anggaran
    const summary = [
        ['Total Anggaran', money(total)],
        ['Realisasi Anggaran', money(actual)],
        ['Sisa Anggaran', money(remaining)],
        ['Penyerapan Anggaran', percent.toFixed(2) + '%']
    ];

    // Rekap anggaran per kuartal
    const quarterData = [0, 1, 2, 3].map(index => {
        const planned = accounts.reduce((sum, account) => {
            return sum + Number(account.budget?.[index] || 0);
        }, 0);

        const realized = accounts.reduce((sum, account) => {
            return sum + Number(account.actual?.[index] || 0);
        }, 0);

        const percentage = planned > 0
            ? Math.min(100, realized / planned * 100)
            : 0;

        return `
            <div style="margin-bottom:18px">
                <div style="display:flex;justify-content:space-between;gap:12px;margin-bottom:8px">
                    <strong>Kuartal ${index + 1}</strong>
                    <span>${money(realized)} / ${money(planned)}</span>
                </div>

                <div style="height:10px;background:#e9efea;border-radius:20px;overflow:hidden">
                    <div style="height:100%;width:${percentage}%;background:#168048;border-radius:20px"></div>
                </div>
            </div>
        `;
    }).join('');

    // Rincian anggaran per akun
    const accountRows = accounts.map(account => {
        const pagu = Number(account.total || 0);
        const realized = Number(account.realized || 0);
        const remainingAccount = Number(
            account.remaining ?? (pagu - realized)
        );

        return [
            esc(account.code ?? '-'),
            esc(account.name ?? '-'),
            money(pagu),
            money(realized),
            money(remainingAccount)
        ];
    });

    return `
        <section class="card" style="margin-bottom:20px">

            ${cardHead(
                'Monitoring Anggaran',
                'Pantau total anggaran, realisasi, dan sisa anggaran tahun 2026.'
            )}

            <div class="cards">
                ${summary.map(([label, value]) => `
                    <article class="card stat">
                        <span class="stat-icon income">Rp</span>
                        <div>
                            <small>${label}</small>
                            <strong>${value}</strong>
                        </div>
                    </article>
                `).join('')}
            </div>

            <div class="cols">

                <section class="card">
                    ${cardHead('Realisasi Anggaran per Kuartal')}
                    ${quarterData}
                </section>

                <section class="card">
                    ${cardHead('Persentase Penyerapan Anggaran')}

                    <h2>${percent.toFixed(2)}%</h2>

                    <div style="height:14px;background:#e9efea;border-radius:20px;overflow:hidden">
                        <div style="height:100%;width:${Math.min(100, Math.max(0, percent))}%;background:#168048"></div>
                    </div>

                    <p class="subtitle" style="margin-top:12px">
                        ${money(actual)} dari total anggaran ${money(total)}.
                    </p>
                </section>

            </div>

            <section class="card">
                ${cardHead('Rincian Anggaran per Akun')}

                ${accounts.length > 0
                    ? table(
                        [
                            'Kode Akun',
                            'Nama Akun',
                            'Pagu Anggaran',
                            'Realisasi',
                            'Sisa Anggaran'
                        ],
                        accountRows
                    )
                    : '<p class="subtitle">Belum ada data anggaran untuk tahun 2026.</p>'
                }
            </section>

        </section>
    `;
}

function dashboard() {
    return heading(
        'Selamat datang, ' + esc(state.role),
        'Berikut ringkasan pengajuan keuangan CoE CIRCLEST.'
    ) +

    metrics(state.requests) +

    budgetMonitoring() +

    '<div class="cols">' +
        '<section class="card">' +
            cardHead('Tren Pengajuan', 'Januari – Desember') +
            chart(state.requests, false) +
        '</section>' +

        '<section class="card">' +
            cardHead('Pengajuan per Jenis', 'Distribusi pengajuan') +
            distribution(state.requests, false) +
        '</section>' +
    '</div>' +

    '<section class="card">' +
        cardHead('Pengajuan Terbaru', '') +
        requestTable(state.requests.slice(0, 5)) +
    '</section>';
}


function managementMetrics(rows) {
    const cards = [
        {
            label: 'Total Pengajuan',
            value: rows.length,
            icon: '<rect x="8" y="8" width="12" height="12" rx="3"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>'
        },
        {
            label: 'Menunggu Verifikasi',
            value: rows.filter(r => r.status === 'Menunggu Verifikasi').length,
            icon: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l-3 2"/>'
        },
        {
            label: 'Disetujui',
            value: rows.filter(r => r.status === 'Disetujui').length,
            icon: '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>'
        },
        {
            label: 'Perlu Revisi',
            value: rows.filter(r => r.status === 'Perlu Revisi').length,
            icon: '<path d="M13 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V10Z"/><path d="M13 3v7h7M8 16l5-5 3 3-5 5H8Z"/>'
        }
    ];

    return '<div class="management-summary">' +
        cards.map(card => `
            <div class="management-summary-card">
                <div class="management-summary-icon">
                    <svg width="20" height="20"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.8"
                         stroke-linecap="round"
                         stroke-linejoin="round">
                        ${card.icon}
                    </svg>
                </div>

                <div class="management-summary-info">
                    <span>${card.label}</span>
                    <strong>${card.value}</strong>
                </div>
            </div>
        `).join('') +
    '</div>';
}


function queue(verify) {
    const rows = filteredRequests();

    const tabs = [
        'Semua',
        'Menunggu Verifikasi',
        'Perlu Revisi',
        'Disetujui',
        'Ditolak'
    ];

    const statusTabs = '<div class="submission-tabs">' +
        tabs.map(status => {
            const active = (filters.status || 'Semua') === status
                || (status === 'Semua' && !statuses.includes(filters.status));

            return '<button type="button" class="submission-tab ' +
                (active ? 'active' : '') +
                '" data-submission-status="' + status + '">' +
                status + '</button>';
        }).join('') +
        '</div>';

    return heading(
        'Manajemen Pengajuan',
        'Kelola, tinjau, dan verifikasi seluruh pengajuan keuangan.',
        button('+ Pengajuan Baru', 'primary', 'data-new-request')
    ) +
    managementMetrics(state.requests) +
    '<section class="card management-card">' +
        statusTabs +
        requestFilters(false) +
        paginate(rows, result => requestTable(result, 'detail')) +
    '</section>';
}



function transactionProofField() {
    return `
        <div class="transaction-upload">
            <label>
                Bukti Transaksi

                <input
                    type="file"
                    name="proof"
                    accept=".pdf,.jpg,.jpeg,.png"
                >
            </label>

            <small>
                Format PDF, JPG, JPEG, atau PNG.
                Maksimal 5 MB.
            </small>
        </div>
    `;
}


function transactionProof(r) {
    if (!r.proof_url) {
        return '<span class="transaction-proof">—</span>';
    }

    return `
        <a href="${esc(r.proof_url)}"
            target="_blank"
            rel="noopener noreferrer"
            class="transaction-proof-link"
            title="${esc(r.proof_name)}">

            <svg width="17" height="17"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.7"
                stroke-linecap="round"
                stroke-linejoin="round">

                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/>
                <path d="M14 2v6h6M8 13h8M8 17h6"/>

            </svg>

            Lihat
        </a>
    `;
}


function transactionActions(r) {
    const eyeIcon = `
        <svg viewBox="0 0 24 24">
            <path d="M2 12s3.5-8 10-8 10 8 10 8-3.5 8-10 8-10-8-10-8Z"/>
            <circle cx="12" cy="12" r="3"/>
        </svg>
    `;

    const editIcon = `
        <svg viewBox="0 0 24 24">
            <path d="m16 3 5 5L9 20l-6 1 1-6Z"/>
            <path d="m13 6 5 5"/>
        </svg>
    `;

    const deleteIcon = `
        <svg viewBox="0 0 24 24">
            <path d="M3 6h18M9 6V3h6v3"/>
            <path d="m5 6 1 15h12l1-15"/>
            <path d="M10 10v7M14 10v7"/>
        </svg>
    `;

const canEdit = r.can_edit === true;

console.log('CEK TRANSAKSI:', {
    id: r.id,
    status: r.status,
    role: state.role,
    can_edit: r.can_edit,
    canEdit: canEdit
});

return `
        <div class="transaction-actions">

            <a href="#detail/${encodeURIComponent(r.id)}"
                class="transaction-action action-view"
                title="Lihat Detail"
                aria-label="Lihat Detail">
                ${eyeIcon}
            </a>

            <button type="button"
                class="transaction-action action-edit"
                data-edit-request="${esc(r.id)}"
                title="Edit Transaksi"
                aria-label="Edit Transaksi"
                ${canEdit ? '' : 'disabled'}>
                ${editIcon}
            </button>

            <button type="button"
                class="transaction-action action-delete"
                data-delete-request="${esc(r.id)}"
                title="Hapus Transaksi"
                aria-label="Hapus Transaksi"
                ${canEdit ? '' : 'disabled'}>
                ${deleteIcon}
            </button>

        </div>
    `;
}


function transactionFilters(rows) {
    const months = [
        'Januari', 'Februari', 'Maret',
        'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September',
        'Oktober', 'November', 'Desember'
    ];

    const years = [...new Set([
        new Date().getFullYear(),
        ...state.requests.map(r => Number(r.date.slice(0, 4)))
    ])].sort((a, b) => b - a);

    return `
        <form id="filters" class="transaction-toolbar">

            <div class="transaction-search">
                <svg viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="7"/>
                    <path d="m16 16 5 5"/>
                </svg>

                <input type="search"
                    name="q"
                    value="${esc(filters.q || '')}"
                    placeholder="Cari transaksi...">
            </div>

            <select name="month">
                <option value="">Semua bulan</option>

                ${months.map((month, i) => `
                    <option value="${i + 1}"
                        ${Number(filters.month) === i + 1
                            ? 'selected' : ''}>
                        ${month}
                    </option>
                `).join('')}
            </select>

            <select name="year">
                <option value="">Semua tahun</option>

                ${years.map(year => `
                    <option value="${year}"
                        ${Number(filters.year) === year
                            ? 'selected' : ''}>
                        ${year}
                    </option>
                `).join('')}
            </select>

            <select name="status">
                <option value="">Semua status</option>

                ${statuses.map(status => `
                    <option value="${esc(status)}"
                        ${filters.status === status
                            ? 'selected' : ''}>
                        ${esc(status)}
                    </option>
                `).join('')}
            </select>

            <button type="submit" class="transaction-filter-btn">
                <svg viewBox="0 0 24 24">
                    <path d="M3 4h18l-7 8v7l-4 2v-9Z"/>
                </svg>
                Filter
            </button>

            <button type="button"
                class="transaction-reset-btn"
                data-reset
                title="Reset filter"
                aria-label="Reset filter">

                <svg viewBox="0 0 24 24">
                    <path d="M3 12a9 9 0 1 1 3 7"/>
                    <path d="M3 4v8h8"/>
                </svg>

            </button>
        </form>

        <div class="transaction-info">
            <span>
                Periode:
                ${months[Number(filters.month) - 1] || 'Semua bulan'}
                ${esc(filters.year || '')}
            </span>

            <strong>Total ${rows.length} transaksi</strong>
        </div>
    `;
}


function filteredTransactions(type) {
    return state.requests.filter(r => {
        const q = (filters.q || '').trim().toLowerCase();

        const searchText = [
            r.id,
            r.title,
            r.name,
            r.program
        ].join(' ').toLowerCase();

        return r.type === type &&
            (!q || searchText.includes(q)) &&
            (!filters.status || r.status === filters.status) &&
            (!filters.month ||
                Number(r.date.slice(5, 7)) === Number(filters.month)) &&
            (!filters.year ||
                Number(r.date.slice(0, 4)) === Number(filters.year));
    });
}



function incomePage() {
    const rows = filteredTransactions('Pendapatan');

    return heading(
        'Pendapatan',
        'Kelola dan pantau seluruh transaksi pendapatan CoE CIRCLEST.',
        button('+ Tambah Pendapatan', 'primary', 'data-new-income')
    ) +

    '<section class="card transaction-card">' +

        cardHead(
            'Riwayat Pendapatan',
            'Daftar transaksi pendapatan yang telah diajukan.'
        ) +

        transactionFilters(rows) +

        paginate(rows, result => table(
            [
                'No. Pengajuan',
                'Judul Transaksi',
                'Program / Kegiatan',
                'Nominal',
                'Tanggal',
                'Status',
                'Bukti',
                'Aksi'
            ],
            result.map(r => [
                esc(r.id),
                esc(r.title),
                esc(r.program),
                money(r.amount),
                formatDate(r.date),
                pill(r.status, statusClass(r.status)),
                transactionProof(r),
                transactionActions(r)
            ])
        )) +

    '</section>';
}


function expensePage() {
    const rows = filteredTransactions('Pengeluaran');

    return heading(
        'Pengeluaran',
        'Kelola dan pantau seluruh transaksi pengeluaran CoE CIRCLEST.',
        button('+ Tambah Pengeluaran', 'primary', 'data-new-expense')
    ) +

    '<section class="card transaction-card">' +

        cardHead(
            'Riwayat Pengeluaran',
            'Daftar transaksi pengeluaran yang telah diajukan.'
        ) +

        transactionFilters(rows) +

        paginate(rows, result => table(
            [
                'No. Pengajuan',
                'Judul Transaksi',
                'Program / Kegiatan',
                'Nominal',
                'Tanggal',
                'Status',
                'Bukti',
                'Aksi'
            ],
            result.map(r => [
                esc(r.id),
                esc(r.title),
                esc(r.program),
                money(r.amount),
                formatDate(r.date),
                pill(r.status, statusClass(r.status)),
                transactionProof(r),
                transactionActions(r)
            ])
        )) +

    '</section>';
}


// ==========================================
// LAPORAN LABA RUGI CIRCLEST
// ==========================================

const profitMonths = [
    'Januari', 'Februari', 'Maret',
    'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September',
    'Oktober', 'November', 'Desember'
];

// Mengambil data laporan
function profitLossData() {

    const now = new Date();

    const month = filters.month ||
        String(now.getMonth() + 1);

    const year = filters.year ||
        String(now.getFullYear());

    const approved = state.requests.filter(r =>
        r.status === 'Disetujui' &&
        ['Pendapatan', 'Pengeluaran'].includes(r.type)
    );

    const annual = approved.filter(r =>
        String(r.date).slice(0, 4) === year
    );

    const rows = annual.filter(r =>
        month === 'all' ||
        Number(String(r.date).slice(5, 7)) === Number(month)
    );

    const sum = (data, type) => data
        .filter(r => r.type === type)
        .reduce((total, r) =>
            total + (Number(r.amount) || 0), 0
        );

    const income = sum(rows, 'Pendapatan');
    const expense = sum(rows, 'Pengeluaran');
    const net = income - expense;

    return {
        month,
        year,
        annual,
        rows,
        sum,
        income,
        expense,
        net
    };
}


// Grafik pendapatan dan pengeluaran
function profitLossChart(annual, sum) {

    const values = profitMonths.map((_, i) => {

        const monthly = annual.filter(r =>
            Number(String(r.date).slice(5, 7)) === i + 1
        );

        return [
            sum(monthly, 'Pendapatan'),
            sum(monthly, 'Pengeluaran')
        ];

    });

    const max = Math.max(
        1000000,
        Math.ceil(Math.max(...values.flat()) / 1000000)
            * 1000000
    );

    return `

        <div class="pl-chart">

            <svg viewBox="0 0 800 260"
                role="img"
                aria-label="Grafik perbandingan keuangan"
                style="width:100%;height:auto">

                ${[0, 1, 2, 3, 4].map(i => `

                    <line
                        x1="100"
                        x2="790"
                        y1="${20 + i * 50}"
                        y2="${20 + i * 50}"
                        stroke="#e2e8e4"
                        stroke-dasharray="4 4"
                    />

                    <text
                        x="90"
                        y="${24 + i * 50}"
                        text-anchor="end"
                        font-size="11"
                        fill="#647269">

                        ${(max * (4 - i) / 4 / 1000000)
                            .toLocaleString('id-ID')} jt

                    </text>

                `).join('')}

                ${values.map((v, i) => `

                    ${v.map((n, j) => `

                        <rect
                            class="chart-bar"
                            x="${111 + i * 57 + j * 19}"
                            y="${220 - n / max * 200}"
                            width="16"
                            height="${n / max * 200}"
                            rx="3"
                            fill="${j === 0
                                ? '#258653'
                                : '#b7c8bb'}">

                            <title>
                                ${profitMonths[i]} -
                                ${j === 0
                                    ? 'Pendapatan'
                                    : 'Pengeluaran'}:
                                ${money(n)}
                            </title>

                        </rect>

                    `).join('')}

                    <text
                        x="${128 + i * 57}"
                        y="244"
                        text-anchor="middle"
                        font-size="12"
                        fill="#647269">

                        ${profitMonths[i].slice(0, 3)}

                    </text>

                `).join('')}

            </svg>

        </div>

    `;
}



function profitLossPage() {

    const {
        month,
        year,
        annual,
        rows,
        sum,
        income,
        expense,
        net
    } = profitLossData();

    const resultLabel = net < 0
        ? 'Rugi Bersih'
        : net > 0
            ? 'Laba Bersih'
            : 'Impas';

    const periodLabel =
        (profitMonths[Number(month) - 1] || 'Semua bulan')
        + ' ' + year;

    const years = [...new Set([
        String(new Date().getFullYear()),
        String(year),
        ...state.requests.map(r =>
            String(r.date).slice(0, 4)
        ).filter(y => /^\d{4}$/.test(y))
    ])].sort().reverse();


    // ======================================
    // ICON
    // ======================================

    const icons = {

        calendar: `
            <svg viewBox="0 0 24 24"
                width="22" height="22"
                fill="none"
                stroke="currentColor"
                stroke-width="1.7"
                stroke-linecap="round"
                stroke-linejoin="round">

                <rect x="3" y="5"
                    width="18" height="16" rx="2"/>

                <path d="M7 3v4M17 3v4M3 10h18"/>
                <path d="M7 14h2M12 14h2M7 17h2M12 17h2"/>

            </svg>
        `,

        reset: `
            <svg viewBox="0 0 24 24"
                width="20" height="20"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round">

                <path d="M3 12a9 9 0 1 1 3 7"/>
                <path d="M3 4v8h8"/>

            </svg>
        `,

        income: `
            <svg viewBox="0 0 24 24"
                width="22" height="22"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round">

                <path d="M19 5L5 19M5 8v11h11"/>

            </svg>
        `,

        expense: `
            <svg viewBox="0 0 24 24"
                width="22" height="22"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round">

                <path d="M5 19L19 5M8 5h11v11"/>

            </svg>
        `,

        profit: `
            <svg viewBox="0 0 24 24"
                width="22" height="22"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round">

                <path d="M3 17l6-6 4 4 8-8"/>
                <path d="M15 7h6v6"/>

            </svg>
        `,

        loss: `
            <svg viewBox="0 0 24 24"
                width="22" height="22"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round">

                <path d="M3 7l6 6 4-4 8 8"/>
                <path d="M15 17h6v-6"/>

            </svg>
        `,

        equal: `
            <svg viewBox="0 0 24 24"
                width="22" height="22"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round">

                <path d="M5 9h14M5 15h14"/>

            </svg>
        `,

        chevron: `
            <svg viewBox="0 0 24 24"
                width="16" height="16"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round">

                <path d="M9 18l6-6-6-6"/>

            </svg>
        `,

        info: `
            <svg viewBox="0 0 24 24"
                width="16" height="16"
                fill="none"
                stroke="currentColor"
                stroke-width="1.7"
                stroke-linecap="round">

                <circle cx="12" cy="12" r="9"/>
                <path d="M12 11v5M12 7h.01"/>

            </svg>
        `

    };


    // ======================================
    // SUMMARY CARD
    // ======================================

    const summaryCards = [

        {
            title: 'Total Pendapatan',
            value: income,
            icon: icons.income,
            description: 'Pendapatan periode terpilih',
            color: 'pl-income'
        },

        {
            title: 'Total Pengeluaran',
            value: expense,
            icon: icons.expense,
            description: 'Pengeluaran periode terpilih',
            color: 'pl-expense'
        },

        {
            title: resultLabel,
            value: Math.abs(net),

            icon: net < 0
                ? icons.loss
                : net > 0
                    ? icons.profit
                    : icons.equal,

            description: 'Selisih pendapatan dan pengeluaran',

            color: net < 0
                ? 'pl-expense'
                : net > 0
                    ? 'pl-income'
                    : 'pl-neutral'
        }

    ];


    // ======================================
    // RINCIAN LAPORAN ODOO STYLE
    // ======================================

    const detailRows = type => {

        const transactions = rows.filter(r =>
            r.type === type
        );

        const total = sum(rows, type);

        return `

            <details class="pl-account-group" open>

                <summary class="pl-account-heading">

                    <span class="pl-account-name">

                        <span class="pl-chevron">
                            ${icons.chevron}
                        </span>

                        ${type.toUpperCase()}

                    </span>

                    <strong>${money(total)}</strong>

                </summary>


                <div class="pl-account-body">

                    ${transactions.length

                        ? transactions.map(r => `

                            <div class="pl-account-row">

                                <span class="pl-account-title">
                                    ${esc(r.title)}
                                </span>

                                <span class="pl-amount">
                                    ${money(r.amount)}
                                </span>

                            </div>

                        `).join('')

                        : `

                            <div class="pl-account-row pl-empty">

                                <span>
                                    Belum ada transaksi
                                    ${type.toLowerCase()}
                                    yang disetujui.
                                </span>

                                <span class="pl-amount">
                                    ${money(0)}
                                </span>

                            </div>

                        `

                    }


                    <div class="pl-account-total">

                        <strong>Total ${type}</strong>

                        <strong class="${type === 'Pendapatan'
                            ? 'pl-income-text'
                            : ''}">

                            ${money(total)}

                        </strong>

                    </div>

                </div>

            </details>

        `;

    };


    // ======================================
    // HALAMAN LAPORAN LABA RUGI
    // ======================================

    return heading(

        'Laporan Laba Rugi',

        'Kelola dan pantau hasil aktivitas keuangan CoE CIRCLEST.',

        '<div class="actions">' +

            link('Kembali', '#laporan') +

            button(
                'Ekspor Laporan',
                'primary',
                'type="button" data-profit-export'
            ) +

        '</div>'

    ) + `

        <div class="pl-page">


            <!-- FILTER PERIODE -->

            <form id="filters" class="pl-filters">

                <label class="pl-period">

                    <span class="pl-period-icon">
                        ${icons.calendar}
                    </span>

                    <span class="pl-period-content">

                        <small>Bulan</small>

                        <select name="month">

                            <option value="all"
                                ${month === 'all'
                                    ? 'selected' : ''}>

                                Semua bulan

                            </option>

                            ${profitMonths.map((m, i) => `

                                <option value="${i + 1}"
                                    ${String(month) === String(i + 1)
                                        ? 'selected' : ''}>

                                    ${m}

                                </option>

                            `).join('')}

                        </select>

                    </span>

                </label>


                <label class="pl-period">

                    <span class="pl-period-icon">
                        ${icons.calendar}
                    </span>

                    <span class="pl-period-content">

                        <small>Tahun</small>

                        <select name="year">

                            ${options(years, String(year))}

                        </select>

                    </span>

                </label>


                <button type="submit"
                    class="btn primary pl-apply">

                    Terapkan

                </button>


                <button type="button"
                    class="btn pl-reset"
                    data-reset
                    title="Reset periode"
                    aria-label="Reset periode">

                    ${icons.reset}

                </button>

            </form>



            <!-- SUMMARY CARD OPSI 1 -->

            <div class="pl-cards">

                ${summaryCards.map(card => `

                    <article class="card pl-stat ${card.color}">

                        <div class="pl-stat-top">

                            <span class="pl-stat-icon">
                                ${card.icon}
                            </span>

                            <span>${card.title}</span>

                        </div>

                        <strong class="pl-stat-value">

                            ${money(card.value)}

                        </strong>

                        <small class="pl-stat-description">

                            ${card.description}

                        </small>

                    </article>

                `).join('')}

            </div>



            <!-- GRAFIK FULL WIDTH -->

            <section class="card pl-chart-card">

                ${cardHead(

                    'Perbandingan Pendapatan dan Pengeluaran',

                    'Visualisasi aktivitas keuangan berdasarkan periode bulanan.',

                    '<span class="pl-year-badge">Tahun ' +
                        esc(year) + '</span>'

                )}

                <div class="pl-legend">

                    <span>

                        <i class="pl-dot-income"></i>

                        Pendapatan

                    </span>

                    <span>

                        <i class="pl-dot-expense"></i>

                        Pengeluaran

                    </span>

                </div>

                ${profitLossChart(annual, sum)}

            </section>



            <!-- RINCIAN LAPORAN ODOO -->

            <section class="card pl-detail-card">

                ${cardHead(

                    'Rincian Laporan Laba Rugi',

                    'Rincian pendapatan dan pengeluaran yang telah disetujui.',

                    '<span class="pl-year-badge">' +
                        esc(periodLabel) + '</span>'

                )}


                <div class="pl-account-table">

                    <div class="pl-table-header">

                        <strong>KETERANGAN</strong>

                        <strong>
                            ${esc(periodLabel.toUpperCase())}
                        </strong>

                    </div>


                    ${detailRows('Pendapatan')}

                    ${detailRows('Pengeluaran')}


                    <!-- HASIL AKHIR -->

                    <div class="pl-result
                        ${net < 0
                            ? 'pl-result-loss'
                            : net === 0
                                ? 'pl-result-neutral'
                                : ''}">

                        <div class="pl-result-label">

                            <strong>
                                ${resultLabel.toUpperCase()}
                            </strong>

                            <small>
                                Total Pendapatan − Total Pengeluaran
                            </small>

                        </div>

                        <strong class="pl-result-value">

                            ${net < 0 ? '−' : ''}
                            ${money(Math.abs(net))}

                        </strong>

                    </div>

                </div>


                <p class="pl-note">

                    ${icons.info}

                    <span>
                        Laporan dihitung berdasarkan transaksi
                        berstatus Disetujui.
                    </span>

                </p>

            </section>

        </div>

    `;

}



// Ekspor Laporan Laba Rugi
function exportProfitLoss() {

    const {
        month,
        year,
        rows,
        income,
        expense,
        net
    } = profitLossData();

    const data = [

        ['LAPORAN LABA RUGI CIRCLEST'],

        ['Periode',
            (profitMonths[Number(month) - 1] ||
                'Semua bulan') + ' ' + year
        ],

        [],

        ['Jenis', 'Judul Transaksi', 'Tanggal', 'Nominal'],

        ...rows.map(r => [
            r.type,
            r.title,
            r.date,
            Number(r.amount) || 0
        ]),

        [],

        ['Total Pendapatan', '', '', income],

        ['Total Pengeluaran', '', '', expense],

        [net < 0 ? 'Rugi Bersih' : 'Laba Bersih',
            '', '', net]

    ];

    const content = data.map(row =>

        row.map(value => {

            const safeValue = typeof value === 'number'
                ? String(value)
                : String(value).replace(
                    /^\s*[=+@-]/,
                    m => "'" + m
                );

            return '"' +
                safeValue.replaceAll('"', '""') +
                '"';

        }).join(',')

    ).join('\r\n');

    const url = URL.createObjectURL(

        new Blob(
            ['\uFEFF', content],
            { type: 'text/csv;charset=utf-8' }
        )

    );

    const a = document.createElement('a');

    a.href = url;

    a.download =
        'laporan-laba-rugi-' + year + '-' + month + '.csv';

    a.click();

    setTimeout(() => {
        URL.revokeObjectURL(url);
    }, 1000);

}



function reports() {

    const rows = filteredRequests();

    return heading(

        'Laporan Pengajuan',

        'Ringkasan pengajuan berdasarkan periode, jenis, dan status.',

        '<div class="actions">' +

            link(
                'Laporan Laba Rugi',
                '#laba-rugi'
            ) +

            button(
                'Ekspor CSV',
                'primary',
                'data-export'
            ) +

        '</div>'

    ) +

    metrics(rows) +

    '<section class="card" style="margin-bottom:14px">' +

        requestFilters(true) +

    '</section>' +

    '<div class="cols">' +

        '<section class="card">' +

            cardHead('Grafik Pengajuan Bulanan') +

            chart(rows, true) +

        '</section>' +

        '<section class="card">' +

            cardHead('Distribusi Status Pengajuan') +

            distribution(rows, true) +

        '</section>' +

    '</div>' +

    '<section class="card">' +

        cardHead('Detail Laporan Pengajuan') +

        paginate(rows, requestTable) +

    '</section>';

}


function requestDetails(r, verify) {
    const editable = isAdmin() && [statuses[0],statuses[3]].includes(r.status);
    const back = '<a class="text-link back" href="#antrean">‹ Kembali ke antrean</a>';
    const summary = detailList([['No. Pengajuan',r.id],['Jenis Pengajuan',r.type],['Judul Pengajuan',r.title],
        ['Program / Kegiatan',r.program],['Pengaju',r.name],['Tanggal',formatDate(r.date)],['Nominal',money(r.amount)]]);
    if (verify) {
        return back + heading('Verifikasi Pengajuan','Periksa ringkasan dan kelengkapan dokumen.',pill(r.status,statusClass(r.status))) +
            '<div class="cols"><div class="stack"><section class="card">' + cardHead('Ringkasan Pengajuan') + summary +
            '</section><section class="card">' + cardHead('Detail Anggaran') + detailList([['Nominal diajukan',money(r.amount)]]) +
            '</section></div><div class="stack"><section class="card">' + cardHead('Kelengkapan Dokumen') + documents(r) +
            '</section><form class="card list-gap" id="decision">' + cardHead('Catatan Admin') +
            '<label>Catatan verifikasi<textarea name="note" maxlength="500" placeholder="Tulis hasil pemeriksaan"' + (editable?'':' readonly') + '>' +
            esc(r.note) + '</textarea></label><p class="form-error" role="alert"></p>' + (editable ?
                '<div class="actions">' + button('Teruskan ke Ketua','primary','name="status" value="Disetujui"') +
                button('Tolak','danger','name="status" value="Ditolak"') +
                button('Minta Revisi','warn','name="status" value="Perlu Revisi"') + '</div>' : '') + '</form></div></div>';
    }
    return back + heading('Detail Pengajuan','Informasi pengajuan dan dokumen pendukung.',
        editable ? requestLink('Lanjutkan ke Verifikasi','verifikasi',r.id,'primary') : (!isAdmin() && [statuses[0],statuses[3]].includes(r.status) ? button('Edit Pengajuan','','data-edit-request="'+esc(r.id)+'"')+' '+button('Hapus','danger','data-delete-request="'+esc(r.id)+'"') : '')) +
        '<section class="card heading"><div><h2>' + esc(r.title) + '</h2><p class="subtitle">' + esc(r.id) +
        '</p></div><span>' + formatDate(r.date) + '</span>' + pill(r.type,typeClass(r.type)) + '</section>' +
        '<div class="cols"><div class="stack"><section class="card">' + cardHead('Informasi Pengaju') +
        detailList([['Nama Pengaju',r.name],['Unit',r.program]]) + '</section><section class="card">' +
        cardHead('Informasi Pengajuan') + summary + '</section><section class="card">' + cardHead('Dokumen Pendukung') +
        documents(r) + '</section></div><div class="stack"><section class="card">' + cardHead('Status Pengajuan') +
        pill(r.status,statusClass(r.status)) + (r.note ? '<p class="subtitle">' + esc(r.note) + '</p>' : '') +
        '</section><section class="card">' + cardHead('Riwayat Pengajuan') +
        '<p class="history"><b>Pengajuan dibuat</b><span>' + formatDate(r.date) + '</span></p>' +
        r.history.map(h => '<div class="history"><div><b>' + esc(h.status) + '</b><p class="muted">' + esc(h.note) +
            '</p></div><span>' + formatDate(h.date) + '</span></div>').join('') + '</section></div></div>';
}

const documentNames = ['Formulir Pengajuan','Rincian Anggaran (RAB)','Bukti Penawaran'];
function documents(r) {
    return documentNames.map((label,i) => '<div class="doc"><span>▤ ' + label + '</span>' +
        '<span class="muted">Belum tersedia</span>' + '</div>').join('');
}

const roles = ['Admin','Bendahara','Ketua'];
function usersPage() {
    const q = (filters.q || '').toLowerCase().trim();
    const rows = state.users.filter(user =>
        (!q || [user.name,user.email].some(value => value.toLowerCase().includes(q))) &&
        (!roles.includes(filters.role) || filters.role === user.role) &&
        (!['Aktif','Nonaktif'].includes(filters.active) || (filters.active === 'Aktif') === user.active));
    return heading('Pengguna','Kelola pengguna sistem CoE CIRCLEST.') + '<section class="card">' +
        cardHead('Data Pengguna','Daftar akun database',button('+ Tambah Pengguna','primary','data-user="new"')) +
        '<form class="filters" id="filters">' + field('Cari pengguna','q',filters.q,'search','placeholder="Nama atau email"') +
        select('Role','role',['Semua role',...roles],filters.role) + select('Status','active',['Semua status','Aktif','Nonaktif'],filters.active) +
        button('Terapkan','primary') + button('Reset','','type="button" data-reset') + '</form>' +
        paginate(rows, list => table(['Pengguna','Email','Role','Status','Tanggal dibuat','Aksi'], list.map(u => [
            esc(u.name),esc(u.email),pill(u.role,'good'),pill(u.active ? 'Aktif' : 'Nonaktif',u.active ? 'good' : 'wait'),
            formatDate(u.date),button('Edit','','data-user="' + u.id + '"') + ' ' + button('Hapus','danger','data-remove="' + u.id + '"')
        ])),5) + '</section>';
}

function settingsPage() {
    const s = state.settings;
    return heading('Pengaturan','Kelola informasi organisasi, notifikasi, dan preferensi sistem.') +
        '<form id="settings-form"><div class="cols"><div class="stack"><section class="card">' +
        cardHead('Profil Organisasi','Informasi CoE CIRCLEST yang ditampilkan di aplikasi.') + '<div class="form-grid">' +
        field('Nama Organisasi','org',s.org,'text','required maxlength="120"') +
        field('Unit / Bagian','unit',s.unit,'text','maxlength="120"') +
        field('Alamat','address',s.address,'text','maxlength="180"') + field('Email Resmi','email',s.email,'email') +
        field('Nomor Telepon','phone',s.phone,'tel') + field('Website','website',s.website,'url') +
        '</div></section><section class="card">' + cardHead('Keamanan','Pengaturan kata sandi akun.') +
        button('Ubah Kata Sandi','','type="button" data-password="profil"') + '</section></div>' +
        '<div class="stack"><section class="card">' + cardHead('Notifikasi','Preferensi notifikasi (pengiriman belum tersedia).') +
        toggle('Notifikasi Pengajuan Baru','newRequest',s.newRequest) + toggle('Notifikasi Perubahan Status','statusChange',s.statusChange) +
        toggle('Pengingat Verifikasi','reminder',s.reminder) + toggle('Ringkasan Harian','daily',s.daily) +
        '</section><section class="card">' + cardHead('Preferensi Sistem') +
        select('Zona Waktu','timezone',['Asia/Jakarta','Asia/Makassar','Asia/Jayapura'],s.timezone) + '</section></div></div>' +
        '<div class="actions save-row">' + button('Batal','','type="reset"') + button('Simpan Perubahan','primary','type="submit"') + '</div></form>';
}

function profilePage(section) {
    const p = state.profiles[section];
    const admin = isAdmin();
    const initials = p.name.split(/\s+/).slice(0,2).map(word => word[0] || '').join('').toUpperCase();
    return heading(admin ? 'Profil Saya' : 'Akun Saya','Kelola informasi akun dan preferensi Anda.',
        '') +
        '<div class="cols profile"><div class="stack"><section class="card profile-card"><div class="portrait" aria-hidden="true">' +
        esc(initials) + '</div><h2>' + esc(p.name) + '</h2><p class="subtitle">' + esc(p.email) + '</p><br>' +
        pill(p.job,'good') + '</section>' + (admin ?
            '<section class="card">' + cardHead('Ringkasan Aktivitas') + detailList([['Total pengajuan',state.requests.length],
                ['Disetujui',state.requests.filter(r => r.status===statuses[1]).length],
                ['Menunggu',state.requests.filter(r => r.status===statuses[0]).length]]) + '</section>' : '') +
        '</div><div class="stack"><section class="card">' + cardHead(admin?'Informasi Profil':'Informasi Akun','',
            button('Edit Profil','','data-profile="' + section + '"')) +
        detailList([['Nama Lengkap',p.name],['Email',p.email],['Nomor Telepon',p.phone],['Jabatan',p.job],['Unit / Divisi',p.unit]]) +
        '</section><section class="card">' + cardHead('Keamanan Akun','',
            button('Ubah Kata Sandi','','data-password="' + section + '"')) +
        '<p class="subtitle">' + (p.passwordDate ? 'Perubahan terakhir ' + formatDate(p.passwordDate) : 'Gunakan kata sandi yang kuat.') +
        '</p></section><section class="card">' + cardHead('Preferensi Akun') + '<form id="preferences" class="list-gap">' +
        select('Bahasa','language',['Bahasa Indonesia','English'],p.language) + toggle('Notifikasi','notifications',p.notifications) +
        button('Simpan Preferensi','primary') + '</form></section></div></div>';
}


function animateDashboard() {
    // Tambahkan style animasi otomatis
    if (!document.getElementById('dashboard-animation-style')) {
        const style = document.createElement('style');
        style.id = 'dashboard-animation-style';

        style.textContent = `
            @keyframes dashboardFadeUp {
                from {
                    opacity: 0;
                    transform: translateY(22px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }

            @keyframes dashboardFadeIn {
                from { opacity: 0; }
                to { opacity: 1; }
            }

            .dashboard-animate {
                opacity: 0;
                animation: dashboardFadeUp .7s ease forwards;
            }

            .dashboard-chart-animate {
                animation: dashboardFadeIn 1.1s ease forwards;
            }

            .dashboard-progress-animate {
                transition: width 1.5s cubic-bezier(.22,1,.36,1);
            }

            @media (prefers-reduced-motion: reduce) {
                .dashboard-animate,
                .dashboard-chart-animate {
                    animation: none;
                    opacity: 1;
                    transform: none;
                }

                .dashboard-progress-animate {
                    transition: none;
                }
            }
        `;

        document.head.appendChild(style);
    }

    const elements = document.querySelectorAll(
        'main .card, main .stat'
    );

    elements.forEach((element, index) => {
        element.classList.remove('dashboard-animate');

        element.style.animationDelay = `${Math.min(index * 100, 900)}ms`;

        void element.offsetWidth;

        element.classList.add('dashboard-animate');
    });

    // Animasi grafik
    document.querySelectorAll('main svg').forEach(svg => {
        svg.classList.add('dashboard-chart-animate');
    });

    // Animasi progress bar
    document.querySelectorAll(
        'main [style*="width:"]'
    ).forEach(bar => {
        const width = bar.style.width;

        if (width && width !== '100%') {
            bar.classList.add('dashboard-progress-animate');
            bar.style.width = '0%';

            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    bar.style.width = width;
                });
            });
        }
    });
}


function animateCharts() {
    const svgElements = document.querySelectorAll('main svg');

    svgElements.forEach(svg => {
        const paths = svg.querySelectorAll('path, polyline, line');

        paths.forEach((path, index) => {
            let length;

            try {
                length = path.getTotalLength();
            } catch (error) {
                return;
            }

            if (!length || length > 10000) return;

            path.style.transition = 'none';
            path.style.strokeDasharray = `${length}`;
            path.style.strokeDashoffset = `${length}`;

            requestAnimationFrame(() => {
                path.style.transition =
                    `stroke-dashoffset 1.8s ease ${index * 0.12}s`;

                path.style.strokeDashoffset = '0';
            });
        });

        // Titik grafik muncul bertahap
        const points = svg.querySelectorAll('circle');

        points.forEach((point, index) => {
            point.style.opacity = '0';
            point.style.transition =
                `opacity .35s ease ${index * 0.12}s`;

            requestAnimationFrame(() => {
                point.style.opacity = '1';
            });
        });
    });
}



function render() {

    const [section, id] = route();

    if (lastView !== section) {
        filters = {};
        page = 1;
        lastView = section;
    }

    // Judul header
    document.querySelector('#header-title').textContent =
        section === 'dashboard'
            ? 'Dashboard ' + state.role
            : titles[section];

    // Menu sidebar yang aktif
    const active = section === 'laba-rugi'
        ? 'laporan'
        : ['detail', 'verifikasi'].includes(section)
            ? 'antrean'
            : section;

    // Menampilkan sidebar
    document.querySelector('#nav').innerHTML =
        navGroups.map(group =>

            '<div class="nav-group">' +

            group.filter(([view]) =>
                isAdmin() ||
                !['verifikasi', 'pengguna', 'pengaturan'].includes(view)
            ).map(([view, label, icon]) =>

                '<a href="#' + view + '"' +

                (view === active
                    ? ' aria-current="page"'
                    : '') +

                '><svg viewBox="0 0 24 24" ' +
                'aria-hidden="true" fill="none" ' +
                'stroke="currentColor" stroke-width="1.6" ' +
                'stroke-linecap="round" stroke-linejoin="round">' +

                icon +

                '</svg>' + label + '</a>'

            ).join('') +

            '</div>'

        ).join('');

    // Daftar halaman
    const renderers = {
        dashboard: dashboard,
        pendapatan: incomePage,
        pengeluaran: expensePage,
        antrean: () => queue(false),
        verifikasi: () => queue(true),
        laporan: reports,
        'laba-rugi': profitLossPage,
        pengguna: usersPage,
        pengaturan: settingsPage,
        profil: () => profilePage('profil'),
        akun: () => profilePage('akun')
    };

    // Menampilkan detail dan verifikasi pengajuan
    if (
        section === 'detail' ||
        (section === 'verifikasi' && id)
    ) {

        const request = state.requests.find(r =>
            String(r.id) === decodeURIComponent(id)
        );

        if (request) {

            main.innerHTML = requestDetails(
                request,
                section === 'verifikasi'
            );

        } else {

            main.innerHTML = heading(
                'Pengajuan Tidak Ditemukan',
                'Data pengajuan tidak tersedia.',
                link('Kembali', '#antrean')
            );

        }

        return;
    }

    // Menampilkan konten halaman utama
    const renderer = renderers[section] || dashboard;

    main.innerHTML = renderer();

}


function showDialog(title, content) {
    dialog.innerHTML = '<div class="card-head"><h2 id="dialog-title">' + title + '</h2>' +
        button('Tutup','','type="button" data-close') + '</div>' + content;
    dialog.setAttribute('aria-labelledby','dialog-title');
    dialog.showModal();
}

function userDialog(id) {
    const user = state.users.find(u => String(u.id) === id) || {name:'',email:'',role:'Bendahara',active:true};
    showDialog(id === 'new' ? 'Tambah Pengguna' : 'Edit Pengguna',
        '<form id="user-form" data-id="' + id + '" class="list-gap">' +
        field('Nama','name',user.name,'text','required maxlength="100"') + field('Email','email',user.email,'email','required maxlength="150"') +
        select('Role','role',roles,user.role) + toggle('Akun aktif','active',user.active) + field('Kata sandi (wajib untuk akun baru)','password','','password','minlength="8"') +
        '<p class="form-error" role="alert"></p>' + button('Simpan','primary') + '</form>');
}

function downloadCsv() {
    const rows = [['Nomor','Pengaju','Program','Jenis','Nominal','Tanggal','Status'],
        ...filteredRequests().map(r => [r.id,r.name,r.program,r.type,r.amount,r.date,r.status])];
    const content = rows.map(row => row.map(value => '"' + String(value).replace(/^[=+@-]/, m=>"'"+m).replaceAll('"','""') + '"').join(',')).join('\r\n');
    const url = URL.createObjectURL(new Blob(['\uFEFF',content],{type:'text/csv;charset=utf-8'}));
    const a = document.createElement('a');
    a.href = url;
    a.download = 'laporan-pengajuan-circlest.csv';
    a.click();
    setTimeout(() => URL.revokeObjectURL(url),1000);
}

document.addEventListener('click', event => {
    const el = event.target.closest('button');
    if (!el) return;
    const d = el.dataset;
     if ('toggleFilter' in d) {
        const panel = document.getElementById('advanced-filter');

        if (panel) {
            panel.hidden = !panel.hidden;

            const toggleButton = document.querySelector(
                '[aria-controls="advanced-filter"]'
            );

            if (toggleButton) {
                toggleButton.setAttribute(
                    'aria-expanded',
                    String(!panel.hidden)
                );
            }
        }

        return;
    }
    if ('close' in d) dialog.close();
    if ('reset' in d) { filters = {}; page = 1; render(); }
    if (d.page) { page = Number(d.page); render(); }
    if ('export' in d) downloadCsv();
    if ('profitExport' in d) exportProfitLoss();
    if ('newRequest' in d) showDialog('Pengajuan Baru','<form id="submission" class="list-gap">'+field('Judul','title','','text','required')+field('Program','program','','text','required')+select('Jenis','type',types,types[0])+field('Nominal','amount','','number','required min="1"')+button('Kirim','primary')+'</form>');



if ('newExpense' in d) {
    showDialog('Tambah Pengeluaran',
        '<form id="submission" class="list-gap">' +


        field('Judul Transaksi', 'title', '', 'text',
            'required maxlength="200" placeholder="Masukkan judul pengeluaran"') +

        field('Program / Kegiatan', 'program', '', 'text',
            'required maxlength="200" placeholder="Masukkan nama program atau kegiatan"') +

        '<input type="hidden" name="type" value="Pengeluaran">' +

        field('Nominal Pengeluaran', 'amount', '', 'number',
            'required min="1" placeholder="Masukkan nominal pengeluaran"') +

        '<label>Keterangan' +
            '<textarea name="note" maxlength="500" placeholder="Tambahkan keterangan transaksi"></textarea>' +
        '</label>' +

        transactionProofField() +
        '<p class="form-error" role="alert"></p>' +

        '<div class="actions">' +
            button('Batal', '', 'type="button" data-close') +
            button('Simpan Pengeluaran', 'primary', 'type="submit"') +
        '</div>' +

        '</form>'
    );
}


    if ('newIncome' in d) {
    showDialog('Tambah Pendapatan',
        '<form id="submission" class="list-gap">' +

        field('Judul Transaksi', 'title', '', 'text',
            'required maxlength="200" placeholder="Contoh: Pendapatan Dana Kegiatan"') +

        field('Program / Kegiatan', 'program', '', 'text',
            'required maxlength="200" placeholder="Masukkan nama program atau kegiatan"') +

        '<input type="hidden" name="type" value="Pendapatan">' +

        field('Nominal Pendapatan', 'amount', '', 'number',
            'required min="1" placeholder="Masukkan nominal pendapatan"') +

        '<label>Keterangan' +
            '<textarea name="note" maxlength="500" placeholder="Tambahkan keterangan transaksi"></textarea>' +
        '</label>' +

        transactionProofField() +

        '<p class="form-error" role="alert"></p>' +

        '<div class="actions">' +
            button('Batal', '', 'type="button" data-close') +
            button('Simpan Pendapatan', 'primary', 'type="submit"') +
        '</div>' +

        '</form>'
    );
    }


        if (d.editRequest) {

            const r = state.requests.find(
                x => x.id === d.editRequest
            );

            if (r) {

                const isTransactionPage = [
                    'pendapatan',
                    'pengeluaran'
                ].includes(route()[0]);

                showDialog(
                    isTransactionPage
                        ? 'Edit ' + r.type
                        : 'Edit Pengajuan',

                    '<form id="edit-submission" data-id="' +
                        esc(r.id) + '" class="list-gap">' +

                    field(
                        'Judul Transaksi',
                        'title',
                        r.title,
                        'text',
                        'required'
                    ) +

                    field(
                        'Program / Kegiatan',
                        'program',
                        r.program,
                        'text',
                        'required'
                    ) +

                    (isTransactionPage
                        ? '<input type="hidden" name="type" value="' +
                            esc(r.type) + '">'
                        : select('Jenis', 'type', types, r.type)
                    ) +

                    field(
                        'Nominal',
                        'amount',
                        r.amount,
                        'number',
                        'required min="1"'
                    ) +

                    '<p class="form-error" role="alert"></p>' +

                    '<div class="actions">' +

                        button(
                            'Batal',
                            '',
                            'type="button" data-close'
                        ) +

                        button(
                            'Simpan Perubahan',
                            'primary',
                            'type="submit"'
                        ) +

                    '</div>' +

                    '</form>'
                );
            }
}


if (d.deleteRequest) {

    const r = state.requests.find(
        x => x.id === d.deleteRequest
    );

    if (r) {

        showDialog(
            'Hapus Transaksi',

            '<form id="delete-submission" data-id="' +
                esc(r.id) + '" class="list-gap">' +

            '<div class="transaction-delete-warning">' +

                '<strong>Hapus transaksi ini?</strong>' +

                '<p>Transaksi <b>' +
                    esc(r.title) +
                '</b> akan dihapus secara permanen.</p>' +

                '<p>Tindakan ini tidak dapat dibatalkan.</p>' +

            '</div>' +

            '<p class="form-error" role="alert"></p>' +

            '<div class="actions">' +

                button(
                    'Batal',
                    '',
                    'type="button" data-close'
                ) +

                button(
                    'Hapus Transaksi',
                    'danger',
                    'type="submit"'
                ) +

            '</div>' +

            '</form>'
        );
    }
}

    if (d.user) userDialog(d.user);
    if (d.remove) {
        const user = state.users.find(u => String(u.id) === d.remove);
        if (user) showDialog('Hapus Pengguna','<form id="remove-user" data-id="' + user.id + '" class="list-gap"><p>Hapus akun <b>' +
            esc(user.name) + '</b> dari sistem?</p>' + button('Hapus Pengguna','danger') + '</form>');
    }
    if (d.document) {
        const r = state.requests.find(row => row.id === d.request);
        if (r) showDialog(documentNames[Number(d.document)],'<p class="subtitle">Dokumen simulasi</p>' +
            detailList([['Nomor Pengajuan',r.id],['Judul',r.title],['Program',r.program],['Nominal',money(r.amount)]]));
    }
    if (d.profile) {
        const p = state.profiles[d.profile];
        showDialog('Edit Profil','<form id="profile-form" data-profile="' + d.profile + '" class="list-gap">' +
            field('Nama Lengkap','name',p.name,'text','required maxlength="100"') + field('Email','email',p.email,'email','required') +
            field('Nomor Telepon','phone',p.phone,'tel') + '' +
            field('Unit / Divisi','unit',p.unit) + button('Simpan Profil','primary') + '</form>');
    }
    if (d.password) showDialog('Ubah Kata Sandi','<form id="password-form" data-profile="' + d.password + '" class="list-gap">' +
        '<p class="subtitle">Masukkan kata sandi saat ini dan kata sandi baru.</p>' +
        field('Kata sandi saat ini','current','','password','required') + field('Kata Sandi Baru','password','','password','minlength="8" required autocomplete="new-password"') +
        field('Konfirmasi','password_confirmation','','password','minlength="8" required autocomplete="new-password"') +
        '<p class="form-error" role="alert"></p>' + button('Simpan','primary') + '</form>');
});

document.addEventListener('submit', async event => {
 const form=event.target;if(!form.id)return;event.preventDefault();const data=Object.fromEntries(new FormData(form));
 if(form.id==='filters'){filters=data;page=1;render();return;}
 if(form.id==='decision'){data.id=decodeURIComponent(route()[1]);data.status=event.submitter?.value;}
 if(form.dataset.id)data.id=form.dataset.id;
 for(const k of ['active','notifications','newRequest','statusChange','reminder','daily'])if(form.querySelector('[name='+k+']'))data[k]=k in data;
 const buttons=[...form.querySelectorAll('button')];buttons.forEach(b=>b.disabled=true);
try {
    state = await api(
        form.id,
        form.id === 'submission' &&
        form.querySelector('input[name="proof"]')
            ? new FormData(form)
            : data
    );
if(dialog.open)dialog.close();if (form.id === 'delete-submission') {
    const currentSection = route()[0];

    if (!['pendapatan', 'pengeluaran'].includes(currentSection)) {
        location.hash = 'antrean';
    }
}notify('Perubahan tersimpan.');render();}catch(e){notify(e.message);const n=form.querySelector('.form-error');if(n)n.textContent=e.message;}finally{buttons.forEach(b=>b.disabled=false);}
});

const narrowScreen = window.matchMedia('(max-width: 640px)');
const sidebarToggle = document.querySelector('.sidebar-toggle');
const shell = document.querySelector('.shell');
const workspace = document.querySelector('.workspace');

function setSidebarOpen(open) {
    shell.classList.toggle('sidebar-closed', !open);
    sidebarToggle.setAttribute('aria-expanded', String(open));
    sidebarToggle.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
    workspace.inert = narrowScreen.matches && open;
}

sidebarToggle.addEventListener('click', () => {
    setSidebarOpen(sidebarToggle.getAttribute('aria-expanded') !== 'true');
});

function closeSidebarOnMobile() {
    if (!narrowScreen.matches || sidebarToggle.getAttribute('aria-expanded') !== 'true') return;
    setSidebarOpen(false);
    sidebarToggle.focus();
}

document.querySelector('#sidebar').addEventListener('click', event => {
    if (event.target.closest('a')) closeSidebarOnMobile();
});
document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !dialog.open) closeSidebarOnMobile();
});
narrowScreen.addEventListener('change', () => setSidebarOpen(true));
setSidebarOpen(true);

window.addEventListener('hashchange', () => {
    if(!state)return;
    render();
    main.focus({preventScroll:true});
    window.scrollTo(0,0);
});
api().then(data=>{state=data;render();}).catch(e=>{main.textContent=e.message;});
