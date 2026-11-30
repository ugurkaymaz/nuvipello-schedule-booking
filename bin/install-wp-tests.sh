#!/usr/bin/env bash
# Standard WordPress test-suite installer. Usage: install-wp-tests.sh <db-name> <db-user> <db-pass> [db-host] [wp-version]
set -euo pipefail
DB_NAME=$1; DB_USER=$2; DB_PASS=$3; DB_HOST=${4-localhost}; WP_VERSION=${5-latest}
WP_TESTS_DIR=${WP_TESTS_DIR-/tmp/wordpress-tests-lib}
WP_CORE_DIR=${WP_CORE_DIR-/tmp/wordpress}
mkdir -p "$WP_CORE_DIR" "$WP_TESTS_DIR"
if [ "$WP_VERSION" = "latest" ]; then BRANCH="trunk"; else BRANCH="tags/$WP_VERSION"; fi
curl -sL https://wordpress.org/latest.tar.gz | tar --strip-components=1 -zx -C "$WP_CORE_DIR"
svn export --quiet --force "https://develop.svn.wordpress.org/$BRANCH/tests/phpunit/includes/" "$WP_TESTS_DIR/includes"
svn export --quiet --force "https://develop.svn.wordpress.org/$BRANCH/tests/phpunit/data/" "$WP_TESTS_DIR/data"
curl -sL "https://develop.svn.wordpress.org/$BRANCH/wp-tests-config-sample.php" -o "$WP_TESTS_DIR/wp-tests-config.php"
sed -i "s:dirname( __FILE__ ) . '/src/':'$WP_CORE_DIR/':; s/youremptytestdbnamehere/$DB_NAME/; s/yourusernamehere/$DB_USER/; s/yourpasswordhere/$DB_PASS/; s|localhost|$DB_HOST|" "$WP_TESTS_DIR/wp-tests-config.php"
