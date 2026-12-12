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
require_once $root . '/includes/class-autoloader.php';