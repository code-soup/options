<?php
/**
 * Config_Helper unit tests.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Config_Helper;
use CodeSoup\Options\Logger;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ConfigHelperTest extends TestCase {

	public function test_normalize_maps_deprecated_flat_keys(): void {
		$normalized = Config_Helper::normalize(
			array(
				'menu_label'    => 'Settings',
				'ui_mode'       => 'tabs',
				'post_type'     => 'cs_demo_options',
				'prefix'        => 'cs_demo_',
			),
			'demo'
		);

		$this->assertSame( 'Settings', $normalized['menu']['label'] );
		$this->assertSame( 'tabs', $normalized['ui']['mode'] );
		$this->assertSame( 'cs_demo_options', $normalized['post_type'] );
	}

	public function test_has_deprecated_keys(): void {
		$this->assertTrue( Config_Helper::has_deprecated_keys( array( 'menu_icon' => 'dashicons-admin-generic' ) ) );
		$this->assertFalse( Config_Helper::has_deprecated_keys( array( 'menu' => array( 'icon' => 'dashicons-admin-generic' ) ) ) );
	}

	public function test_translate_key_for_nested_access(): void {
		$this->assertSame( array( 'menu', 'label' ), Config_Helper::translate_key( 'menu_label' ) );
		$this->assertNull( Config_Helper::translate_key( 'post_type' ) );
	}

	public function test_validate_requires_post_type_and_prefix(): void {
		$logger = new Logger( 'test', false );

		$this->expectException( InvalidArgumentException::class );
		Config_Helper::validate(
			array(
				'post_type' => '',
				'prefix'    => 'ok',
				'menu'      => array( 'label' => 'Label' ),
			),
			$logger
		);
	}

	public function test_validate_warnings_and_rules(): void {
		$logger = new Logger( 'test', true );
		$GLOBALS['codesoup_test_post_type_names'] = array( 'wp_similar_options' => 'wp_similar_options' );
		Config_Helper::validate(
			array(
				'post_type' => 'demo_options',
				'prefix'    => 'wp_',
				'menu'      => array(
					'label'    => 'L',
					'position' => 5,
					'icon'     => 'dashicons-admin-generic',
				),
				'revisions' => true,
			),
			$logger
		);
		$this->assertSame( array( 'menu', 'label' ), Config_Helper::get_mapping( 'menu_label' ) );
		$this->assertNotEmpty( Config_Helper::get_deprecated_keys() );
	}

	public function test_validate_empty_menu_label(): void {
		$logger = new Logger( 't', false );
		$this->expectException( InvalidArgumentException::class );
		Config_Helper::validate(
			array(
				'post_type' => 'x',
				'prefix'    => 'x_opt',
				'menu'      => array( 'label' => '' ),
			),
			$logger
		);
	}

	public function test_validate_position_and_icon_errors(): void {
		$logger = new Logger( 't', false );
		$this->expectException( InvalidArgumentException::class );
		Config_Helper::validate(
			array(
				'post_type' => 'x',
				'prefix'    => 'x_opt',
				'menu'      => array( 'label' => 'L', 'position' => 'bad' ),
			),
			$logger
		);
	}
}