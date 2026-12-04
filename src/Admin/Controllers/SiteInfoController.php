<?php
/**
 * Controlador de Información General del Sitio.
 *
 * @package SimplePress\Admin\Controllers
 */

declare( strict_types=1 );

namespace SimplePress\Admin\Controllers;

use SimplePress\Admin\Services\SiteInfoService;
use SimplePress\Admin\Repositories\OptionsRepository;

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
			wp_die( esc_html__( 'No tienes permisos para acceder a esta sección.', 'simplepress' ) );
		}

		$service = new SiteInfoService( new OptionsRepository() );

		if ( $action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST' ) {
			return $this->do_save( $service );
		}

		return $this->do_show( $service );
	}

	/**
	 * Muestra el formulario de información del sitio.
	 */
	private function do_show( SiteInfoService $service ): array {
		$notice = sanitize_key( $_GET['notice'] ?? '' );

		return [
			'view'       => 'site-info',
			'page_title' => __( 'Información del sitio', 'simplepress' ),
			'site_info'  => $service->get(),
			'notice'     => $notice,
		];
	}

	/**
	 * Procesa el guardado del formulario.
	 */
	private function do_save( SiteInfoService $service ): array {
		$result = $service->save( $_POST );

		$notice = is_wp_error( $result ) ? 'save_error' : 'save_success';

		wp_safe_redirect(
			add_query_arg(
				[
					'page'    => 'simplepress',
					'section' => 'site-info',
					'notice'  => $notice,
				],
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}
