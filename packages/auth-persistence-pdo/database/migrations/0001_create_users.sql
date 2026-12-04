-- Stores the local user identities.
--
-- Identifiers are UUID v7 in BINARY(16) (ADR 0012). The email is stored
-- already normalized by the domain, so a binary collation is used to keep the
-- database from matching addresses that differ in case.

CREATE TABLE users (
    id BINARY(16) NOT NULL,
    email VARCHAR(254) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    status VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    created_at DATETIME(6) NOT NULL,
    updated_at DATETIME(6) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    CONSTRAINT chk_users_status CHECK (status IN ('active', 'disabled'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
