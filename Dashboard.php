<?php
require 'auth.php';
require_once __DIR__ . '/auth/koneksi.php';

$totalLayanan = 0;
$totalAntrian = 0;
$totalMenunggu = 0;
$antrianSaya = 0;

$queryLayanan = mysqli_query($conn, "SELECT COUNT(*) AS total FROM layanan");
if ($queryLayanan) {
	$totalLayanan = (int) mysqli_fetch_assoc($queryLayanan)['total'];
}

$queryAntrian = mysqli_query($conn, "SELECT COUNT(*) AS total FROM antrian");
if ($queryAntrian) {
	$totalAntrian = (int) mysqli_fetch_assoc($queryAntrian)['total'];
}

$queryMenunggu = mysqli_query($conn, "SELECT COUNT(*) AS total FROM antrian WHERE status='Menunggu'");
if ($queryMenunggu) {
	$totalMenunggu = (int) mysqli_fetch_assoc($queryMenunggu)['total'];
}

$stmtSaya = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM antrian WHERE user_id=?");
if ($stmtSaya) {
	mysqli_stmt_bind_param($stmtSaya, "i", $_SESSION['id']);
	mysqli_stmt_execute($stmtSaya);
	$resultSaya = mysqli_stmt_get_result($stmtSaya);
	if ($resultSaya) {
		$antrianSaya = (int) mysqli_fetch_assoc($resultSaya)['total'];
	}
}

$roleLabel = $_SESSION['role'] === 'admin' ? 'Admin/Petugas' : 'User/Konsumen';
$roleInfo = $_SESSION['role'] === 'admin'
	? 'Anda dapat memantau semua antrian, mengubah status, dan mengelola data layanan.'
	: 'Anda dapat mengambil antrian dan melihat status antrian milik Anda.';
?>

<!DOCTYPE html>
<html>
<head>
<title>Dashboard</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
	background: linear-gradient(135deg, #f5f7fb 0%, #e8eef8 100%);
}
.hero-card {
	background: #ffffff;
	border: 0;
	box-shadow: 0 18px 40px rgba(20, 40, 80, 0.08);
}
.metric-card {
	border: 0;
	box-shadow: 0 10px 25px rgba(20, 40, 80, 0.08);
}
</style>

</head>
<body>

<div class="container mt-5">

<div class="card hero-card p-4 mb-4">
	<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
		<div>
			<h3 class="mb-1">Sistem Manajemen Antrian Layanan</h3>
			<p class="mb-0 text-muted">Selamat datang, <?= htmlspecialchars($_SESSION['nama']); ?>. Role Anda: <?= htmlspecialchars($roleLabel); ?>.</p>
		</div>
		<div class="d-flex gap-2">
			<a href="antrian.php" class="btn btn-primary"><?= $_SESSION['role'] === 'admin' ? 'Kelola Antrian' : 'Lihat Antrian Saya'; ?></a>
			<?php if ($_SESSION['role'] === 'admin') { ?>
				<a href="admin.php" class="btn btn-outline-primary">Master Layanan</a>
			<?php } ?>
			<a href="Logout.php" class="btn btn-danger">Logout</a>
		</div>
	</div>
</div>

<div class="row g-3 mb-4">
	<div class="col-md-3">
		<div class="card metric-card p-3">
			<small class="text-muted">Total Layanan</small>
			<h3 class="mb-0"><?= $totalLayanan; ?></h3>
		</div>
	</div>
	<div class="col-md-3">
		<div class="card metric-card p-3">
			<small class="text-muted">Total Antrian</small>
			<h3 class="mb-0"><?= $totalAntrian; ?></h3>
		</div>
	</div>
	<div class="col-md-3">
		<div class="card metric-card p-3">
			<small class="text-muted">Menunggu</small>
			<h3 class="mb-0"><?= $totalMenunggu; ?></h3>
		</div>
	</div>
	<div class="col-md-3">
		<div class="card metric-card p-3">
			<small class="text-muted">Antrian Saya</small>
			<h3 class="mb-0"><?= $antrianSaya; ?></h3>
		</div>
	</div>
</div>

<div class="card hero-card p-4">
	<h5 class="mb-3">Menu Cepat</h5>
	<div class="alert alert-light border mb-3">
		<strong>Peran aktif:</strong> <?= htmlspecialchars($roleLabel); ?><br>
		<span class="text-muted"><?= htmlspecialchars($roleInfo); ?></span>
	</div>
	<div class="row g-3">
		<div class="col-md-6">
			<div class="border rounded p-3 h-100 bg-light">
				<h6>Form Antrian</h6>
				<p class="text-muted mb-3">Tambahkan nomor antrian baru untuk layanan yang tersedia. User memakai ini untuk ambil antrian, admin memantau dan membantu bila diperlukan.</p>
				<a href="antrian.php" class="btn btn-sm btn-primary">Buka Form</a>
			</div>
		</div>
		<?php if ($_SESSION['role'] === 'admin') { ?>
			<div class="col-md-6">
				<div class="border rounded p-3 h-100 bg-light">
					<h6>Master Data</h6>
					<p class="text-muted mb-3">Kelola data layanan dan status antrian dari halaman admin. Menu ini hanya untuk admin/petugas.</p>
					<a href="admin.php" class="btn btn-sm btn-outline-primary">Buka Master Layanan</a>
				</div>
			</div>
		<?php } ?>
	</div>
</div>

</div>

</body>
</html>