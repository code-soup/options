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
use WP_Screen;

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

	public function test_get_admin_screen_id_fallback_without_live_screen(): void {
		$slug = 'codesoup-options-example';

		$this->assertSame(
			'toplevel_page_' . $slug,
			Path_Helper::get_admin_screen_id( $slug, null )
		);
		$this->assertSame(
			'tools.php_page_' . $slug,
			Path_Helper::get_admin_screen_id( $slug, 'tools.php' )
		);
	}

	public function test_get_admin_screen_id_uses_current_screen_on_matching_page(): void {
		$slug   = 'codesoup-options-mismatch';
		$wp_id  = 'ziploy-pro_page_' . $slug;
		$screen = new WP_Screen();
		$screen->id = $wp_id;

		$GLOBALS['codesoup_test_screen'] = $screen;
		$_GET['page']                      = $slug;

		$this->assertSame(
			$wp_id,
			Path_Helper::get_admin_screen_id( $slug, 'ziploy-pro-dashboard' )
		);

		unset( $_GET['page'] );
		$this->assertSame(
			'ziploy-pro-dashboard_page_' . $slug,
			Path_Helper::get_admin_screen_id( $slug, 'ziploy-pro-dashboard' )
		);
	}

	public function test_get_admin_screen_id_prefers_registered_hook_over_config_parent(): void {
		$slug            = 'codesoup-options-nested';
		$wrong_parent    = 'ziploy-pro-dashboard';
		$registered_hook = 'ziploy-pro_page_' . $slug;

		unset( $_GET['page'] );
		$GLOBALS['codesoup_test_screen'] = null;

		$this->assertSame(
			$registered_hook,
			Path_Helper::get_admin_screen_id( $slug, $wrong_parent, $registered_hook )
		);
	}

	public function test_get_admin_screen_id_registered_hook_fallback_on_matching_page_without_screen(): void {
		$slug            = 'codesoup-options-tabs';
		$registered_hook = 'tools.php_page_' . $slug;

		$_GET['page']                      = $slug;
		$GLOBALS['codesoup_test_screen'] = null;

		$this->assertSame(
			$registered_hook,
			Path_Helper::get_admin_screen_id( $slug, 'tools.php', $registered_hook )
		);

		unset( $_GET['page'] );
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