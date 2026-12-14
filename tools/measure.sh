#!/bin/sh
set -eu
cp -R /src/app /src/libs /src/tests /src/config.default.php /src/cli .
mkdir -p plugins data
php -v | head -1
php /usr/local/bin/composer dump-autoload --no-plugins --no-scripts --quiet
echo "Kanboard CLI"
php cli list > /out/cli.txt
php -r 'require "/tools/vendor/autoload.php"; foreach(["pdepend/pdepend","phpmetrics/phpmetrics","phpmd/phpmd","squizlabs/php_codesniffer","tomasvotruba/cognitive-complexity","nikic/php-parser"] as $p) echo "$p ", Composer\InstalledVersions::getPrettyVersion($p),PHP_EOL; echo "PCOV ",phpversion("pcov"),PHP_EOL;'
sed 's|</phpunit>|<source><include><file>../app/Core/DateParser.php</file><file>../app/Helper/DateHelper.php</file></include></source></phpunit>|' tests/units.sqlite.xml >tests/nd.xml
echo "PHPUnit: datos ir laiko testai"
php -d opcache.enable_cli=0 -d pcov.enabled=1 -d pcov.directory=/work/app vendor/bin/phpunit -c tests/nd.xml --colors=never --no-progress --coverage-clover /out/coverage.xml --coverage-text --filter 'DateParserTest|DatetimeHelperTest|DateBoundaryTest'
export PATH=/tools/vendor/bin:$PATH
a=app/Core/DateParser.php
b=app/Helper/DateHelper.php
echo "PDepend, Cognitive Complexity, PhpMetrics"
pdepend --summary-xml=/out/cc.xml "$a,$b" >/out/pdepend.txt
php /cfg/cognitive.php "$a" "$b" >/out/cognitive.json
php -d error_reporting=8191 /tools/vendor/phpmetrics/phpmetrics/bin/phpmetrics --report-json=/out/mi.json "$a,$b" >/out/classes.txt
php -d error_reporting=8191 /tools/vendor/phpmetrics/phpmetrics/bin/phpmetrics --report-csv=/out/app.csv app >/out/app.txt
echo "PHPMD, PHP_CodeSniffer (PSR-12)"
phpmd analyze "$a" "$b" --format text --no-progress --ignore-violations-on-exit --ruleset cleancode --ruleset codesize --ruleset design --ruleset naming --ruleset unusedcode > /out/phpmd.txt
status=0
phpcs --standard=PSR12 -s --report=json "$a" "$b" >/out/phpcs.json || status=$?
test "$status" -le 3
php -r 'json_decode(file_get_contents("/out/phpcs.json"), true, 512, JSON_THROW_ON_ERROR);'

status=0
phpcs --standard=PSR12 -s --report=full --report-width=110 "$a" "$b" >/out/phpcs.txt || status=$?
test "$status" -le 3
