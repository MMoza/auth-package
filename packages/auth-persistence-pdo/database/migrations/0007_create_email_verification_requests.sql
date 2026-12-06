-- Stores the pending email verification requests.
--
-- An account has at most one pending request, so user_id is the primary key: a
-- new request replaces the previous one. Only the hash of the token is stored,
-- and the row is deleted as soon as the token is used.

CREATE TABLE email_verification_requests (
    user_id BINARY(16) NOT NULL,
    token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    requested_at DATETIME(6) NOT NULL,
    expires_at DATETIME(6) NOT NULL,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_email_verification_requests_token_hash (token_hash),
    CONSTRAINT fk_email_verification_requests_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
