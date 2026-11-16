-- Kun for NY/TOM database. Importeres én gang; ingen eksisterende data slettes.
CREATE DATABASE IF NOT EXISTS users CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE users;

-- Kontoer. Nye kontoer får rollen 'kunde'; administratorer opprettes med scripts/create-admin.php.
CREATE TABLE userdata (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(45) NOT NULL,
    email VARCHAR(45) NOT NULL,
    password VARCHAR(255) NOT NULL, -- Hash fra password_hash(), aldri klartekst
    role ENUM('kunde', 'admin') NOT NULL DEFAULT 'kunde',
    UNIQUE KEY userdata_username_unique (username),
    UNIQUE KEY userdata_email_unique (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Engangslenker for nytt passord. Bare SHA-256-hashen av tokenet lagres.
CREATE TABLE password_resets (
    user_id INT NOT NULL PRIMARY KEY,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Saker. Historikken lagres som JSON, og vedlegget som binærdata i samme rad.
CREATE TABLE tickets (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,                -- Kontoen som eier saken
    customer VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL,             -- Kontaktadresse fra skjemaet
    notification_email VARCHAR(254) NOT NULL, -- Kontoens adresse, brukes til varsler
    subject VARCHAR(150) NOT NULL,
    category VARCHAR(100) NOT NULL,
    priority VARCHAR(20) NOT NULL,
    owner VARCHAR(100) NOT NULL DEFAULT '',  -- Ansvarlig supportbehandler, tom når saken er ledig
    status VARCHAR(30) NOT NULL,
    history LONGTEXT NOT NULL,
    attachment_name VARCHAR(100) NULL,
    attachment_mime VARCHAR(100) NULL,
    attachment_data MEDIUMBLOB NULL,
    version INT NOT NULL DEFAULT 1,          -- Økes ved hver lagring; hindrer at endringer overskrives
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX tickets_customer (customer_id),
    CONSTRAINT tickets_customer_fk FOREIGN KEY (customer_id) REFERENCES userdata(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1001;
