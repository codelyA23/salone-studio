-- Import into the same selected database as schema.sql and community.sql.
CREATE TABLE IF NOT EXISTS web_sessions (
    id VARBINARY(128) NOT NULL PRIMARY KEY,
    payload MEDIUMBLOB NOT NULL,
    expires_at BIGINT NOT NULL,
    INDEX idx_session_expiry (expires_at)
) ENGINE=InnoDB;
