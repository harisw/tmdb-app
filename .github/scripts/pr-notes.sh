#!/usr/bin/env bash
# Usage:
#   pr-notes.sh input BASE HEAD     print the model input for a PR (PR_TITLE env, PR_NOTES_BUDGET chars)
#   pr-notes.sh merge BODY BLOCK    print BODY with its marked block replaced by BLOCK; exit 3 if BODY has no markers
set -euo pipefail

START='<!-- pr-notes:start -->'
END='<!-- pr-notes:end -->'
PATHSPEC=(-- . ':!package-lock.json' ':!composer.lock' ':!public/build')

rank() {
    case $1 in
        database/migrations/* | config/* | routes/* | .github/* | infra/* | Dockerfile* | docker-compose* | composer.json | package.json | .env.example) echo 1 ;;
        app/* | database/* | bootstrap/*) echo 2 ;;
        resources/*) echo 3 ;;
        tests/*) echo 5 ;;
        *) echo 4 ;;
    esac
}

without_removal_only_hunks() {
    awk '
        function flush() { if (keep) printf "%s", hunk; hunk = ""; keep = 0 }
        /^@@/ { flush(); in_hunk = 1; hunk = $0 "\n"; next }
        !in_hunk { print; next }
        { hunk = hunk $0 "\n"; if (/^\+/) keep = 1 }
        END { flush() }
    '
}

input() {
    local range="$1...$2" budget=${PR_NOTES_BUDGET:-18000}
    local header file added removed used
    local -a numstat=() shown=()
    local -A patch=() status=()

    header="# PR title
${PR_TITLE:-}

# Project notes
$(awk '/^## /{ f = ($0 == "## Technology Stack") } f' CLAUDE.md)
$(awk '/^##+ /{ f = ($0 == "## Architecture Overview") } f' CLAUDE.md)

# Commits (oldest first)
$(git log --reverse --format='- %s%n%w(0,2,2)%b' "$1..$2" | grep -viE '^ *(co-authored-by|signed-off-by):' | cat -s | head -c 5000)
"
    mapfile -t numstat < <(git diff --no-renames --numstat "$range" "${PATHSPEC[@]}")
    used=$((${#header} + 200 + $(printf '%s\n' "${numstat[@]}" | wc -c) + ${#numstat[@]} * 20))

    for line in "${numstat[@]}"; do
        IFS=$'\t' read -r _ _ file <<<"$line"
        patch[$file]=$(git diff --no-renames --unified=2 "$range" -- "$file" | without_removal_only_hunks)
        status[$file]='removals only'
    done

    while IFS=$'\t' read -r _ _ file; do
        if ((used + ${#patch[$file]} + 1 <= budget)); then
            status[$file]='patch'
            shown+=("${patch[$file]}")
            used=$((used + ${#patch[$file]} + 1))
        else
            status[$file]='no patch'
        fi
    done < <(for file in "${!patch[@]}"; do
        [[ ${patch[$file]} == *$'\n@@'* ]] && printf '%s\t%s\t%s\n' "$(rank "$file")" "${#patch[$file]}" "$file"
    done | sort -t$'\t' -k1,1n -k2,2nr)

    printf '%s\n# Changed files (+added -removed [patch: shown below | no patch: left out for length | removals only: deleted, binary or nothing added])\n' "$header"
    for line in "${numstat[@]}"; do
        IFS=$'\t' read -r added removed file <<<"$line"
        printf -- '- %s +%s -%s [%s]\n' "$file" "$added" "$removed" "${status[$file]}"
    done
    printf '\n# Patches (hunks that only remove lines are left out)\n'
    printf '%s\n' "${shown[@]}"
}

merge() {
    local body
    body=$(tr -d '\r' <"$1")
    if [[ -z $body ]]; then
        cat "$2"
    elif [[ $body == *"$START"*"$END"* ]]; then
        printf '%s\n' "$body" | awk -v block="$2" -v start="$START" -v end="$END" '
            $0 == start { while ((getline line < block) > 0) print line; skip = 1; next }
            $0 == end { skip = 0; next }
            !skip { print }
        '
    else
        return 3
    fi
}

"$@"
