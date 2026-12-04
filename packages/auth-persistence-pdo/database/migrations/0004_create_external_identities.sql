-- Stores the links between local users and identities validated by external
-- providers (OpenID Connect).
--
-- The pair of provider and subject is the primary key: the same provider
-- subject can only belong to one local user. The subject is case sensitive, so
-- it uses a binary collation.

CREATE TABLE external_identities (
    user_id BINARY(16) NOT NULL,
    provider_id VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    subject VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
    created_at DATETIME(6) NOT NULL,
    PRIMARY KEY (provider_id, subject),
    KEY idx_external_identities_user_id (user_id),
    CONSTRAINT fk_external_identities_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
