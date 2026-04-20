<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';

if (!(isModerator() || isAdmin())) {
    header(header: 'Location: index.php');
    exit;
}

$moderator_id = $_SESSION['user_id'];

$stmt = $mysqli->prepare("SELECT vrsta_drona_id FROM korisnik WHERE korisnik_id = ?");
$stmt->bind_param('i', $moderator_id);
$stmt->execute();
$stmt->bind_result($vrsta_drona_id);
$stmt->fetch();
$stmt->close();

$stmt = $mysqli->prepare("SELECT minKM, maxKM, cijenaPoKM FROM vrsta_drona WHERE vrsta_drona_id = ?");
$stmt->bind_param('i', $vrsta_drona_id);
$stmt->execute();
$stmt->bind_result($minKM, $maxKM, $cijenaPoKM);
$stmt->fetch();
$stmt->close();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dostava_id'])) {
    $dostava_id = (int) $_POST['dostava_id'];
    $dron_id = (int) $_POST['dron_id'];
    $datum = trim($_POST['datum_dostave'] ?? '');
    $vrijeme = trim($_POST['vrijeme_dostave'] ?? '');
    $dt = DateTime::createFromFormat('d.m.Y H:i:s', $datum . ' ' . $vrijeme);

    if ($dt === false) {
        $error = "Datum ili vrijeme nisu u ispravnom formatu (dd.mm.gggg i hh:mm:ss)!";
    } else {
        $datum_vrijeme_dostave = $dt->format('Y-m-d H:i:s');

        $stmt = $mysqli->prepare("SELECT dostavaKM, datum_vrijeme_zahtjeva FROM dostava WHERE dostava_id = ?");
        $stmt->bind_param('i', $dostava_id);
        $stmt->execute();
        $stmt->bind_result($dostavaKM, $datum_zahtjeva);
        $stmt->fetch();
        $stmt->close();

        $dt_zahtjeva = new DateTime($datum_zahtjeva);

        if ($dt <= $dt_zahtjeva) {
            $error = "Datum i vrijeme dostave moraju biti nakon datuma zahtjeva!";
        } else {
            $ukupna_cijena = $cijenaPoKM * $dostavaKM;
            $stmt = $mysqli->prepare("UPDATE dostava SET status=1, dron_id=?, datum_vrijeme_dostave=?, ukupna_cijena=? WHERE dostava_id=?");
            $stmt->bind_param('isdi', $dron_id, $datum_vrijeme_dostave, $ukupna_cijena, $dostava_id);

            if ($stmt->execute()) {
                $success = "Dostava je potvrđena!";
            } else {
                $error = "Greška pri potvrdi dostave: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dodaj_dron'])) {
    $naziv = trim($_POST['naziv'] ?? '');
    $slika = trim($_POST['poveznica_slika'] ?? '');

    if (!$naziv) {
        $error = "Naziv drona je obavezan!";
    } else {
        $stmt = $mysqli->prepare("SELECT COUNT(*) FROM dron WHERE naziv = ? AND vrsta_drona_id = ?");
        $stmt->bind_param('si', $naziv, $vrsta_drona_id);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();

        if ($count > 0) {
            $error = "Dron s tim nazivom već postoji!";
        } else {
            $stmt = $mysqli->prepare("INSERT INTO dron (naziv, poveznica_slika, vrsta_drona_id) VALUES (?, ?, ?)");
            $stmt->bind_param('ssi', $naziv, $slika, $vrsta_drona_id);
            if ($stmt->execute()) {
                $success = "Dron uspješno dodan!";
            } else {
                $error = "Greška: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['uredi_dron'])) {
    $dron_id = (int) $_POST['dron_id'];
    $novi_naziv = trim($_POST['novi_naziv'] ?? '');
    $nova_slika = trim($_POST['nova_poveznica_slika'] ?? '');

    if (!$novi_naziv) {
        $error = "Naziv drona je obavezan!";
    } else {
        $stmt = $mysqli->prepare("SELECT COUNT(*) FROM dron WHERE naziv = ? AND vrsta_drona_id = ? AND dron_id != ?");
        $stmt->bind_param('sii', $novi_naziv, $vrsta_drona_id, $dron_id);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();

        if ($count > 0) {
            $error = "Dron s tim nazivom već postoji!";
        } else {
            $stmt = $mysqli->prepare("UPDATE dron SET naziv = ?, poveznica_slika = ? WHERE dron_id = ?");
            $stmt->bind_param('ssi', $novi_naziv, $nova_slika, $dron_id);
            if ($stmt->execute()) {
                $success = "Dron je ažuriran!";
            } else {
                $error = "Greška: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}

$query = "SELECT * FROM dostava
          WHERE status = 0
            AND dostavaKM BETWEEN ? AND ?
          ORDER BY hitnost DESC, datum_vrijeme_zahtjeva ASC";
$stmt = $mysqli->prepare($query);
$stmt->bind_param('dd', $minKM, $maxKM);
$stmt->execute();
$result = $stmt->get_result();

$dronovi_upit = $mysqli->prepare("SELECT * FROM dron WHERE vrsta_drona_id = ?");
$dronovi_upit->bind_param('i', $vrsta_drona_id);
$dronovi_upit->execute();
$svi_dronovi = $dronovi_upit->get_result();
$dronovi_upit->close();
?>
<!DOCTYPE html>
<html>

<head>
    <title>Moderator - zahtjevi za dostavom</title>
    <link rel="stylesheet" href="css/stil.css">
</head>

<body>
    <?php include 'includes/header.php'; ?>
    <h2>Zahtjevi za dostavom za moju vrstu drona</h2>
    <?php if ($error): ?>
        <p style="color:red;"><?= $error ?></p><?php endif; ?>
    <?php if ($success): ?>
        <p style="color:green;"><?= $success ?></p><?php endif; ?>

    <table border="1">
        <tr>
            <th>Adresa polazišta</th>
            <th>Adresa dostave</th>
            <th>Opis pošiljke</th>
            <th>Težina (kg)</th>
            <th>Kilometri</th>
            <th>Hitno</th>
            <th>Napomene</th>
            <th>Datum i vrijeme zahtjeva</th>
            <th>Potvrdi dostavu</th>
        </tr>
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= $row['adresa_polazista'] ?></td>
                <td><?= $row['adresa_dostave'] ?></td>
                <td><?= $row['opis_posiljke'] ?></td>
                <td><?= $row['dostavaKG'] ?></td>
                <td><?= $row['dostavaKM'] ?></td>
                <td><?= $row['hitnost'] ? 'Da' : 'Ne' ?></td>
                <td><?= $row['napomene'] ?></td>
                <td>
                    <?php
                    $dt = new DateTime($row['datum_vrijeme_zahtjeva']);
                    echo $dt->format('d.m.Y H:i:s');
                    ?>
                </td>
                <td>
                    <form method="post" action="moderator.php">
                        <input type="hidden" name="dostava_id" value="<?= $row['dostava_id'] ?>">
                        <label>Dron:
                            <select name="dron_id" required>
                                <?php
                                $dronovi_za_select = $mysqli->query("SELECT dron_id, naziv FROM dron WHERE vrsta_drona_id = $vrsta_drona_id");
                                while ($dron = $dronovi_za_select->fetch_assoc()): ?>
                                    <option value="<?= $dron['dron_id'] ?>"><?= $dron['naziv'] ?></option>
                                <?php endwhile; ?>
                            </select>
                        </label><br>
                        <label>Datum dostave (dd.mm.gggg): <input type="text" name="datum_dostave"
                                pattern="\d{2}\.\d{2}\.\d{4}" placeholder="23.06.2025" required></label><br>
                        <label>Vrijeme dostave (hh:mm:ss): <input type="text" name="vrijeme_dostave"
                                pattern="\d{2}:\d{2}:\d{2}" placeholder="16:45:00" required></label><br>
                        <button type="submit">Potvrdi</button>
                    </form>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>

    <h3>Statistika kilometara po dronu</h3>
    <table border="1">
        <tr>
            <th>Dron</th>
            <th>Ukupno prijeđenih kilometara</th>
        </tr>
        <?php
        $stat = $mysqli->prepare("SELECT d.naziv, SUM(ds.dostavaKM) AS ukupno_km
                              FROM dron d
                              LEFT JOIN dostava ds ON d.dron_id = ds.dron_id
                              WHERE d.vrsta_drona_id = ? AND ds.status = 2
                              GROUP BY d.dron_id");
        $stat->bind_param('i', $vrsta_drona_id);
        $stat->execute();
        $r = $stat->get_result();
        while ($s = $r->fetch_assoc()): ?>
            <tr>
                <td><?= $s['naziv'] ?></td>
                <td><?= $s['ukupno_km'] !== null ? $s['ukupno_km'] : 0 ?></td>
            </tr>
        <?php endwhile;
        $stat->close();
        ?>
    </table>

    <h3>Upravljanje dronovima</h3>
    <form method="post" action="moderator.php">
        <input type="hidden" name="dodaj_dron" value="1">
        <label>Naziv drona: <input type="text" name="naziv" required></label><br>
        <label>Poveznica na sliku: <input type="text" name="poveznica_slika"></label><br>
        <button type="submit">Dodaj dron</button>
    </form>

    <table border="1">
        <tr>
            <th>Naziv</th>
            <th>Slika</th>
            <th>Akcije</th>
        </tr>
        <?php while ($dron = $svi_dronovi->fetch_assoc()): ?>
            <tr>
                <td><?= $dron['naziv'] ?></td>
                <td>
                    <?php if (!empty($dron['poveznica_slika'])): ?>
                        <img src="<?= $dron['poveznica_slika'] ?>" alt="Slika drona" style="height:40px;">
                    <?php else: ?>
                        Nema slike
                    <?php endif; ?>
                </td>
                <td>
                    <form method="post" action="moderator.php" style="display:inline;">
                        <input type="hidden" name="uredi_dron" value="1">
                        <input type="hidden" name="dron_id" value="<?= $dron['dron_id'] ?>">
                        <input type="text" name="novi_naziv" value="<?= $dron['naziv'] ?>" required>
                        <input type="text" name="nova_poveznica_slika" value="<?= $dron['poveznica_slika'] ?>">
                        <button type="submit">Ažuriraj</button>
                    </form>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>

    <?php include 'includes/footer.php'; ?>
</body>

</html>