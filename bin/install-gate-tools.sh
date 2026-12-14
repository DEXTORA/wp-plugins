#!/usr/bin/env bash
# Installs the pinned OSV-Scanner and actionlint binaries (linux x64, SHA-256 checked) and a
# "semgrep" wrapper that runs the digest-pinned Semgrep image, into $RUNNER_TEMP/bin.
# Used by the "Gate proof" job, so every G1 check is proven in CI.
# Dependabot does not update these pins: update each version and hash together
# (docs/handbook/CI.md §5).
set -euo pipefail

OSV_VERSION="2.7.1"
OSV_SHA256="fb7dab19a8bd9bbe5c3189f09d4b7ee1820c9553a23bac202648a56efd2f6ee8"
ACTIONLINT_VERSION="1.7.12"
ACTIONLINT_SHA256="8aca8db96f1b94770f1b0d72b6dddcb1ebb8123cb3712530b08cc387b349a3d8"
# Same image as .github/workflows/semgrep.yml.
SEMGREP_IMAGE="semgrep/semgrep:1.189.0@sha256:2408c330d17e5454690bb878ecbe48161ca20dca131c763128f0dc4b01e27d40"

DEST="${RUNNER_TEMP:?RUNNER_TEMP is not set}/bin"
mkdir -p "$DEST"

curl -fsSL --retry 3 -o "$RUNNER_TEMP/osv-scanner" \
	"https://github.com/google/osv-scanner/releases/download/v${OSV_VERSION}/osv-scanner_linux_amd64"
echo "${OSV_SHA256}  ${RUNNER_TEMP}/osv-scanner" | sha256sum -c -
install -m 0755 "$RUNNER_TEMP/osv-scanner" "$DEST/osv-scanner"

curl -fsSL --retry 3 -o "$RUNNER_TEMP/actionlint.tar.gz" \
	"https://github.com/rhysd/actionlint/releases/download/v${ACTIONLINT_VERSION}/actionlint_${ACTIONLINT_VERSION}_linux_amd64.tar.gz"
echo "${ACTIONLINT_SHA256}  ${RUNNER_TEMP}/actionlint.tar.gz" | sha256sum -c -
tar -xzf "$RUNNER_TEMP/actionlint.tar.gz" -C "$DEST" actionlint

docker pull --quiet "$SEMGREP_IMAGE"
# The wrapper mounts the workspace and /tmp at the same paths, so absolute paths still work.
cat > "$DEST/semgrep" <<WRAPPER
#!/usr/bin/env bash
exec docker run --rm -v "\$PWD:\$PWD" -v /tmp:/tmp -w "\$PWD" "${SEMGREP_IMAGE}" semgrep "\$@"
WRAPPER
chmod 0755 "$DEST/semgrep"

echo "$DEST" >> "${GITHUB_PATH:?GITHUB_PATH is not set}"
"$DEST/osv-scanner" --version | head -n 1
"$DEST/actionlint" -version | head -n 1
"$DEST/semgrep" --version
