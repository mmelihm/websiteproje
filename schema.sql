CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL,
    password VARCHAR(255) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY users_username_unique (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS favorites (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    tmdb_id INT UNSIGNED NOT NULL,
    type ENUM('movie', 'tv') NOT NULL,
    title VARCHAR(255) NOT NULL,
    poster_path VARCHAR(255) DEFAULT NULL,
    vote_average DECIMAL(4, 2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY favorites_user_media_unique (user_id, tmdb_id, type),
    CONSTRAINT favorites_user_fk FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sessions (
    id VARCHAR(128) NOT NULL,
    access INT UNSIGNED NOT NULL,
    data MEDIUMTEXT NOT NULL,
    PRIMARY KEY (id),
    KEY sessions_access_index (access)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
