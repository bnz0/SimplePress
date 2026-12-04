<?php
/**
 * Controlador de Configuración del Plugin.
 *
 * Gestiona: roles habilitados, configuración de CPTs y widgets del dashboard.
 *
 * @package SimplePanel\Admin\Controllers
 */

declare( strict_types=1 );

namespace SimplePanel\Admin\Controllers;

use SimplePanel\Admin\Services\CptService;
use SimplePanel\Admin\Repositories\OptionsRepository;

/**
 * Class SettingsController
 */
final class SettingsController {

	/**
	 * Maneja la acción del controlador.
	 *
	 * @param string $action Acción a ejecutar.
	 * @return array<string, mixed> Datos para la vista.
	 */
	public function handle( string $action ): array {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access the settings.', 'simple-panel' ) );
		}

		$options_repo = new OptionsRepository();
		$cpt_service  = new CptService( $options_repo );

		if ( $action === 'save' && isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) {
			return $this->do_save( $options_repo );
		}

		return $this->do_show( $options_repo, $cpt_service );
	}

	/**
	 * Muestra el formulario de configuración.
	 */
	private function do_show( OptionsRepository $options_repo, CptService $cpt_service ): array {
		// Obtener todos los roles de WordPress.
		$wp_roles      = wp_roles()->get_names();
		$enabled_roles = $options_repo->get_enabled_roles();

		// Widgets disponibles del dashboard.
		$dashboard_widgets = [
			'greeting' => __( 'Greeting and last login', 'simple-panel' ),
			'posts'    => __( 'Posts', 'simple-panel' ),
			'pages'    => __( 'Pages', 'simple-panel' ),
			'comments' => __( 'Pending comments', 'simple-panel' ),
			'storage'  => __( 'Storage used', 'simple-panel' ),
			'updates'  => __( 'Available updates', 'simple-panel' ),
			'recent'   => __( 'Recent activity', 'simple-panel' ),
		];

		$active_widgets = $options_repo->get_dashboard_widgets();

		return [
			'view'              => 'settings',
			'page_title'        => __( 'Settings', 'simple-panel' ),
			'wp_roles'          => $wp_roles,
			'enabled_roles'     => $enabled_roles,
			'cpts'              => $cpt_service->get_all_cpts_with_config(),
			'dashboard_widgets' => $dashboard_widgets,
			'active_widgets'    => $active_widgets,
			'notice'            => isset( $_GET['notice'] ) ? sanitize_key( wp_unslash( $_GET['notice'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice flag.
		];
	}

	/**
	 * Guarda la configuración del plugin.
	 */
	private function do_save( OptionsRepository $options_repo ): array {
		// Verificar nonce.
		if ( ! check_admin_referer( 'simple_panel_save_settings' ) ) {
			wp_die( esc_html__( 'Invalid request.', 'simple-panel' ) );
		}

		// ── Roles habilitados ──────────────────────────────────────────────
		// Nonce verified above with check_admin_referer(); values are sanitized below.
		$raw_roles    = isset( $_POST['enabled_roles'] ) ? map_deep( wp_unslash( $_POST['enabled_roles'] ), 'sanitize_key' ) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by map_deep().
		$all_roles    = array_keys( wp_roles()->get_names() );
		$saved_roles  = array_filter(
			(array) $raw_roles,
			fn( $r ) => in_array( sanitize_key( $r ), $all_roles, true )
		);

		// Siempre mantener administrator.
		if ( ! in_array( 'administrator', $saved_roles, true ) ) {
			$saved_roles[] = 'administrator';
		}

		$options_repo->set( OptionsRepository::KEY_ENABLED_ROLES, array_values( $saved_roles ) );

		// ── CPT Configuration ─────────────────────────────────────────────
		$raw_cpts      = isset( $_POST['cpts'] ) ? map_deep( wp_unslash( $_POST['cpts'] ), 'sanitize_text_field' ) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by map_deep().
		$all_cpt_slugs = array_keys( get_post_types( [ 'public' => true, '_builtin' => false ], 'names' ) );
		$cpt_config    = [];

		foreach ( $all_cpt_slugs as $post_type ) {
			$cpt_data = $raw_cpts[ $post_type ] ?? [];

			$cpt_config[ $post_type ] = [
				'enabled' => isset( $cpt_data['enabled'] ) && $cpt_data['enabled'] === '1',
				'label'   => sanitize_text_field( $cpt_data['label'] ?? '' ),
				'icon'    => sanitize_key( $cpt_data['icon'] ?? 'bi-collection' ),
				'color'   => sanitize_hex_color( $cpt_data['color'] ?? '#6366f1' ) ?? '#6366f1',
				'order'   => (int) ( $cpt_data['order'] ?? 99 ),
			];
		}

		$options_repo->set( OptionsRepository::KEY_CPT_CONFIG, $cpt_config );

		// ── Widgets del Dashboard ─────────────────────────────────────────
		$available_widgets = [ 'greeting', 'posts', 'pages', 'comments', 'storage', 'updates', 'recent' ];
		$raw_widgets       = isset( $_POST['dashboard_widgets'] ) ? map_deep( wp_unslash( $_POST['dashboard_widgets'] ), 'sanitize_text_field' ) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by map_deep().
		$saved_widgets     = [];

		foreach ( $available_widgets as $widget ) {
			$saved_widgets[ $widget ] = isset( $raw_widgets[ $widget ] ) && $raw_widgets[ $widget ] === '1';
		}

		$options_repo->set( OptionsRepository::KEY_DASHBOARD_WIDGETS, $saved_widgets );

		wp_safe_redirect(
			add_query_arg(
				[
					'page'    => 'simple-panel',
					'section' => 'settings',
					'notice'  => 'save_success',
				],
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}
