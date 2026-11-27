<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>CIRCLEST - UI Components</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>

    <div style="padding: 40px; max-width: 1200px; margin: auto;">

        <h1 style="margin-bottom: 8px;">
            CIRCLEST UI Components
        </h1>

        <p class="text-muted mb-24">
            Preview komponen dasar aplikasi Finance Project.
        </p>

        <!-- CARD -->
        <div class="card mb-24">

            <div class="card-header">
                <div>
                    <h2 class="card-title">Card Preview</h2>
                    <p class="card-description">
                        Contoh komponen card.
                    </p>
                </div>

                <span class="badge badge-success">
                    Aktif
                </span>
            </div>

            <p>
                Card ini menggunakan komponen reusable
                yang nantinya dipakai pada dashboard.
            </p>

        </div>

        <!-- BUTTON -->
        <div class="card mb-24">

            <h2 class="card-title mb-16">
                Button Preview
            </h2>

            <div class="flex gap-12" style="flex-wrap: wrap;">

                <button class="button button-primary">
                    Primary
                </button>

                <button class="button button-secondary">
                    Secondary
                </button>

                <button class="button button-danger">
                    Danger
                </button>

                <button class="button button-outline-primary">
                    Outline
                </button>

            </div>

        </div>

        <!-- BADGE -->
        <div class="card mb-24">

            <h2 class="card-title mb-16">
                Badge Preview
            </h2>

            <div class="flex gap-12" style="flex-wrap: wrap;">

                <span class="badge badge-success">
                    Berhasil
                </span>

                <span class="badge badge-warning">
                    Pending
                </span>

                <span class="badge badge-danger">
                    Ditolak
                </span>

                <span class="badge badge-neutral">
                    Draft
                </span>

                <span class="badge badge-primary">
                    Aktif
                </span>

            </div>

        </div>

        <!-- FORM -->
        <div class="card mb-24">

            <h2 class="card-title mb-24">
                Form Preview
            </h2>

            <div class="form-group">

                <label class="form-label">
                    Nama Program
                </label>

                <input
                    type="text"
                    class="input-field"
                    placeholder="Masukkan nama program"
                >

                <span class="form-description">
                    Contoh penggunaan form description.
                </span>

            </div>

            <div class="form-group">

                <label class="form-label">
                    Kategori
                </label>

                <select class="input-field">
                    <option>Pilih kategori</option>
                    <option>Program</option>
                    <option>Kegiatan</option>
                </select>

            </div>

            <div class="form-group">

                <label class="form-label">
                    Deskripsi
                </label>

                <textarea
                    class="input-field"
                    placeholder="Masukkan deskripsi"
                ></textarea>

            </div>

        </div>

        <!-- ALERT -->
        <div class="card mb-24">

            <h2 class="card-title mb-16">
                Alert Preview
            </h2>

            <div class="flex-column gap-12">

                <div class="alert alert-success">
                    Data berhasil disimpan.
                </div>

                <div class="alert alert-warning">
                    Data sedang menunggu konfirmasi.
                </div>

                <div class="alert alert-danger">
                    Terjadi kesalahan saat menyimpan data.
                </div>

            </div>

        </div>

        <!-- TABLE -->
        <div class="card mb-24">

            <h2 class="card-title mb-16">
                Table Preview
            </h2>

            <div class="table-container">

                <table class="table">

                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Kategori</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <tr>
                            <td>Program Sosial</td>
                            <td>Program</td>
                            <td>
                                <span class="badge badge-success">
                                    Aktif
                                </span>
                            </td>
                        </tr>

                        <tr>
                            <td>Pelatihan Keuangan</td>
                            <td>Kegiatan</td>
                            <td>
                                <span class="badge badge-warning">
                                    Pending
                                </span>
                            </td>
                        </tr>

                        <tr>
                            <td>Renovasi Kantor</td>
                            <td>Program</td>
                            <td>
                                <span class="badge badge-neutral">
                                    Draft
                                </span>
                            </td>
                        </tr>

                    </tbody>

                </table>

            </div>

        </div>

        <!-- EMPTY STATE -->
        <div class="card">

            <div class="empty-state">

                <h3 class="empty-state-title">
                    Belum ada data
                </h3>

                <p class="empty-state-description">
                    Data belum tersedia.
                    Silakan tambahkan data baru.
                </p>

                <button class="button button-primary">
                    Tambah Data
                </button>

            </div>

        </div>

    </div>

</body>
</html>
