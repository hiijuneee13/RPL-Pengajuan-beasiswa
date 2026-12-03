#!/usr/bin/env bash
# Membuat paket siap deploy: dist/beasiswa.zip
set -euo pipefail
cd "$(dirname "$0")/.."
mkdir -p dist
rm -f dist/beasiswa.zip
zip -r dist/beasiswa.zip public src database docs README.md \
    data/.gitkeep storage/uploads/.gitkeep -x "*.sqlite"
echo "Build selesai: dist/beasiswa.zip"
