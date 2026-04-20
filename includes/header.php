<?php
require_once __DIR__ . '/auth.php';
?>
<header>
    <nav>
        <a href="index.php">Početna</a>
        <a href="o_autoru.html">O autoru</a>
        <?php if (isLoggedIn()): ?>
            <a href="dronovi.php">Dronovi</a>
            <a href="moje_dostave.php">Moje dostave</a>
            <a href="nova_dostava.php">Nova dostava</a>
            <?php if (isModerator()): ?>
                <a href="moderator.php">Moderator</a>
            <?php endif; ?>
            <?php if (isAdmin()): ?>
                <a href="moderator.php">Moderator</a>
                <a href="admin.php">Admin</a>
            <?php endif; ?>
            <a href="logout.php">Odjava (<?= $_SESSION['username'] ?>)</a>
        <?php else: ?>
            <a href="login.php">Prijava</a>
        <?php endif; ?>
    </nav>
    <hr>
</header>