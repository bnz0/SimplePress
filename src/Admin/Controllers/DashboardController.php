<?php
/**
 * Controlador del Dashboard.
 *
 * @package SimplePress\Admin\Controllers
 */

declare( strict_types=1 );

namespace SimplePress\Admin\Controllers;

use SimplePress\Admin\Services\DashboardService;
use SimplePress\Admin\Repositories\PostRepository;
use SimplePress\Admin\Repositories\OptionsRepository;

/**
 * Class DashboardController
 */
final class DashboardController {

	/**
	 * Maneja la acción del Dashboard.
	 *
	 * @param string $action Acción a ejecutar.
	 * @return array<string, mixed> Datos para la vista.
	 */
	public function handle( string $action ): array {
		$service = new DashboardService(
			new PostRepository(),
			new OptionsRepository()
		);

		return [
			'view'       => 'dashboard',
			'page_title' => __( 'Inicio', 'simplepress' ),
			'dashboard'  => $service->get_dashboard_data(),
		];
	}
}
