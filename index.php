<?php require __DIR__ . '/create-ticket.php'; ?>

<!DOCTYPE html>
<html lang="nb">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Opprett sak · Saklig</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include __DIR__ . '/includes/header.php'; ?>
    <main class="container">
        <section class="project-info">
            <h1>Kundeservice</h1>
            <p>Send inn en henvendelse og følg svar og status under Mine saker.</p>
        </section>

        <section class="box form-box">
            <h2>Send inn en henvendelse</h2>
            <?php if ($errors): ?>
                <div class="notice error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= escape($error) ?></li><?php endforeach; ?></ul></div>
                <p>Rett feltene og send på nytt. Velg eventuelt vedlegget på nytt.</p>
            <?php endif; ?>
            <form action="index.php" method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
                <label for="navn">Navn</label><br>
                <input id="navn" type="text" name="navn" required minlength="2" maxlength="100" autocomplete="name" value="<?= escape($values['navn']) ?>"><br>

                <label for="epost">E-post</label><br>
                <input id="epost" type="email" name="epost" required maxlength="254" autocomplete="email" value="<?= escape($values['epost']) ?>"><br>

                <label for="kategori">Kategori</label><br>
                <select id="kategori" name="kategori" required>
                    <option value="">Velg kategori</option>
                    <?php foreach (($categories ?? []) as $key => $label): ?>
                        <option value="<?= escape($key) ?>" <?= $values['kategori'] === $key ? 'selected' : '' ?>><?= escape($label) ?></option>
                    <?php endforeach; ?>
                </select><br>

                <label for="emne">Emne</label><br>
                <input id="emne" type="text" name="emne" required minlength="3" maxlength="150" value="<?= escape($values['emne']) ?>"><br>

                <label for="beskrivelse">Beskrivelse</label><br>
                <textarea id="beskrivelse" name="beskrivelse" rows="5" required minlength="10" maxlength="5000"><?= escape($values['beskrivelse']) ?></textarea><br>

                <label for="vedlegg">Vedlegg (valgfritt)</label><br>
                <p id="filhjelp">PDF, JPG eller PNG. Maksimalt 2 MB.</p>
                <input id="vedlegg" type="file" name="vedlegg" accept=".pdf,.jpg,.jpeg,.png" aria-describedby="filhjelp"><br>

                <button type="submit" name="submit">Send inn henvendelse</button><br>
            </form>
        </section>
    </main>
</body>
</html>
