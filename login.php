
<?php
session_start();
require "koneksi.php";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = $_POST["username"] ?? "";
    $password = $_POST["password"] ?? "";

    $stmt = $pdo->prepare(
        "SELECT * FROM admin WHERE username = ?"
    );
    $stmt->execute([$username]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin && password_verify(
        $password,
        $admin["password"]
    )) {
        session_regenerate_id(true);
        $_SESSION["admin_id"] = $admin["id"];
        header("Location: admin.php");
        exit;
    }

    $error = "Username atau password salah!";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login Admin</title>
<style>
body {
    font-family: Arial;
    background:#ecfdf5;
    display:flex;
    justify-content:center;
    align-items:center;
    min-height:100vh;
}
form {
    background:white;
    padding:30px;
    width:320px;
    border-radius:15px;
    box-shadow:0 5px 20px #0002;
}
input,button {
    width:100%;
    padding:12px;
    margin-top:12px;
    box-sizing:border-box;
}
button {
    background:#047857;
    color:white;
    border:0;
    border-radius:6px;
    cursor:pointer;
}
.error {color:red;}
</style>
</head>
<body>

<form method="POST">
<h2>🔐 Login Admin</h2>

<input name="username"
placeholder="Username" required>

<input name="password"
type="password"
placeholder="Password" required>

<p class="error"><?= htmlspecialchars($error) ?></p>

<button type="submit">LOGIN</button>
</form>

</body>
</html>
