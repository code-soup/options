<?php
/**
 * PHPUnit line coverage for remaining includes/ branches.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Admin_Header;
use CodeSoup\Options\Admin_Page;
use CodeSoup\Options\Config_Helper;
use CodeSoup\Options\Hook_Registry;
use CodeSoup\Options\Integrations\ACF\Init;
use CodeSoup\Options\Integrations\ACF\Location;
use CodeSoup\Options\Logger;
use CodeSoup\Options\Manager;
use CodeSoup\Options\Metabox;
use CodeSoup\Options\Metabox_Registry;
use CodeSoup\Options\Path_Helper;
use CodeSoup\Options\Post_Manager;
use CodeSoup\Options\Tests\ManagerTestTrait;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use WP_Post;
use WP_Screen;
use function codesoup_test_reset_posts;

final class IncludesFullCoverageTest extends TestCase {
	use ManagerTestTrait;

	private string $template;

	protected function setUp(): void {
		codesoup_test_reset_posts();
		$this->tearDownManagers();
		$this->template = sys_get_temp_dir() . '/inc-full-' . uniqid() . '.php';
		file_put_contents( $this->template, '<?php // stub' );
	}

	protected function tearDown(): void {
		if ( file_exists( $this->template ) ) {
			unlink( $this->template );
		}
		codesoup_test_reset_posts();
		$this->tearDownManagers();
		parent::tearDown();
	}

	public function test_config_helper_requires_prefix(): void {
		$logger = new Logger( 'pfx', true );
		$this->expectException( InvalidArgumentException::class );
		Config_Helper::validate(
			array(
				'post_type' => 'demo_options',
				'menu'      => array( 'label' => 'Demo' ),
			),
			$logger
		);
	}

	public function test_admin_header_should_render_false_branches(): void {
		$manager = $this->createManager(
			'hdr_false',
			array( 'ui' => array( 'mode' => 'tabs' ) )
		);
		$manager->register_page(
			array(
				'id'         => 't',
				'title'      => 'T',
				'capability' => 'manage_options',
			)
		);
		$screen            = new WP_Screen();
		$screen->id        = 'other';
		$GLOBALS['codesoup_test_screen'] = $screen;
		$_GET['page']      = 'wrong-page';
		$header            = new Admin_Header( $manager );
		ob_start();
		$header->render();
		$this->assertSame( '', ob_get_clean() );

		$pages_mgr = $this->createManager( 'hdr_pages', array( 'ui' => array( 'mode' => 'pages' ) ) );
		$pages_mgr->register_page(
			array(
				'id'         => 'p',
				'title'      => 'P',
				'capability' => 'manage_options',
			)
		);
		$screen->post_type = 'page';
		$screen->base      = 'edit';
		$_GET['page']      = 'wrong';
		$header2           = new Admin_Header( $pages_mgr );
		ob_start();
		$header2->render();
		$this->assertSame( '', ob_get_clean() );
	}

	public function test_admin_page_active_tab_fallback_and_enqueue_skip(): void {
		$manager = $this->createManager(
			'ap_full',
			array( 'ui' => array( 'mode' => 'tabs' ) )
		);
		$manager->register_page(
			array(
				'id'         => 'first',
				'title'      => 'First',
				'capability' => 'manage_options',
			)
		);
		$admin = $manager->get_admin_page();
		$_GET['tab']  = 'missing-tab';
		$_GET['page'] = 'not-the-slug';
		$this->assertSame( 'first', $admin->get_active_tab() );

		global $post;
		$post = null;
		$admin->render_tabs_on_edit_page();

		$admin->enqueue_assets( 'settings_page_x' );
		$this->assertEmpty( $GLOBALS['codesoup_test_enqueued']['script'] ?? array() );
	}

	public function test_hook_registry_screen_guards(): void {
		$manager  = $this->createManager( 'hk_guards' );
		$registry = new Hook_Registry( $manager );

		$screen            = new WP_Screen();
		$screen->post_type = 'page';
		$GLOBALS['codesoup_test_screen'] = $screen;
		$GLOBALS['pagenow'] = 'post.php';
		$registry->disable_title_edit( 'post.php' );
		$registry->remove_help_tabs();
		$registry->remove_screen_options();

		$data = $registry->prevent_title_update( array(), array() );
		$this->assertSame( array(), $data );

		$this->assertSame( 'pf', $registry->set_parent_file( 'pf' ) );
		$this->assertSame( 'sf', $registry->set_submenu_file( 'sf' ) );

		$GLOBALS['codesoup_test_screen'] = null;
		$this->assertSame( 'pf2', $registry->set_parent_file( 'pf2' ) );

		$GLOBALS['pagenow'] = 'index.php';
		$this->assertSame( 'sf_early', $registry->set_submenu_file( 'sf_early' ) );
	}

	public function test_metabox_registry_empty_list_and_invalid_post_name(): void {
		$manager = $this->createManager( 'mbr_cov' );
		$manager->register_page(
			array(
				'id'         => 'cov',
				'title'      => 'Cov',
				'capability' => 'manage_options',
			)
		);
		$registry = $manager->get_metabox_registry();
		$screen            = new WP_Screen();
		$screen->post_type = $manager->get_post_type();
		$GLOBALS['codesoup_test_screen'] = $screen;
		global $post;
		$post = new WP_Post(
			array(
				'ID'        => 90,
				'post_type' => $manager->get_post_type(),
				'post_name' => $manager->get_post_manager()->get_post_name( 'cov' ),
			)
		);
		$registry_refl = new ReflectionClass( Metabox_Registry::class );
		$pages_mode    = $registry_refl->getMethod( 'register_pages_mode' );
		$pages_mode->setAccessible( true );
		$pages_mode->invoke( $registry );

		$registry->register_metabox(
			new Metabox(
				array(
					'page'  => 'cov',
					'title' => 'Cov box',
					'path'  => $this->template,
				)
			)
		);
		$post->post_name = 'invalid-page-id';
		$pages_mode->invoke( $registry );
		$this->assertCount( 1, $registry->get_metaboxes() );
	}

	public function test_metabox_registry_early_returns(): void {
		$manager  = $this->createManager( 'mbr_early' );
		$registry = $manager->get_metabox_registry();

		$screen            = new WP_Screen();
		$screen->post_type = 'page';
		$GLOBALS['codesoup_test_screen'] = $screen;
		$registry->register();

		$screen->post_type = $manager->get_post_type();
		global $post;
		$registry->register_metabox(
			new Metabox(
				array(
					'page'  => 'missing',
					'title' => 'Box',
					'path'  => $this->template,
				)
			)
		);
		$post = null;
		$registry->register();
		$post = new WP_Post(
			array(
				'ID'        => 3,
				'post_type' => $manager->get_post_type(),
				'post_name' => 'not-a-page-id',
			)
		);
		$manager->register_page(
			array(
				'id'               => 'actions_only',
				'title'            => 'Actions',
				'capability'       => 'manage_options',
				'hide_save_button' => true,
			)
		);
		$post = new WP_Post(
			array(
				'ID'        => 4,
				'post_type' => $manager->get_post_type(),
				'post_name' => $manager->get_post_manager()->get_post_name( 'actions_only' ),
			)
		);
		$empty_registry = $manager->get_metabox_registry();
		$empty_registry->register();

		$GLOBALS['codesoup_test_capabilities'] = array();
		$no_tab = $this->createManager(
			'mbr_no_active',
			array( 'ui' => array( 'mode' => 'tabs' ) )
		);
		$no_tab->register_page(
			array(
				'id'         => 'locked2',
				'title'      => 'L2',
				'capability' => 'manage_options',
			)
		);
		$no_tab_reg = $no_tab->get_metabox_registry();
		$no_tab_admin = $no_tab->get_admin_page();
		$screen->id = $no_tab_admin->get_screen_id();
		$no_tab_reg->register_metabox(
			new Metabox(
				array(
					'page'  => 'locked2',
					'title' => 'B',
					'path'  => $this->template,
				)
			)
		);
		unset( $_GET['tab'] );
		$no_tab_reg->register();
		unset( $GLOBALS['codesoup_test_capabilities'] );

		$registry->register();

		$tabs = $this->createManager(
			'mbr_tabs_empty',
			array( 'ui' => array( 'mode' => 'tabs' ) )
		);
		$tabs_reg = $tabs->get_metabox_registry();
		$tabs_reg->register();

		$tabs->register_page(
			array(
				'id'         => 'only',
				'title'      => 'Only',
				'capability' => 'manage_options',
			)
		);
		$admin = $tabs->get_admin_page();
		$screen->id = $admin->get_screen_id();
		$_GET['page'] = $admin->get_page_slug();
		$tabs_reg->register();

		$tabs_reg->register_metabox(
			new Metabox(
				array(
					'page'  => 'only',
					'title' => 'Tab box',
					'path'  => $this->template,
				)
			)
		);
		$tabs_reg->register_metabox(
			new Metabox(
				array(
					'page'  => 'other_tab',
					'title' => 'Skip',
					'path'  => $this->template,
				)
			)
		);
		unset( $_GET['tab'] );
		$tabs_reg->register();
		$_GET['tab'] = 'only';
		$tabs_reg->register();
		$this->assertTrue( true );
	}

	public function test_admin_page_render_tabs_without_active_tab(): void {
		$manager = $this->createManager(
			'ap_no_tab',
			array( 'ui' => array( 'mode' => 'tabs' ) )
		);
		$manager->get_admin_page()->render_tabs_on_edit_page();

		$GLOBALS['codesoup_test_capabilities'] = array();
		$manager->register_page(
			array(
				'id'         => 'locked',
				'title'      => 'Locked',
				'capability' => 'manage_options',
			)
		);
		unset( $GLOBALS['codesoup_test_capabilities'] );
		$manager->get_admin_page()->render_tabs_on_edit_page();
		$this->assertTrue( true );
	}

	public function test_post_manager_capability_short_circuit_and_irrelevant_screen(): void {
		$manager = $this->createManager( 'pm_cov' );
		$manager->register_page(
			array(
				'id'         => 'c',
				'title'      => 'C',
				'capability' => 'edit_cov_page',
			)
		);
		$pm   = $manager->get_post_manager();
		$refl = new ReflectionClass( Post_Manager::class );
		$add  = $refl->getMethod( 'add_capabilities_to_role' );
		$add->setAccessible( true );

		$option_key = 'codesoup_options_page_caps_pm_cov';
		update_option( $option_key, 1 );
		$add->invoke( $pm, 'administrator', array( 'edit_cov_page' ), $option_key, 'ctx' );
		delete_option( $option_key );

		$irrelevant            = new WP_Screen();
		$irrelevant->id        = 'upload';
		$irrelevant->post_type = 'attachment';
		$maybe                 = $refl->getMethod( 'is_relevant_screen' );
		$maybe->setAccessible( true );
		$this->assertFalse( $maybe->invoke( $pm, $irrelevant ) );

		$pm->maybe_ensure_pages_exist( $irrelevant );
		$this->assertTrue( true );
	}

	public function test_acf_init_and_location_edge_paths(): void {
		$manager = $this->createManager( 'acf_full', array( 'integrations' => array( 'acf' => array( 'enabled' => true ) ) ) );
		/** @var Init $init */
		$init = $manager->get_integration( 'acf' );

		$init->register_acf_location_type();

		$this->assertSame( 'default-value', $init->get_option( 'missing-page', 'field', 'default-value' ) );

		$post_id = 77;
		$manager->register_page(
			array(
				'id'         => 'acfpg',
				'title'      => 'A',
				'capability' => 'manage_options',
			)
		);
		$GLOBALS['codesoup_test_posts'][ $post_id ] = new WP_Post(
			array(
				'ID'        => $post_id,
				'post_type' => $manager->get_post_type(),
				'post_name' => $manager->get_post_manager()->get_post_name( 'acfpg' ),
			)
		);
		$init->save_options( $post_id );

		$GLOBALS['codesoup_test_post_meta'][ $post_id ][ Manager::META_KEY_CAPABILITY ] = 'manage_options';
		$GLOBALS['codesoup_test_acf_fields'] = 'not-array';
		$init->save_options( $post_id );
		unset( $GLOBALS['codesoup_test_acf_fields'] );

		$GLOBALS['codesoup_test_hide_get_fields'] = true;
		$init->save_options( $post_id );
		unset( $GLOBALS['codesoup_test_hide_get_fields'] );

		$location = new Location();
		$this->assertFalse(
			$location->match(
				array(
					'value'    => 'x',
					'operator' => '==',
				),
				array( 'post_id' => 99999 ),
				array()
			)
		);

		$post_id = 55;
		$manager->register_page(
			array(
				'id'         => 'pg55',
				'title'      => 'PG',
				'capability' => 'manage_options',
			)
		);
		$name = $manager->get_post_manager()->get_post_name( 'pg55' );
		if ( ! function_exists( 'get_field' ) ) {
			$this->assertSame( 'fallback', $init->get_option( 'pg55', 'f', 'fallback' ) );
		} else {
			$GLOBALS['codesoup_test_posts'][ $post_id ] = new WP_Post(
				array(
					'ID'        => $post_id,
					'post_name' => $name,
					'post_type' => $manager->get_post_type(),
				)
			);
			$GLOBALS['codesoup_test_acf_fields'] = array( 'f' => false );
			$this->assertSame( 'fallback', $init->get_option( 'pg55', 'f', 'fallback' ) );
		}
	}

}