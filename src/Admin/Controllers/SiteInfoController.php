<?php
/**
 * Controlador de Información General del Sitio.
 *
 * @package SimplePanel\Admin\Controllers
 */

declare( strict_types=1 );

namespace SimplePanel\Admin\Controllers;

use SimplePanel\Admin\Services\SiteInfoService;
use SimplePanel\Admin\Repositories\OptionsRepository;

/**
 * Class SiteInfoController
 */
final class SiteInfoController {

	/**
	 * Maneja la acción del controlador.
	 *
	 * @param string $action Acción a ejecutar.
	 * @return array<string, mixed> Datos para la vista.
	 */
	public function handle( string $action ): array {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this section.', 'simple-panel' ) );
		}

		$service = new SiteInfoService( new OptionsRepository() );

		if ( $action === 'save' && isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) {
			return $this->do_save( $service );
		}

		return $this->do_show( $service );
	}

	/**
	 * Muestra el formulario de información del sitio.
	 */
	private function do_show( SiteInfoService $service ): array {
		$notice = isset( $_GET['notice'] ) ? sanitize_key( wp_unslash( $_GET['notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice flag.

		return [
			'view'       => 'site-info',
			'page_title' => __( 'Site information', 'simple-panel' ),
			'site_info'  => $service->get(),
			'notice'     => $notice,
		];
	}

	/**
	 * Procesa el guardado del formulario.
	 */
	private function do_save( SiteInfoService $service ): array {
		$result = $service->save( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput -- Nonce is verified and input sanitized inside SiteInfoService::save().

		$notice = is_wp_error( $result ) ? 'save_error' : 'save_success';

		wp_safe_redirect(
			add_query_arg(
				[
					'page'    => 'simple-panel',
					'section' => 'site-info',
					'notice'  => $notice,
				],
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}
