#!/usr/bin/env bash
set -euo pipefail
release_sha=${1:?Release SHA is required}
origin_ip=${2:-}

options=(--silent --show-error --connect-timeout 5 --max-time 12)
if [[ -n "$origin_ip" ]]; then
    options+=(--noproxy '*')
    for domain in t-shin.ir admin.t-shin.ir panel.t-shin.ir; do
        options+=(--resolve "$domain:443:$origin_ip")
    done
fi

for attempt in {1..36}; do
    if [[ $(curl "${options[@]}" --fail https://t-shin.ir/.well-known/tishin-release 2>/dev/null) == "$release_sha" ]] \
        && curl "${options[@]}" --fail -o /dev/null https://admin.t-shin.ir/wp-login.php 2>/dev/null \
        && curl "${options[@]}" --fail -o /dev/null https://panel.t-shin.ir/ 2>/dev/null; then
        break
    fi
    if (( attempt == 36 )); then
        echo 'The expected release or HTTPS on one of the three domains is unavailable.' >&2
        for domain in t-shin.ir admin.t-shin.ir panel.t-shin.ir; do
            curl "${options[@]}" --fail -o /dev/null "https://$domain/.well-known/tishin-release" || true
        done
        exit 1
    fi
    sleep 5
done

curl "${options[@]}" --fail https://t-shin.ir/ | awk '/\/wp-content\/themes\/rokhsar\// { found=1 } END { exit !found }'

admin_location=$(curl "${options[@]}" --fail -o /dev/null -w '%{redirect_url}' https://admin.t-shin.ir/)
panel_location=$(curl "${options[@]}" --fail -o /dev/null -w '%{redirect_url}' https://panel.t-shin.ir/)
[[ "$admin_location" == https://admin.t-shin.ir/store-admin/ ]]
curl "${options[@]}" --fail https://admin.t-shin.ir/store-admin/ | awk '/name="login_token"/ { found=1 } END { exit !found }'
[[ "$panel_location" == https://panel.t-shin.ir/* && "$panel_location" != https://panel.t-shin.ir/ ]]
[[ $(curl "${options[@]}" --fail --location --max-redirs 5 -o /dev/null -w '%{http_code}' "$panel_location") == 200 ]]
echo "Release $release_sha is reachable over HTTPS on all three domains."
