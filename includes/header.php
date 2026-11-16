<?php
$navPrefix = $navPrefix ?? '';
$role = $user['role'] ?? null;
// Markerer siden brukeren står på, slik at menyen viser hvor man er.
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$navLink = static function (string $href, string $label) use ($navPrefix, $currentPage): string {
    $current = basename($href) === $currentPage ? ' aria-current="page"' : '';
    return '<a href="' . escape($navPrefix . $href) . '"' . $current . '>' . escape($label) . '</a>';
};
?>
<a class="skip-link" href="#innhold">Hopp til innholdet</a>
<header class="site-header">
    <div class="brand-block">
        <a class="brand" href="<?= escape($navPrefix . ($role === 'admin' ? 'admin.php' : 'index.php')) ?>" aria-label="Saklig – til forsiden">Saklig</a>
        <span class="brand-tagline">Kundeservice, rett på sak</span>
    </div>
    <nav aria-label="Hovedmeny">
        <?php if ($role === 'kunde'): ?>
            <?= $navLink('index.php', 'Opprett sak') ?>
            <?= $navLink('mine-saker.php', 'Mine saker') ?>
        <?php elseif ($role === 'admin'): ?>
            <?= $navLink('admin.php', 'Saksoversikt') ?>
        <?php else: ?>
            <?= $navLink('login.php', 'Logg inn') ?>
            <?= $navLink('registration/register.php', 'Registrer deg') ?>
        <?php endif; ?>
        <?php if (!empty($user)): ?>
            <span class="user-chip">
                <span class="avatar" aria-hidden="true"><?= escape(mb_substr($user['name'], 0, 1)) ?></span>
                <span><?= escape($user['name']) ?> <span class="role">· <?= escape($user['role']) ?></span></span>
            </span>
            <form method="post" action="<?= escape($navPrefix) ?>logout.php">
                <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf'] ?? '') ?>">
                <button type="submit" class="quiet">Logg ut</button>
            </form>
        <?php endif; ?>
    </nav>
</header>
