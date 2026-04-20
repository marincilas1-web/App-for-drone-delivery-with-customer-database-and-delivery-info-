<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $korime = trim($_POST['korime'] ?? '');
    $lozinka = trim($_POST['lozinka'] ?? '');

    $stmt = $mysqli->prepare("SELECT korisnik_id, korime, lozinka, tip_korisnika_id FROM korisnik WHERE korime = ?");
    $stmt->bind_param('s', $korime);
    $stmt->execute();
    $stmt->bind_result($id, $db_korime, $db_lozinka, $tip);
    if ($stmt->fetch() && $lozinka === $db_lozinka) {
        $_SESSION['user_id'] = $id;
        $_SESSION['user_role'] = $tip;
        $_SESSION['username'] = $db_korime;
        header('Location: index.php');
        exit;
    } else {
        $error = 'Neispravno korisničko ime ili lozinka!';
    }
    $stmt->close();
}

?>
<!DOCTYPE html>
<html>

<head>
    <title>Prijava</title>
    <link rel="stylesheet" href="css/stil.css">
</head>

<body>
    <?php include 'includes/header.php'; ?>
    <h2>Prijava</h2>
    <?php if ($error): ?>
        <p style="color:red;"><?= $error ?></p><?php endif; ?>
    <form method="post" action="login.php">
        <label>Korisničko ime: <input type="text" name="korime" required></label><br>
        <label>Lozinka: <input type="password" name="lozinka" required></label><br>
        <button type="submit">Prijavi se</button>
    </form>
    <?php include 'includes/footer.php'; ?>
</body>

</html>