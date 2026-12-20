#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
find src routes public tests -name '*.php' -print | while read -r file; do php -l "$file" >/dev/null; done
php tests/Feature/read_api.php
php tests/Unit/purchase_validator.php
php tests/Integration/submit_purchase.php
php tests/Feature/write_api.php
echo "Purchase checks passed."
