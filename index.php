<?php
// Kundens forside: skjema for å sende inn en ny sak.
// Behandlingen av skjemaet (CSRF, validering, lagring og redirect) ligger i includes/create-ticket.php.
require __DIR__ . '/includes/create-ticket.php'; ?>

<!DOCTYPE html>
<html lang="nb">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Opprett sak · Saklig</title>
    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>
<body>
<?php include __DIR__ . '/includes/header.php'; ?>
    <main class="container" id="innhold">
        <section class="project-info">
            <p class="eyebrow">Saklig kundeservice</p>
            <h1>Hva kan vi hjelpe deg med?</h1>
            <p class="lead">Send inn en henvendelse og følg svar og status under Mine saker.</p>
        </section>

        <div class="split">
        <section class="box form-box">
            <h2>Send inn en henvendelse</h2>
            <?php if ($errors): ?>
                <div class="notice error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= escape($error) ?></li><?php endforeach; ?></ul></div>
                <p>Rett feltene og send på nytt. Velg eventuelt vedlegget på nytt.</p>
            <?php endif; ?>
            <form action="index.php" method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
                <label for="navn">Navn</label>
                <input id="navn" type="text" name="navn" required minlength="2" maxlength="100" autocomplete="name" value="<?= escape($values['navn']) ?>">

                <label for="epost">E-post</label>
                <input id="epost" type="email" name="epost" required maxlength="254" autocomplete="email" value="<?= escape($values['epost']) ?>">

                <label for="kategori">Kategori</label>
                <select id="kategori" name="kategori" required>
                    <option value="">Velg kategori</option>
                    <?php foreach (($categories ?? []) as $key => $label): ?>
                        <option value="<?= escape($key) ?>" <?= $values['kategori'] === $key ? 'selected' : '' ?>><?= escape($label) ?></option>
                    <?php endforeach; ?>
                </select>

                <label for="emne">Emne</label>
                <input id="emne" type="text" name="emne" required minlength="3" maxlength="150" value="<?= escape($values['emne']) ?>">

                <label for="beskrivelse">Beskrivelse</label>
                <textarea id="beskrivelse" name="beskrivelse" rows="5" required minlength="10" maxlength="5000"><?= escape($values['beskrivelse']) ?></textarea>

                <label for="vedlegg">Vedlegg <span class="optional">(valgfritt)</span></label>
                <p id="filhjelp" class="hint">PDF, JPG eller PNG. Maksimalt 2 MB.</p>
                <input id="vedlegg" type="file" name="vedlegg" accept=".pdf,.jpg,.jpeg,.png" aria-describedby="filhjelp">

                <button type="submit" name="submit">Send inn henvendelse</button>
            </form>
        </section>

        <?php // Kort forklaring av saksgangen, slik at kunden vet hva som skjer etter innsending. ?>
        <aside class="box" aria-labelledby="slik-fungerer-det">
            <h2 id="slik-fungerer-det">Slik fungerer det</h2>
            <ol class="steps">
                <li><strong>Send inn</strong><span>Beskriv saken så konkret du kan, og legg ved et bilde eller en PDF om det hjelper.</span></li>
                <li><strong>Vi behandler saken</strong><span>En supportbehandler tar saken og svarer deg.</span></li>
                <li><strong>Følg med</strong><span>Svar og status finner du under <a href="mine-saker.php">Mine saker</a>.</span></li>
            </ol>
        </aside>
        </div>
    </main>
</body>
</html>
