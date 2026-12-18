#!/usr/bin/env bash
# Build a signed Nextcloud appstore tarball at build/artifacts/hot_tracks.tar.gz
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
APP_ID=hot_tracks
STAGE_ROOT="${ROOT}/build/artifacts"
APP_DIR="${STAGE_ROOT}/${APP_ID}"
ARCHIVE="${STAGE_ROOT}/${APP_ID}.tar.gz"
KEY_FILE="${APP_PRIVATE_KEY_FILE:-${HOME}/.nextcloud/certificates/${APP_ID}.key}"
CERT_FILE="${APP_CERTIFICATE_FILE:-${ROOT}/certificates/${APP_ID}.crt}"
ROOT_CA_FILE="${APP_ROOT_CA_FILE:-${ROOT}/certificates/nextcloud-codesigning-root.crt}"

if [[ ! -f "${KEY_FILE}" ]]; then
	echo "Missing private key: ${KEY_FILE}" >&2
	echo "Set APP_PRIVATE_KEY_FILE or place the key at ~/.nextcloud/certificates/${APP_ID}.key" >&2
	exit 1
fi
if [[ ! -f "${CERT_FILE}" ]]; then
	echo "Missing code-signing certificate: ${CERT_FILE}" >&2
	exit 1
fi
if [[ ! -f "${ROOT_CA_FILE}" ]]; then
	echo "Missing Nextcloud code-signing CA bundle: ${ROOT_CA_FILE}" >&2
	exit 1
fi

export COPYFILE_DISABLE=1
rm -rf "${STAGE_ROOT}"
mkdir -p "${APP_DIR}"

INCLUDE=(
	appinfo
	css
	img
	js
	lib
	l10n
	templates
	CHANGELOG.md
	LICENSE
	README.md
)

for name in "${INCLUDE[@]}"; do
	src="${ROOT}/${name}"
	if [[ -d "${src}" ]]; then
		cp -a "${src}" "${APP_DIR}/"
	elif [[ -f "${src}" ]]; then
		cp -a "${src}" "${APP_DIR}/"
	else
		echo "Missing required path: ${src}" >&2
		exit 1
	fi
done

# Drop macOS junk if present. Nextcloud's integrity check ignores these names,
# but they should not ship in the tarball.
find "${APP_DIR}" -name '.DS_Store' -delete

SIGN_TOOL="${ROOT}/scripts/sign-tool"
if [[ ! -f "${SIGN_TOOL}/vendor/autoload.php" ]]; then
	composer install --working-dir="${SIGN_TOOL}" --no-interaction --no-progress --no-dev
fi
php "${ROOT}/scripts/sign-app.php" "${APP_DIR}" "${KEY_FILE}" "${CERT_FILE}" "${ROOT_CA_FILE}"

tar -czf "${ARCHIVE}" -C "${STAGE_ROOT}" "${APP_ID}"
VERSION="$(python3 - <<PY
import re
from pathlib import Path
text = Path('${APP_DIR}/appinfo/info.xml').read_text()
print(re.search(r'<version>([^<]+)</version>', text).group(1))
PY
)"
cp -f "${ARCHIVE}" "${STAGE_ROOT}/${APP_ID}-${VERSION}.tar.gz"

echo "Created ${ARCHIVE}"
echo "Created ${STAGE_ROOT}/${APP_ID}-${VERSION}.tar.gz"
# Avoid SIGPIPE/pipefail failure when head closes the pipe early.
tar -tzf "${ARCHIVE}" | head -20 || true
echo "..."
echo "files: $(tar -tzf "${ARCHIVE}" | wc -l | tr -d ' ')"
