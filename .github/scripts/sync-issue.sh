#!/usr/bin/env bash
# Opens or updates the sync-failure issue, or closes it after a recovered run.
set -euo pipefail

label="sync-failure"
max_body=60000
action="${1:?usage: sync-issue.sh open|close}"

open_issue() {
  gh issue list --label "$label" --state open --json number --jq '.[0].number // empty'
}

case "$action" in
  open)
    gh label create "$label" --color B60205 --description "The scheduled icon set sync failed" --force

    failed="$(printf '%s\n' "${OUTCOMES:-}" | sed -n 's/=failure$//p' | paste -sd ',' - | sed 's/,/, /g')"
    body="Run: ${RUN_URL}"$'\n\n'"Failed step: ${failed:-unknown}"
    if [ -f build/sync-report.md ]; then
      body+=$'\n\n'"$(cat build/sync-report.md)"
    fi

    # GitHub rejects issue and comment bodies over 65,536 characters, and then no issue opens at all.
    if [ "${#body}" -gt "$max_body" ]; then
      suffix=$'\n\n'"… truncated; see the run: ${RUN_URL}"
      body="${body:0:$((max_body - ${#suffix}))}${suffix}"
    fi

    number="$(open_issue)"
    if [ -n "$number" ]; then
      gh issue comment "$number" --body "$body"
    else
      gh issue create --title "Icon set sync is failing" --label "$label" --body "$body"
    fi
    ;;
  close)
    number="$(open_issue)"
    if [ -n "$number" ]; then
      gh issue close "$number" --comment "Sync recovered: ${RUN_URL}"
    fi
    ;;
  *)
    echo "usage: sync-issue.sh open|close" >&2
    exit 2
    ;;
esac
