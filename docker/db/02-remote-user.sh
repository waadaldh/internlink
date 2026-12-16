#!/bin/bash
# Server 2 - Database server: create the only account the Business tier may use.
# Least privilege: EXECUTE on the stored procedures only, no direct access to the tables.
set -e
mariadb -uroot -p"${MARIADB_ROOT_PASSWORD}" <<SQL
CREATE USER IF NOT EXISTS 'remote_user'@'%' IDENTIFIED BY '${REMOTE_USER_PASSWORD}';
GRANT EXECUTE ON internlink.* TO 'remote_user'@'%';
FLUSH PRIVILEGES;
SQL
