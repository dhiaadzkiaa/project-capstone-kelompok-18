
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ketua | CIRCLEST</title>
    <link rel="stylesheet" href="{{ asset('ketua.css') }}">
    <script defer src="{{ asset('ketua.js') }}"></script>
</head>
<body>

@php
    $titles = [
        'dashboard' => 'Dashboard Ketua',
        'finance' => 'Ringkasan Keuangan',
        'queue' => 'Pengajuan Menunggu Keputusan',
        'detail' => 'Detail Pengajuan',
        'settings' => 'Pengaturan'
    ];

    $rp = fn($n) => 'Rp ' . number_format($n, 0, ',', '.');
@endphp

<aside>
    <a class="brand" href="{{ route('ketua.dashboard') }}">
        <img src="{{ asset('circlest-logo.svg') }}" alt="">
        CIRCLEST
    </a>

    <nav>
        @foreach(['dashboard'=>'▦','finance'=>'▥','queue'=>'▤','settings'=>'⚙'] as $key => $symbol)
            <a class="{{ $page === $key || ($page === 'detail' && $key === 'queue') ? 'active' : '' }}"
               href="{{ route('ketua.'.$key) }}">
                <span>{{ $symbol }}</span>
                {{ $titles[$key] }}
            </a>
        @endforeach
    </nav>
</aside>

<header>
    <button id="menu" type="button" aria-label="Menu">☰</button>

    <span>⌂　›　{{ $titles[$page] }}</span>

    <details class="account">
        <summary>
            <span class="avatar">KC</span>
            <span>
                {{ $user->name }}
                <small>Ketua</small>
            </span>
            ⌄
        </summary>

        <div>
            <a href="{{ route('ketua.settings') }}">Pengaturan akun</a>

            <form method="post" action="{{ url('/logout') }}">
                @csrf
                <button>Keluar</button>
            </form>
        </div>
    </details>
</header>

<main>

    @if(session('success'))
        <div class="notice">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="error">{{ $errors->first() }}</div>
    @endif


    {{-- DASHBOARD KETUA --}}
    @if($page === 'dashboard')

        <h1>Selamat datang, {{ $user->name }} 👋</h1>

        <p class="muted">
            Tinjau pengajuan, pantau keuangan, dan ambil keputusan pengajuan organisasi di sini.
        </p>

        <div class="stats four">
            @foreach([
                'Total Pengajuan' => $counts->sum(),
                'Menunggu Keputusan' => $counts['Menunggu Keputusan'] ?? 0,
                'Disetujui' => $counts['Disetujui'] ?? 0,
                'Ditolak' => $counts['Ditolak'] ?? 0
            ] as $label => $value)

                <article>
                    <span class="tile {{ $loop->index === 1 ? 'yellow' : ($loop->index === 3 ? 'red' : '') }}">
                        {{ ['▧','◷','✓','×'][$loop->index] }}
                    </span>

                    <div>
                        <small>{{ $label }}</small>
                        <strong>{{ $value }}</strong>
                        <small class="muted">Seluruh periode</small>
                    </div>
                </article>

            @endforeach
        </div>

    @endif


    {{-- RINGKASAN KEUANGAN --}}
    @if(in_array($page, ['dashboard', 'finance']))

        @if($page === 'finance')
            <h1>Ringkasan Keuangan</h1>
            <p class="muted">
                Ringkasan pendapatan, pengeluaran, dan saldo bersih CIRCLEST.
            </p>
        @endif

        <section class="panel">

            <div class="heading">
                <div>
                    <h2>
                        {{ $page === 'dashboard' ? 'Ringkasan Keuangan Organisasi' : 'Periode laporan' }}
                    </h2>

                    <p class="muted">
                        Rekapitulasi pengajuan keuangan yang telah disetujui.
                    </p>
                </div>

                <form method="get" class="filters">
                    <input aria-label="Periode"
       type="month"
       name="period"
       value="{{ $period }}"
       min="2026-01"
       max="2026-04">
                    <button class="outline">Terapkan</button>
                </form>

                @if($page === 'finance')
                    <a class="btn outline"
                       href="{{ route('ketua.export', ['period' => $period]) }}">
                        ↓ Unduh Laporan
                    </a>
                @endif
            </div>

            <div class="stats three">

                @foreach([
                    'Total Pendapatan' => 'income',
                    'Total Pengeluaran' => 'expense',
                    'Saldo Bersih' => 'balance'
                ] as $label => $key)

                    <article>
                        <span class="tile {{ $key === 'expense' ? 'red' : '' }}">
                            {{ ['income'=>'↗','expense'=>'↓','balance'=>'▱'][$key] }}
                        </span>

                        <div>
                            <small>{{ $label }}</small>
                            <strong class="money">{{ $rp($totals[$key]) }}</strong>
                        </div>
                    </article>

                @endforeach

            </div>
        </section>

    @endif


    {{-- GRAFIK DAN RINCIAN KEUANGAN --}}
    @if($page === 'finance')

        <section class="panel">

            <h2>Pendapatan dan Pengeluaran</h2>

            <p class="muted">
                Perbandingan per minggu berdasarkan tanggal keputusan.
            </p>

            @php
                $max = max(
                    1,
                    collect($weeks)->max('income'),
                    collect($weeks)->max('expense')
                );
            @endphp

<div class="chart">

    @foreach($weeks as $week)

        <div class="week">
            <div class="bars">

                @foreach([
                    'income' => 'income_percent',
                    'expense' => 'expense_percent'
                ] as $key => $percentKey)

                    <div class="bar {{ $key }}"
                         style="height:{{ $week[$percentKey] }}%"
                         title="{{ number_format($week[$percentKey], 1) }}%">

                        <span>{{ number_format($week[$percentKey], 1) }}%</span>

                    </div>

                @endforeach

            </div>

            <small>Minggu {{ $loop->iteration }}</small>
        </div>

    @endforeach

</div>

<div class="legend">
    🟩 Pendapatan　 🟥 Pengeluaran
</div>

</section>

{{-- RINCIAN TRANSAKSI --}}
<section class="panel">

    <h2>Rincian Keuangan</h2>

    <div class="tablewrap">
        <table>

            <thead>
                <tr>
                    @foreach(['Tanggal','Keterangan','Kategori','Pendapatan','Pengeluaran','Saldo'] as $h)
                        <th>{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>

            <tbody>

                @php
                    $saldo = 0;
                @endphp

                @forelse($ledger as $x)

                    @php
                        $saldo += ($x->type === 'Pendapatan' ? 1 : -1) * $x->amount;
                    @endphp

                    <tr>
                        <td>{{ substr($x->updated_at, 0, 10) }}</td>
                        <td>{{ $x->title }}</td>

                        <td>
                            <span class="pill">{{ $x->type }}</span>
                        </td>

                        <td>
                            {{ $x->type === 'Pendapatan' ? $rp($x->amount) : '—' }}
                        </td>

                        <td>
                            {{ $x->type === 'Pengeluaran' ? $rp($x->amount) : '—' }}
                        </td>

                        <td>{{ $rp($saldo) }}</td>
                    </tr>

                @empty

                    <tr>
                        <td colspan="6" class="empty">
                            Belum ada transaksi disetujui pada periode ini.
                        </td>
                    </tr>

                @endforelse

            </tbody>

            <tfoot>
                <tr>
                    <th colspan="3">Total</th>
                    <th>{{ $rp($totals['income']) }}</th>
                    <th>{{ $rp($totals['expense']) }}</th>
                    <th>{{ $rp($totals['balance']) }}</th>
                </tr>
            </tfoot>

        </table>
    </div>

</section>


        {{-- MONITORING REALISASI ANGGARAN --}}
        @php
            $budgetPercent = $budgetTotals['budget'] > 0
                ? round(($budgetTotals['actual'] / $budgetTotals['budget']) * 100, 1)
                : 0;
        @endphp

        <section class="panel">

            <div class="heading">
                <div>
                    <h2>Monitoring Realisasi Anggaran</h2>
                    <p class="muted">
                        Pemantauan penggunaan anggaran organisasi tahun {{ substr($period, 0, 4) }}.
                    </p>
                </div>

                <span class="pill yellow">Data Simulasi</span>
            </div>

            {{-- RINGKASAN ANGGARAN --}}
            <div class="stats three">

                <article>
                    <span class="tile">▤</span>
                    <div>
                        <small>Total Anggaran</small>
                        <strong class="money">
                            {{ $rp($budgetTotals['budget']) }}
                        </strong>
                    </div>
                </article>

                <article>
                    <span class="tile yellow">↗</span>
                    <div>
                        <small>Total Realisasi</small>
                        <strong class="money">
                            {{ $rp($budgetTotals['actual']) }}
                        </strong>
                    </div>
                </article>

                <article>
                    <span class="tile">▱</span>
                    <div>
                        <small>Sisa Anggaran</small>
                        <strong class="money">
                            {{ $rp($budgetTotals['remaining']) }}
                        </strong>
                    </div>
                </article>

            </div>
@php
    $budgetPercent = $budgetTotals['budget'] > 0
        ? round(($budgetTotals['actual'] / $budgetTotals['budget']) * 100, 1)
        : 0;
@endphp
            {{-- PERSENTASE PENYERAPAN --}}
            <div style="margin-top:24px;">

                <div class="heading">
                    <div>
                        <h3>Penyerapan Anggaran Keseluruhan</h3>
                        <p class="muted">
                            Persentase realisasi terhadap total anggaran.
                        </p>
                    </div>

                    <strong>{{ $budgetPercent }}%</strong>
                </div>

                <div style="height:10px;background:#e5e7eb;border-radius:20px;overflow:hidden;">
                    <div style="height:100%;width:{{ min(100, max(0, $budgetPercent)) }}%;background:#16a34a;border-radius:20px;">
                    </div>
                </div>

            </div>

            {{-- TABEL RINCIAN ANGGARAN --}}
            <h3 style="margin-top:28px;">Rincian Anggaran per Akun</h3>

            <div class="tablewrap">

                <table>

                    <thead>
                        <tr>
                            <th>Kode Akun</th>
                            <th>Nama Akun</th>
                            <th>Total Anggaran</th>
                            <th>Realisasi</th>
                            <th>Sisa Anggaran</th>
                            <th>Penyerapan</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($budgetAccounts as $account)

                            @php
                                $remaining = $account->budget_total - $account->actual_ytd;

                                $percent = $account->budget_total > 0
                                    ? round(($account->actual_ytd / $account->budget_total) * 100, 1)
                                    : 0;
                            @endphp

                            <tr>

                                <td>{{ $account->account_code }}</td>

                                <td>
                                    <b>{{ $account->account_name }}</b>
                                </td>

                                <td>{{ $rp($account->budget_total) }}</td>

                                <td>{{ $rp($account->actual_ytd) }}</td>

                                <td>{{ $rp($remaining) }}</td>

                                <td>
                                    <div style="min-width:100px;">
                                        <div style="display:flex;justify-content:space-between;margin-bottom:5px;">
                                            <small>{{ $percent }}%</small>
                                        </div>

                                        <div style="height:7px;background:#e5e7eb;border-radius:20px;overflow:hidden;">
                                            <div style="height:100%;width:{{ min(100, max(0, $percent)) }}%;background:#16a34a;border-radius:20px;">
                                            </div>
                                        </div>
                                    </div>
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="6" class="empty">
                                    Belum ada data anggaran untuk tahun ini.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                    <tfoot>
                        <tr>
                            <th colspan="2">Total</th>
                            <th>{{ $rp($budgetTotals['budget']) }}</th>
                            <th>{{ $rp($budgetTotals['actual']) }}</th>
                            <th>{{ $rp($budgetTotals['remaining']) }}</th>
                            <th>{{ $budgetPercent }}%</th>
                        </tr>
                    </tfoot>

                </table>

            </div>

            <p class="muted" style="margin-top:16px;font-size:12px;">
                * Data anggaran yang ditampilkan merupakan data simulasi untuk kebutuhan pengembangan dan pengujian sistem.
            </p>

        </section>

    @endif


    {{-- PENGAJUAN MENUNGGU KEPUTUSAN --}}
    @if(in_array($page, ['dashboard', 'queue']))

        <section class="panel">

            <div class="heading">
                <div>
                    <h2>Pengajuan Menunggu Keputusan</h2>
                    <p class="muted">
                        Tinjau dan berikan keputusan terhadap pengajuan yang masuk.
                    </p>
                </div>

                @if($page === 'dashboard')
                    <a class="btn outline" href="{{ route('ketua.queue') }}">
                        Lihat semua
                    </a>
                @endif
            </div>

            <form class="filters" action="{{ route('ketua.queue') }}">

                <input name="q"
                       placeholder="Cari judul dan Nama pengajuan..."
                       value="{{ request('q') }}">

                <select name="type">
                    <option value="">Semua Jenis</option>

                    @foreach(['Pendapatan','Pengeluaran','Program/Kegiatan'] as $type)
                        <option @selected(request('type') === $type)>
                            {{ $type }}
                        </option>
                    @endforeach
                </select>

                <select name="status">
                    @foreach(['Menunggu Keputusan','Disetujui','Ditolak','Semua'] as $s)
                        <option @selected(($status ?? 'Menunggu Keputusan') === $s)>
                            {{ $s }}
                        </option>
                    @endforeach
                </select>

                <button>Cari</button>
            </form>

            <div class="tablewrap">
                <table>

                    <thead>
                        <tr>
                            @foreach(['No','Judul Pengajuan','Pengaju','Jenis','Nominal','Tanggal','Status','Aksi'] as $h)
                                <th>{{ $h }}</th>
                            @endforeach
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($rows as $x)

                            <tr>
                                <td>
                                    {{ ($page === 'queue' ? $rows->firstItem() : 1) + $loop->index }}
                                </td>

                                <td><b>{{ $x->title }}</b></td>

                                <td>
                                    <div class="person">
                                        <span class="avatar">{{ mb_substr($x->name, 0, 1) }}</span>
                                        <span>
                                            {{ $x->name }}
                                            <small>{{ $x->submitter_role }}</small>
                                        </span>
                                    </div>
                                </td>

                                <td>
                                    <span class="pill {{ $x->type === 'Pengeluaran' ? 'red' : '' }}">
                                        {{ $x->type }}
                                    </span>
                                </td>

                                <td>{{ $rp($x->amount) }}</td>

                                <td>{{ substr($x->created_at, 0, 10) }}</td>

                                <td>
                                    <span class="pill {{ $x->status === 'Menunggu Keputusan' ? 'yellow' : ($x->status === 'Ditolak' ? 'red' : '') }}">
                                        {{ $x->status }}
                                    </span>
                                </td>

                                <td>
                                    <a class="btn" href="{{ route('ketua.detail', $x->id) }}">
                                        Lihat Detail
                                    </a>
                                </td>
                            </tr>

                        @empty

                            <tr>
                                <td colspan="8" class="empty">
                                    Tidak ada pengajuan yang sesuai.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>
            </div>

            @if($page === 'queue')

                <div class="heading pagination">

                    <small>
                        Menampilkan {{ $rows->firstItem() ?? 0 }}–{{ $rows->lastItem() ?? 0 }}
                        dari {{ $rows->total() }} pengajuan
                    </small>

                    <div>
                        @if($rows->previousPageUrl())
                            <a class="btn outline" href="{{ $rows->previousPageUrl() }}">‹</a>
                        @endif

                        <span class="btn">{{ $rows->currentPage() }}</span>

                        @if($rows->nextPageUrl())
                            <a class="btn outline" href="{{ $rows->nextPageUrl() }}">›</a>
                        @endif
                    </div>

                </div>

            @endif

        </section>

    @endif


    {{-- DETAIL PENGAJUAN --}}
    @if($page === 'detail')

        <a class="btn outline" href="{{ route('ketua.queue') }}">
            ‹ Kembali ke Daftar Pengajuan
        </a>

        <div class="heading">

            <div>
                <h1>Detail Pengajuan</h1>
                <p class="muted">
                    Informasi lengkap terkait pengajuan organisasi.
                </p>
            </div>

            <span class="pill {{ $row->status === 'Menunggu Keputusan' ? 'yellow' : ($row->status === 'Ditolak' ? 'red' : '') }}">
                {{ $row->status }}
            </span>

        </div>

        <div class="detailgrid">

            <section class="panel">

                <h2>▤ Informasi Pengajuan</h2>

                <dl>
                    @foreach([
                        'Judul Pengajuan' => $row->title,
                        'Pengaju' => $row->name,
                        'Jenis' => $row->type,
                        'Nominal' => $rp($row->amount),
                        'Tanggal Pengajuan' => substr($row->created_at, 0, 10)
                    ] as $label => $value)

                        <dt>{{ $label }}</dt>
                        <dd>{{ $value }}</dd>

                    @endforeach
                </dl>

                <hr>

                <h2>Deskripsi Pengajuan</h2>
                <p class="description">Program: {{ $row->program }}</p>

                <h2>Riwayat</h2>

                @foreach(json_decode($row->history, true) ?: [] as $h)
                    <p>
                        {{ $h['date'] ?? '' }} ·
                        {{ $h['status'] ?? '' }} —
                        {{ $h['note'] ?? '' }}
                    </p>
                @endforeach

            </section>


            <section class="panel">

                <h2>♧ Dokumen Pendukung</h2>

                @if($row->proof_path)

                    <p>{{ $row->proof_name }}</p>

                    <a class="btn outline"
                       target="_blank"
                       rel="noopener"
                       href="{{ url('/transaction-proof/'.$row->id) }}">
                        Buka dokumen
                    </a>

                    @if(strtolower(pathinfo($row->proof_name, PATHINFO_EXTENSION)) === 'pdf')

                        <iframe title="Pratinjau dokumen"
                                src="{{ url('/transaction-proof/'.$row->id) }}">
                        </iframe>

                    @else

                        <img class="proof"
                             alt="Bukti transaksi"
                             src="{{ url('/transaction-proof/'.$row->id) }}">

                    @endif

                @else

                    <p class="empty">Tidak ada dokumen pendukung.</p>

                @endif

            </section>

        </div>


        <section class="panel">

            <h2>Catatan Keputusan</h2>

            @if($row->status === 'Menunggu Keputusan')

                <form method="post"
                      action="{{ route('ketua.decision', $row->id) }}"
                      id="decision">

                    @csrf

                    <textarea name="note"
                              maxlength="500"
                              placeholder="Tulis catatan keputusan (wajib jika ditolak)">{{ old('note') }}</textarea>

                    <small id="counter">0 / 500</small>

                    <input type="hidden" name="status" id="decision-status">

                    <div class="actions">
                        <button type="button" data-decision="Disetujui">
                            ✓ Setujui Pengajuan
                        </button>

                        <button type="button"
                                class="danger"
                                data-decision="Ditolak">
                            × Tolak Pengajuan
                        </button>
                    </div>

                </form>

                <dialog id="confirm">

                    <h2 id="confirm-title"></h2>

                    <p>
                        Keputusan akan disimpan dan tidak dapat diubah melalui halaman ini.
                    </p>

                    <div class="actions">
                        <button type="button" class="outline" id="cancel">
                            Batal
                        </button>

                        <button type="button" id="accept">
                            Ya, lanjutkan
                        </button>
                    </div>

                </dialog>

            @else

                <p>{{ $row->note ?: 'Tidak ada catatan.' }}</p>

            @endif

        </section>

    @endif


    {{-- PENGATURAN AKUN --}}
    @if($page === 'settings')

        <h1>Pengaturan Akun</h1>

        <section class="panel">

            <h2>{{ $user->name }}</h2>

            <p>{{ $user->email }} · Ketua</p>

            <form method="post"
                  action="{{ route('ketua.password') }}"
                  class="passwordform">

                @csrf

                <label>
                    Kata sandi saat ini
                    <input type="password"
                           name="current_password"
                           required
                           autocomplete="current-password">
                </label>

                <label>
                    Kata sandi baru
                    <input type="password"
                           name="password"
                           minlength="12"
                           required
                           autocomplete="new-password">
                </label>

                <label>
                    Konfirmasi kata sandi
                    <input type="password"
                           name="password_confirmation"
                           required
                           autocomplete="new-password">
                </label>

                <button>Simpan perubahan</button>

            </form>

        </section>

    @endif

</main>

</body>
</html>
