<?php
/**
 * Plugin Name:       SimplePress Admin
 * Plugin URI:        https://simplepress.app
 * Description:       Una interfaz de administración moderna y minimalista para WordPress, pensada para dueños de negocio.
 * Version:           1.0.1
 * Requires at least: 6.4
 * Requires PHP:      8.2
 * Author:            SimplePress
 * Text Domain:       simplepress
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
				esc_html__( 'SimplePress requiere PHP 8.2 o superior. Por favor actualiza tu servidor.', 'simplepress' ) .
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
				esc_html__( 'SimplePress requiere WordPress 6.4 o superior.', 'simplepress' ) .
				'</p></div>';
		}
	);
	return;
}

// ─── Constantes ──────────────────────────────────────────────────────────────

define( 'SIMPLEPRESS_VERSION', '1.0.1' );
define( 'SIMPLEPRESS_DIR',      plugin_dir_path( __FILE__ ) );
define( 'SIMPLEPRESS_URL',      plugin_dir_url( __FILE__ ) );
define( 'SIMPLEPRESS_BASENAME', plugin_basename( __FILE__ ) );
define( 'SIMPLEPRESS_SLUG',     'simplepress' );

// ─── Autoloader PSR-4 ────────────────────────────────────────────────────────

spl_autoload_register(
	static function ( string $class ): void {
		$prefix   = 'SimplePress\\';
		$base_dir = SIMPLEPRESS_DIR . 'src/';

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
		SimplePress\Admin\AdminLoader::activate();
	}
);

register_deactivation_hook(
	__FILE__,
	static function (): void {
		SimplePress\Admin\AdminLoader::deactivate();
	}
);

// ─── Inicialización ──────────────────────────────────────────────────────────

add_action(
	'plugins_loaded',
	static function (): void {
		load_plugin_textdomain(
			'simplepress',
			false,
			dirname( SIMPLEPRESS_BASENAME ) . '/languages'
		);

		( new SimplePress\Admin\AdminLoader() )->init();
	}
);
