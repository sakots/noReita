#!/usr/bin/env bash
# Update an installed noReita v4 over SFTP or FTPS with the latest main branch from GitHub.
# Requires Git and curl (both are included in Git for Windows). Settings are read from .env.
set -euo pipefail

REPOSITORY_URL='https://github.com/sakots/noReita'

usage() {
  printf 'Usage: bash scripts/update-remote.sh [--dry-run | --yes] [ENV_FILE]\n'
  printf '  --dry-run  Check the connection and list the files without uploading.\n'
  printf '  --yes      Upload without asking for confirmation.\n'
  printf 'ENV_FILE defaults to .env next to this script (copy .env.example).\n'
}

die() {
  printf 'Error: %s\n' "$1" >&2
  exit 1
}

confirm() {
  local answer=''
  read -r -p "$1 [y/N] " answer || true
  [[ $answer == [yY] || $answer == [yY][eE][sS] ]]
}

mode=ask
case ${1:-} in
  --help) usage; exit 0 ;;
  --dry-run) mode=dry; shift ;;
  --yes) mode=yes; shift ;;
esac
if (( $# > 1 )) || [[ ${1:-} == -* ]]; then usage >&2; exit 2; fi

# Windows passes a path with backslashes.
script_path=${0//\\//}
if [[ $script_path != */* ]]; then script_path="./$script_path"; fi
env_file=${1:-"${script_path%/*}/.env"}
[[ -f $env_file && -r $env_file ]] || die "Settings file not found: $env_file (copy .env.example to .env)"

# The file is parsed, not executed, so passwords may contain any symbol.
PROTOCOL='' HOST='' PORT='' USERNAME='' PASSWORD='' REMOTE_DIR='' SFTP_KEY=''
bom=$'\xef\xbb\xbf'
while IFS= read -r line || [[ -n $line ]]; do
  line=${line#"$bom"}
  line=${line%$'\r'}
  if [[ $line =~ ^[[:blank:]]*(#|$) ]]; then continue; fi
  [[ $line =~ ^[[:blank:]]*([A-Z_]+)[[:blank:]]*=[[:blank:]]*(.*)$ ]] || die 'The settings file has a line that is not KEY=VALUE.'
  key=${BASH_REMATCH[1]}
  value=${BASH_REMATCH[2]}
  value=${value%"${value##*[![:blank:]]}"}
  if [[ $value =~ ^\"(.*)\"$ || $value =~ ^\'(.*)\'$ ]]; then value=${BASH_REMATCH[1]}; fi
  case $key in
    PROTOCOL | HOST | PORT | USERNAME | PASSWORD | REMOTE_DIR | SFTP_KEY) printf -v "$key" '%s' "$value" ;;
    *) die "Unknown setting: $key" ;;
  esac
done < "$env_file"

[[ $PROTOCOL == sftp || $PROTOCOL == ftps ]] || die 'PROTOCOL must be sftp or ftps.'
[[ $HOST =~ ^[a-zA-Z0-9]([a-zA-Z0-9.-]*[a-zA-Z0-9])?$ ]] || die 'HOST must be a host name without a protocol or path.'
[[ -n $USERNAME && $USERNAME != *:* ]] || die 'USERNAME is empty or contains a colon.'
if [[ $PROTOCOL == sftp ]]; then PORT=${PORT:-22}; else PORT=${PORT:-21}; fi
[[ $PORT =~ ^[0-9]{1,5}$ ]] && (( 10#$PORT >= 1 && 10#$PORT <= 65535 )) || die 'PORT must be between 1 and 65535.'
PORT=$((10#$PORT))
while [[ $REMOTE_DIR == ?*/ ]]; do REMOTE_DIR=${REMOTE_DIR%/}; done
[[ -n $REMOTE_DIR && /$REMOTE_DIR/ != */../* && /$REMOTE_DIR/ != */./* ]] || die 'REMOTE_DIR must be the directory that contains index.php.'
if [[ $PROTOCOL == ftps && -n $SFTP_KEY ]]; then die 'SFTP_KEY can only be used with PROTOCOL=sftp.'; fi
if [[ -z $PASSWORD && -z $SFTP_KEY ]]; then die 'Set PASSWORD (or SFTP_KEY for SFTP).'; fi
if [[ -n $SFTP_KEY ]]; then
  if [[ $SFTP_KEY == '~/'* ]]; then SFTP_KEY="$HOME/${SFTP_KEY#'~/'}"; fi
  if command -v cygpath >/dev/null; then SFTP_KEY=$(cygpath -am "$SFTP_KEY"); fi
  [[ -f $SFTP_KEY && -r $SFTP_KEY ]] || die "SFTP_KEY not found: $SFTP_KEY"
  # The key must stay reachable after changing to the work directory.
  if [[ $SFTP_KEY != /* && $SFTP_KEY != [a-zA-Z]:/* ]]; then SFTP_KEY="$PWD/$SFTP_KEY"; fi
fi

for command in git curl tar cmp; do
  command -v "$command" >/dev/null || die "Required command not found: $command"
done
transport=$PROTOCOL
if [[ $PROTOCOL == ftps && $PORT != 990 ]]; then transport=ftp; fi
protocols=" $(curl -q --version | sed -n 's/^Protocols: //p') "
[[ $protocols == *" $PROTOCOL "* ]] || die "This curl does not support $PROTOCOL. Install a curl build that does."

# Percent-encode a path into REPLY without starting a process per file.
encode_path() {
  local LC_ALL=C path=$1 i character code
  REPLY=''
  for (( i = 0; i < ${#path}; i++ )); do
    character=${path:i:1}
    case $character in
      [a-zA-Z0-9/._~-]) REPLY+=$character ;;
      *)
        printf -v code '%d' "'$character"
        printf -v code '%%%02X' "$(( code & 255 ))"
        REPLY+=$code
        ;;
    esac
  done
}

# Write one curl configuration option to standard output.
option() {
  local value=${2//\\/\\\\}
  printf '%s = "%s"\n' "$1" "${value//\"/\\\"}"
}

if [[ $REMOTE_DIR == /* ]]; then
  encode_path "${REMOTE_DIR#/}"
  # FTP paths are relative to the login directory unless the first slash is encoded.
  if [[ $PROTOCOL == ftps ]]; then REPLY="%2F$REPLY"; fi
else
  encode_path "$REMOTE_DIR"
  if [[ $PROTOCOL == sftp ]]; then REPLY="~/$REPLY"; fi
fi
base_url="$transport://$HOST:$PORT/$REPLY"

# Credentials go through standard input so that they appear in neither the process list nor a file.
# The remaining options are read from the given configuration file.
transfer() {
  local status=0
  {
    if [[ -n $SFTP_KEY ]]; then
      option user "$USERNAME:"
      option key "$SFTP_KEY"
      option pass "$PASSWORD"
    else
      option user "$USERNAME:$PASSWORD"
    fi
    if [[ $PROTOCOL == ftps ]]; then printf 'ssl-reqd\n'; fi
  } | curl -q --silent --show-error --fail-early --connect-timeout 30 --speed-limit 1 --speed-time 60 \
    --config - --config "$1" || status=$?
  case $status in
    0) return 0 ;;
    9 | 19 | 78) printf 'Check REMOTE_DIR.\n' >&2 ;;
    60) printf 'The server certificate or host key could not be verified. Check HOST and known_hosts.\n' >&2 ;;
    67) printf 'Login failed. Check USERNAME, PASSWORD and SFTP_KEY.\n' >&2 ;;
  esac
  return "$status"
}

work_directory=$(mktemp -d "${TMPDIR:-/tmp}/noreita-remote.XXXXXX")
# Windows cannot remove the current directory.
trap 'cd /; rm -rf -- "$work_directory"' EXIT
trap 'exit 130' HUP INT TERM

if [[ $PROTOCOL == sftp ]]; then
  known_host=$HOST
  if (( PORT != 22 )); then known_host="[$HOST]:$PORT"; fi
  known_hosts="$HOME/.ssh/known_hosts"
  if ! ssh-keygen -F "$known_host" -f "$known_hosts" >/dev/null 2>&1; then
    ssh-keyscan -T 15 -p "$PORT" "$HOST" 2>/dev/null | sed '/^#/d' > "$work_directory/hostkeys" || true
    [[ -s $work_directory/hostkeys ]] || die "Could not read the SSH host key of $known_host."
    printf 'First connection to %s. Compare these fingerprints with the ones published by your hosting provider:\n' "$known_host"
    ssh-keygen -lf "$work_directory/hostkeys"
    confirm 'Trust this server?' || die 'The host key was not accepted.'
    mkdir -p -m 700 "$HOME/.ssh"
    # Do not join the new entry to a last line that has no newline.
    if [[ -s $known_hosts && -n $(tail -c 1 "$known_hosts") ]]; then printf '\n' >> "$known_hosts"; fi
    cat "$work_directory/hostkeys" >> "$known_hosts"
  fi
fi

# Native Windows programs do not understand /tmp, so use relative paths from here on.
cd "$work_directory"

printf 'Downloading the latest main branch...\n'
git -c core.autocrlf=false -c advice.detachedHead=false clone --quiet --depth 1 --branch main "$REPOSITORY_URL.git" source
revision=$(git -C source rev-parse --short HEAD)

version_of() {
  sed -n "s/^const REITA_VER = '\(v[0-9][^']*\)'.*/\1/p" "$1"
}
new_version=$(version_of source/noreita/index.php)
[[ -n $new_version ]] || die 'The version of the main branch could not be read.'

printf 'Checking %s://%s:%s ...\n' "$PROTOCOL" "$HOST" "$PORT"
{ option url "$base_url/index.php"; option output remote-index.php; } > check.cfg
transfer check.cfg || die 'Could not read index.php of the installed noReita.'
old_version=$(version_of remote-index.php)
[[ -n $old_version ]] || die 'REMOTE_DIR does not contain noReita v4. For v3, migrate config.php first (see docs/update.md).'
if [[ ${old_version%%.*} != "${new_version%%.*}" ]]; then
  die "Cannot update $old_version to $new_version. See docs/update.md."
fi

# The main branch has no vendor/. Take it from the latest release, which contains the same locked versions.
tag=$(curl -q --silent --show-error --fail --output release.html --write-out '%{redirect_url}' "$REPOSITORY_URL/releases/latest")
tag=${tag##*/}
[[ $tag =~ ^v[0-9.]+$ ]] || die 'The latest release could not be found.'
printf 'Downloading the PHP libraries of %s...\n' "$tag"
curl -q --silent --show-error --fail --location --output release.tar.gz \
  "$REPOSITORY_URL/releases/download/$tag/noReita_$tag.tar.gz"
mkdir release
tar -xzf release.tar.gz -C release noReita/noreita/composer.lock noReita/noreita/vendor
if ! cmp -s source/noreita/composer.lock release/noReita/noreita/composer.lock; then
  die "The PHP libraries of main differ from $tag. Nothing was uploaded; try again after the next release."
fi

# Only distributed files are listed. config.local.php, databases and posted images are never touched.
(cd release/noReita/noreita && find vendor -type f) > files.txt
git -C source/noreita -c core.quotePath=false ls-files >> files.txt
mv release/noReita/noreita/vendor source/noreita/vendor
total=$(( $(wc -l < files.txt) ))

{
  printf 'ftp-create-dirs\n'
  option write-out '%{urlnum}\n'
  while IFS= read -r file; do
    encode_path "$file"
    option url "$base_url/$REPLY"
    option upload-file "source/noreita/$file"
  done < files.txt
} > upload.cfg

printf '\nServer:  %s (%s)\n' "$HOST" "$REMOTE_DIR"
printf 'Update:  %s -> %s (main %s)\n' "$old_version" "$new_version" "$revision"
printf 'Files:   %s (settings, databases and posted images are kept)\n\n' "$total"
if [[ $mode == dry ]]; then
  cat files.txt
  printf '\nDry run: nothing was uploaded.\n'
  exit 0
fi
if [[ $mode == ask ]]; then
  confirm 'Have you made a backup, and do you want to update now?' || die 'Cancelled. Nothing was uploaded.'
fi

if ! transfer upload.cfg | {
  count=0
  while IFS= read -r _; do
    count=$(( count + 1 ))
    printf '\rUploading %d/%d' "$count" "$total"
  done
  printf '\n'
}; then
  die 'The upload stopped partway. Run this script again to complete the update.'
fi
printf 'Updated to %s (main %s). Open the board and check that it works.\n' "$new_version" "$revision"
