-- Allows the pending-verification status of a registration that still has to
-- verify its email address (ADR 0023).
--
-- The status column grows because "pending-verification" does not fit in 16
-- characters, and the check constraint lists the new value.

ALTER TABLE users
    MODIFY COLUMN status VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    DROP CHECK chk_users_status,
    ADD CONSTRAINT chk_users_status CHECK (status IN ('active', 'disabled', 'pending-verification'));
