#!/usr/bin/env bash
set -euo pipefail

if [[ "${EUID}" -ne 0 ]]; then
  printf 'Run this script as root, for example: sudo %s /path/to/archive.zip\n' "$0" >&2
  exit 1
fi

if [[ "$#" -ne 1 || ! -f "$1" ]]; then
  printf 'Usage: sudo %s /path/to/two-step-linux-*.zip\n' "$0" >&2
  exit 1
fi

if [[ ! -r /etc/redhat-release ]]; then
  printf 'This deployment script supports Fedora and Red Hat-compatible Linux only.\n' >&2
  exit 1
fi

archive="$(realpath "$1")"
app_dir="/var/www/html/two-step"

if command -v dnf >/dev/null 2>&1; then
  package_manager="dnf"
elif command -v yum >/dev/null 2>&1; then
  package_manager="yum"
else
  printf 'Neither dnf nor yum was found; cannot install deployment prerequisites.\n' >&2
  exit 1
fi

"$package_manager" install -y httpd php php-mysqlnd php-mbstring mariadb-server unzip

if ! unzip -tq "$archive" >/dev/null; then
  printf 'The deployment archive is invalid: %s\n' "$archive" >&2
  exit 1
fi

while IFS= read -r entry; do
  entry="${entry#./}"
  if [[ "$entry" == /* || "/$entry/" == *"/../"* ]]; then
    printf 'Unsafe path in deployment archive: %s\n' "$entry" >&2
    exit 1
  fi
done < <(unzip -Z1 "$archive")

if zipinfo -l "$archive" | awk '$1 ~ /^l/ { found = 1 } END { exit !found }'; then
  printf 'Symbolic links are not allowed in the deployment archive.\n' >&2
  exit 1
fi

staging_dir="$(mktemp -d)"
trap 'rm -rf "$staging_dir"' EXIT
unzip -q "$archive" -d "$staging_dir"

if [[ ! -f "$staging_dir/index.html" || ! -f "$staging_dir/config/db.php" ]]; then
  printf 'Archive does not look like a Two Step deployment package.\n' >&2
  exit 1
fi

install -d -o root -g apache -m 0755 "$app_dir"
cp -a "$staging_dir/." "$app_dir/"
chown -R root:apache "$app_dir"
find "$app_dir" -type d -exec chmod 0755 {} +
find "$app_dir" -type f -exec chmod 0644 {} +
install -d -o root -g apache -m 2775 "$app_dir/images"

if command -v getenforce >/dev/null 2>&1 && [[ "$(getenforce)" != "Disabled" ]]; then
  "$package_manager" install -y policycoreutils-python-utils
  if ! command -v semanage >/dev/null 2>&1; then
    printf 'SELinux is enabled, but semanage is unavailable; cannot configure writable uploads.\n' >&2
    exit 1
  fi
  if ! semanage fcontext -a -t httpd_sys_rw_content_t "$app_dir/images(/.*)?"; then
    semanage fcontext -m -t httpd_sys_rw_content_t "$app_dir/images(/.*)?"
  fi
  restorecon -RF "$app_dir"
fi

httpd -t
systemctl enable --now httpd mariadb
systemctl restart httpd

printf '\nDeployment files installed at %s\n' "$app_dir"
printf 'Next: create the application database, configure TWO_STEP_DB_* in /etc/httpd/conf.d/, and restart httpd.\n'
printf 'This script does not change firewall rules. Open HTTP/HTTPS as appropriate for your server.\n'
