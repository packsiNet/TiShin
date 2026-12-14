#!/usr/bin/env bash
set -euo pipefail

if command -v docker >/dev/null && docker compose version >/dev/null 2>&1; then
    if ! command -v curl >/dev/null || ! command -v openssl >/dev/null || ! command -v ss >/dev/null; then
        export DEBIAN_FRONTEND=noninteractive
        apt-get update
        apt-get install -y --no-remove ca-certificates curl openssl iproute2
    fi
    systemctl enable --now docker
    exit
fi

. /etc/os-release
case "$ID" in
    ubuntu|debian) ;;
    *) echo "Docker bootstrap supports Ubuntu and Debian. Install Docker Engine and Compose on $ID first." >&2; exit 1 ;;
esac

if command -v docker >/dev/null; then
    echo 'An existing Docker installation needs the Compose v2 plugin before deployment.' >&2
    exit 1
fi

export DEBIAN_FRONTEND=noninteractive
apt-get update
apt-get install -y --no-remove ca-certificates curl openssl iproute2
install -m 0755 -d /etc/apt/keyrings
curl -fsSL --retry 3 "https://download.docker.com/linux/$ID/gpg" -o /etc/apt/keyrings/docker.asc
chmod a+r /etc/apt/keyrings/docker.asc
cat > /etc/apt/sources.list.d/tishin-docker.sources <<APT
Types: deb
URIs: https://download.docker.com/linux/$ID
Suites: ${UBUNTU_CODENAME:-$VERSION_CODENAME}
Components: stable
Architectures: $(dpkg --print-architecture)
Signed-By: /etc/apt/keyrings/docker.asc
APT
apt-get update
apt-get install -y --no-remove docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
systemctl enable --now docker
