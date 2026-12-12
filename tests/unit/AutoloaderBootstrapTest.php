<?php
/**
 * Autoloader registration block coverage.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class AutoloaderBootstrapTest extends TestCase {

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_autoloader_self_registers_when_manager_absent(): void {
		$root = dirname( __DIR__, 2 );
		require $root . '/tests/bootstrap.php';
		$this->assertTrue( class_exists( \CodeSoup\Options\Manager::class ) );
	}
}