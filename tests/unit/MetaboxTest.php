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
		$metabox->register( 'box_id', 'cs_options' );
		$this->assertNotEmpty( $GLOBALS['codesoup_test_meta_boxes'] );
	}

	public function test_validation_errors(): void {
		$this->expectException( InvalidArgumentException::class );
		new Metabox( array( 'title' => 't', 'path' => $this->template ) );
	}
}