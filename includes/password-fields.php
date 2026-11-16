<?php // Felles passordfelt for registrering og nytt passord. Siden setter $passwordLabel før include. ?>
<label for="password"><?= escape($passwordLabel) ?></label>
<input id="password" name="password" type="password" autocomplete="new-password" required minlength="12" maxlength="72" aria-describedby="password-help">
<small id="password-help">Minst 12 tegn, maks. 72 byte. Norske tegn kan bruke flere byte.</small>
<label for="password_confirmation">Gjenta passord</label>
<input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="12" maxlength="72">
