#!/usr/bin/env bash
# Installs the pinned gitleaks release (linux x64) into $RUNNER_TEMP/bin and adds it to PATH.
# The CLI needs no licence key; gitleaks-action does for organisation repos (SECURITY.md G1).
# Dependabot does not update this pin: update VERSION and SHA256 together from the release
# checksums file (https://github.com/gitleaks/gitleaks/releases).
set -euo pipefail

VERSION="8.30.1"
SHA256="551f6fc83ea457d62a0d98237cbad105af8d557003051f41f3e7ca7b3f2470eb"
DEST="${RUNNER_TEMP:?RUNNER_TEMP is not set}/bin"
ARCHIVE="${RUNNER_TEMP}/gitleaks.tar.gz"

mkdir -p "$DEST"
curl -fsSL --retry 3 -o "$ARCHIVE" \
	"https://github.com/gitleaks/gitleaks/releases/download/v${VERSION}/gitleaks_${VERSION}_linux_x64.tar.gz"
echo "${SHA256}  ${ARCHIVE}" | sha256sum -c -
tar -xzf "$ARCHIVE" -C "$DEST" gitleaks
echo "$DEST" >> "${GITHUB_PATH:?GITHUB_PATH is not set}"
"$DEST/gitleaks" version
