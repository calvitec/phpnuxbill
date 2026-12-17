#!/bin/sh
set -e

cd /var/www/html

cat > config.php <<'PHP'
<?php
$forwardedProto = isset($_SERVER['HTTP_X_FORWARDED_PROTO'])
    ? strtolower(trim(explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'])[0]))
    : '';
$protocol = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)
    || $forwardedProto === 'https') ? 'https://' : 'http://';
$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
$baseDir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
define('APP_URL', $protocol . $host . $baseDir);

$_app_stage = 'Live';

$db_host = getenv('MYSQLHOST') ?: getenv('DB_HOST') ?: '127.0.0.1';
$db_port = getenv('MYSQLPORT') ?: getenv('DB_PORT') ?: '3306';
$db_user = getenv('MYSQLUSER') ?: getenv('DB_USER') ?: 'root';
$db_pass = getenv('MYSQLPASSWORD') ?: getenv('DB_PASSWORD') ?: '';
$db_name = getenv('MYSQLDATABASE') ?: getenv('DB_NAME') ?: 'phpnuxbill';

error_reporting(E_ERROR);
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
PHP

if [ -d pages_template ] && [ ! -d pages ]; then
    cp -a pages_template pages
fi

if [ -n "$MYSQLHOST" ] || [ -n "$DB_HOST" ]; then
    db_host="${MYSQLHOST:-$DB_HOST}"
    db_port="${MYSQLPORT:-${DB_PORT:-3306}}"
    db_user="${MYSQLUSER:-${DB_USER:-root}}"
    db_pass="${MYSQLPASSWORD:-${DB_PASSWORD:-}}"
    db_name="${MYSQLDATABASE:-${DB_NAME:-phpnuxbill}}"

    for i in $(seq 1 30); do
        if MYSQL_PWD="$db_pass" mysqladmin ping -h"$db_host" -P"$db_port" -u"$db_user" --silent >/dev/null 2>&1; then
            break
        fi
        sleep 2
    done

    table_exists=$(MYSQL_PWD="$db_pass" mysql -N -h"$db_host" -P"$db_port" -u"$db_user" -D"$db_name" \
        -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$db_name' AND table_name='tbl_appconfig';" 2>/dev/null || true)

    if [ "$table_exists" = "0" ] || [ -z "$table_exists" ]; then
        MYSQL_PWD="$db_pass" mysql -h"$db_host" -P"$db_port" -u"$db_user" -D"$db_name" < install/phpnuxbill.sql
    fi

    if [ -n "$VINCENTRAD_RESET_PASSWORD" ]; then
        php -r '
$password = getenv("VINCENTRAD_RESET_PASSWORD");
$mysqli = new mysqli(
    getenv("MYSQLHOST"),
    getenv("MYSQLUSER"),
    getenv("MYSQLPASSWORD"),
    getenv("MYSQLDATABASE"),
    (int) getenv("MYSQLPORT")
);
if ($mysqli->connect_errno) {
    throw new RuntimeException("database connection failed");
}
$mysqli->begin_transaction();
$setting = "CompanyName";
$brand = "VINCENTRAD";
$find = $mysqli->prepare("SELECT id FROM tbl_appconfig WHERE setting=?");
$find->bind_param("s", $setting);
$find->execute();
$find->store_result();
if ($find->num_rows > 0) {
    $find->bind_result($appConfigId);
    $find->fetch();
    $find->close();
    $update = $mysqli->prepare("UPDATE tbl_appconfig SET value=? WHERE setting=?");
    $update->bind_param("ss", $brand, $setting);
    $update->execute();
    $update->close();
} else {
    $find->close();
    $result = $mysqli->query("SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM tbl_appconfig");
    $nextId = (int) $result->fetch_assoc()["next_id"];
    $insert = $mysqli->prepare("INSERT INTO tbl_appconfig (id, setting, value) VALUES (?, ?, ?)");
    $insert->bind_param("iss", $nextId, $setting, $brand);
    $insert->execute();
    $insert->close();
}
$find = $mysqli->prepare(
    "SELECT id FROM tbl_users WHERE id=1 OR username=? LIMIT 2"
);
$admin = "admin";
$find->bind_param("s", $admin);
$find->execute();
$find->store_result();
if ($find->num_rows !== 1) {
    throw new RuntimeException("existing admin account was not identified exactly once");
}
$find->bind_result($adminId);
$find->fetch();
$find->close();

$stmt = $mysqli->prepare(
    "UPDATE tbl_users SET username=?, password=?, status=\"Active\" WHERE id=?"
);
$hash = sha1($password);
$stmt->bind_param("ssi", $admin, $hash, $adminId);
$stmt->execute();
if ($stmt->affected_rows !== 1) {
    throw new RuntimeException("existing admin account was not updated exactly once");
}
$stmt->close();
$mysqli->commit();
'
    fi
fi

chown -R www-data:www-data /var/www/html

exec "$@"
