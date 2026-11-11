<header class="site-header"> 
    <h2><a href="<?= (($user['role'] ?? null) === 'admin') ? 'admin.php' : 'index.php' ?>">Saklig</a></h2>
    <nav aria-label="Hovedmeny">
        <?php if (($user['role'] ?? null) === 'kunde'): ?>
            <a href="index.php">Opprett sak</a>
            <a href="mine-saker.php">Mine saker</a>
        <?php elseif (($user['role'] ?? null) === 'admin'): ?>
            <a href="admin.php">Admin</a>
        <?php else: ?>
            <a href="login.php">Logg inn</a>
        <?php endif; ?>
        <?php if (!empty($user)): ?>
            <span><?= escape($user['name']) ?> (<?= escape($user['role']) ?>)</span>
            <form method="post" action="logout.php">
                <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf'] ?? '') ?>">
                <button type="submit">Logg ut</button>
            </form>
        <?php endif; ?>
    </nav>
    <hr>
</header>

