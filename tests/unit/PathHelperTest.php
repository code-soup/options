<?php
/**
 * Path_Helper tests.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Path_Helper;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class PathHelperTest extends TestCase {

	public function test_asset_and_base_urls(): void {
		$url = Path_Helper::get_asset_url( 'css/admin.css' );
		$this->assertStringContainsString( 'assets/css/admin.css', $url );
		$this->assertNotEmpty( Path_Helper::get_base_url() );
		$this->assertDirectoryExists( Path_Helper::get_base_path() );
	}

	public function test_get_current_screen_returns_null_without_screen(): void {
		$GLOBALS['codesoup_test_screen'] = null;
		$this->assertNull( Path_Helper::get_current_screen() );
	}

	public function test_normalize_path_and_vendor_detection_via_reflection(): void {
		$reflection = new ReflectionClass( Path_Helper::class );
		$normalize  = $reflection->getMethod( 'normalize_path' );
		$normalize->setAccessible( true );
		$this->assertSame( 'a/b', $normalize->invoke( null, 'a\\b' ) );

		$vendor = $reflection->getMethod( 'is_standalone_plugin' );
		$vendor->setAccessible( true );
		$this->assertFalse( $vendor->invoke( null, '/wp-content/plugins/host/vendor/codesoup/options' ) );
		$this->assertTrue( $vendor->invoke( null, '/wp-content/plugins/codesoup-options' ) );

		$resolve = $reflection->getMethod( 'resolve_package_root' );
		$resolve->setAccessible( true );
		$under_plugins = WP_PLUGIN_DIR . '/path-helper-default-only';
		$this->assertSame( $under_plugins, $resolve->invoke( null, $under_plugins ) );
	}
}