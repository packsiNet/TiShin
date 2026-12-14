#!/usr/bin/env bash
set -Eeuo pipefail

edge=${1:?Ingress mode is required}
release_sha=${2:?Release SHA is required}
deploy_dir=$(cd -- "$(dirname -- "$0")" && pwd)
webroot=/var/lib/tishin-acme
cert_dir=/etc/letsencrypt/live/tishin-production
config=/etc/nginx/conf.d/tishin-production.conf
upstream=127.0.0.1:18080
domains=(t-shin.ir admin.t-shin.ir panel.t-shin.ir)

if [[ "$edge" == vakil24 ]]; then
    source "$deploy_dir/vakil24-edge.sh"
    exec 8>>/var/lock/vakil24-deploy.lock
    flock -w 1800 8
    if ! vakil24_edge_ready; then
        echo 'The shared Vakil24 ingress failed its container and mount checks.' >&2
        exit 1
    fi
    config=/opt/vakil24/shared/nginx/tishin-production.conf
    webroot=/var/www/acme
    upstream=tishin-wordpress:80
elif [[ "$edge" == nginx ]]; then
    if ! command -v certbot >/dev/null; then
        export DEBIAN_FRONTEND=noninteractive
        apt-get update
        apt-get install -y --no-remove certbot
    fi
    mkdir -p "$webroot" /etc/letsencrypt/renewal-hooks/deploy
else
    echo "Unsupported nginx ingress: $edge" >&2
    exit 1
fi

nginx_command() {
    if [[ "$edge" == vakil24 ]]; then
        vakil24_compose exec -T edge nginx "$@"
    else
        nginx "$@"
    fi
}

reload_nginx() {
    nginx_command -t || return
    if [[ "$edge" == vakil24 ]]; then
        nginx_command -s reload
    else
        systemctl reload nginx
    fi
}

# Keep other nginx sites intact. An existing exact vhost needs an explicit migration.
nginx_dump=$(nginx_command -T 2>/dev/null)
container_config=/etc/nginx/conf.d/tishin-production.conf
if awk -v managed="$container_config" '
    /^# configuration file / { owned = $0 == "# configuration file " managed ":"; next }
    !owned {
        sub(/#.*/, "")
        gsub(/[[:space:]]+/, " ")
        document = document " " $0
    }
    END {
        count = split(document, directives, ";")
        for (i = 1; i <= count; i++) {
            names = directives[i]
            if (!sub(/^.*[[:space:]{]server_name[[:space:]]+/, "", names)) continue
            size = split(names, hosts, /[[:space:]]+/)
            for (j = 1; j <= size; j++) {
                gsub(/["\047]/, "", hosts[j])
                if (tolower(hosts[j]) ~ /^(admin\.|panel\.)?t-shin\.ir\.?$/) exit 0
            }
        }
        exit 1
    }
' <<< "$nginx_dump"; then
    echo 'An existing nginx server_name already names a TiShin domain. Migrate that vhost before deploying.' >&2
    exit 1
fi

if [[ -e "$config" ]] && ! grep -Fxq '# Managed by TiShin deployment.' "$config"; then
    echo "Existing file is unmanaged: $config" >&2
    exit 1
fi

nginx_work=$(mktemp -d)
if [[ -f "$config" ]]; then
    cp -- "$config" "$nginx_work/previous"
fi

replace_config() {
    local pending
    pending=$(mktemp "$(dirname -- "$config")/.tishin.XXXXXX") || return
    if ! install -m 0644 -- "$1" "$pending" || ! mv -fT -- "$pending" "$config"; then
        rm -f -- "$pending"
        return 1
    fi
}

changed=false
finish() {
    local status=$?
    if [[ "$status" != 0 && "$changed" == true ]]; then
        if [[ -f "$nginx_work/previous" ]]; then
            replace_config "$nginx_work/previous" || true
        else
            rm -f -- "$config"
        fi
        reload_nginx || true
    fi
    rm -rf -- "$nginx_work"
}
trap finish EXIT

install_config() {
    replace_config "$nginx_work/site"
    changed=true
    reload_nginx
}

write_http() {
    local listen_ipv6=''
    if [[ "$edge" == nginx && -s /proc/net/if_inet6 ]]; then
        listen_ipv6='    listen [::]:80;'
    fi
    sed -e "s|ACME_ROOT|$webroot|" -e "s|HTTP_IPV6|$listen_ipv6|" <<'NGINX'
# Managed by TiShin deployment.
server {
    listen 80;
HTTP_IPV6
    server_name t-shin.ir admin.t-shin.ir panel.t-shin.ir;

    location ^~ /.well-known/acme-challenge/ {
        root ACME_ROOT;
        try_files $uri =404;
    }

    location / {
        return 308 https://$host$request_uri;
    }
}
NGINX
}

cert_file="$cert_dir/fullchain.pem"
if [[ "$edge" == vakil24 ]]; then
    cert_file="/opt/vakil24/shared/letsencrypt/live/tishin-production/fullchain.pem"
fi
if [[ ! -s "$cert_file" || ! -f "$config" ]]; then
    write_http > "$nginx_work/site"
    install_config
fi

cert_args=(certonly --non-interactive --agree-tos --register-unsafely-without-email --keep-until-expiring
    --webroot --webroot-path "$webroot" --cert-name tishin-production)
for domain in "${domains[@]}"; do cert_args+=(-d "$domain"); done
if [[ "$edge" == vakil24 ]]; then
    vakil24_compose run --rm --no-deps -T certbot "${cert_args[@]}"
else
    certbot "${cert_args[@]}"
fi

write_http > "$nginx_work/site"
sed "s|UPSTREAM_ADDRESS|$upstream|" >> "$nginx_work/site" <<'NGINX'
server {
    listen 443 ssl;
    server_name t-shin.ir admin.t-shin.ir panel.t-shin.ir;
    ssl_certificate /etc/letsencrypt/live/tishin-production/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/tishin-production/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    client_max_body_size 32m;
    set $tishin_upstream UPSTREAM_ADDRESS;

    location ~* \.(?:woff2?|ttf|otf)$ {
        add_header Access-Control-Allow-Origin "*" always;
        proxy_pass http://$tishin_upstream$request_uri;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-Proto https;
        proxy_set_header X-Forwarded-For $remote_addr;
    }

    location / {
        proxy_pass http://$tishin_upstream$request_uri;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-Proto https;
        proxy_set_header X-Forwarded-For $remote_addr;
    }

    location = /.well-known/tishin-release {
        proxy_pass http://$tishin_upstream$request_uri;
        proxy_set_header Host $host;
        add_header Cache-Control "no-store" always;
    }
}
NGINX
if [[ "$edge" == vakil24 ]]; then
    sed -i '/set \$tishin_upstream/i\    resolver 127.0.0.11 valid=10s ipv6=off;' "$nginx_work/site"
elif [[ -s /proc/net/if_inet6 ]]; then
    sed -i '/^    listen 443 ssl;$/a\    listen [::]:443 ssl;' "$nginx_work/site"
fi
install_config

if [[ "$edge" == nginx ]]; then
    cat > "$nginx_work/renew" <<'HOOK'
#!/bin/sh
case "$RENEWED_LINEAGE" in
    /etc/letsencrypt/live/tishin-production) systemctl reload nginx ;;
esac
HOOK
    install -m 0755 "$nginx_work/renew" /etc/letsencrypt/renewal-hooks/deploy/tishin-nginx
    systemctl enable --now certbot.timer
fi
bash "$deploy_dir/smoke.sh" "$release_sha" 127.0.0.1
