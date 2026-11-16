-- Velg users i phpMyAdmin. Kjør dette én gang etter at userdata er opprettet.
-- Eventuelle duplikate brukernavn/e-postadresser må ryddes før ALTER TABLE.
ALTER TABLE userdata
    ADD UNIQUE KEY userdata_username_unique (username),
    ADD UNIQUE KEY userdata_email_unique (email);

CREATE TABLE password_resets (
    user_id INT NOT NULL PRIMARY KEY,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL
) ENGINE=InnoDB;
-- userdata må også bruke InnoDB for transaksjoner ved passordbytte.
ALTER TABLE userdata ENGINE=InnoDB;
