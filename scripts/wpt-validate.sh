#!/usr/bin/env bash
set -euo pipefail

# Simple validator for a local WebPageTest server
# - Verifies server online
# - Starts a smoke test (blank page) with video
# - Polls until completion
# - Checks presence of key artifacts: requests.csv, page_data.csv, waterfall.png, filmstrip, Lighthouse, trace

SERVER=${SERVER:-http://localhost:4000}
URL=${URL:-http://wpt-server/blank.html}
LOCATION=${LOCATION:-Docker-Local}
RUN=${RUN:-1}

echo "Server: $SERVER"
echo "Location: $LOCATION"
echo "URL: $URL"

pass() { printf "PASS %-22s %s\n" "$1" "$2"; }
fail() { printf "FAIL %-22s %s\n" "$1" "$2"; }

http_code=$(curl -s -o /dev/null -w "%{http_code}" "$SERVER" || true)
if [[ "$http_code" != "200" ]]; then
  echo "Server not reachable (HTTP $http_code). Ensure WPT server is running and accessible."
  exit 2
fi
pass "server reachable" "$SERVER ($http_code)"

echo "Checking testers..."
curl -s "$SERVER/getTesters.php?f=json" | sed -n '1,160p' | grep -q "$LOCATION" && pass "tester listed" "$LOCATION" || echo "WARN: location $LOCATION not found in testers listing"

echo "Starting test..."
resp=$(curl -s "$SERVER/runtest.php?f=json&location=$LOCATION&video=1&runs=1&url=$URL")
TEST_ID=$( (command -v jq >/dev/null && echo "$resp" | jq -r '.data.testId') || echo "$resp" | sed -n 's/.*"testId":"\([^"]*\)".*/\1/p')
if [[ -z "${TEST_ID:-}" || "$TEST_ID" == "null" ]]; then
  echo "Could not parse testId from response:"
  echo "$resp"
  exit 3
fi
echo "TEST_ID=$TEST_ID"

echo "Polling status..."
status_code=0
for i in $(seq 1 120); do
  status=$(curl -s "$SERVER/testStatus.php?f=json&test=$TEST_ID")
  status_code=$(echo "$status" | sed -n 's/.*"statusCode":\([0-9]\+\).*/\1/p')
  status_text=$(echo "$status" | sed -n 's/.*"statusText":"\([^"]*\)".*/\1/p')
  printf "\r[%02d] %s" "$i" "$status_text"
  [[ "$status_code" == "200" ]] && break
  sleep 2
done
echo
if [[ "$status_code" != "200" ]]; then
  echo "Test did not complete in time."
  echo "Diagnostics: $SERVER/getgzip.php?test=$TEST_ID&file=test.log"
  exit 4
fi

json="$SERVER/jsonResult.php?test=$TEST_ID"
requests_len=$(curl -s "$json" | (command -v jq >/dev/null && jq -r '.data.runs["1"].firstView.requests|length' || sed -n 's/.*"requests":\[\(.*\)\].*/\1/p' | wc -c))
if [[ "${requests_len:-0}" -gt 0 ]]; then
  pass "requests present" "$requests_len"
else
  fail "requests present" "$requests_len"; echo "See: $SERVER/getgzip.php?test=$TEST_ID&file=test.log"; exit_code=1
fi

check_200() { curl -sI "$1" | head -n1 | grep -q "200"; }
check_png() { hdr=$(curl -sI "$1"); echo "$hdr" | grep -q "200" && echo "$hdr" | grep -qi "image/png"; }

base_result="$SERVER/result/$TEST_ID"
check_200 "$base_result/" && pass "result page" "$base_result/" || { fail "result page" "$base_result/"; exit_code=1; }

req_csv="$base_result/requests.csv"
check_200 "$req_csv" && pass "requests.csv" "$req_csv" || { fail "requests.csv" "$req_csv"; exit_code=1; }

page_csv="$base_result/page_data.csv"
check_200 "$page_csv" && pass "page_data.csv" "$page_csv" || { fail "page_data.csv" "$page_csv"; exit_code=1; }

wf_png="$SERVER/waterfall.png?test=$TEST_ID&run=$RUN&cached=0"
check_png "$wf_png" && pass "waterfall.png" "$wf_png" || { fail "waterfall.png" "$wf_png"; exit_code=1; }

wf_php="$SERVER/waterfall.php?test=$TEST_ID&run=$RUN&cached=0"
check_200 "$wf_php" && pass "waterfall.php" "$wf_php" || { fail "waterfall.php" "$wf_php"; exit_code=1; }

filmstrip="$SERVER/video/filmstrip.php?tests=${TEST_ID}-r:${RUN}-c:0-l:+&bg=2a3c64&text=ffffff&thumbSize=56&ival=100"
check_200 "$filmstrip" && pass "filmstrip" "$filmstrip" || { fail "filmstrip" "$filmstrip"; exit_code=1; }

lh_view="$SERVER/lighthouse.php?test=$TEST_ID&run=$RUN&f=lh-viewer"
check_200 "$lh_view" && pass "lighthouse viewer" "$lh_view" || { fail "lighthouse viewer" "$lh_view"; exit_code=1; }

lh_html="$SERVER/getgzip.php?test=$TEST_ID&file=lighthouse.html.gz"
check_200 "$lh_html" && pass "lighthouse.html.gz" "$lh_html" || { fail "lighthouse.html.gz" "$lh_html"; exit_code=1; }

timeline="$SERVER/chrome/timeline.php?test=$TEST_ID&run=$RUN"
check_200 "$timeline" && pass "timeline UI" "$timeline" || { fail "timeline UI" "$timeline"; exit_code=1; }

trace="$SERVER/getgzip.php?test=$TEST_ID&file=${RUN}_trace.json.gz"
check_200 "$trace" && pass "trace json.gz" "$trace" || { fail "trace json.gz" "$trace"; exit_code=1; }

console="$SERVER/getgzip.php?test=$TEST_ID&file=${RUN}_console_log.json.gz"
check_200 "$console" && pass "console log" "$console" || { fail "console log" "$console"; exit_code=1; }

echo "---"
echo "Diagnostics if failures:"
echo "  Test log:   $SERVER/getgzip.php?test=$TEST_ID&file=test.log"
echo "  DevTools:   $trace"
echo "  Requests:   $req_csv"
echo "  Waterfall:  $wf_png"

exit ${exit_code:-0}

