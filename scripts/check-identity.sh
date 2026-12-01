#!/bin/sh
# Lists the places of a php-src tree that use an op_array's opcodes pointer to
# tell functions apart, and fails on any that scripts/identity-allowlist.txt
# does not cover. Dedup makes distinct functions share their opcodes, so each
# such place must be handled (op_array not shared, or engine fixed) before it
# is allowed: a new one in a php-src update is caught here, not in production.
#
# usage: scripts/check-identity.sh <php-src-dir>
set -eu

repo=$(cd "$(dirname "$0")/.." && pwd)
tree=$1
allow="$repo/scripts/identity-allowlist.txt"

# Comparisons and casts of an opcodes pointer; the optimizer and the JIT work
# on one op_array at a time, and the JIT is exclusive with dedup.
found=$(cd "$tree" && grep -rnE \
	'opcodes[[:space:]]*[!=]=[^=]|[!=]=[[:space:]]*[A-Za-z_>.()-]*opcodes\b|\((void|uintptr_t|zend_ulong)[[:space:]]*\*?\)[[:space:]]*[A-Za-z_>.-]*opcodes\b' \
	--include='*.c' --include='*.h' Zend ext main sapi \
	| grep -vE '^(Zend/Optimizer|ext/opcache/jit)/|/tests/|^ext/opcache/zend_accelerator_dedup\.c:|^main/debug_gdb_scripts\.c:' \
	| sed -E 's/^([^:]+):[0-9]+:[[:space:]]*/\1: /' | sort -u)

known=$(grep -v '^#' "$allow" | grep . || true)
unknown=$(printf '%s\n' "$found" | while IFS= read -r line; do
	[ -z "$line" ] || printf '%s\n' "$known" | grep -qxF -- "$line" || printf '%s\n' "$line"
done)

if [ -n "$unknown" ]; then
	echo "opcodes used as a function identity, not covered by scripts/identity-allowlist.txt:" >&2
	printf '%s\n' "$unknown" >&2
	exit 1
fi
