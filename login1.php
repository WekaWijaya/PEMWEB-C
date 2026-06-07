<?php
session_start();
require_once __DIR__ . '/auth/koneksi.php';

$error = "";

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if(empty($username) || empty($password)){
        $error = "Semua field wajib diisi";
    }else{

        $stmt = mysqli_prepare(
            $conn,
            "SELECT * FROM users WHERE username=?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "s",
            $username
        );

        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        if(mysqli_num_rows($result) > 0){

            $data = mysqli_fetch_assoc($result);

            if(password_verify($password,$data['password'])){

                $_SESSION['id'] = $data['id'];
                $_SESSION['nama'] = $data['nama'];
                $_SESSION['role'] = $data['role'];

                header("Location: Dashboard.php");
                exit;

            }else{
                $error = "Password salah";
            }

        }else{
            $error = "Username tidak ditemukan";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Login</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">

<div class="row justify-content-center">

<div class="col-md-4">

<div class="card">

<div class="card-header">
Login
</div>

<div class="card-body">

<?php if($error!=""){ ?>
<div class="alert alert-danger">
<?= $error ?>
</div>
<?php } ?>

<form method="POST">

<div class="mb-3">
<label>Username</label>
<input type="text" name="username" class="form-control" value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
</div>

<div class="mb-3">
<label>Password</label>
<input type="password" name="password" class="form-control">
</div>

<button type="submit" name="login" class="btn btn-primary">
Login
</button>

</form>

</div>
</div>
</div>
</div>
</div>

</body>
</html>