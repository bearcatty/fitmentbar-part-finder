<?php
/**
 * Uninstall cleanup for FitmentBar Part Finder.
 *
 * Removes all plugin options cleanly when uninstalled from WordPress.
 *
 * @package FitmentBar_Part_Finder
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'fitmentbar_pf_settings' );
