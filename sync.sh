#!/bin/bash
set -euo pipefail
cd -- "$(dirname -- "${BASH_SOURCE[0]}")"
command -v flock >/dev/null
exec 8>"$HOME/.alnasr-sync.lock"
flock -n 8 || exit 0
git_bin=/usr/local/cpanel/3rdparty/bin/git
if [[ ! -x "$git_bin" ]]; then
    git_bin="$(command -v git)"
fi
if [[ "$("$git_bin" branch --show-current)" != backend-deploy ]]; then
    echo 'Refusing deployment: the production repository must use backend-deploy.' >&2
    exit 1
fi
"$git_bin" fetch origin backend-deploy
"$git_bin" merge --ff-only FETCH_HEAD
commit="$("$git_bin" rev-parse HEAD)"
state_file="$HOME/.alnasr-deployed-commit"
if [[ -f "$state_file" && "$(cat "$state_file")" == "$commit" ]]; then
    exit 0
fi
/bin/bash deploy.sh
printf '%s\n' "$commit" > "$state_file"
echo "Backend deployed with pending migrations: $commit"
