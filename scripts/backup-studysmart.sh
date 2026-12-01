#!/usr/bin/env bash
# Dumps the StudySmart database to a compressed file and checks that every table is in the dump.
# Reads connection settings from .env (never prints them). Usage: scripts/backup-studysmart.sh [output-dir]
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
OUT_DIR="${1:-$ROOT/storage/backups}"
read_env() { grep -E "^$1=" "$ROOT/.env" | head -n1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'; }

HOST="$(read_env DB_HOST)"; PORT="$(read_env DB_PORT)"; DB="$(read_env DB_DATABASE)"
USER_NAME="$(read_env DB_USERNAME)"; PASS="$(read_env DB_PASSWORD)"

mkdir -p "$OUT_DIR"
STAMP="$(date +%Y%m%d-%H%M%S)"
FILE="$OUT_DIR/studysmart-$STAMP.sql.gz"

MYSQL_PWD="$PASS" mysqldump --single-transaction --routines --triggers \
  -h "$HOST" -P "$PORT" -u "$USER_NAME" "$DB" | gzip -9 > "$FILE"

TABLES_LIVE=$(MYSQL_PWD="$PASS" mysql -N -h "$HOST" -P "$PORT" -u "$USER_NAME" -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$DB'" )
TABLES_IN_DUMP=$(gunzip -c "$FILE" | grep -c '^CREATE TABLE')

if [ "$TABLES_LIVE" != "$TABLES_IN_DUMP" ]; then
  echo "Backup check FAILED: $TABLES_IN_DUMP tables in dump, $TABLES_LIVE in database" >&2
  exit 1
fi
echo "Backup written: $FILE ($TABLES_IN_DUMP tables)"
