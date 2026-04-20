<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';

if (!isAdmin()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['novi_korisnik'])) {
    $korime = trim($_POST['korime'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $lozinka = trim($_POST['lozinka'] ?? '');
    $ime = trim($_POST['ime'] ?? '');
    $prezime = trim($_POST['prezime'] ?? '');
    $tip_korisnika_id = (int) ($_POST['tip_korisnika_id'] ?? 0);
    $vrsta_drona_id = isset($_POST['vrsta_drona_id']) && $_POST['vrsta_drona_id'] !== '' ? (int) $_POST['vrsta_drona_id'] : null;

    if (!$korime || !$email || !$lozinka || !$ime || !$prezime) {
        $error = "Sva polja su obavezna!";
    } elseif (($tip_korisnika_id == 0 || $tip_korisnika_id == 1) && !$vrsta_drona_id) {
        $error = "Za admina ili moderatora mora biti izabrana vrsta drona!";
    } elseif ($tip_korisnika_id == 2 && $vrsta_drona_id) {
        $error = "Za običnog korisnika ne smije biti odabrana vrsta drona!";
    } else {
        $stmt = $mysqli->prepare("SELECT COUNT(*) FROM korisnik WHERE korime = ? OR email = ?");
        $stmt->bind_param('ss', $korime, $email);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();

        if ($count > 0) {
            $error = "Korisnik s tim korisničkim imenom ili e-mailom već postoji!";
        } else {
            $stmt = $mysqli->prepare("INSERT INTO korisnik (korime, email, lozinka, ime, prezime, tip_korisnika_id, vrsta_drona_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('ssssssi', $korime, $email, $lozinka, $ime, $prezime, $tip_korisnika_id, $vrsta_drona_id);
            if ($stmt->execute()) {
                $success = "Korisnik dodan!";
            } else {
                $error = "Greška: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nova_vrsta'])) {
    $naziv = trim($_POST['naziv'] ?? '');
    $minKM = floatval($_POST['minKM'] ?? 0);
    $maxKM = floatval($_POST['maxKM'] ?? 0);
    $cijenaPoKM = floatval($_POST['cijenaPoKM'] ?? 0);

    if (!$naziv || $minKM < 0 || $maxKM <= 0 || $cijenaPoKM <= 0) {
        $error = "Sva polja su obavezna i vrijednosti moraju biti pozitivne!";
    } elseif ($minKM >= $maxKM) {
        $error = "Min KM mora biti manji od max KM!";
    } else {
        $stmt = $mysqli->prepare("SELECT COUNT(*) FROM vrsta_drona WHERE naziv = ?");
        $stmt->bind_param('s', $naziv);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();

        if ($count > 0) {
            $error = "Vrsta drona s tim nazivom već postoji!";
        } else {
            $stmt = $mysqli->prepare("INSERT INTO vrsta_drona (naziv, minKM, maxKM, cijenaPoKM) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('sddd', $naziv, $minKM, $maxKM, $cijenaPoKM);
            if ($stmt->execute()) {
                $success = "Vrsta drona dodana!";
            } else {
                $error = "Greška: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['uredi_korisnika'])) {
    $korisnik_id = (int) $_POST['korisnik_id'];
    $korime = trim($_POST['korime'] ?? '');
    $lozinka = trim($_POST['lozinka'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $ime = trim($_POST['ime'] ?? '');
    $prezime = trim($_POST['prezime'] ?? '');
    $tip_korisnika_id = (int) $_POST['tip_korisnika_id'];
    $vrsta_drona_id = !empty($_POST['vrsta_drona_id']) ? (int) $_POST['vrsta_drona_id'] : null;

    if (!$korime || !$lozinka || !$email || !$ime || !$prezime) {
        $error = "Sva polja su obavezna!";
    } else {
        $stmt = $mysqli->prepare("SELECT COUNT(*) FROM korisnik WHERE (korime=? OR email=?) AND korisnik_id != ?");
        $stmt->bind_param('ssi', $korime, $email, $korisnik_id);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();

        if ($count > 0) {
            $error = "Korisničko ime ili email već postoji!";
        } elseif ($tip_korisnika_id != 2 && !$vrsta_drona_id) {
            $error = "Nije izabrana vrsta drona!";
        } else {
            if ($tip_korisnika_id == 2) {
                $vrsta_drona_id = NULL;
            }

            $stmt = $mysqli->prepare("UPDATE korisnik 
                SET korime=?, lozinka=?, email=?, ime=?, prezime=?, tip_korisnika_id=?, vrsta_drona_id=? 
                WHERE korisnik_id=?");
            $stmt->bind_param('ssssssii', $korime, $lozinka, $email, $ime, $prezime, $tip_korisnika_id, $vrsta_drona_id, $korisnik_id);
            if ($stmt->execute()) {
                $success = "Korisnik ažuriran!";
            } else {
                $error = "Greška: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['uredi_vrstu'])) {
    $vrsta_drona_id = (int) $_POST['vrsta_drona_id'];
    $naziv = trim($_POST['naziv'] ?? '');
    $minKM = floatval($_POST['minKM'] ?? 0);
    $maxKM = floatval($_POST['maxKM'] ?? 0);
    $cijenaPoKM = floatval($_POST['cijenaPoKM'] ?? 0);

    if (!$naziv || $minKM < 0 || $maxKM <= 0 || $cijenaPoKM <= 0) {
        $error = "Sva polja su obavezna i moraju biti pozitivna!";
    } elseif ($minKM >= $maxKM) {
        $error = "Min KM mora biti manji od max KM!";
    } else {
        $stmt = $mysqli->prepare("SELECT COUNT(*) FROM vrsta_drona WHERE naziv = ? AND vrsta_drona_id != ?");
        $stmt->bind_param('si', $naziv, $vrsta_drona_id);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();

        if ($count > 0) {
            $error = "Vrsta drona s tim nazivom već postoji!";
        } else {
            $stmt = $mysqli->prepare("UPDATE vrsta_drona SET naziv=?, minKM=?, maxKM=?, cijenaPoKM=? WHERE vrsta_drona_id=?");
            $stmt->bind_param('sdddi', $naziv, $minKM, $maxKM, $cijenaPoKM, $vrsta_drona_id);
            if ($stmt->execute()) {
                $success = "Vrsta drona ažurirana!";
            } else {
                $error = "Greška: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}

$tipovi = $mysqli->query("SELECT * FROM tip_korisnika");
$vrste = $mysqli->query("SELECT * FROM vrsta_drona");

$korisnici = $mysqli->query("SELECT k.*, t.naziv AS tip_naziv, v.naziv AS vrsta_naziv
                             FROM korisnik k
                             LEFT JOIN tip_korisnika t ON k.tip_korisnika_id = t.tip_korisnika_id
                             LEFT JOIN vrsta_drona v ON k.vrsta_drona_id = v.vrsta_drona_id");

$sve_vrste = $mysqli->query("SELECT * FROM vrsta_drona");
?>

<!DOCTYPE html>
<html>

<head>
    <title>Admin panel</title>
    <link rel="stylesheet" href="css/stil.css">
</head>

<body>
    <?php include 'includes/header.php'; ?>
    <h2>Admin panel</h2>
    <?php if ($error): ?>
        <p style="color:red;"><?= $error ?></p><?php endif; ?>
    <?php if ($success): ?>
        <p style="color:green;"><?= $success ?></p><?php endif; ?>


    <h3>Dodaj korisnika</h3>
    <form method="post" action="admin.php" class="forma">
        <input type="hidden" name="novi_korisnik" value="1">

        <label>Korisničko ime:
            <input type="text" name="korime" required>
        </label>

        <label>Email:
            <input type="email" name="email" required>
        </label>

        <label>Lozinka:
            <input type="password" name="lozinka" required>
        </label>

        <label>Ime:
            <input type="text" name="ime" required>
        </label>

        <label>Prezime:
            <input type="text" name="prezime" required>
        </label>

        <label>Tip korisnika:
            <select name="tip_korisnika_id" id="tip_korisnika" required>
                <?php
                $tipovi2 = $mysqli->query("SELECT * FROM tip_korisnika");
                while ($t = $tipovi2->fetch_assoc()): ?>
                    <option value="<?= $t['tip_korisnika_id'] ?>"><?= $t['naziv'] ?></option>
                <?php endwhile; ?>
            </select>
        </label>

        <label id="vrsta_drona_label">Vrsta drona:
            <select name="vrsta_drona_id" id="vrsta_drona">
                <option value="">---</option>
                <?php
                $vrste2 = $mysqli->query("SELECT * FROM vrsta_drona");
                while ($v = $vrste2->fetch_assoc()): ?>
                    <option value="<?= $v['vrsta_drona_id'] ?>"><?= $v['naziv'] ?></option>
                <?php endwhile; ?>
            </select>
        </label>

        <button type="submit">Dodaj korisnika</button>
    </form>


    <h3>Dodaj vrstu drona</h3>
    <form method="post" action="admin.php" class="forma">
        <input type="hidden" name="nova_vrsta" value="1">
        <label>Naziv vrste: <input type="text" name="naziv" required></label>
        <label>Min KM: <input type="number" step="0.01" name="minKM" required></label>
        <label>Max KM: <input type="number" step="0.01" name="maxKM" required></label>
        <label>Cijena po KM: <input type="number" step="0.01" name="cijenaPoKM" required></label>
        <button type="submit">Dodaj vrstu drona</button>
    </form>

    <h3>Svi korisnici</h3>
    <table border="1">
        <tr>
            <th>ID</th>
            <th>Korisničko ime</th>
            <th>E-mail</th>
            <th>Lozinka</th>
            <th>Ime</th>
            <th>Prezime</th>
            <th>Tip korisnika</th>
            <th>Vrsta drona (ako je moderator)</th>
            <th>Uredi</th>
        </tr>
        <?php while ($k = $korisnici->fetch_assoc()): ?>
            <tr>
                <form method="post" action="admin.php">
                    <td><?= $k['korisnik_id'] ?></td>
                    <td>
                        <input type="hidden" name="korisnik_id" value="<?= $k['korisnik_id'] ?>">
                        <input type="text" name="korime" value="<?= htmlspecialchars($k['korime']) ?>" required>
                    </td>
                    <td>
                        <input type="email" name="email" value="<?= htmlspecialchars($k['email']) ?>" required>
                    </td>
                    <td>
                        <input type="password" name="lozinka" value="<?= htmlspecialchars($k['lozinka']) ?>" required>
                    </td>
                    <td>
                        <input type="text" name="ime" value="<?= htmlspecialchars($k['ime']) ?>" required>
                    </td>
                    <td>
                        <input type="text" name="prezime" value="<?= htmlspecialchars($k['prezime']) ?>" required>
                    </td>
                    <td>
                        <select name="tip_korisnika_id" required>
                            <?php
                            $tipovi3 = $mysqli->query("SELECT * FROM tip_korisnika");
                            while ($t = $tipovi3->fetch_assoc()): ?>
                                <option value="<?= $t['tip_korisnika_id'] ?>" <?= $k['tip_korisnika_id'] == $t['tip_korisnika_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($t['naziv']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </td>
                    <td>
                        <select name="vrsta_drona_id">
                            <option value="">---</option>
                            <?php
                            $vrste3 = $mysqli->query("SELECT * FROM vrsta_drona");
                            while ($v = $vrste3->fetch_assoc()): ?>
                                <option value="<?= $v['vrsta_drona_id'] ?>" <?= $k['vrsta_drona_id'] == $v['vrsta_drona_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($v['naziv']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </td>
                    <td>
                        <button type="submit" name="uredi_korisnika" value="1">Ažuriraj</button>
                    </td>
                </form>
            </tr>
        <?php endwhile; ?>
    </table>



    <h3>Sve vrste dronova</h3>
    <table border="1">
        <tr>
            <th>Naziv vrste</th>
            <th>Min KM</th>
            <th>Max KM</th>
            <th>Cijena po KM</th>
            <th>Uredi</th>
        </tr>
        <?php while ($v = $sve_vrste->fetch_assoc()): ?>
            <tr>
                <form method="post" action="admin.php">
                    <td>
                        <input type="hidden" name="vrsta_drona_id" value="<?= $v['vrsta_drona_id'] ?>">
                        <input type="text" name="naziv" value="<?= $v['naziv'] ?>" required>
                    </td>
                    <td><input type="number" step="0.01" name="minKM" value="<?= $v['minKM'] ?>" required></td>
                    <td><input type="number" step="0.01" name="maxKM" value="<?= $v['maxKM'] ?>" required></td>
                    <td><input type="number" step="0.01" name="cijenaPoKM" value="<?= $v['cijenaPoKM'] ?>" required></td>
                    <td>
                        <button type="submit" name="uredi_vrstu" value="1">Ažuriraj</button>
                    </td>
                </form>
            </tr>
        <?php endwhile; ?>
    </table>

    <?php include 'includes/footer.php'; ?>
</body>

</html>