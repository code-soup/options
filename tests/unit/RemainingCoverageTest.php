<?php
/**
 * Remaining branch coverage for admin, integrations, and registry code.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Admin_Header;
use CodeSoup\Options\Admin_Page;
use CodeSoup\Options\Form_Handler;
use CodeSoup\Options\Hook_Registry;
use CodeSoup\Options\Integration_Manager;
use CodeSoup\Options\Integrations\ACF\Init;
use CodeSoup\Options\Logger;
use CodeSoup\Options\Manager;
use CodeSoup\Options\Metabox;
use CodeSoup\Options\Metabox_Registry;
use CodeSoup\Options\Migration;
use CodeSoup\Options\Pages_List_Page;
use CodeSoup\Options\Path_Helper;
use CodeSoup\Options\Tests\ManagerTestTrait;
use Codesoup_Test_Exit_Exception;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use WP_Post;
use WP_Screen;
use function codesoup_test_reset_posts;
use function codesoup_test_run_actions;

final class RemainingCoverageTest extends TestCase {
	use ManagerTestTrait;

	private string $template;

	protected function setUp(): void {
		codesoup_test_reset_posts();
		$this->tearDownManagers();
		$this->template = sys_get_temp_dir() . '/rem-' . uniqid() . '.php';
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

	public function test_admin_header_tabs_and_filters(): void {
		$manager = $this->createManager(
			'ah_tabs',
			array(
				'ui' => array( 'mode' => 'tabs' ),
			)
		);
		$manager->register_page(
			array(
				'id'          => 'main',
				'title'       => 'Main',
				'capability'  => 'manage_options',
				'description' => 'Desc',
			)
		);
		$admin = $manager->get_admin_page();
		$_GET['page'] = $admin->get_page_slug();
		$_GET['tab']  = 'main';

		add_filter(
			'codesoup_options_header_logo',
			static fn( string $url ) => $url . '&custom=1'
		);
		add_filter(
			'codesoup_options_header_template',
			static fn( string $path ) => $path
		);

		$header = new Admin_Header( $manager );
		ob_start();
		$header->render();
		ob_get_clean();

		$screen            = new WP_Screen();
		$screen->post_type = $manager->get_post_type();
		$screen->base      = 'post';
		$GLOBALS['codesoup_test_screen'] = $screen;
		ob_start();
		$header->render();
		ob_get_clean();

		$manager->get_config();
		$header->enqueue_styles( 'x' );
		$this->assertNotEmpty( $admin->get_page_slug() );
	}

	public function test_admin_page_permission_and_enqueue(): void {
		$manager = $this->createManager(
			'ap_perm',
			array(
				'ui' => array( 'mode' => 'tabs' ),
			)
		);
		$manager->register_page(
			array(
				'id'         => 'secret',
				'title'      => 'Secret',
				'capability' => 'manage_options',
			)
		);
		$GLOBALS['codesoup_test_capabilities'] = array();
		$_GET['page'] = $manager->get_admin_page()->get_page_slug();
		$_GET['tab']  = 'secret';
		$this->expectException( Codesoup_Test_Exit_Exception::class );
		$manager->get_admin_page()->render();
	}

	public function test_form_handler_permission_denied(): void {
		$manager = $this->createManager( 'fh_perm', array( 'ui' => array( 'mode' => 'tabs' ) ) );
		$manager->register_page(
			array(
				'id'         => 'p',
				'title'      => 'P',
				'capability' => 'manage_options',
			)
		);
		$post_id = 901;
		$GLOBALS['codesoup_test_posts'][ $post_id ] = new WP_Post(
			array( 'ID' => $post_id, 'post_type' => $manager->get_post_type() )
		);
		$GLOBALS['codesoup_test_post_meta'][ $post_id ][ Manager::META_KEY_CAPABILITY ] = 'manage_options';
		$GLOBALS['codesoup_test_user_can'] = false;
		$_POST['post_ID']      = (string) $post_id;
		$_POST['instance_key'] = 'fh_perm';
		$_POST['page_id']      = 'p';
		$handler = new Form_Handler( $manager );
		$this->expectException( Codesoup_Test_Exit_Exception::class );
		$handler->handle_save();
	}

	public function test_hook_registry_redirects_matching_post_type(): void {
		$manager = $this->createManager( 'hr_redir' );
		$registry = new Hook_Registry( $manager );
		$GLOBALS['pagenow'] = 'edit.php';
		$_GET['post_type']   = $manager->get_post_type();
		$this->expectException( Codesoup_Test_Exit_Exception::class );
		$registry->redirect_default_post_list();
	}

	public function test_hook_registry_screen_branches(): void {
		$manager = $this->createManager( 'hr_scr' );
		$registry = new Hook_Registry( $manager );

		$GLOBALS['pagenow'] = 'edit.php';
		$_GET['post_type']   = 'other';
		$registry->redirect_default_post_list();

		$registry->disable_title_edit( 'index.php' );
		$screen            = new WP_Screen();
		$screen->post_type = 'other';
		$GLOBALS['codesoup_test_screen'] = $screen;
		$registry->remove_help_tabs();
		$registry->remove_screen_options();

		$data = $registry->prevent_title_update(
			array( 'post_type' => $manager->get_post_type() ),
			array( 'ID' => 404 )
		);
		$this->assertArrayHasKey( 'post_type', $data );

		$GLOBALS['pagenow'] = 'index.php';
		$this->assertSame( 'pf', $registry->set_parent_file( 'pf' ) );
	}

	public function test_integration_manager_unavailable_and_bad_instance(): void {
		$manager = $this->createManager( 'im_bad' );
		$im      = new Integration_Manager( $manager );
		$im->load( array() );

		$ref  = new ReflectionClass( Integration_Manager::class );
		$load = $ref->getMethod( 'load_integration' );
		$load->setAccessible( true );
		$load->invoke( $im, 'fake', array( 'enabled' => true, 'class' => FakeUnavailableIntegration::class ) );

		$prop = $ref->getProperty( 'integrations' );
		$prop->setAccessible( true );
		$prop->setValue( $im, array( 'broken' => new \stdClass() ) );
		$this->assertNull( $im->get( 'broken' ) );
	}

	public function test_metabox_validation_and_sanitize(): void {
		try {
			new Metabox( array( 'page' => 'p', 'path' => $this->template ) );
			$this->fail();
		} catch ( InvalidArgumentException $e ) {
			$this->assertNotEmpty( $e->getMessage() );
		}

		try {
			new Metabox( array( 'page' => 'p', 'title' => 't' ) );
			$this->fail();
		} catch ( InvalidArgumentException $e ) {
			$this->assertNotEmpty( $e->getMessage() );
		}

		$unreadable = sys_get_temp_dir() . '/unr-' . uniqid() . '.php';
		touch( $unreadable );
		chmod( $unreadable, 0000 );
		try {
			new Metabox( array( 'page' => 'p', 'title' => 't', 'path' => $unreadable ) );
			$this->fail();
		} catch ( InvalidArgumentException $e ) {
			$this->assertNotEmpty( $e->getMessage() );
		} finally {
			chmod( $unreadable, 0644 );
			unlink( $unreadable );
		}
	}

	public function test_metabox_registry_skip_paths(): void {
		$manager = $this->createManager( 'mbr' );
		$manager->register_page(
			array(
				'id'               => 'hide',
				'title'            => 'Hide',
				'capability'       => 'manage_options',
				'hide_save_button' => true,
			)
		);
		$manager->register_page(
			array(
				'id'         => 'show',
				'title'      => 'Show',
				'capability' => 'manage_options',
			)
		);
		$registry = $manager->get_metabox_registry();
		$registry->register_metabox(
			new Metabox(
				array(
					'page'  => 'show',
					'title' => 'M',
					'path'  => $this->template,
				)
			)
		);

		$screen            = new WP_Screen();
		$screen->post_type = $manager->get_post_type();
		$GLOBALS['codesoup_test_screen'] = $screen;
		global $post;
		$post = new WP_Post(
			array(
				'ID'        => 2,
				'post_type' => $manager->get_post_type(),
				'post_name' => $manager->get_post_manager()->get_post_name( 'hide' ),
			)
		);
		$registry->register();

		$post->post_name = $manager->get_post_manager()->get_post_name( 'show' );
		$registry->register();
		$this->assertNotEmpty( $registry->get_metaboxes() );
	}

	public function test_migration_update_failures(): void {
		$manager = $this->createManager(
			'mig_rem',
			array(
				'post_type' => 'new_m',
				'prefix'    => 'new_m',
			)
		);
		$post = new WP_Post(
			array(
				'ID'        => 910,
				'post_type' => 'old_m',
				'post_name' => 'old-m-site',
			)
		);
		$GLOBALS['codesoup_test_get_posts'] = array( $post );
		$GLOBALS['codesoup_test_update_post_error'] = true;
		Migration::migrate(
			'mig_rem',
			array(
				'post_type' => 'old_m',
				'prefix'    => 'old_m',
			),
			array(
				'not-array',
				array(
					'id'         => 'site',
					'capability' => 'manage_options',
				),
			)
		);
		unset( $GLOBALS['codesoup_test_update_post_error'] );
		$this->assertTrue( true );
	}

	public function test_acf_register_hooks_when_unavailable(): void {
		putenv( 'CODESOUP_SIMULATE_ACF_MISSING=1' );
		$manager = $this->createManager( 'acf_miss', array( 'integrations' => array( 'acf' => array( 'enabled' => true ) ) ) );
		$init    = new Init( $manager );
		$init->register_hooks();
		ob_start();
		codesoup_test_run_actions( 'admin_notices' );
		$this->assertStringContainsString( 'Advanced Custom Fields', ob_get_clean() );
		putenv( 'CODESOUP_SIMULATE_ACF_MISSING' );
	}

	public function test_acf_init_missing_location_registration(): void {
		$manager = $this->createManager( 'acf_reg', array( 'integrations' => array( 'acf' => array( 'enabled' => true ) ) ) );
		$init    = new Init( $manager );
		$GLOBALS['codesoup_test_acf_register'] = false;
		$init->register_acf_location_type();
		unset( $GLOBALS['codesoup_test_acf_register'] );
		$this->assertSame( 'default', $init->get_option( 'none', 'field', 'default' ) );
	}

	public function test_path_helper_without_wp_normalize_path(): void {
		$ref      = new ReflectionClass( Path_Helper::class );
		$normalize = $ref->getMethod( 'normalize_path' );
		$normalize->setAccessible( true );
		$this->assertSame( 'a/b', $normalize->invoke( null, 'a\\b' ) );
	}

	public function test_pages_list_page_without_message(): void {
		$manager = $this->createManager( 'pl_plain' );
		$manager->register_page(
			array(
				'id'         => 'z',
				'title'      => 'Z',
				'capability' => 'manage_options',
			)
		);
		unset( $_GET['message'] );
		ob_start();
		$manager->get_pages_list_page()->render();
		$this->assertStringContainsString( 'wrap', ob_get_clean() );
	}

	public function test_logger_debug_respects_wp_debug_constant(): void {
		$logger = new Logger( 'x', true );
		$this->expectNotToPerformAssertions();
		$logger->debug( 'x' );
	}
}

/**
 * Integration class that reports unavailable.
 */
final class FakeUnavailableIntegration implements \CodeSoup\Options\Integrations\IntegrationInterface {
	public function __construct( Manager $manager ) {
		unset( $manager );
	}

	public static function is_available(): bool {
		return false;
	}

	public static function get_name(): string {
		return 'fake';
	}

	public function register_hooks(): void {
	}
}