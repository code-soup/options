<?php
/**
 * Shared helpers for Manager-based tests.
 *
 * @package CodeSoup\Options\Tests
 */

declare(strict_types=1);

namespace CodeSoup\Options\Tests;

use CodeSoup\Options\Manager;

trait ManagerTestTrait {

	protected function tearDownManagers(): void {
		foreach ( array_keys( Manager::get_all() ) as $instance_key ) {
			Manager::destroy( $instance_key );
		}
	}

	/**
	 * @return array<string, mixed>
	 */
	protected function minimalManagerConfig( bool $acf_enabled = false, string $ui_mode = 'pages' ): array {
		return array(
			'integrations' => array(
				'acf' => array(
					'enabled' => $acf_enabled,
				),
			),
			'ui'           => array(
				'mode' => $ui_mode,
			),
		);
	}

	protected function createManager( string $key, array $config = array() ): Manager {
		return Manager::create(
			$key,
			array_replace_recursive( $this->minimalManagerConfig(), $config )
		);
	}
}