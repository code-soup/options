# Filters and Hooks

## Filters

### `codesoup_options_header_logo`

Change the header logo.

```php
add_filter( 'codesoup_options_header_logo', function( $logo_url, $instance_key ) {
    return get_stylesheet_directory_uri() . '/images/logo.png';
}, 10, 2 );
```

### `codesoup_options_header_template`

Replace the header template.

```php
add_filter( 'codesoup_options_header_template', function( $template_path, $instance_key ) {
    return get_stylesheet_directory() . '/templates/header.php';
}, 10, 2 );
```

Template variables: `$logo_url`, and access to manager config

### `codesoup_options_sidebar_template`

Replace the sidebar template (tabs mode).

```php
add_filter( 'codesoup_options_sidebar_template', function( $template_path, $instance_key ) {
    return __DIR__ . '/templates/sidebar.php';
}, 10, 2 );
```

Template variables: `$this` (Admin_Page instance)

### `codesoup_options_tab_save_message`

Change or suppress the query argument appended after a successful tabs-mode save (`admin_post_codesoup_options_save`). Return an empty string to omit a message (for example when an integrator aborted persistence during `save_post`).

```php
add_filter( 'codesoup_options_tab_save_message', function( $message, $post_id, $page_id, $manager ) {
	return $message;
}, 10, 4 );
```

### `codesoup_options_tab_save_redirect`

Adjust the redirect URL after tabs-mode save completes (after `save_post` hooks run).

```php
add_filter( 'codesoup_options_tab_save_redirect', function( $redirect, $post_id, $page_id, $manager ) {
	return $redirect;
}, 10, 4 );
```

### `codesoup_options_before_save`

Modify the options array after validation and before the full blob is serialized (and encrypted when enabled).

**Native metabox flows only** (`Manager::save_options`). Not used for ACF field saves.

```php
add_filter( 'codesoup_options_before_save', function( $data, $page_id, $post_id, $manager ) {
	unset( $data['internal_debug'] );
	return $data;
}, 10, 4 );
```

### `codesoup_options_after_read`

Modify the options array after `post_content` is decrypted (if applicable) and unserialized.

```php
add_filter( 'codesoup_options_after_read', function( $data, $page_id, $post_id, $manager ) {
	return $data;
}, 10, 4 );
```

### `codesoup_options_encryption_enabled`

Override whether a page encrypts its **entire** native `post_content` blob. Ignored when any integration (e.g. ACF) is enabled for the manager instance.

```php
add_filter( 'codesoup_options_encryption_enabled', function( $enabled, $page_id, $manager ) {
	return $enabled;
}, 10, 3 );
```

### `codesoup_options_encryption_key_material`

Replace master key material before HKDF derivation (use with extreme care).

```php
add_filter( 'codesoup_options_encryption_key_material', function( $master, $instance_key, $page_id ) {
	return $master;
}, 10, 3 );
```

### `codesoup_options_sidebar_ads`

Customize sidebar ads.

```php
add_filter( 'codesoup_options_sidebar_ads', function( $ads, $instance_key ) {
    return array(
        array(
            'type'  => 'text',
            'title' => 'Links',
            'items' => array(
                array( 'label' => 'Documentation', 'link' => 'https://...' ),
            ),
        ),
    );
}, 10, 2 );
```

## Actions

### `codesoup_options_encrypted_save`

Fires after `Manager::save_options` persisted a `CSOPTv1` envelope. Arguments: `$page_id`, `$post_id`, `$manager`. No secret values are passed.

### `codesoup_options_decrypted_read`

Fires after `Manager::get_options` decrypted a `CSOPTv1` envelope. Arguments: `$page_id`, `$post_id`, `$manager`. No secret values are passed.
