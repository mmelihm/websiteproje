# FLUXBOX

A PHP movie and TV discovery app that uses TMDB for catalog data and MySQL for
accounts, favorites, and sessions.

## Requirements

- PHP 7.4+ with PDO MySQL, cURL, and JSON extensions
- MySQL 5.7+ or a compatible MariaDB release
- A TMDB API key

## Setup

1. Create the database (`CREATE DATABASE webproje CHARACTER SET utf8mb4;`) and
   import [`schema.sql`](schema.sql) into it.
2. Set `TMDB_API_KEY` in the PHP process environment. Do not put the key in
   source control. If a key was previously committed, revoke it and create a
   replacement in TMDB.
3. Optionally set `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD`. Defaults
   are `localhost`, `webproje`, `root`, and an empty password for local
   development.
4. Serve the repository root with a PHP web server configured for HTTPS in
   production.

Example local server command:

```sh
TMDB_API_KEY=your_tmdb_key php -S 127.0.0.1:8000
```

The app reports a generic database or TMDB error to visitors and writes
diagnostic details to the PHP error log.
