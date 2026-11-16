<?php // Felles sidepanel; prefikset gjør lenkene riktige også fra registration/.
$navPrefix = $navPrefix ?? ''; ?>
<a class="skip-link" href="#innhold">Hopp til innholdet</a>
<header class="auth-panel">
    <a class="brand" href="<?= escape($navPrefix) ?>login.php" aria-label="Saklig – til innlogging">Saklig</a>
    <span class="auth-panel-mark" aria-hidden="true">S</span>
    <div class="auth-panel-text">
        <p class="auth-panel-title">Kundeservice, rett på sak.</p>
        <p>Send inn en henvendelse, få svar fra support og følg statusen – alt på ett sted.</p>
    </div>
</header>
