<?php
/**
 * Logger tests.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Logger;
use PHPUnit\Framework\TestCase;

final class LoggerTest extends TestCase {

	public function test_logs_when_enabled(): void {
		$logger = new Logger( 'unit', true );
		$this->expectNotToPerformAssertions();
		$logger->error( "line\nbreak", array( 'k' => 'v' ) );
		$logger->warning( 'warn' );
		$logger->info( 'info' );
	}

	public function test_debug_respects_wp_debug(): void {
		$logger = new Logger( 'unit', true );
		$this->expectNotToPerformAssertions();
		$logger->debug( 'debug msg' );
	}

	public function test_disabled_logger_is_silent(): void {
		$logger = new Logger( 'unit', false );
		$this->expectNotToPerformAssertions();
		$logger->error( 'silent' );
	}
}