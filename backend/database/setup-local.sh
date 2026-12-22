#!/usr/bin/env bash
# From the project root: bash backend/database/setup-local.sh
set -euo pipefail
cd "$(dirname "$0")/../.."
run_mysql() {
    docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" exec mysql --default-character-set=utf8mb4 -h 127.0.0.1 -u "$MYSQL_USER" "$MYSQL_DATABASE" "$@"' sh "$@"
}
schema=backend/database/migrations/001_create_initial_schema.sql
bool_schema=backend/database/migrations/002_bool.sql
seed=backend/database/seeders/001_seed_university_units.sql
test_sql=backend/tests/Integration/database_smoke.sql
for file in "$schema" "$bool_schema" "$seed" "$test_sql"; do
    [[ -s "$file" ]] || { echo "Missing: $file" >&2; exit 1; }
done
db_name=$(run_mysql -Nse 'SELECT DATABASE()')
if [[ "$db_name" != university_purchase ]]; then
    echo "Expected university_purchase, found $db_name. Stopping." >&2
    exit 1
fi
tables=$(run_mysql -Nse 'SHOW TABLES')
if [[ -n "$tables" ]]; then
    echo "Database is not empty. No changes made." >&2
    echo "$tables"
    exit 1
fi
run_mysql < "$schema"
run_mysql < "$bool_schema"
run_mysql < "$seed"
run_mysql -t < "$test_sql"
