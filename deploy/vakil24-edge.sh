#!/usr/bin/env bash
# The deployment and renewal jobs for the shared ingress use this Compose project.
vakil24_compose() {
    docker compose --project-name vakil24 -f /opt/vakil24/compose.json "$@"
}

vakil24_edge_ready() {
    local container mounts
    [[ -f /opt/vakil24/compose.json ]] || return 1
    container=$(vakil24_compose ps --status running --quiet edge) || return 1
    [[ -n "$container" ]] || return 1
    [[ $(vakil24_compose port edge 80) == *:80 && $(vakil24_compose port edge 443) == *:443 ]] || return 1
    mounts=$(docker inspect --format '{{range .Mounts}}{{println .Source .Destination}}{{end}}' "$container") || return 1
    grep -Fxq '/opt/vakil24/shared/nginx /etc/nginx/conf.d' <<< "$mounts" &&
        grep -Fxq '/opt/vakil24/shared/acme /var/www/acme' <<< "$mounts" &&
        grep -Fxq '/opt/vakil24/shared/letsencrypt /etc/letsencrypt' <<< "$mounts" &&
        docker network inspect vakil24_default >/dev/null
}
