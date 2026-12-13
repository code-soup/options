<?php
/**
 * Run PHPStan in batches to avoid worker limits in constrained environments.
 *
 * @package CodeSoup\Options
 */

declare(strict_types=1);

$root    = dirname( __DIR__ );
$phpstan = $root . '/vendor/bin/phpstan';

if ( ! is_file( $phpstan ) ) {
	fwrite( STDERR, "PHPStan is not installed. Run composer install first.\n" );
	exit( 1 );
}

$batches = array(
	array(
		'includes/class-autoloader.php',
		'includes/class-manager.php',
		'includes/core',
		'includes/admin',
	),
	array(
		'includes/utilities',
		'includes/integrations',
		'includes/index.php',
	),
);

foreach ( $batches as $batch ) {
	$escaped = array_map( 'escapeshellarg', $batch );
	$command = escapeshellcmd( $phpstan ) . ' analyse --memory-limit=1G --no-progress ' . implode( ' ', $escaped );

	passthru( $command, $exit_code );
	if ( 0 !== $exit_code ) {
		exit( $exit_code );
	}
}

exit( 0 );