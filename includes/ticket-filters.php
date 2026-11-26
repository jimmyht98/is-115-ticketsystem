<?php // Felles GET-skjema: søket kan bokmerkes, og verdiene beholdes ved oppdatering. ?>
<form method="get" action="<?= escape($listUrl) ?>" class="box ticket-filters" role="search" aria-label="Søk og filtrer saker">
    <div class="ticket-search">
        <label for="ticket-query">Søk etter sak</label>
        <input type="search" id="ticket-query" name="q" maxlength="150" value="<?= escape($ticketList->query) ?>" placeholder="Kundenavn, saksnummer eller emne" aria-describedby="search-help">
        <small id="search-help">Søk på hele eller deler av navnet eller emnet, eller et nøyaktig saksnummer.</small>
    </div>
    <div>
        <label for="ticket-status">Status</label>
        <select id="ticket-status" name="status">
            <option value="">Alle statuser</option>
            <?php foreach ($statuses as $status): ?>
                <option value="<?= escape($status) ?>" <?= $ticketList->status === $status ? 'selected' : '' ?>><?= escape($status) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="ticket-sort">Sorter etter</label>
        <select id="ticket-sort" name="sort">
            <?php foreach (\Saklig\TicketList::SORTS as $value => $label): ?>
                <option value="<?= escape($value) ?>" <?= $ticketList->sort === $value ? 'selected' : '' ?>><?= escape($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="actions">
        <button type="submit">Vis saker</button>
        <a href="<?= escape($listUrl) ?>" class="button secondary">Nullstill</a>
    </div>
</form>
<p role="status">Viser <strong><?= count($tickets) ?></strong> av <?= $totalTickets ?> saker<?php if ($ticketList->query !== ''): ?> for «<?= escape($ticketList->query) ?>»<?php endif; ?>.</p>
