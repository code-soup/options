<?php
/**
 * Autoloader unit tests.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Autoloader;
use CodeSoup\Options\Config_Helper;
use CodeSoup\Options\Integrations\IntegrationInterface;
use CodeSoup\Options\Manager;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class AutoloaderTest extends TestCase {

	/**
	 * @return array<string, array{0: string, 1: string}>
	 */
	public static function class_file_provider(): array {
		return array(
			'manager'     => array( Manager::class, 'includes/class-manager.php' ),
			'config'      => array( Config_Helper::class, 'includes/utilities/class-config-helper.php' ),
			'integration' => array( IntegrationInterface::class, 'includes/integrations/integration-interface.php' ),
			'acf init'    => array( 'CodeSoup\\Options\\Integrations\\ACF\\Init', 'includes/integrations/acf/class-init.php' ),
		);
	}

	/**
	 * @dataProvider class_file_provider
	 */
	public function test_resolves_expected_file_path( string $class_name, string $relative_path ): void {
		$root      = dirname( __DIR__, 2 );
		$autoloader = new Autoloader( $root );

		$reflection = new ReflectionClass( Autoloader::class );
		$method     = $reflection->getMethod( 'get_file_path' );
		$method->setAccessible( true );

		$path = $method->invoke( $autoloader, $class_name );

		$this->assertSame( $root . '/' . $relative_path, $path );
		$this->assertFileExists( $path );
	}

	public function test_load_class_loads_mapped_class_file(): void {
		$root       = dirname( __DIR__, 2 );
		$autoloader = new Autoloader( $root );
		$autoloader->register();

		$this->assertTrue( class_exists( 'CodeSoup\\Options\\Path_Helper', true ) );
	}

	public function test_load_class_ignores_foreign_and_missing_files(): void {
		$root       = dirname( __DIR__, 2 );
		$autoloader = new Autoloader( $root );

		$reflection = new ReflectionClass( Autoloader::class );
		$load       = $reflection->getMethod( 'load_class' );
		$load->setAccessible( true );
		$load->invoke( $autoloader, 'Other\\Plugin\\Class' );
		$load->invoke( $autoloader, 'CodeSoup\\Options\\Does_Not_Exist' );
		$this->assertTrue( true );
	}
}