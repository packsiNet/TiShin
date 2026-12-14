#!/usr/bin/env bash
set -euo pipefail
umask 077

release_sha=${1:?Release SHA is required}
app_url=${2:?Application URL is required}
install -m 0700 -d /opt/tishin
incoming=$(mktemp -d /opt/tishin/incoming.XXXXXX)
trap 'rm -rf -- "$incoming"' EXIT
tar -xz -C "$incoming"
bash "$incoming/deploy/deploy.sh" "$release_sha" "$app_url" "$incoming"
