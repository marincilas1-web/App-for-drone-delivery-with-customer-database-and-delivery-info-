<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';
?>
<!DOCTYPE html>
<html>

<head>
    <title>Dostava dronom</title>
    <link rel="stylesheet" href="css/stil.css">
</head>

<body>
    <?php include 'includes/header.php'; ?>
    <h2>Top 5 dronova s najviše dostava</h2>
    <table border="1">
        <tr>
            <th>Naziv drona</th>
            <th>Vrsta drona</th>
            <th>Broj dostava</th>
            <th>Cijena po km</th>
            <th>Slika</th>
        </tr>
        <?php
        $query = "SELECT d.naziv AS dron_naziv,
                v.naziv AS vrsta_naziv,
                v.cijenaPoKM,
                d.poveznica_slika,
                COUNT(ds.dostava_id) AS broj_dostava
            FROM dron d
            JOIN vrsta_drona v ON d.vrsta_drona_id = v.vrsta_drona_id
            LEFT JOIN dostava ds ON d.dron_id = ds.dron_id AND ds.status = 2
            GROUP BY d.dron_id
            ORDER BY broj_dostava DESC
            LIMIT 5
            ";
        $result = $mysqli->query($query);
        while ($row = $result->fetch_assoc()):
            ?>
            <tr>
                <td><?= $row['dron_naziv'] ?></td>
                <td><?= $row['vrsta_naziv'] ?></td>
                <td><?= (int) $row['broj_dostava'] ?></td>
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