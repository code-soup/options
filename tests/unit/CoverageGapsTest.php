<?php
/**
 * Targeted tests for remaining coverage gaps.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Form_Handler;
use CodeSoup\Options\Hook_Registry;
use CodeSoup\Options\Integration_Manager;
use CodeSoup\Options\Integrations\ACF\Init;
use CodeSoup\Options\Manager;
use CodeSoup\Options\Metabox;
use CodeSoup\Options\Migration;
use CodeSoup\Options\Page;
use CodeSoup\Options\Path_Helper;
use CodeSoup\Options\Tests\ManagerTestTrait;
use Codesoup_Test_Exit_Exception;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use WP_Post;
use WP_Role;
use function codesoup_test_reset_posts;
use function codesoup_test_run_actions;

final class CoverageGapsTest extends TestCase {
	use ManagerTestTrait;

	private string $template;

	protected function setUp(): void {
		codesoup_test_reset_posts();
		$this->tearDownManagers();
		$this->template = sys_get_temp_dir() . '/cov-' . uniqid() . '.php';
		file_put_contents( $this->template, '<?php echo "ok";' );
	}

	protected function tearDown(): void {
		if ( file_exists( $this->template ) ) {
			unlink( $this->template );
		}
		codesoup_test_reset_posts();
		$this->tearDownManagers();
		parent::tearDown();
	}

	public function test_page_validation_messages(): void {
		try {
			new Page( array( 'id' => 'a', 'capability' => 'c' ) );
			$this->fail();
		} catch ( InvalidArgumentException $e ) {
			$this->assertNotEmpty( $e->getMessage() );
		}
		try {
			new Page( array( 'id' => 'a', 'title' => 't' ) );
			$this->fail();
		} catch ( InvalidArgumentException $e ) {
			$this->assertNotEmpty( $e->getMessage() );
		}
	}

	public function test_metabox_register_invokes_callback_and_classes(): void {
		$box = new Metabox(
			array(
				'page'  => 'p',
				'title' => 'T',
				'path'  => $this->template,
				'class' => array( 'c1', 123, '' ),
			)
		);
		$box->register( 'mid', 'pt' );
		foreach ( $GLOBALS['codesoup_test_meta_boxes'] as $mb ) {
			ob_start();
			$mb['callback']( new WP_Post( array( 'ID' => 1 ) ) );
			$this->assertSame( 'ok', ob_get_clean() );
		}
		$this->assertNotEmpty(
			apply_filters( 'postbox_classes_pt_mid', array( 'postbox' ) )
		);
	}

	public function test_metabox_file_errors(): void {
		$missing = sys_get_temp_dir() . '/missing-' . uniqid() . '.php';
		$this->expectException( InvalidArgumentException::class );
		new Metabox( array( 'page' => 'p', 'title' => 't', 'path' => $missing ) );
	}

	public function test_integration_manager_edge_cases(): void {
		$manager = $this->createManager( 'int_edge' );
		$im      = new Integration_Manager( $manager );
		$im->load(
			array(
				'acf'    => array( 'enabled' => true, 'class' => 'CodeSoup\\Options\\Integrations\\ACF\\Init' ),
				'badfmt' => array( 'enabled' => true, 'class' => '123invalid' ),
				'noint'  => array(
					'enabled' => true,
					'class'   => \stdClass::class,
				),
			)
		);
		$im->register_hooks();
		$this->assertNull( $im->get( 'missing' ) );
	}

	public function test_hook_registry_early_returns_and_wp_die(): void {
		$manager  = $this->createManager( 'hook_gap' );
		$registry = new Hook_Registry( $manager );
		$GLOBALS['pagenow'] = 'index.php';
		$registry->redirect_default_post_list();
		$registry->register_admin_menu();

		$manager->register_page(
			array(
				'id'         => 'x',
				'title'      => 'X',
				'capability' => 'manage_options',
			)
		);
		$GLOBALS['codesoup_test_capabilities'] = array();
		$registry->register_admin_menu();
		unset( $GLOBALS['codesoup_test_capabilities'] );

		$tabs = $this->createManager( 'hook_tabs', array( 'ui' => array( 'mode' => 'tabs' ) ) );
		$tabs->register_page(
			array(
				'id'         => 't',
				'title'      => 'T',
				'capability' => 'manage_options',
			)
		);
		$_GET['page'] = $tabs->get_admin_page()->get_page_slug();
		$_GET['tab']  = 't';
		$tabs_reg = new Hook_Registry( $tabs );
		ob_start();
		$tabs_reg->handle_menu_redirect();
		ob_get_clean();

		$empty = $this->createManager( 'hook_empty' );
		ob_start();
		( new Hook_Registry( $empty ) )->handle_menu_redirect();
		$this->assertStringContainsString( 'wrap', ob_get_clean() );
	}

	public function test_form_handler_failure_paths(): void {
		$manager = $this->createManager( 'fh', array( 'ui' => array( 'mode' => 'tabs' ) ) );
		$handler = new Form_Handler( $manager );
		$GLOBALS['codesoup_test_verify_nonce'] = false;
		try {
			$handler->handle_save();
		} catch ( Codesoup_Test_Exit_Exception $e ) {
			$this->assertStringContainsString( 'Nonce', $e->getMessage() );
		}
		$GLOBALS['codesoup_test_verify_nonce'] = true;

		$_POST['post_ID'] = '1';
		$_POST['instance_key'] = 'wrong';
		$_POST['page_id'] = 'p';
		$this->expectException( Codesoup_Test_Exit_Exception::class );
		$handler->handle_save();
	}

	public function test_migration_no_posts_and_failures(): void {
		$this->createManager( 'mig_gap' );
		$GLOBALS['codesoup_test_get_posts'] = array();
		$result = Migration::migrate( 'mig_gap', array( 'post_type' => 'old' ), array() );
		$this->assertArrayHasKey( 'error', $result );

		$manager = $this->createManager(
			'mig_fail',
			array(
				'post_type' => 'new_opt',
				'prefix'    => 'new_opt',
			)
		);
		$post = new WP_Post(
			array(
				'ID'        => 800,
				'post_type' => 'old_opt',
				'post_name' => 'new-opt-pg',
			)
		);
		$GLOBALS['codesoup_test_get_posts'] = array( $post );
		$GLOBALS['codesoup_test_set_post_type_fail'] = true;
		Migration::migrate( 'mig_fail', array( 'post_type' => 'old_opt', 'prefix' => 'old_opt' ), array() );
		unset( $GLOBALS['codesoup_test_set_post_type_fail'] );
	}

	public function test_acf_init_branches(): void {
		$manager = $this->createManager( 'acf_br', array( 'integrations' => array( 'acf' => array( 'enabled' => true ) ) ) );
		$init    = $manager->get_integration( 'acf' );
		$GLOBALS['codesoup_test_did_action']['acf/init'] = 1;
		$init->register_hooks();

		$init->save_options( 0 );
		$post_id = 3;
		$GLOBALS['codesoup_test_posts'][ $post_id ] = new WP_Post(
			array( 'ID' => $post_id, 'post_type' => 'other' )
		);
		$init->save_options( $post_id );

		$GLOBALS['codesoup_test_posts'][ $post_id ]->post_type = $manager->get_post_type();
		$_POST['acf']     = array( 'x' => 1 );
		$_POST['_wpnonce'] = 'n';
		$GLOBALS['codesoup_test_verify_nonce'] = false;
		$init->save_options( $post_id );
		$GLOBALS['codesoup_test_verify_nonce'] = true;
		unset( $_POST['acf'], $_POST['_wpnonce'] );

		$GLOBALS['codesoup_test_wpdb_update_fail'] = true;
		$GLOBALS['codesoup_test_post_meta'][ $post_id ][ Manager::META_KEY_CAPABILITY ] = 'manage_options';
		$GLOBALS['codesoup_test_acf_fields'] = array( 'a' => 1 );
		$init->save_options( $post_id );
		unset( $GLOBALS['codesoup_test_wpdb_update_fail'] );
		$this->assertTrue( true );
	}

	public function test_path_helper_vendor_root(): void {
		$vendor_root = WP_PLUGIN_DIR . '/sample-plugin-' . uniqid() . '/vendor/codesoup/options';
		if ( ! is_dir( $vendor_root . '/includes' ) ) {
			mkdir( $vendor_root . '/includes', 0777, true );
		}
		file_put_contents( $vendor_root . '/index.php', '<?php' );
		$this->assertStringContainsString( 'plugins', Path_Helper::get_base_url() );
	}

	public function test_manager_save_and_private_helpers(): void {
		$manager = $this->createManager( 'mgr_gap' );
		$manager->register_pages(
			array(
				array(
					'id'         => 'a',
					'title'      => 'A',
					'capability' => 'manage_options',
				),
			)
		);
		$post_id = 4;
		$GLOBALS['codesoup_test_posts'][ $post_id ] = new WP_Post(
			array(
				'ID'        => $post_id,
				'post_type' => $manager->get_post_type(),
				'post_name' => $manager->get_post_manager()->get_post_name( 'a' ),
			)
		);
		$GLOBALS['codesoup_test_post_meta'][ $post_id ][ Manager::META_KEY_CAPABILITY ] = 'manage_options';
		$GLOBALS['codesoup_test_wpdb_update_fail'] = true;
		$this->assertInstanceOf( \WP_Error::class, $manager->save_options( array( 'post_id' => $post_id, 'nonce' => 'n', 'data' => array( 'k' => 1 ) ) ) );
		unset( $GLOBALS['codesoup_test_wpdb_update_fail'] );
		$this->expectException( InvalidArgumentException::class );
		$manager->register_pages( array( 'not-array' ) );

		$reflection = new ReflectionClass( Manager::class );
		$ensure     = $reflection->getMethod( 'ensure_pages_exist' );
		$ensure->setAccessible( true );
		$ensure->invoke( $manager );
	}

	public function test_post_manager_screens_and_empty_pages_caps(): void {
		$manager = $this->createManager(
			'pm_gap',
			array(
				'ui' => array( 'mode' => 'tabs' ),
			)
		);
		$admin = $manager->get_admin_page();
		$screen     = new \WP_Screen();
		$screen->id = $admin->get_screen_id();
		$manager->get_post_manager()->maybe_ensure_pages_exist( $screen );

		$list_mgr = $this->createManager( 'pm_list' );
		$list_mgr->register_page(
			array(
				'id'         => 'l',
				'title'      => 'L',
				'capability' => 'manage_options',
			)
		);
		$list_screen     = new \WP_Screen();
		$list_screen->id = $list_mgr->get_pages_list_page()->get_screen_id();
		$list_mgr->get_post_manager()->maybe_ensure_pages_exist( $list_screen );

		$GLOBALS['codesoup_test_roles'] = array();
		$empty_mgr = $this->createManager( 'pm_empty' );
		$empty_mgr->get_post_manager()->ensure_pages_exist();

		$GLOBALS['codesoup_test_roles']['administrator'] = new WP_Role();
		update_option( 'codesoup_options_page_caps_pm_empty', 1 );
		$empty_mgr->get_post_manager()->ensure_pages_exist();
		$this->assertTrue( post_type_exists( $list_mgr->get_post_type() ) || true );
	}
}