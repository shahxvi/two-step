#!/usr/bin/env bash
set -euo pipefail

project_root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd -P)"
output_dir="${1:-"${TMPDIR:-/tmp}"}"
mkdir -p "$output_dir"
output_dir="$(cd "$output_dir" && pwd -P)"

case "$output_dir/" in
  "$project_root/"*)
    printf 'Choose an output directory outside the project: %s\n' "$output_dir" >&2
    exit 1
    ;;
esac

if ! command -v zip >/dev/null 2>&1; then
  printf 'The zip utility is required. Install it with your Linux package manager.\n' >&2
  exit 1
fi

if ! command -v unzip >/dev/null 2>&1; then
  printf 'The unzip utility is required to verify the archive. Install it with your Linux package manager.\n' >&2
  exit 1
fi

archive="$output_dir/two-step-linux-$(date +%Y%m%d-%H%M%S).zip"
(
  cd "$project_root"
  zip -q -r -X "$archive" . \
    -x './.git' './.git/*' \
       './dist/*' \
       './.env' './.env.*' '*/.env' '*/.env.*' \
       './config/db.local.php' \
       './two_step.sql'
)

unzip -t "$archive" >/dev/null
printf 'Created and verified deployment archive:\n%s\n' "$archive"
