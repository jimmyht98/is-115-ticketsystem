-- Kjør én gang i users etter 001-users.sql.
ALTER TABLE userdata ADD COLUMN role ENUM('kunde', 'admin') NOT NULL DEFAULT 'kunde';

CREATE TABLE tickets (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    customer VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL,
    notification_email VARCHAR(254) NOT NULL,
    subject VARCHAR(150) NOT NULL,
    category VARCHAR(100) NOT NULL,
    priority VARCHAR(20) NOT NULL,
    owner VARCHAR(100) NOT NULL DEFAULT '',
    status VARCHAR(30) NOT NULL,
    history LONGTEXT NOT NULL,
    attachment_name VARCHAR(100) NULL,
    attachment_mime VARCHAR(100) NULL,
    attachment_data MEDIUMBLOB NULL,
    version INT NOT NULL DEFAULT 1,
    legacy_key CHAR(64) NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX tickets_customer (customer_id),
    CONSTRAINT tickets_customer_fk FOREIGN KEY (customer_id) REFERENCES userdata(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1001;
