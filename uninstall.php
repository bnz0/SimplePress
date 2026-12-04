<?php
/**
 * Limpieza del plugin al desinstalarlo.
 *
 * Este archivo se ejecuta cuando el usuario elimina el plugin desde el panel de WordPress.
 * Elimina todas las opciones guardadas por Simple Panel.
 *
 * @package SimplePanel
 */

declare( strict_types=1 );

// Solo ejecutar desde WordPress.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// Opciones registradas por Simple Panel.
$simple_panel_options = [
	'simple_panel_enabled_roles',
	'simple_panel_enabled_cpts',
	'simple_panel_cpt_config',
	'simple_panel_dashboard_widgets',
	'simple_panel_site_logo',
	'simple_panel_site_phone',
	'simple_panel_site_whatsapp',
	'simple_panel_site_address',
	'simple_panel_social_instagram',
	'simple_panel_social_facebook',
	'simple_panel_social_x',
	'simple_panel_social_linkedin',
	'simple_panel_social_youtube',
	'simple_panel_social_tiktok',
];

foreach ( $simple_panel_options as $simple_panel_option ) {
	delete_option( $simple_panel_option );
	// Opciones heredadas de versiones anteriores.
	delete_option( str_replace( 'simple_panel_', 'simplepress_', $simple_panel_option ) );
}

delete_option( 'simple_panel_migrated' );

// Limpiar caché de Simple Panel.
wp_cache_flush_group( 'simple-panel' );
