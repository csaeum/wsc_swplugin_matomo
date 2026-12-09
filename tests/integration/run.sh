#!/usr/bin/env bash
# This file is part of WSC Shopware Matomo AI Tracking Plugin.
# (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
# Subject to the GNU Affero General Public License v3 (see LICENSE).
#
# Integration test against the local DDEV Shopware (sw6-plugin) with a mock Matomo endpoint.
#
# Servers started inside the DDEV web container (php -S, stopped again on exit):
#   :8099  mock Matomo (tests/integration/mock-matomo.php)
#   :8088  Shopware, APP_ENV=prod, HTTP cache ON   -> real cache hits
#   :8090  Shopware, APP_ENV=prod, HTTP cache OFF  -> kernel path only
# The dev shop behind nginx/php-fpm (https://sw6-plugin.ddev.site) is used for the timing test,
# because php -S cannot release the connection before the shutdown functions have run.
#
# Plugin config is read at run time. The test writes the global config and restores "enabled".
set -u

PLUGIN_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
DDEV_DIR="${DDEV_DIR:-$HOME/Entwicklungsumgebung/ddev/sw6-plugin}"
SHOP_HOST="${SHOP_HOST:-sw6-plugin.ddev.site}"
PAGE="${PAGE:-/Demo-Kleidung/}"
MOCK_LOG=/tmp/wsc-matomo-mock.log
CFG=WSCPluginSWMatomo.config
PASS=0
FAIL=0

dx() { (cd "$DDEV_DIR" && ddev exec "$@" 2>&1); }

ok()   { PASS=$((PASS + 1)); echo "  ok   $1"; }
fail() { FAIL=$((FAIL + 1)); echo "  FAIL $1"; }

check() { # check "label" expected actual
    if [ "$2" = "$3" ]; then ok "$1"; else fail "$1 (expected '$2', got '$3')"; fi
}

reset_log() { dx "rm -f $MOCK_LOG; touch $MOCK_LOG" >/dev/null; }
count_log() { dx "wc -l < $MOCK_LOG" | tr -d ' \r'; }
read_log()  { dx "cat $MOCK_LOG"; }

cfg_set() { # cfg_set key value [salesChannelId]; value is shell-escaped for the container shell
    local sc=""
    [ -n "${3:-}" ] && sc="--salesChannelId=$3"
    # dev (nginx/php-fpm) and prod (php -S) use separate cache pools, so set the value in both
    dx "bin/console system:config:set $sc $CFG.$1 $(printf '%q' "$2")" >/dev/null
    dx "APP_ENV=prod bin/console system:config:set $sc $CFG.$1 $(printf '%q' "$2")" >/dev/null
}

stop_servers() {
    dx 'for f in /tmp/wsc-it-*.pid; do [ -f "$f" ] && kill "$(cat "$f")" 2>/dev/null; rm -f "$f"; done; true' >/dev/null
    [ -n "${PREV_ENABLED:-}" ] && cfg_set enabled "$PREV_ENABLED"
}
trap stop_servers EXIT

start_servers() {
    # Stale servers from an earlier run would shadow the new ones and make every test meaningless
    dx 'pkill -f "[p]hp -S 127.0.0.1:80(88|90|99)"; sleep 0.5; true' >/dev/null
    dx "cp /var/www/html/custom/plugins/wsc_swplugin_matomo/tests/integration/mock-matomo.php /tmp/wsc-it-mock.php; \
        cd /tmp && MOCK_LOG=$MOCK_LOG nohup php -S 127.0.0.1:8099 /tmp/wsc-it-mock.php >/tmp/wsc-it-mock.out 2>&1 & echo \$! > /tmp/wsc-it-mock.pid; \
        cd /var/www/html && APP_ENV=prod APP_DEBUG=0 HTTPS=on nohup php -S 127.0.0.1:8088 -t public public/index.php >/tmp/wsc-it-8088.out 2>&1 & echo \$! > /tmp/wsc-it-8088.pid; \
        cd /var/www/html && APP_ENV=prod APP_DEBUG=0 HTTPS=on SHOPWARE_HTTP_CACHE_ENABLED=0 nohup php -S 127.0.0.1:8090 -t public public/index.php >/tmp/wsc-it-8090.out 2>&1 & echo \$! > /tmp/wsc-it-8090.pid; \
        sleep 1" >/dev/null
}

echo "== Setup"
rsync -a --delete --exclude='.git' --exclude='issues' "$PLUGIN_DIR/" "$DDEV_DIR/custom/plugins/wsc_swplugin_matomo/"
dx bin/console cache:clear >/dev/null
dx 'APP_ENV=prod bin/console cache:clear' >/dev/null
SC_ID=$(dx bin/console sales-channel:list | awk -F'|' -v h="$SHOP_HOST" '$0 ~ h {gsub(/ /, "", $2); print $2; exit}')
[ -z "$SC_ID" ] && { echo "sales channel for $SHOP_HOST not found"; exit 2; }
PREV_ENABLED=$(dx bin/console system:config:get $CFG.enabled | awk '/=>/ {print $3}')
PREV_ENABLED=${PREV_ENABLED:-false}
cfg_set enabled true
cfg_set matomoUrl http://127.0.0.1:8099
cfg_set siteId 7
cfg_set timeout 2
start_servers
dx 'APP_ENV=prod bin/console cache:pool:clear cache.http' >/dev/null
reset_log
check "mock matomo reachable" 204 "$(dx "curl -s -o /dev/null -w '%{http_code}' -X POST -d a=1 http://127.0.0.1:8099/matomo.php")"
check "mock matomo logs to the expected file" 1 "$(count_log)"
reset_log

BOT='Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko); compatible; ChatGPT-User/1.0; +https://openai.com/bot'

echo "== HTTP cache ON (:8088): miss, then cache hit"
dx 'APP_ENV=prod bin/console cache:pool:clear cache.http' >/dev/null
reset_log
dx "curl -s -o /dev/null -D /tmp/h1.txt -H 'Host: $SHOP_HOST' -A '$BOT' http://127.0.0.1:8088$PAGE"
sleep 1.3
dx "curl -s -o /dev/null -D /tmp/h2.txt -H 'Host: $SHOP_HOST' -A '$BOT' http://127.0.0.1:8088$PAGE"
sleep 1
AGE2=$(dx "grep -i '^age:' /tmp/h2.txt" | tr -d ' \r' | cut -d: -f2)
[ "${AGE2:-0}" -ge 1 ] 2>/dev/null && ok "second call served from the cache (Age: $AGE2)" || fail "second call was not a cache hit (Age: ${AGE2:-none})"
check "one matomo request per call, miss + hit (2 total)" 2 "$(count_log)"
LAST=$(read_log | tail -1)
python3 -I - "$LAST" "$SHOP_HOST$PAGE" "$BOT" <<'PY' && ok "payload parameters of the cache hit are correct" || fail "payload parameters of the cache hit are wrong"
import json, sys
d = json.loads(sys.argv[1])
p = d["post"]
assert d["method"] == "POST" and d["path"] == "/matomo.php", d
assert p["idsite"] == "7" and p["rec"] == "1" and p["recMode"] == "1", p
assert p["ua"] == sys.argv[3], p
assert p["url"].endswith(sys.argv[2]) and p["url"].startswith("https://"), p
assert p["http_status"] == "200" and int(p["bw_bytes"]) > 0 and "pf_srv" in p and p["source"] == "Shopware", p
assert "cip" not in p and "token_auth" not in p, p
PY
check "internal header not exposed (miss)" "" "$(dx "grep -ic 'x-wsc-matomo' /tmp/h1.txt || true" | tr -d '\r' | sed 's/^0$//')"
check "internal header not exposed (hit)" "" "$(dx "grep -ic 'x-wsc-matomo' /tmp/h2.txt || true" | tr -d '\r' | sed 's/^0$//')"

echo "== Other AI chatbots (cache hits)"
for UA in 'Claude-User/1.0' 'Perplexity-User/1.0' 'MistralAI-User/1.0'; do
    reset_log
    dx "curl -s -o /dev/null -H 'Host: $SHOP_HOST' -A '$UA' http://127.0.0.1:8088$PAGE"
    sleep 0.8
    check "$UA tracked once" 1 "$(count_log)"
done

echo "== Not tracked (expect 0 requests each)"
none() { # none "label" port ua [curl args...]
    local label=$1 port=$2 ua=$3
    shift 3
    reset_log
    dx "curl -s -o /dev/null -H 'Host: $SHOP_HOST' -A '$ua' $* http://127.0.0.1:$port$PATHX"
    sleep 0.8
    check "$label" 0 "$(count_log)"
}
PATHX=$PAGE
none "browser UA" 8088 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/130.0 Safari/537.36'
none "Googlebot" 8088 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)'
none "GPTBot crawler" 8088 'Mozilla/5.0 (compatible; GPTBot/1.2; +https://openai.com/gptbot)'
none "ClaudeBot crawler" 8088 'Mozilla/5.0 (compatible; ClaudeBot/1.0)'
none "no user agent" 8088 ''
none "POST request" 8088 "$BOT" -X POST -d x=1
none "AJAX request" 8088 "$BOT" -H "'X-Requested-With: XMLHttpRequest'"
PATHX=/admin;                    none "admin path" 8088 "$BOT"
PATHX=/api/_info/version;        none "api path" 8088 "$BOT"
PATHX=/store-api/context;        none "store-api path" 8088 "$BOT"
PATHX=/api/_info/version;        none "api path (cache off server)" 8090 "$BOT"
PATHX=/checkout/cart;            none "checkout path (default exclusion)" 8088 "$BOT"
PATHX=$PAGE

echo "== Sales channel override and exclusions (cached page, no cache clear)"
cfg_set enabled false "$SC_ID"
none "sales channel with tracking disabled" 8088 "$BOT"
cfg_set enabled true "$SC_ID"
reset_log; dx "curl -s -o /dev/null -H 'Host: $SHOP_HOST' -A '$BOT' http://127.0.0.1:8088$PAGE"; sleep 0.8
check "sales channel re-enabled, tracked again" 1 "$(count_log)"
cfg_set excludedPaths "/$(echo "$PAGE" | cut -d/ -f2)" "$SC_ID"
none "configured path exclusion" 8088 "$BOT"
cfg_set excludedPaths $'/admin\n/api\n/store-api\n/checkout' "$SC_ID"
reset_log; dx "curl -s -o /dev/null -H 'Host: $SHOP_HOST' -A '$BOT' http://127.0.0.1:8088$PAGE"; sleep 0.8
check "exclusion removed, tracked again" 1 "$(count_log)"
cfg_set ignoredUserAgents "ChatGPT-User" "$SC_ID"
none "ignored user agent" 8088 "$BOT"
cfg_set ignoredUserAgents "" "$SC_ID"
cfg_set additionalUserAgents "My-Custom-Fetcher" "$SC_ID"
reset_log; dx "curl -s -o /dev/null -H 'Host: $SHOP_HOST' -A 'My-Custom-Fetcher/2.0' http://127.0.0.1:8088$PAGE"; sleep 0.8
check "additional user agent tracked" 1 "$(count_log)"
cfg_set additionalUserAgents "" "$SC_ID"

echo "== HTTP cache OFF (:8090): kernel path alone"
reset_log
for i in 1 2; do dx "curl -s -o /dev/null -H 'Host: $SHOP_HOST' -A '$BOT' http://127.0.0.1:8090$PAGE"; done
sleep 1
check "two calls without cache, two requests" 2 "$(count_log)"

echo "== Dev shop behind nginx/php-fpm (cache bypassed by the profiler)"
reset_log
curl -sk -o /dev/null -A "$BOT" "https://$SHOP_HOST$PAGE"
curl -sk -o /dev/null -A "$BOT" "https://$SHOP_HOST$PAGE"
sleep 1.5
check "two dev calls, two requests" 2 "$(count_log)"

echo "== Matomo problems never touch the response"
cfg_set matomoUrl http://127.0.0.1:9
reset_log
dx 'rm -f /var/www/html/var/log/dev-*.log' >/dev/null
T=$(curl -sk -o /dev/null -w '%{http_code} %{time_total}' -A "$BOT" "https://$SHOP_HOST$PAGE")
check "unreachable matomo: status 200" 200 "${T%% *}"
python3 -I -c "import sys; sys.exit(0 if float(sys.argv[1]) < 1.8 else 1)" "${T##* }" && ok "unreachable matomo: fast response (${T##* }s)" || fail "unreachable matomo: slow response (${T##* }s)"
sleep 1
check "unreachable matomo: failure was logged, not thrown" 1 "$(dx "grep -c 'Matomo AI tracking failed' /var/www/html/var/log/dev-*.log | tr -d '\r' | head -1 | sed 's/^0$/0/'" | awk '{print ($1>=1)?1:0}')"
cfg_set matomoUrl http://127.0.0.1:8099
dx 'kill "$(cat /tmp/wsc-it-mock.pid)" 2>/dev/null; true' >/dev/null
reset_log
dx "cd /tmp && MOCK_DELAY=6 MOCK_LOG=$MOCK_LOG nohup php -S 127.0.0.1:8099 /tmp/wsc-it-mock.php >/tmp/wsc-it-mock.out 2>&1 & echo \$! > /tmp/wsc-it-mock.pid; sleep 1" >/dev/null
cfg_set timeout 4
T=$(curl -sk -o /dev/null -w '%{http_code} %{time_total}' -A "$BOT" "https://$SHOP_HOST$PAGE")
check "slow matomo (6s, timeout 4s): status 200" 200 "${T%% *}"
sleep 1
check "slow matomo: the request did reach the mock" 1 "$(count_log)"
python3 -I -c "import sys; sys.exit(0 if float(sys.argv[1]) < 2.5 else 1)" "${T##* }" && ok "slow matomo: bot is not kept waiting (${T##* }s)" || fail "slow matomo: bot had to wait (${T##* }s)"
cfg_set timeout 2

echo
echo "Result: $PASS passed, $FAIL failed"
[ "$FAIL" -eq 0 ]
