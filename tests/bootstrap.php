<?php
/**
 * PHPUnit bootstrap for CodeSoup Options.
 *
 * @package CodeSoup\Options\Tests
 */

declare(strict_types=1);

$root = dirname(__DIR__);

require_once $root . '/vendor/autoload.php';

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/tmp/wordpress/' );
}

$polyfill = $root . '/vendor/symfony/polyfill-php80/bootstrap.php';
if ( file_exists( $polyfill ) ) {
	require_once $polyfill;
}

require_once $root . '/tests/stubs/wp-functions.php';
require_once $root . '/tests/stubs/wp-functions-extended.php';

$wp_admin_includes = ABSPATH . 'wp-admin/includes';
if ( ! is_dir( $wp_admin_includes ) ) {
	mkdir( $wp_admin_includes, 0777, true );
}
$list_table_stub = $root . '/tests/stubs/wp-admin/includes/class-wp-list-table.php';
$list_table_dest = $wp_admin_includes . '/class-wp-list-table.php';
if ( ! file_exists( $list_table_dest ) ) {
	copy( $list_table_stub, $list_table_dest );
}

require_once $root . '/includes/class-autoloader.php';
require_once $root . '/includes/integrations/integration-interface.php';