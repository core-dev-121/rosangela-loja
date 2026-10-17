#!/bin/sh
# Local test server for the Rosangela store (WordPress Playground, PHP-WASM + SQLite).
export MSYS_NO_PATHCONV=1
cd "$(dirname "$0")"
L="$(pwd -W 2>/dev/null || pwd)"
exec npx -y @wp-playground/cli@latest server --port=9480 --wordpress-install-mode=do-not-attempt-installing   --mount-dir "$L/site" /wordpress   --mount-dir "$L/theme/rosangela" /wordpress/wp-content/themes/rosangela   --mount-dir "$L/mu" /wordpress/wp-content/mu-plugins   --mount-dir "$L/setup" /setup   --login
