<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';

$order = 'd.naziv';
if (isset($_GET['sort']) && $_GET['sort'] === 'cijena') {
    $order = 'v.cijenaPoKM';
}

$query = "SELECT d.naziv AS dron_naziv, v.naziv AS vrsta_naziv, v.cijenaPoKM, d.poveznica_slika
          FROM dron d
          JOIN vrsta_drona v ON d.vrsta_drona_id = v.vrsta_drona_id
          ORDER BY $order";

$result = $mysqli->query($query);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Svi dronovi</title>
    <link rel="stylesheet" href="css/stil.css">
</head>
<body>
<?php include 'includes/header.php'; ?>
<h2>Svi dronovi</h2>
<p>
    <a href="dronovi.php?sort=naziv">Sortiraj po nazivu</a> |
    <a href="dronovi.php?sort=cijena">Sortiraj po cijeni</a>
</p>
<table border="1">
    <tr>
        <th>Naziv drona</th>
        <th>Vrsta drona</th>
        <th>Cijena po km</th>
        <th>Slika</th>
    </tr>
    <?php while ($row = $result->fetch_assoc()): ?>
    <tr>
        <td><?= $row['dron_naziv'] ?></td>
        <td><?= $row['vrsta_naziv'] ?></td>
        <td><?= number_format($row['cijenaPoKM'], 2) ?> kn</td>
        <td>
            <?php if (!empty($row['poveznica_slika'])): ?>
                <img src="<?= $row['poveznica_slika'] ?>" alt="Slika drona" style="height:60px;">
            <?php else: ?>
                Nema slike
            <?php endif; ?>
        </td>
    </tr>
    <?php endwhile; ?>
</table>
<?php include 'includes/footer.php'; ?>
</body>
</html>
