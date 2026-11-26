<?php // Snarveien kommer fra tilgangskontrollerte saker, aldri direkte fra cookieinnhold. ?>
<?php if ($lastVisitedTicket !== null): ?>
    <p class="notice">
        Sist besøkte sak:
        <a href="ticket-detaljer.php?id=<?= $lastVisitedTicket['id'] ?>">#<?= $lastVisitedTicket['id'] ?> – <?= escape($lastVisitedTicket['subject']) ?></a>
    </p>
<?php endif; ?>
