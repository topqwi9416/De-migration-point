#!/usr/bin/env bash
# Запуск на Linux (Ubuntu, РЕД ОС и др.): bash start-linux.sh [--port=8000] [--reconfigure]
set -eu
cd "$(dirname "$0")"

if ! command -v php >/dev/null 2>&1; then
    echo "[ОШИБКА] PHP не найден."
    echo "  Ubuntu:  sudo apt install php-cli php-mysql"
    echo "  РЕД ОС:  sudo dnf install php-cli php-mysqlnd   (названия пакетов зависят от версии)"
    exit 1
fi

exec php scripts/start.php "$@"
