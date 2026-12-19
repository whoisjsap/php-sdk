#!/bin/sh
set -eu
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
composer archive --format=zip --dir="$tmp"
mkdir "$tmp/package" "$tmp/consumer"
php -r '
$zip = new ZipArchive();
if ($zip->open($argv[1]) !== true || !$zip->extractTo($argv[2])) exit(1);
' "$tmp"/*.zip "$tmp/package"
for path in src/Client.php composer.json LICENSE README.md CHANGELOG.md; do
    test -f "$tmp/package/$path"
done
for path in vendor tests tasks .git .github .env composer.lock examples/offline.php; do
    test ! -e "$tmp/package/$path"
done
cd "$tmp/consumer"
cat > composer.json <<'JSON'
{
    "repositories": [
        {"type":"path","url":"../package","options":{"symlink":false}},
        {"packagist.org":false}
    ],
    "require":{"whoisjsonapi/php-sdk":"*@dev"}
}
JSON
COMPOSER_DISABLE_NETWORK=1 composer install --no-interaction --no-plugins --no-scripts
php -r '
require "vendor/autoload.php";
$client = new WhoisJsonApi\Client("fixture-token");
try {
    $client->bulkWhois([]);
    exit(1);
} catch (WhoisJsonApi\Exception\ValidationError $e) {
    echo "Archive consumer passed.\n";
}
'
