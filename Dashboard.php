<?php
require 'auth.php';
?>

<!DOCTYPE html>
<html>
<head>
<title>Dashboard</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>
<body>

<div class="container mt-5">

<h3>Selamat Datang,
<?= $_SESSION['nama']; ?>
</h3>

<p>Role :
<?= $_SESSION['role']; ?>
</p>

<a href="logout.php" class="btn btn-danger">
Logout
</a>

</div>

</body>
</html>