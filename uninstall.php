<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * Removes the widget instances option. Widget placements referencing
 * this plugin in sidebars are handled by WordPress core.
 *
 * @package Taxonomy_Term_Widget
 * @since   2.3.6
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'widget_taxonomy_term_widget' );
