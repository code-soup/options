<?php
/**
 * Example: Pages mode menu — submenus, sort order, admin bar
 *
 * Demonstrates instance menu.sort, per-page show_in_submenu, sort_order, and admin_bar.
 * Requires ui.mode "pages" (the default when ACF or other integrations are enabled).
 *
 * @package CodeSoup\Options
 */

use CodeSoup\Options\Manager;

$manager = Manager::create(
	'site_settings',
	array(
		'menu' => array(
			'label' => 'Site Settings',
			'sort'  => 'manual',
		),
		'ui'   => array(
			'mode' => 'pages',
		),
	)
);

$manager->register_pages(
	array(
		array(
			'id'              => 'general',
			'title'           => 'General',
			'capability'      => 'manage_options',
			'description'     => 'General site configuration',
			'show_in_submenu' => true,
			'admin_bar'       => true,
			'sort_order'      => 10,
		),
		array(
			'id'              => 'footer',
			'title'           => 'Footer',
			'capability'      => 'manage_options',
			'description'     => 'Footer content and links',
			'show_in_submenu' => true,
			'sort_order'      => 20,
		),
		array(
			'id'         => 'advanced',
			'title'      => 'Advanced',
			'capability' => 'manage_options',
			'sort_order' => 30,
		),
	)
);

$manager->init();

// menu.sort "az" (default) — omit sort_order and order by page title instead:
//
// $manager = Manager::create(
// 	'alphabetical',
// 	array(
// 		'menu' => array(
// 			'label' => 'Alphabetical',
// 			'sort'  => 'az',
// 		),
// 	)
// );