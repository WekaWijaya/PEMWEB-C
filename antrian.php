<?php
require 'auth.php';
require_once __DIR__ . '/auth/koneksi.php';

$error = '';
$success = '';

if (isset($_POST['buat_antrian'])) {
    $layananId = (int) ($_POST['layanan_id'] ?? 0);
    $keluhan = trim($_POST['keluhan'] ?? '');

    if ($layananId <= 0 || $keluhan === '') {
        $error = 'Layanan dan keluhan wajib diisi.';
    } else {
        $stmtLayanan = mysqli_prepare($conn, "SELECT nama_layanan FROM layanan WHERE id=? AND aktif=1");
        if ($stmtLayanan) {
            mysqli_stmt_bind_param($stmtLayanan, 'i', $layananId);
            mysqli_stmt_execute($stmtLayanan);
            $resultLayanan = mysqli_stmt_get_result($stmtLayanan);
            $layananAktif = $resultLayanan ? mysqli_fetch_assoc($resultLayanan) : null;

            if (!$layananAktif) {
                $error = 'Layanan tidak ditemukan atau sedang nonaktif.';
            } else {
                $queryNomor = mysqli_query($conn, "SELECT COUNT(*) AS total_hari_ini FROM antrian WHERE DATE(created_at) = CURDATE()");
                $urutan = 1;
                if ($queryNomor) {
                    $urutan = ((int) mysqli_fetch_assoc($queryNomor)['total_hari_ini']) + 1;
                }

                $nomorAntrian = 'A-' . date('Ymd') . '-' . str_pad((string) $urutan, 3, '0', STR_PAD_LEFT);
                $status = 'Menunggu';

                $stmtInsert = mysqli_prepare($conn, "INSERT INTO antrian (user_id, layanan_id, nomor_antrian, keluhan, status) VALUES (?, ?, ?, ?, ?)");
                if ($stmtInsert) {
                    mysqli_stmt_bind_param($stmtInsert, 'iisss', $_SESSION['id'], $layananId, $nomorAntrian, $keluhan, $status);
                    if (mysqli_stmt_execute($stmtInsert)) {
                        $success = 'Antrian baru berhasil dibuat dengan nomor ' . $nomorAntrian . '.';
                    } else {
                        $error = 'Gagal membuat antrian baru.';
                    }
                }
            }
        }
    }
}

if ($_SESSION['role'] === 'admin' && isset($_POST['update_status'])) {
    $antrianId = (int) ($_POST['antrian_id'] ?? 0);
    $status = trim($_POST['status'] ?? '');
    $statusValid = ['Menunggu', 'Diproses', 'Selesai', 'Dibatalkan'];

    if ($antrianId > 0 && in_array($status, $statusValid, true)) {
        $stmtUpdate = mysqli_prepare($conn, "UPDATE antrian SET status=? WHERE id=?");
        if ($stmtUpdate) {
            mysqli_stmt_bind_param($stmtUpdate, 'si', $status, $antrianId);
            if (mysqli_stmt_execute($stmtUpdate)) {
                $success = 'Status antrian berhasil diperbarui.';
            } else {
                $error = 'Gagal memperbarui status antrian.';
            }
        }
    } else {
        $error = 'Status antrian tidak valid.';
    }
}

if ($_SESSION['role'] === 'admin' && isset($_GET['delete'])) {
    $deleteId = (int) $_GET['delete'];
    $stmtDelete = mysqli_prepare($conn, "DELETE FROM antrian WHERE id=?");
    if ($stmtDelete) {
        mysqli_stmt_bind_param($stmtDelete, 'i', $deleteId);
        if (mysqli_stmt_execute($stmtDelete)) {
            $success = 'Data antrian berhasil dihapus.';
        } else {
            $error = 'Gagal menghapus data antrian.';
        }
    }
}

$layananList = mysqli_query($conn, "SELECT id, nama_layanan FROM layanan WHERE aktif=1 ORDER BY nama_layanan ASC");

$roleLabel = $_SESSION['role'] === 'admin' ? 'Admin/Petugas' : 'User/Konsumen';
$roleNote = $_SESSION['role'] === 'admin'
    ? 'Anda dapat memproses semua antrian dan memperbarui status antrian user.'
    : 'Anda hanya dapat mengambil antrian dan melihat antrian milik Anda.';

if ($_SESSION['role'] === 'admin') {
    $antrianQuery = mysqli_query($conn, "
        SELECT a.*, u.nama AS nama_user, l.nama_layanan
        FROM antrian a
        INNER JOIN users u ON u.id = a.user_id
        INNER JOIN layanan l ON l.id = a.layanan_id
        ORDER BY a.id DESC
    ");
} else {
    $stmtAntrianUser = mysqli_prepare($conn, "
        SELECT a.*, u.nama AS nama_user, l.nama_layanan
        FROM antrian a
        INNER JOIN users u ON u.id = a.user_id
        INNER JOIN layanan l ON l.id = a.layanan_id
        WHERE a.user_id=?
        ORDER BY a.id DESC
        LIMIT 1
    ");
    if ($stmtAntrianUser) {
        mysqli_stmt_bind_param($stmtAntrianUser, 'i', $_SESSION['id']);
        mysqli_stmt_execute($stmtAntrianUser);
        $antrianQuery = mysqli_stmt_get_result($stmtAntrianUser);
    } else {
        $antrianQuery = false;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Kelola Antrian</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="mb-0"><?= $_SESSION['role'] === 'admin' ? 'Kelola Antrian' : 'Lihat Antrian Saya'; ?></h3>
            <small class="text-muted">Form pendaftaran dan daftar antrian layanan.</small><br>
            <small class="badge text-bg-secondary mt-2"><?= h($roleLabel); ?></small>
        </div>
        <div class="d-flex gap-2">
            <a href="Dashboard.php" class="btn btn-outline-secondary">Dashboard</a>
            <a href="Logout.php" class="btn btn-danger">Logout</a>
        </div>
    </div>

    <div class="alert alert-info">
        <strong>Informasi akses:</strong> <?= h($roleNote); ?>
    </div>

    <?php if ($error !== '') { ?>
        <div class="alert alert-danger"><?= h($error); ?></div>
    <?php } ?>

    <?php if ($success !== '') { ?>
        <div class="alert alert-success"><?= h($success); ?></div>
    <?php } ?>

    <div class="row g-4 mb-4">
        <div class="col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white">
                    <strong>Buat Antrian Baru</strong>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-3">
                        Form ini dipakai untuk mengambil nomor antrian. Jika login sebagai admin/petugas, Anda tetap bisa membantu user memakai form ini.
                    </p>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Layanan</label>
                            <select name="layanan_id" class="form-select">
                                <option value="">Pilih layanan</option>
                                <?php if ($layananList && mysqli_num_rows($layananList) > 0) { ?>
                                    <?php while ($layanan = mysqli_fetch_assoc($layananList)) { ?>
                                        <option value="<?= (int) $layanan['id']; ?>"><?= h($layanan['nama_layanan']); ?></option>
                                    <?php } ?>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Keluhan / Keperluan</label>
                            <textarea name="keluhan" class="form-control" rows="4"></textarea>
                        </div>
                        <button type="submit" name="buat_antrian" class="btn btn-primary">Ambil Antrian</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white">
                    <strong><?= $_SESSION['role'] === 'admin' ? 'Daftar Antrian' : 'Status Antrian Saya'; ?></strong>
                </div>
                <div class="card-body table-responsive">
                    <?php if ($_SESSION['role'] === 'admin') { ?>
                        <table class="table table-bordered align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Nomor</th>
                                    <th>Nama</th>
                                    <th>Layanan</th>
                                    <th>Keluhan</th>
                                    <th>Status</th>
                                    <th width="180">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($antrianQuery && mysqli_num_rows($antrianQuery) > 0) { ?>
                                    <?php while ($row = mysqli_fetch_assoc($antrianQuery)) { ?>
                                        <tr>
                                            <td><?= (int) $row['id']; ?></td>
                                            <td><strong><?= h($row['nomor_antrian']); ?></strong></td>
                                            <td><?= h($row['nama_user']); ?></td>
                                            <td><?= h($row['nama_layanan']); ?></td>
                                            <td><?= h($row['keluhan']); ?></td>
                                            <td>
                                                <span class="badge bg-info text-dark"><?= h($row['status']); ?></span>
                                            </td>
                                            <td>
                                                <form method="POST" class="d-flex flex-column gap-2">
                                                    <input type="hidden" name="antrian_id" value="<?= (int) $row['id']; ?>">
                                                    <select name="status" class="form-select form-select-sm">
                                                        <?php foreach (['Menunggu', 'Diproses', 'Selesai', 'Dibatalkan'] as $statusOption) { ?>
                                                            <option value="<?= h($statusOption); ?>" <?= $row['status'] === $statusOption ? 'selected' : ''; ?>><?= h($statusOption); ?></option>
                                                        <?php } ?>
                                                    </select>
                                                    <div class="d-flex gap-2">
                                                        <button type="submit" name="update_status" class="btn btn-sm btn-primary">Simpan</button>
                                                        <a href="antrian.php?delete=<?= (int) $row['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus antrian ini?')">Hapus</a>
                                                    </div>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                <?php } else { ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">Belum ada data antrian.</td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    <?php } else { ?>
                        <?php if ($antrianQuery && mysqli_num_rows($antrianQuery) > 0) { ?>
                            <?php $currentQueue = mysqli_fetch_assoc($antrianQuery); ?>
                            <?php
                                $statusLabel = $currentQueue['status'];
                                if ($currentQueue['status'] === 'Menunggu') {
                                    $statusLabel = 'Masih menunggu giliran';
                                } elseif ($currentQueue['status'] === 'Diproses') {
                                    $statusLabel = 'Sedang dilayani';
                                } elseif ($currentQueue['status'] === 'Selesai') {
                                    $statusLabel = 'Sudah selesai';
                                } elseif ($currentQueue['status'] === 'Dibatalkan') {
                                    $statusLabel = 'Dibatalkan';
                                }

                                $statusBadgeClass = 'bg-info text-dark';
                                if ($currentQueue['status'] === 'Diproses') {
                                    $statusBadgeClass = 'bg-warning text-dark';
                                } elseif ($currentQueue['status'] === 'Selesai') {
                                    $statusBadgeClass = 'bg-success';
                                } elseif ($currentQueue['status'] === 'Dibatalkan') {
                                    $statusBadgeClass = 'bg-danger';
                                }
                            ?>
                            <div class="border rounded p-3 bg-light">
                                <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-3">
                                    <div>
                                        <div class="text-muted small">Nomor antrian aktif</div>
                                        <h4 class="mb-0"><?= h($currentQueue['nomor_antrian']); ?></h4>
                                    </div>
                                    <div>
                                        <span class="badge <?= $statusBadgeClass; ?> px-3 py-2"><?= h($statusLabel); ?></span>
                                    </div>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="border rounded p-3 bg-white h-100">
                                            <small class="text-muted d-block">Layanan</small>
                                            <strong><?= h($currentQueue['nama_layanan']); ?></strong>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="border rounded p-3 bg-white h-100">
                                            <small class="text-muted d-block">Nama</small>
                                            <strong><?= h($currentQueue['nama_user']); ?></strong>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="border rounded p-3 bg-white">
                                            <small class="text-muted d-block">Keluhan / Keperluan</small>
                                            <div><?= h($currentQueue['keluhan']); ?></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-3 text-muted small">
                                    Ditampilkan hanya antrian terakhir milik Anda agar halaman tetap fokus ke status yang sedang berjalan.
                                    Status asli yang dipakai sistem tetap <?= h($currentQueue['status']); ?>.
                                </div>
                            </div>
                        <?php } else { ?>
                            <div class="alert alert-light border mb-0 text-muted">
                                Anda belum memiliki antrian aktif. Silakan isi form di sebelah kiri untuk mengambil nomor antrian.
                            </div>
                        <?php } ?>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>