#!/bin/bash
# Telepíthető ZIP-ek és a kattintható demó előállítása
set -e; cd "$(dirname "$0")"; mkdir -p telepitheto; rm -f telepitheto/*.zip
zip -qr telepitheto/szirony-bolt.zip szirony-bolt; zip -qr telepitheto/szirony.zip szirony
python3 demo-forras/epit.py "${1:-demo}"; ls -la telepitheto
