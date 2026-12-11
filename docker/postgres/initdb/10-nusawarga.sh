#!/bin/sh
# Tiga role dan dua database sesuai docs/system-design/operations.md §3.
# Dijalankan image postgres hanya saat volume data masih kosong.
set -eu

: "${NUSAWARGA_APP_PASSWORD:?NUSAWARGA_APP_PASSWORD wajib diisi}"
: "${NUSAWARGA_MIGRATE_PASSWORD:?NUSAWARGA_MIGRATE_PASSWORD wajib diisi}"

psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname postgres \
    -v app_password="$NUSAWARGA_APP_PASSWORD" \
    -v migrate_password="$NUSAWARGA_MIGRATE_PASSWORD" <<'SQL'
CREATE ROLE nusawarga_owner NOLOGIN;
CREATE ROLE nusawarga_migrate LOGIN PASSWORD :'migrate_password';
CREATE ROLE nusawarga_app LOGIN PASSWORD :'app_password';

-- migrate hanya bisa bertindak sebagai owner lewat SET ROLE (otomatis per database di bawah).
GRANT nusawarga_owner TO nusawarga_migrate WITH INHERIT FALSE, SET TRUE;

CREATE DATABASE nusawarga OWNER nusawarga_owner;
CREATE DATABASE nusawarga_test OWNER nusawarga_owner;

REVOKE ALL ON DATABASE nusawarga FROM PUBLIC;
REVOKE ALL ON DATABASE nusawarga_test FROM PUBLIC;
GRANT CONNECT, TEMPORARY ON DATABASE nusawarga TO nusawarga_migrate, nusawarga_app;
GRANT CONNECT, TEMPORARY ON DATABASE nusawarga_test TO nusawarga_migrate;

ALTER ROLE nusawarga_migrate IN DATABASE nusawarga SET role = 'nusawarga_owner';
ALTER ROLE nusawarga_migrate IN DATABASE nusawarga_test SET role = 'nusawarga_owner';

\connect nusawarga
CREATE EXTENSION IF NOT EXISTS citext;
CREATE EXTENSION IF NOT EXISTS pg_trgm;
GRANT USAGE ON SCHEMA public TO nusawarga_app;
ALTER DEFAULT PRIVILEGES FOR ROLE nusawarga_owner IN SCHEMA public
    GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO nusawarga_app;
ALTER DEFAULT PRIVILEGES FOR ROLE nusawarga_owner IN SCHEMA public
    GRANT SELECT, USAGE ON SEQUENCES TO nusawarga_app;

\connect nusawarga_test
CREATE EXTENSION IF NOT EXISTS citext;
CREATE EXTENSION IF NOT EXISTS pg_trgm;
SQL
