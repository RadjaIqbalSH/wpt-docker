#!/usr/bin/env bash
set -euo pipefail
RESULTS_DIR="/opt/wptsrc/www/results"
if [ -d "$RESULTS_DIR" ]; then
  chown -R application:application "$RESULTS_DIR" || true
  chmod -R u+rwX,go+rX "$RESULTS_DIR" || true
fi
