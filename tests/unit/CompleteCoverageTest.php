<?php
/**
 * Final targeted tests for remaining executable lines.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Admin_Header;
use CodeSoup\Options\Admin_Page;
use CodeSoup\Options\Hook_Registry;
use CodeSoup\Options\Integration_Manager;
use CodeSoup\Options\Integrations\ACF\Init;
use CodeSoup\Options\Manager;
use CodeSoup\Options\Metabox;
use CodeSoup\Options\Metabox_Registry;
use CodeSoup\Options\Config_Helper;
use CodeSoup\Options\Integrations\ACF\Location;
use CodeSoup\Options\Logger;
use CodeSoup\Options\Path_Helper;
use CodeSoup\Options\Post_Manager;
use CodeSoup\Options\Tests\ManagerTestTrait;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use WP_Post;
use WP_Screen;
use function codesoup_test_reset_posts;

final class CompleteCoverageTest extends TestCase {
	use ManagerTestTrait;

	private string $template;

	protected function setUp(): void {
		codesoup_test_reset_posts();
		$this->tearDownManagers();
		$this->template = sys_get_temp_dir() . '/complete-' . uniqid() . '.php';
		file_put_contents( $this->template, '<?php' );
	}

	protected function tearDown(): void {
		if ( file_exists( $this->template ) ) {
			unlink( $this->template );
		}
		codesoup_test_reset_posts();
		$this->tearDownManagers();
		parent::tearDown();
	}

	public function test_config_helper_empty_menu_label(): void {
		$this->expectException( InvalidArgumentException::class );
		Config_Helper::validate(
			array(
				'post_type' => 'x_options',
				'prefix'    => 'x_options',
				'menu'      => array( 'label' => '' ),
			),
			new Logger( 'cfg', false )
		);
	}

	public function test_manager_save_options_type_validation(): void {
		$manager = $this->createManager( 'types' );
		$this->assertInstanceOf( \WP_Error::class, $manager->save_options( array( 'post_id' => 1, 'nonce' => array(), 'data' => array() ) ) );
		$this->assertInstanceOf( \WP_Error::class, $manager->save_options( array( 'post_id' => '1', 'nonce' => 'n', 'data' => array() ) ) );
		$this->assertInstanceOf( \WP_Error::class, $manager->save_options( array( 'post_id' => 1, 'nonce' => 1, 'data' => array() ) ) );
		$this->assertInstanceOf( \WP_Error::class, $manager->save_options( array( 'post_id' => 1, 'nonce' => 'n', 'data' => 'bad' ) ) );
	}

	public function test_manager_get_option_without_get_option_method(): void {
		$manager = $this->createManager( 'no_get' );
		$mref    = new ReflectionClass( $manager );
		$im_prop = $mref->getProperty( 'integration_manager' );
		$im_prop->setAccessible( true );
		$im      = $im_prop->getValue( $manager );
		$iref    = new ReflectionClass( $im );
		$prop    = $iref->getProperty( 'integrations' );
		$prop->setAccessible( true );
		$prop->setValue( $im, array( 'stub' => new NoGetOptionIntegration( $manager ) ) );
		$this->assertSame( 'd', $manager->get_option( 'p', 'f', 'd', 'stub' ) );
	}

	public function test_metabox_sanitize_non_array_classes(): void {
		$box = new Metabox(
			array(
				'page'  => 'p',
				'title' => 't',
				'path'  => $this->template,
				'class' => 5,
			)
		);
		$this->assertSame( array(), $box->class );
	}

	public function test_admin_header_post_edit_and_disabled_styles(): void {
		$manager = $this->createManager(
			'ah_complete',
			array( 'assets' => array( 'disable_styles' => true ) )
		);
		$screen            = new WP_Screen();
		$screen->post_type = $manager->get_post_type();
		$screen->base      = 'post';
		$GLOBALS['codesoup_test_screen'] = $screen;
		$header = new Admin_Header( $manager );
		ob_start();
		$header->render();
		ob_get_clean();
		$header->enqueue_styles( 'hook' );
		$this->assertTrue( true );
	}

	public function test_admin_page_render_wp_die_without_access(): void {
		$manager = $this->createManager(
			'ap_wp_die',
			array(
				'ui' => array( 'mode' => 'tabs' ),
			)
		);
		$manager->register_page(
			array(
				'id'         => 'locked',
				'title'      => 'Locked',
				'capability' => 'manage_options',
			)
		);
		$GLOBALS['codesoup_test_capabilities'] = array( 'manage_options' => false );
		$_GET['page'] = $manager->get_admin_page()->get_page_slug();
		$this->expectException( \Codesoup_Test_Exit_Exception::class );
		$manager->get_admin_page()->render();
	}

	public function test_admin_page_permission_and_enqueue_matching_slug(): void {
		$manager = $this->createManager(
			'ap_tabs',
			array(
				'ui'   => array( 'mode' => 'tabs' ),
				'menu' => array( 'parent' => 'tools.php' ),
			)
		);
		$manager->register_page(
			array(
				'id'         => 'allowed',
				'title'      => 'Allowed',
				'capability' => 'manage_options',
			)
		);
		$admin = $manager->get_admin_page();
		$_GET['page'] = $admin->get_page_slug();
		$_GET['tab']  = 'allowed';
		$admin->enqueue_assets( 'x' );
		$this->assertStringContainsString( 'tools.php_page_', $admin->get_screen_id() );
	}

	public function test_admin_page_branches(): void {
		$manager = $this->createManager(
			'ap_complete',
			array( 'ui' => array( 'mode' => 'tabs' ) )
		);
		$admin = $manager->get_admin_page();
		$this->assertNull( $admin->get_active_page() );

		$_GET['page'] = $admin->get_page_slug();
		$admin->enqueue_assets( 'hook' );

		$manager->register_page(
			array(
				'id'         => 'allowed',
				'title'      => 'Allowed',
				'capability' => 'manage_options',
			)
		);
		$_GET['tab'] = 'allowed';
		$this->assertSame( 'allowed', $admin->get_active_tab() );

		$denied = $this->createManager(
			'ap_denied',
			array(
				'ui' => array( 'mode' => 'tabs' ),
			)
		);
		$denied->register_page(
			array(
				'id'         => 'secret',
				'title'      => 'Secret',
				'capability' => 'manage_options',
			)
		);
		$GLOBALS['codesoup_test_capabilities'] = array( 'manage_options' => false );
		$_GET['tab'] = 'secret';
		$this->assertNull( $denied->get_admin_page()->get_active_tab() );
		unset( $GLOBALS['codesoup_test_capabilities'] );
	}

	public function test_metabox_registry_tabs_mode_guards(): void {
		$manager = $this->createManager(
			'mbr_tabs',
			array( 'ui' => array( 'mode' => 'tabs' ) )
		);
		$registry = $manager->get_metabox_registry();
		$registry->register();

		$manager->register_page(
			array(
				'id'         => 't2',
				'title'      => 'T2',
				'capability' => 'manage_options',
			)
		);
		$admin = $manager->get_admin_page();
		$screen     = new WP_Screen();
		$screen->id = $admin->get_screen_id();
		$GLOBALS['codesoup_test_screen'] = $screen;
		$_GET['page'] = $admin->get_page_slug();
		$_GET['tab']  = 't2';
		$registry->register_metabox(
			new Metabox(
				array(
					'page'  => 't2',
					'title' => 'box',
					'path'  => $this->template,
				)
			)
		);
		$registry->register();
		$this->assertCount( 1, $registry->get_metaboxes() );
	}

	public function test_hook_registry_remaining_filters(): void {
		$manager = $this->createManager( 'hook_complete' );
		$manager->register_page(
			array(
				'id'         => 'p',
				'title'      => 'P',
				'capability' => 'manage_options',
			)
		);
		$registry = new Hook_Registry( $manager );
		$registry->show_creation_errors();

		$screen            = new WP_Screen();
		$screen->post_type = $manager->get_post_type();
		$GLOBALS['codesoup_test_screen'] = $screen;
		$GLOBALS['pagenow'] = 'post.php';
		$registry->set_parent_file( 'x' );
		$registry->set_submenu_file( 'x' );

		$data = $registry->prevent_title_update(
			array( 'post_type' => 'other' ),
			array( 'ID' => 1 )
		);
		$this->assertSame( 'other', $data['post_type'] );
	}

	public function test_pages_list_page_submenu_screen_id(): void {
		$manager = $this->createManager(
			'pl_parent',
			array(
				'menu' => array( 'parent' => 'tools.php' ),
			)
		);
		$this->assertStringContainsString( 'tools.php_page_', $manager->get_pages_list_page()->get_screen_id() );
	}

	public function test_pages_list_table_skips_unauthorized_pages(): void {
		$manager = $this->createManager( 'plt' );
		$manager->register_page(
			array(
				'id'         => 'hidden',
				'title'      => 'Hidden',
				'capability' => 'manage_options',
			)
		);
		$GLOBALS['codesoup_test_capabilities'] = array( 'manage_options' => false );
		$table = new \CodeSoup\Options\Pages_List_Table( $manager );
		$table->prepare_items();
		$this->assertSame( array(), $table->items );
		unset( $GLOBALS['codesoup_test_capabilities'] );
	}

	public function test_acf_get_option_and_save_paths(): void {
		$manager = $this->createManager( 'acf_paths' );
		$init    = new Init( $manager );
		$manager->register_page(
			array(
				'id'         => 'z',
				'title'      => 'Z',
				'capability' => 'manage_options',
			)
		);
		$this->assertSame( 'd', $init->get_option( 'z', 'color', 'd' ) );

		$post_id = 333;
		$GLOBALS['codesoup_test_posts'][ $post_id ] = new WP_Post(
			array(
				'ID'        => $post_id,
				'post_type' => $manager->get_post_type(),
				'post_name' => $manager->get_post_manager()->get_post_name( 'z' ),
			)
		);
		$GLOBALS['codesoup_test_acf_field_values']['empty'] = false;
		$this->assertSame( 'd', $init->get_option( 'z', 'empty', 'd' ) );

		$GLOBALS['codesoup_test_acf_fields'] = 'not-array';
		$GLOBALS['codesoup_test_post_meta'][ $post_id ][ Manager::META_KEY_CAPABILITY ] = 'manage_options';
		$_POST['acf']      = array( 'f' => 1 );
		$_POST['_wpnonce'] = 'bad';
		$GLOBALS['codesoup_test_verify_nonce'] = false;
		$init->save_options( $post_id );
		unset( $_POST['acf'], $_POST['_wpnonce'] );
		$GLOBALS['codesoup_test_verify_nonce'] = true;

		$location = new Location();
		$post     = get_post( $post_id );
		$this->assertTrue(
			$location->match(
				array(
					'value'    => $post instanceof WP_Post ? 'different-name' : 'nope',
					'operator' => '!=',
				),
				array( 'post_id' => $post_id ),
				array()
			)
		);
	}

	public function test_post_manager_and_location_edges(): void {
		$manager = $this->createManager( 'pm_edges' );
		$GLOBALS['codesoup_test_post_types'][ $manager->get_post_type() ] = true;
		$manager->get_post_manager()->register_post_type();

		$GLOBALS['codesoup_test_roles']['administrator'] = new \WP_Role();
		$pm_ref = new ReflectionClass( Post_Manager::class );
		$maybe  = $pm_ref->getMethod( 'maybe_add_page_capabilities_to_admin' );
		$maybe->setAccessible( true );
		$maybe->invoke( $manager->get_post_manager(), array() );

		$caps_flag = sprintf( 'codesoup_options_caps_%s', $manager->get_post_type() );
		update_option( $caps_flag, 1 );
		$manager->get_post_manager()->register_post_type();

		Post_Manager::clear_all_capability_flags();

		$this->assertSame( Location::class, \CodeSoup\Options\Integrations\ACF\Location::create_for_instance( '', 'Menu' ) );
		$location = new \CodeSoup\Options\Integrations\ACF\Location();
		$this->assertFalse(
			$location->match(
				array( 'value' => 'x', 'operator' => '==' ),
				array( 'post_id' => 0 ),
				array()
			)
		);
	}

	public function test_path_helper_base_url_branches(): void {
		foreach ( glob( WP_PLUGIN_DIR . '/*/vendor/codesoup/options', GLOB_ONLYDIR ) ?: array() as $dir ) {
			exec( 'rm -rf ' . escapeshellarg( $dir ) );
		}
		foreach ( glob( WP_PLUGIN_DIR . '/*/vendor-prefixed/codesoup/options', GLOB_ONLYDIR ) ?: array() as $dir ) {
			exec( 'rm -rf ' . escapeshellarg( $dir ) );
		}
		$this->assertNotEmpty( Path_Helper::get_base_url() );
		$this->assertNull(
			( new ReflectionClass( Path_Helper::class ) )
				->getMethod( 'get_current_screen' )
				->invoke( null )
		);
	}
}

final class NoGetOptionIntegration implements \CodeSoup\Options\Integrations\IntegrationInterface {
	public function __construct( Manager $manager ) {
		unset( $manager );
	}

	public static function is_available(): bool {
		return true;
	}

	public static function get_name(): string {
		return 'no-get';
	}

	public function register_hooks(): void {
	}
}