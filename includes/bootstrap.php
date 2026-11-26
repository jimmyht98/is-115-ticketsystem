<?php
// All oppstart skjer før HTML, slik at sesjonscookies og redirect-headere kan sendes.
require_once __DIR__ . '/../src/sikkerhet.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/ticket-validator.php';
require_once __DIR__ . '/../src/vedlegg.php';
require_once __DIR__ . '/../src/ticket-repository.php';
require_once __DIR__ . '/../src/ticket-service.php';
require_once __DIR__ . '/../src/ticket-list.php';
require_once __DIR__ . '/../src/last-visited-ticket.php';
require_once __DIR__ . '/functions.php';

\Saklig\Sikkerhet::startSession();
// Variablene under er tilgjengelige i alle sider og include-filer som laster bootstrap.
$auth = new \Saklig\Auth();
$repository = new \Saklig\TicketRepository();
$ticketService = new \Saklig\TicketService($repository, $auth);
$user = $auth->user();
$statuses = \Saklig\TicketService::STATUSES;
$categories = \Saklig\TicketService::CATEGORIES;
