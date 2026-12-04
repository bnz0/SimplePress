<?php
/**
 * Limpieza del plugin al desinstalarlo.
 *
 * Este archivo se ejecuta cuando el usuario elimina el plugin desde el panel de WordPress.
 * Elimina todas las opciones guardadas por SimplePress.
 *
 * @package SimplePress
 */

declare( strict_types=1 );

// Solo ejecutar desde WordPress.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// Opciones registradas por SimplePress.
$options = [
	'simplepress_enabled_roles',
	'simplepress_enabled_cpts',
	'simplepress_cpt_config',
	'simplepress_dashboard_widgets',
	'simplepress_site_logo',
	'simplepress_site_phone',
	'simplepress_site_whatsapp',
	'simplepress_site_address',
	'simplepress_social_instagram',
	'simplepress_social_facebook',
	'simplepress_social_x',
	'simplepress_social_linkedin',
	'simplepress_social_youtube',
	'simplepress_social_tiktok',
];

foreach ( $options as $option ) {
	delete_option( $option );
}

// Limpiar caché de SimplePress.
wp_cache_flush_group( 'simplepress' );
