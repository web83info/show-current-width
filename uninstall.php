<?php
/**
 * ShowCurrentWidth Uninstall
 *
 * @package Show_Current_Width
 */

namespace ShowCurrentWidth;

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Delete all plugin options for the current site if configured to do so.
 *
 * @return void
 */
function delete_all_related_options(): void {
	if ( '1' !== (string) get_option( 'show-current-width_other_uninstall' ) ) {
		return;
	}

	$alloptions = wp_load_alloptions( true );
	foreach ( array_keys( $alloptions ) as $option_key ) {
		if ( 0 === strpos( $option_key, 'show-current-width_' ) ) {
			delete_option( $option_key );
		}
	}
}

// Delete all options if option 'show-current-width_other_uninstall' is checked.
if ( is_multisite() ) {
	$site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $site_ids as $site_id ) {
		switch_to_blog( (int) $site_id );
		delete_all_related_options();
		restore_current_blog();
	}
} else {
	delete_all_related_options();
}
