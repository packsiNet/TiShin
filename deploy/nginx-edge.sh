#!/usr/bin/env bash
set -Eeuo pipefail

config=/etc/nginx/conf.d/tishin-production.conf
webroot=/var/lib/tishin-acme
cert_dir=/etc/letsencrypt/live/tishin-production
domains=(t-shin.ir admin.t-shin.ir panel.t-shin.ir)

if ! command -v certbot >/dev/null; then
    export DEBIAN_FRONTEND=noninteractive
    apt-get update
    apt-get install -y --no-remove certbot
fi

# Keep other nginx sites intact. An existing exact vhost needs an explicit migration.
nginx_dump=$(nginx -T 2>/dev/null)
if awk -v managed="$config" '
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

mkdir -p "$webroot" /etc/letsencrypt/renewal-hooks/deploy
nginx_work=$(mktemp -d)
trap 'rm -rf -- "$nginx_work"' EXIT

write_http() {
    cat <<'NGINX'
# Managed by TiShin deployment.
server {
    listen 80;
    listen [::]:80;
    server_name t-shin.ir admin.t-shin.ir panel.t-shin.ir;

    location ^~ /.well-known/acme-challenge/ {
        root /var/lib/tishin-acme;
        try_files $uri =404;
    }

    location / {
        return 308 https://$host$request_uri;
    }
}
NGINX
}

install_config() {
    if [[ -f "$config" ]] && ! head -1 "$config" | grep -Fxq '# Managed by TiShin deployment.'; then
        echo "Existing file is unmanaged: $config" >&2
        return 1
    fi

    rm -f "$nginx_work/previous"
    if [[ -f "$config" ]]; then
        cp "$config" "$nginx_work/previous"
    fi
    install -m 0644 "$nginx_work/site" "$config"
    if ! nginx -t || ! systemctl reload nginx; then
        if [[ -f "$nginx_work/previous" ]]; then
            install -m 0644 "$nginx_work/previous" "$config"
        else
            rm -f "$config"
        fi
        nginx -t && systemctl reload nginx || true
        return 1
    fi
}

if [[ ! -s "$cert_dir/fullchain.pem" ]]; then
    write_http > "$nginx_work/site"
    install_config
fi

cert_args=()
for domain in "${domains[@]}"; do cert_args+=(-d "$domain"); done
certbot certonly --non-interactive --agree-tos --register-unsafely-without-email --keep-until-expiring \
    --webroot --webroot-path "$webroot" --cert-name tishin-production "${cert_args[@]}"

write_http > "$nginx_work/site"
cat >> "$nginx_work/site" <<'NGINX'
server {
    listen 443 ssl;
    listen [::]:443 ssl;
    server_name t-shin.ir admin.t-shin.ir panel.t-shin.ir;
    ssl_certificate /etc/letsencrypt/live/tishin-production/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/tishin-production/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    client_max_body_size 32m;

    location ~* \.(?:woff2?|ttf|otf)$ {
        add_header Access-Control-Allow-Origin "*" always;
        proxy_pass http://127.0.0.1:18080;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-Proto https;
        proxy_set_header X-Forwarded-For $remote_addr;
    }

    location / {
        proxy_pass http://127.0.0.1:18080;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-Proto https;
        proxy_set_header X-Forwarded-For $remote_addr;
    }

    location = /.well-known/tishin-release {
        proxy_pass http://127.0.0.1:18080;
        proxy_set_header Host $host;
        add_header Cache-Control "no-store" always;
    }
}
NGINX
install_config

cat > "$nginx_work/renew" <<'HOOK'
#!/bin/sh
case "$RENEWED_LINEAGE" in
    /etc/letsencrypt/live/tishin-production) systemctl reload nginx ;;
esac
HOOK
install -m 0755 "$nginx_work/renew" /etc/letsencrypt/renewal-hooks/deploy/tishin-nginx
systemctl enable --now certbot.timer
