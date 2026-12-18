#!/usr/bin/env bash
set -eu

package_root=$(cd "$(dirname "$0")/.." && pwd)
fixture_root=$(mktemp -d)
trap 'rm -rf "$fixture_root"' EXIT

bedrock="$fixture_root/bedrock"
theme="$bedrock/web/app/themes/child"
mkdir -p "$theme/blocks" "$theme/node_modules/dependency" "$theme/resources" "$bedrock/web/app/themes/wp-lemon"
printf '/* Theme Name: Test */\n' > "$theme/style.css"
printf "<?php\nadd_action('acf/init', 'register_fields');\n" > "$theme/fields-sample.php"
printf "<?php\nadd_action('acf/init', 'register_fields');\n" > "$theme/field-sample.php"
printf "<?php\nadd_action('acf/init', 'register_fields');\n" > "$theme/blocks/other.php"
printf '<?php invalid syntax !\n' > "$theme/node_modules/dependency/ignored.php"
printf '<?php invalid syntax !\n' > "$theme/resources/ignored.php"
printf '<?php invalid syntax !\n' > "$bedrock/web/app/themes/wp-lemon/ignored.php"

install_package() {
   project=$1
   installed="$project/vendor/studiolemon/wp-lemon-rector"
   mkdir -p "$installed/bin"
   cp "$package_root/rector.php" "$installed/rector.php"
   cp "$package_root/bin/wp-lemon-rector" "$installed/bin/wp-lemon-rector"
   printf "<?php require_once '%s/vendor/autoload.php';\n" "$package_root" > "$project/vendor/autoload.php"
   ln -s "$package_root/vendor/rector" "$project/vendor/rector"
}

install_package "$bedrock"
install_package "$theme"
mkdir -p "$theme/vendor/dependency"
printf '<?php invalid syntax !\n' > "$theme/vendor/dependency/ignored.php"

for project in "$bedrock" "$theme"; do
   status=0
   output=$(cd "$project" && php vendor/studiolemon/wp-lemon-rector/bin/wp-lemon-rector --dry-run --debug 2>&1) || status=$?
   if [ "$status" -ne 0 ] && [ "$status" -ne 2 ]; then
      printf '%s\n' "$output"
      exit 1
   fi
   printf '%s\n' "$output" | grep -F '[file] ' | grep -F 'fields-sample.php' > /dev/null
   printf '%s\n' "$output" | grep -F '[file] ' | grep -F 'field-sample.php' > /dev/null
   printf '%s\n' "$output" | grep -F '[file] ' | grep -F 'other.php' > /dev/null
   [ "$(printf '%s\n' "$output" | grep -Fc "+add_action('acf/include_fields'")" -eq 2 ]
   if printf '%s\n' "$output" | grep -E '\[ERROR\]|\[WARNING\]|ignored\.php|other\.php:' > /dev/null; then
      printf '%s\n' "$output"
      exit 1
   fi
done

printf 'Bedrock and theme-local integration checks passed.\n'