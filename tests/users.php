<?php
// Tester passordregler, registrering, innlogging og tilbakestilling av passord.
require __DIR__ . '/bootstrap.php';
check(\Saklig\Sikkerhet::passwordError('short', 'short') !== '', 'Kort passord avvises');
check(\Saklig\Sikkerhet::passwordError(str_repeat('a', 73), str_repeat('a', 73)) !== '', 'Langt passord avvises');
check(\Saklig\Sikkerhet::passwordError('ValidPassword123!', 'DifferentPassword123!') !== '', 'Ulike passord avvises');
check(\Saklig\Sikkerhet::passwordError('  ValidPassword123!  ', '  ValidPassword123!  ') === '', 'Mellomrom bevares');
$repo = new Saklig\UserRepository();
$repo->register('testcustomer', 'customer@example.com', 'Testpassord123!');
$row = $repo->find('username', 'testcustomer');
check(password_verify('Testpassord123!', $row['password']), 'Passordhash');
try { $repo->register('testcustomer', 'other@example.com', 'Testpassord123!'); throw new RuntimeException('Duplikat tillatt'); }
catch (mysqli_sql_exception $e) { check($e->getCode() === 1062, 'Unik indeks'); }
$auth = new Saklig\Auth();
check(!$auth->login('testcustomer', 'feil'), 'Feil passord');
check($auth->login('testcustomer', 'Testpassord123!'), 'Innlogging');
check($auth->user()['role'] === 'kunde', 'Kunderolle');
$token = bin2hex(random_bytes(32));
$hash = hash('sha256', $token);
$stmt = $db->prepare('INSERT INTO password_resets VALUES (?, ?, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 30 MINUTE), UTC_TIMESTAMP())');
$stmt->bind_param('is', $row['id'], $hash);
$stmt->execute();
check(!$repo->resetPassword(str_repeat('a', 64), 'Nyttpassord123!'), 'Feil token');
check($repo->resetPassword($token, 'Nyttpassord123!'), 'Tilbakestilling');
check(!$auth->user(), 'Gammel sesjon ugyldig');
check(!$repo->resetPassword($token, 'Annetpassord123!'), 'Engangslenke');
check(!$auth->login('testcustomer', 'Testpassord123!'), 'Gammelt passord');
check($auth->login('testcustomer', 'Nyttpassord123!'), 'Nytt passord');
$stmt->execute();
$db->query('UPDATE password_resets SET expires_at = DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 MINUTE)');
check(!$repo->resetPassword($token, 'Annetpassord123!'), 'Utløpt lenke');
echo "OK: registrering, duplikater, passordhash, innlogging, kunderolle, tilbakestilling, engangsbruk, utløp og ugyldiggjøring av sesjon.\n";
