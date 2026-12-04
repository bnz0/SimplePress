<?php
/**
 * Plugin Name:       Simple Panel – Admin for Business Owners
 * Plugin URI:        https://github.com/bnz0/simple-panel
 * Description:       A modern, minimal admin interface for WordPress, designed for business owners who just want to edit their content.
 * Version:           1.2.1
 * Requires at least: 6.4
 * Requires PHP:      8.2
 * Author:            Caligo Taller
 * Author URI:        https://caligotaller.cl
 * Text Domain:       simple-panel
 * Domain Path:       /languages
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */

declare( strict_types=1 );

// Bloque directo de acceso.
defined( 'ABSPATH' ) || exit;

// Verificación de versión de PHP.
if ( version_compare( PHP_VERSION, '8.2', '<' ) ) {
	add_action(
		'admin_notices',
		static function (): void {
			echo '<div class="notice notice-error"><p>' .
				esc_html__( 'Simple Panel requires PHP 8.2 or higher. Please upgrade your server.', 'simple-panel' ) .
				'</p></div>';
		}
	);
	return;
}

// Verificación de versión de WordPress.
if ( version_compare( get_bloginfo( 'version' ), '6.4', '<' ) ) {
	add_action(
		'admin_notices',
		static function (): void {
			echo '<div class="notice notice-error"><p>' .
				esc_html__( 'Simple Panel requires WordPress 6.4 or higher.', 'simple-panel' ) .
				'</p></div>';
		}
	);
	return;
}

// ─── Constantes ──────────────────────────────────────────────────────────────

define( 'SIMPLE_PANEL_VERSION', '1.2.1' );
define( 'SIMPLE_PANEL_DIR',      plugin_dir_path( __FILE__ ) );
define( 'SIMPLE_PANEL_URL',      plugin_dir_url( __FILE__ ) );
define( 'SIMPLE_PANEL_BASENAME', plugin_basename( __FILE__ ) );
define( 'SIMPLE_PANEL_SLUG',     'simple-panel' );

// ─── Autoloader PSR-4 ────────────────────────────────────────────────────────

spl_autoload_register(
	static function ( string $class ): void {
		$prefix   = 'SimplePanel\\';
		$base_dir = SIMPLE_PANEL_DIR . 'src/';

		if ( ! str_starts_with( $class, $prefix ) ) {
			return;
		}

		$relative_class = substr( $class, strlen( $prefix ) );
		$file           = $base_dir . str_replace( '\\', '/', $relative_class ) . '.php';

		if ( file_exists( $file ) ) {
			require $file;
		}
	}
);

// ─── Hooks de activación / desactivación / desinstalación ────────────────────

register_activation_hook(
	__FILE__,
	static function (): void {
		SimplePanel\Admin\AdminLoader::activate();
	}
);

register_deactivation_hook(
	__FILE__,
	static function (): void {
		SimplePanel\Admin\AdminLoader::deactivate();
	}
);

// ─── Migración desde versiones anteriores (prefijo simplepress_) ─────────────

add_action(
	'plugins_loaded',
	static function (): void {
		if ( get_option( 'simple_panel_migrated' ) ) {
			return;
		}

		$map = [
			'enabled_roles', 'enabled_cpts', 'cpt_config', 'dashboard_widgets',
			'site_logo', 'site_phone', 'site_whatsapp', 'site_address',
			'social_instagram', 'social_facebook', 'social_x', 'social_linkedin',
			'social_youtube', 'social_tiktok',
		];

		foreach ( $map as $key ) {
			$old = get_option( 'simplepress_' . $key, null );
			if ( null !== $old && false === get_option( 'simple_panel_' . $key, false ) ) {
				update_option( 'simple_panel_' . $key, $old );
			}
		}

		update_option( 'simple_panel_migrated', 1 );
	},
	5
);

// ─── Inicialización ──────────────────────────────────────────────────────────

add_action(
	'plugins_loaded',
	static function (): void {
		// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- Bundled Spanish translations are loaded explicitly so they work on sites that do not use WordPress.org language packs.
		load_plugin_textdomain(
			'simple-panel',
			false,
			dirname( SIMPLE_PANEL_BASENAME ) . '/languages'
		);

		( new SimplePanel\Admin\AdminLoader() )->init();
	}
);
