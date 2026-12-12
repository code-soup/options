<?php
/**
 * Metabox tests.
 *
 * @package CodeSoup\Options\Tests\Unit
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests\Unit;

use CodeSoup\Options\Metabox;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class MetaboxTest extends TestCase {

	private string $template;

	protected function setUp(): void {
		$GLOBALS['codesoup_test_meta_boxes'] = array();
		$this->template = sys_get_temp_dir() . '/codesoup-metabox-' . uniqid() . '.php';
		file_put_contents( $this->template, '<?php echo "metabox";' );
	}

	protected function tearDown(): void {
		if ( file_exists( $this->template ) ) {
			unlink( $this->template );
		}
	}

	public function test_construct_and_register(): void {
		$metabox = new Metabox(
			array(
				'page'     => 'general',
				'title'    => 'Box',
				'path'     => $this->template,
				'class'    => 'foo bar',
				'order'    => 5,
				'context'  => 'side',
				'priority' => 'high',
				'args'     => array( 'x' => 1 ),
			)
		);

		$this->assertSame( 'general', $metabox->page );
		$metabox->register(
			'box_id',
			'cs_options',
			array(
				'__tab' => 'general',
				'post'  => new \WP_Post( array( 'ID' => 1 ) ),
			)
		);
		$this->assertNotEmpty( $GLOBALS['codesoup_test_meta_boxes'] );
		$last_box = end( $GLOBALS['codesoup_test_meta_boxes'] );
		$callback = is_array( $last_box ) ? ( $last_box['callback'] ?? null ) : null;
		$this->assertIsCallable( $callback );
		ob_start();
		$callback( new \WP_Post( array( 'ID' => 1 ) ) );
		$this->assertSame( 'metabox', ob_get_clean() );
	}

	public function test_validation_errors(): void {
		$this->expectException( InvalidArgumentException::class );
		new Metabox( array( 'title' => 't', 'path' => $this->template ) );
	}
}