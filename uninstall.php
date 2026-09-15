<?php
/**
 * Clean up plugin data on uninstall.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wmrbp_rules' );
delete_option( 'wmrbp_settings' );
