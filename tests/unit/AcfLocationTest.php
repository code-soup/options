<?php
/**
 * ACF Location tests.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Integrations\ACF\Location;
use CodeSoup\Options\Tests\ManagerTestTrait;
use PHPUnit\Framework\TestCase;
use WP_Post;
use function codesoup_test_reset_posts;

final class AcfLocationTest extends TestCase {
	use ManagerTestTrait;

	protected function setUp(): void {
		codesoup_test_reset_posts();
		$this->tearDownManagers();
	}

	protected function tearDown(): void {
		$this->tearDownManagers();
		parent::tearDown();
	}

	public function test_location_values_and_match(): void {
		$manager = $this->createManager( 'loc' );
		$manager->register_page(
			array(
				'id'         => 'pg',
				'title'      => 'Page',
				'capability' => 'manage_options',
			)
		);
		$class = Location::create_for_instance( 'loc', 'Menu' );
		$this->assertSame( Location::class, $class );

		$location = new Location();
		$location->initialize();
		$values = $location->get_values( array() );
		$this->assertNotEmpty( $values );

		$post_name = $manager->get_post_manager()->get_post_name( 'pg' );
		$post_id   = 12;
		$GLOBALS['codesoup_test_posts'][ $post_id ] = new WP_Post(
			array(
				'ID'        => $post_id,
				'post_name' => $post_name,
				'post_type' => $manager->get_post_type(),
			)
		);

		$this->assertTrue(
			$location->match(
				array(
					'value'    => $post_name,
					'operator' => '==',
				),
				array(
					'post_id' => $post_id,
				),
				array()
			)
		);
		$this->assertTrue(
			$location->match(
				array(
					'value'    => $post_name,
					'operator' => '!=',
				),
				array(
					'post_id' => $post_id,
				),
				array()
			) === false
		);
		Location::clear_instance_registry( 'loc' );
	}
}