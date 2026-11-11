<?php
// All oppstart skjer før HTML, slik at sesjonscookies og redirect-headere kan sendes.
require_once __DIR__ . '/../src/sikkerhet.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/ticket-validator.php';
require_once __DIR__ . '/../src/vedlegg.php';
require_once __DIR__ . '/../src/ticket-repository.php';
require_once __DIR__ . '/../src/ticket-service.php';
require_once __DIR__ . '/functions.php';

\Saklig\Sikkerhet::startSession();
$auth = new \Saklig\Auth(require __DIR__ . '/../config/users.php');
$repository = new \Saklig\TicketRepository();
$ticketService = new \Saklig\TicketService($repository, $auth);
$user = $auth->user();
$statuses = \Saklig\TicketService::STATUSES;
$categories = \Saklig\TicketService::CATEGORIES;
