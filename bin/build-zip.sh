#!/usr/bin/env bash
# Build the installable zip (modules/servers/hitechcloud_storage). Needs the core (hitechcloud-whmcs-core) installed first.
# Usage: bin/build-zip.sh [version]
set -euo pipefail
root="$(cd "$(dirname "$0")/.." && pwd)"
version="${1:-dev}"
name="hitechcloud-whmcs-storage-${version}"
stage="$(mktemp -d)"
trap 'rm -rf "$stage"' EXIT
cp -R "$root/modules" "$stage/"
cp "$root/README.md" "$root/README.vi.md" "$root/LICENSE" "$root/CHANGELOG.md" "$stage/"
mkdir -p "$root/dist"
rm -f "$root/dist/$name.zip"
(cd "$stage" && zip -qr "$root/dist/$name.zip" .)
echo "dist/$name.zip"
