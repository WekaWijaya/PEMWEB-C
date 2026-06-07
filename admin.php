<?php
require 'auth.php';
require_once __DIR__ . '/auth/koneksi.php';

if ($_SESSION['role'] !== 'admin') {
    header('Location: Dashboard.php');
    exit;
}

$error = '';
$success = '';
$editData = null;

if (isset($_GET['delete'])) {
    $deleteId = (int) $_GET['delete'];
    $stmtDelete = mysqli_prepare($conn, "DELETE FROM layanan WHERE id=?");
    if ($stmtDelete) {
        mysqli_stmt_bind_param($stmtDelete, "i", $deleteId);
        if (mysqli_stmt_execute($stmtDelete)) {
            $success = 'Data layanan berhasil dihapus.';
        } else {
            $error = 'Gagal menghapus data layanan.';
        }
    }
}

if (isset($_POST['save_layanan'])) {
    $namaLayanan = trim($_POST['nama_layanan'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $durasiMenit = trim($_POST['durasi_menit'] ?? '');
    $aktif = isset($_POST['aktif']) ? 1 : 0;
    $editId = (int) ($_POST['edit_id'] ?? 0);

    if ($namaLayanan === '' || $deskripsi === '' || $durasiMenit === '') {
        $error = 'Semua field layanan wajib diisi.';
    } elseif (!ctype_digit($durasiMenit) || (int) $durasiMenit <= 0) {
        $error = 'Durasi harus berupa angka lebih dari 0.';
    } else {
        if ($editId > 0) {
            $stmt = mysqli_prepare($conn, "UPDATE layanan SET nama_layanan=?, deskripsi=?, durasi_menit=?, aktif=? WHERE id=?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'ssiii', $namaLayanan, $deskripsi, $durasiMenit, $aktif, $editId);
                if (mysqli_stmt_execute($stmt)) {
                    $success = 'Data layanan berhasil diperbarui.';
                    $editData = null;
                } else {
                    $error = 'Gagal memperbarui data layanan.';
                }
            }
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO layanan (nama_layanan, deskripsi, durasi_menit, aktif) VALUES (?, ?, ?, ?)");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'ssii', $namaLayanan, $deskripsi, $durasiMenit, $aktif);
                if (mysqli_stmt_execute($stmt)) {
                    $success = 'Data layanan berhasil ditambahkan.';
                } else {
                    $error = 'Gagal menambahkan data layanan.';
                }
            }
        }
    }
}

if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $stmtEdit = mysqli_prepare($conn, "SELECT * FROM layanan WHERE id=?");
    if ($stmtEdit) {
        mysqli_stmt_bind_param($stmtEdit, 'i', $editId);
        mysqli_stmt_execute($stmtEdit);
        $resultEdit = mysqli_stmt_get_result($stmtEdit);
        $editData = $resultEdit ? mysqli_fetch_assoc($resultEdit) : null;
    }
}

$daftarLayanan = mysqli_query($conn, "SELECT * FROM layanan ORDER BY id DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Master Layanan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="mb-0">Master Layanan</h3>
            <small class="text-muted">Kelola data layanan yang dipakai pada sistem antrian.</small>
        </div>
        <div class="d-flex gap-2">
            <a href="Dashboard.php" class="btn btn-outline-secondary">Kembali</a>
            <a href="Logout.php" class="btn btn-danger">Logout</a>
        </div>
    </div>

    <?php if ($error !== '') { ?>
        <div class="alert alert-danger"><?= h($error); ?></div>
    <?php } ?>

    <?php if ($success !== '') { ?>
        <div class="alert alert-success"><?= h($success); ?></div>
    <?php } ?>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white">
            <strong><?= $editData ? 'Edit Layanan' : 'Tambah Layanan'; ?></strong>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="edit_id" value="<?= $editData ? (int) $editData['id'] : 0; ?>">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Nama Layanan</label>
                        <input type="text" name="nama_layanan" class="form-control" value="<?= h($editData['nama_layanan'] ?? ''); ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Durasi (Menit)</label>
                        <input type="number" name="durasi_menit" class="form-control" min="1" value="<?= h($editData['durasi_menit'] ?? ''); ?>">
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="aktif" id="aktif" <?= (!isset($editData) || ($editData && (int) $editData['aktif'] === 1)) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="aktif">Aktif</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="deskripsi" class="form-control" rows="3"><?= h($editData['deskripsi'] ?? ''); ?></textarea>
                    </div>
                </div>
                <div class="mt-3">
                    <button type="submit" name="save_layanan" class="btn btn-primary"><?= $editData ? 'Update' : 'Simpan'; ?></button>
                    <?php if ($editData) { ?>
                        <a href="admin.php" class="btn btn-outline-secondary">Batal</a>
                    <?php } ?>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <strong>Daftar Layanan</strong>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th width="70">ID</th>
                        <th>Nama Layanan</th>
                        <th>Deskripsi</th>
                        <th width="140">Durasi</th>
                        <th width="110">Status</th>
                        <th width="180">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($daftarLayanan && mysqli_num_rows($daftarLayanan) > 0) { ?>
                        <?php while ($row = mysqli_fetch_assoc($daftarLayanan)) { ?>
                            <tr>
                                <td><?= (int) $row['id']; ?></td>
                                <td><?= h($row['nama_layanan']); ?></td>
                                <td><?= h($row['deskripsi']); ?></td>
                                <td><?= (int) $row['durasi_menit']; ?> menit</td>
                                <td>
                                    <span class="badge <?= ((int) $row['aktif'] === 1) ? 'bg-success' : 'bg-secondary'; ?>">
                                        <?= ((int) $row['aktif'] === 1) ? 'Aktif' : 'Nonaktif'; ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="admin.php?edit=<?= (int) $row['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                    <a href="admin.php?delete=<?= (int) $row['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus layanan ini?')">Hapus</a>
                                </td>
                            </tr>
                        <?php } ?>
                    <?php } else { ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">Belum ada data layanan.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>