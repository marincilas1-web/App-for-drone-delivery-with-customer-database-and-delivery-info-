<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

if (isset($_GET['izvrsi']) && is_numeric($_GET['izvrsi'])) {
    $dostava_id = (int) $_GET['izvrsi'];

    $stmt = $mysqli->prepare("SELECT dostava_id FROM dostava WHERE dostava_id = ? AND korisnik_id = ? AND status = 1");
    $stmt->bind_param('ii', $dostava_id, $user_id);
    $stmt->execute();
    $result_check = $stmt->get_result();

    if ($result_check->num_rows > 0) {
        $stmt = $mysqli->prepare("UPDATE dostava SET status = 2 WHERE dostava_id = ? AND korisnik_id = ?");
        $stmt->bind_param('ii', $dostava_id, $user_id);

        if ($stmt->execute()) {
            $success = 'Dostava je uspješno označena kao izvršena!';
        } else {
            $error = 'Greška pri ažuriranju dostave.';
        }
    } else {
        $error = 'Neispravna dostava ili nemate dozvolu.';
    }
    $stmt->close();

    header('Location: moje_dostave.php');
    exit;
}

$od_datum = trim($_GET['od_datum'] ?? '');
$od_vrijeme = trim($_GET['od_vrijeme'] ?? '');
$do_datum = trim($_GET['do_datum'] ?? '');
$do_vrijeme = trim($_GET['do_vrijeme'] ?? '');

$sql = "SELECT * FROM dostava WHERE korisnik_id = ?";
$params = [$user_id];
$types = 'i';

$od_dt = null;
$do_dt = null;

if ($od_datum) {
    $od_dt = DateTime::createFromFormat('d.m.Y H:i:s', $od_datum . ' ' . ($od_vrijeme ?: '00:00:00'));
    if ($od_dt) {
        $sql .= " AND datum_vrijeme_zahtjeva >= ?";
        $params[] = $od_dt->format('Y-m-d H:i:s');
        $types .= 's';
    }
} else {
    $od_vrijeme = '';
}

if ($do_datum) {
    $do_dt = DateTime::createFromFormat('d.m.Y H:i:s', $do_datum . ' ' . ($do_vrijeme ?: '23:59:59'));
    if ($do_dt) {
        $sql .= " AND datum_vrijeme_zahtjeva <= ?";
        $params[] = $do_dt->format('Y-m-d H:i:s');
        $types .= 's';
    }
} else {
    $do_vrijeme = '';
}

if ($od_dt && $do_dt && $od_dt > $do_dt) {
    $error = '"Od" vrijeme ne može biti nakon "Do" vremena.';
}


$sql .= " ORDER BY datum_vrijeme_zahtjeva DESC";

$stmt = $mysqli->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html>

<head>
    <title>Moje dostave</title>
    <link rel="stylesheet" href="css/stil.css">
</head>

<body>
    <?php include 'includes/header.php'; ?>
    <h2>Moje dostave</h2>
    <?php if ($error): ?>
        <p style="color:red;"><?= $error ?></p><?php endif; ?>
    <?php if ($success): ?>
        <p style="color:green;"><?= $success ?></p><?php endif; ?>

    <form method="get" action="moje_dostave.php">
        <fieldset class="forma">
            <legend>Filtriraj po datumu i vremenu zahtjeva</legend>
            <label>Od datuma (dd.mm.gggg):
                <input type="text" name="od_datum" value="<?= htmlspecialchars($od_datum) ?>"
                    pattern="\d{2}\.\d{2}\.\d{4}">
            </label>
            <label>Od vremena (hh:mm:ss):
                <input type="text" name="od_vrijeme" value="<?= htmlspecialchars($od_vrijeme) ?>"
                    pattern="\d{2}:\d{2}:\d{2}">
            </label>
            <br />
            <label>Do datuma (dd.mm.gggg):
                <input type="text" name="do_datum" value="<?= htmlspecialchars($do_datum) ?>"
                    pattern="\d{2}\.\d{2}\.\d{4}">
            </label>
            <label>Do vremena (hh:mm:ss):
                <input type="text" name="do_vrijeme" value="<?= htmlspecialchars($do_vrijeme) ?>"
                    pattern="\d{2}:\d{2}:\d{2}">
            </label>
        </fieldset>
        <button type="submit">Prikaži</button>
        <a href="moje_dostave.php">Ponovno učitaj</a>
    </form>


    <table border="1">
        <tr>
            <th>Adresa polazišta</th>
            <th>Adresa dostave</th>
            <th>Opis pošiljke</th>
            <th>Težina (kg)</th>
            <th>Kilometri</th>
            <th>Hitno</th>
            <th>Napomene</th>
            <th>Datum zahtjeva</th>
            <th>Vrijeme zahtjeva</th>
            <th>Datum dostave</th>
            <th>Vrijeme dostave</th>
            <th>Status</th>
            <th>Ukupna cijena</th>
            <th>Akcija</th>
        </tr>
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr class="<?php
            if ($row['status'] == 0)
                echo 'nije-potvrdeno';
            elseif ($row['status'] == 1)
                echo 'potvrdeno';
            elseif ($row['status'] == 2)
                echo 'dostavljeno';
            ?>">
                <td><?= $row['adresa_polazista'] ?></td>
                <td><?= $row['adresa_dostave'] ?></td>
                <td><?= $row['opis_posiljke'] ?></td>
                <td><?= $row['dostavaKG'] ?></td>
                <td><?= $row['dostavaKM'] ?></td>
                <td><?= $row['hitnost'] ? 'Da' : 'Ne' ?></td>
                <td><?= $row['napomene'] ?></td>
                <td>
                    <?php
                    if ($row['datum_vrijeme_zahtjeva']) {
                        $dt = new DateTime($row['datum_vrijeme_zahtjeva']);
                        echo $dt->format('d.m.Y');
                    }
                    ?>
                </td>
                <td>
                    <?php
                    if ($row['datum_vrijeme_zahtjeva']) {
                        $dt = new DateTime($row['datum_vrijeme_zahtjeva']);
                        echo $dt->format('H:i:s');
                    }
                    ?>
                </td>
                <td>
                    <?php
                    if ($row['datum_vrijeme_dostave']) {
                        $dt = new DateTime($row['datum_vrijeme_dostave']);
                        echo $dt->format('d.m.Y');
                    }
                    ?>
                </td>
                <td>
                    <?php
                    if ($row['datum_vrijeme_dostave']) {
                        $dt = new DateTime($row['datum_vrijeme_dostave']);
                        echo $dt->format('H:i:s');
                    }
                    ?>
                </td>
                <td>
                    <?php
                    switch ($row['status']) {
                        case 0:
                            echo "Nije potvrđeno";
                            break;
                        case 1:
                            echo "Potvrđeno i čeka dostavu";
                            break;
                        case 2:
                            echo "Dostavljeno";
                            break;
                        default:
                            echo "Nepoznato";
                    }
                    ?>
                </td>
                <td><?= $row['ukupna_cijena'] !== null ? number_format($row['ukupna_cijena'], 2) . " kn" : "/" ?></td>
                <td>
                    <?php
                    if ($row['status'] == 1 && $row['datum_vrijeme_dostave']) {
                        $trenutni = strtotime(date("Y-m-d H:i:s"));
                        $ciljni = strtotime($row['datum_vrijeme_dostave']);

                        if ($trenutni > $ciljni) {
                            echo '<a href="moje_dostave.php?izvrsi=' . $row['dostava_id'] . '">Označi kao izvršenu</a>';
                        }
                    }
                    ?>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>
    <?php include 'includes/footer.php'; ?>
</body>

</html>