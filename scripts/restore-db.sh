#!/bin/sh
set -eu

dump=${1:?Indicare il file SQL nel container}
lock=/tmp/piccolomercato-import.lock
if ! mkdir "$lock"; then
    printf '%s\n' 'È già in corso un ripristino del database.' >&2
    exit 1
fi
trap 'rmdir "$lock"' EXIT

export MYSQL_PWD="$MYSQL_PASSWORD"
mysql_db() {
    mysql --protocol=tcp --host=127.0.0.1 --user="$MYSQL_USER" "$MYSQL_DATABASE" "$@"
}

tables=$(mysql_db --batch --skip-column-names --execute='SHOW TABLES')
if [ -n "$tables" ]; then
    printf '%s\n' 'Il ripristino richiede un database vuoto.' >&2
    exit 1
fi

mysql_db --binary-mode < "$dump"