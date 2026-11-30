#!/usr/bin/env bash
set -euo pipefail

# Local CI server only; Symfony uses the isolated test database.
tmp="$(mktemp -d)"
php -S 127.0.0.1:8080 -t public public/index.php >"$tmp/server.log" 2>&1 &
pid=$!
cleanup() {
    local status=$?
    kill "$pid" 2>/dev/null || true
    if [ "$status" -ne 0 ]; then
        cat "$tmp/server.log" >&2
    fi
    rm -rf "$tmp"
}
trap cleanup EXIT

ready=0
for attempt in $(seq 1 30); do
    if curl --silent --max-time 2 --output /dev/null http://127.0.0.1:8080/; then
        ready=1
        break
    fi
    sleep 1
done
test "$ready" -eq 1

payload='{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2025-11-25","capabilities":{},"clientInfo":{"name":"ci-smoke","version":"1.0"}}}'

check_initialize() {
    local expected="$1"
    shift
    local actual
    actual="$(curl --silent --show-error --max-time 10 \
        --dump-header "$tmp/headers" --output "$tmp/body" --write-out '%{http_code}' \
        -X POST http://127.0.0.1:8080/mcp \
        -H 'Content-Type: application/json' \
        -H 'Accept: application/json, text/event-stream' \
        "$@" --data "$payload")"
    if [ "$actual" != "$expected" ]; then
        printf 'Expected HTTP %s, got %s\n' "$expected" "$actual" >&2
        cat "$tmp/body" >&2
        return 1
    fi
    if [ "$expected" = 200 ]; then
        grep -qi '^Mcp-Session-Id: [^[:space:]]' "$tmp/headers"
        jq -e '.jsonrpc == "2.0" and .id == 1 and .result.protocolVersion == "2025-11-25" and .result.serverInfo.name == "cda-books"' "$tmp/body" >/dev/null
    else
        if grep -qi '^Mcp-Session-Id:' "$tmp/headers"; then
            echo 'Rejected initialization created a session' >&2
            return 1
        fi
    fi
    printf 'MCP HTTP %s: OK\n' "$expected"
}

check_initialize 200
check_initialize 403 -H 'Host: example.invalid'
grep -Fq 'Forbidden: Invalid Host header.' "$tmp/body"
check_initialize 403 -H 'Origin: https://example.invalid'
grep -Fq 'Forbidden: Invalid Origin header.' "$tmp/body"
