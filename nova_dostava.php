<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $adresa_polazista = trim($_POST['adresa_polazista'] ?? '');
    $adresa_dostave = trim($_POST['adresa_dostave'] ?? '');
    $opis_posiljke = trim($_POST['opis_posiljke'] ?? '');
    $dostavaKG = floatval($_POST['dostavaKG'] ?? 0);
    $dostavaKM = floatval($_POST['dostavaKM'] ?? 0);
    $hitnost = isset($_POST['hitnost']) ? 1 : 0;
    $napomene = trim($_POST['napomene'] ?? '');

    if (
        !$adresa_polazista || !$adresa_dostave || !$opis_posiljke ||
        $dostavaKG <= 0 || $dostavaKM <= 0
    ) {
        $error = "Sva polja osim napomene su obavezna, težina i kilometri moraju biti veći od 0.";
    } else {
        $dt = new DateTime();
        $datum_vrijeme_zahtjeva = $dt->format('Y-m-d H:i:s');

        $stmt = $mysqli->prepare("INSERT INTO dostava (korisnik_id, adresa_polazista, adresa_dostave, opis_posiljke, dostavaKG, dostavaKM, hitnost, napomene, datum_vrijeme_zahtjeva, status)
                                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0)");
        $stmt->bind_param(
            'isssddiss',
            $_SESSION['user_id'],
            $adresa_polazista,
            $adresa_dostave,
            $opis_posiljke,
            $dostavaKG,
            $dostavaKM,
            $hitnost,
            $napomene,
            $datum_vrijeme_zahtjeva
        );
        if ($stmt->execute()) {
            $success = "Zahtjev za dostavu je uspješno poslan! Datum: $datum_vrijeme_zahtjeva";
        } else {
            $error = "Greška pri unosu u bazu: " . $stmt->error;
        }
        $stmt->close();

    }
}
?>
<!DOCTYPE html>
<html>

<head>
    <title>Nova dostava</title>
    <link rel="stylesheet" href="css/stil.css">
</head>

<body>
    <?php include 'includes/header.php'; ?>
    <h2>Kreiraj novu dostavu</h2>
    <?php if ($error): ?>
        <p style="color:red;"><?= $error ?></p><?php endif; ?>
    <?php if ($success): ?>
        <p style="color:green;"><?= $success ?></p><?php endif; ?>
    <form method="post" action="nova_dostava.php" class="forma">
        <label>Adresa polazišta: <input type="text" name="adresa_polazista" required></label>
        <label>Adresa dostave: <input type="text" name="adresa_dostave" required></label>
        <label>Kratki opis pošiljke: <input type="text" name="opis_posiljke" required></label>
        <label>Težina pošiljke (kg): <input type="number" step="0.01" name="dostavaKG" required></label>
        <label>Kilometri: <input type="number" step="0.01" name="dostavaKM" required></label>
        <label>Hitno: <input type="checkbox" name="hitnost" value="1"></label>
        <label>Dodatna napomena: <input type="text" name="napomene"></label>
        <button type="submit">Pošalji zahtjev</button>
    </form>
    <?php include 'includes/footer.php'; ?>
</body>

</html>