<?php

/** Gjenbruker én MySQL-tilkobling per forespørsel for alle repository-klassene. */
function database_connection(): mysqli
{
    static $conn = null;

    if ($conn === null) {
        // Databasefeil kastes som unntak og kan håndteres av siden som utfører operasjonen.
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        $conn = new mysqli(
            "localhost",
            "root",
            "", // MySQL-passordet ditt
            "users"
        );

        // Samme tegnsett som tabellene: norske tegn og emoji bevares.
        $conn->set_charset("utf8mb4");
    }

    return $conn;
}