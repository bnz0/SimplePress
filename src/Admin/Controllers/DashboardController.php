<?php
/**
 * Controlador del Dashboard.
 *
 * @package SimplePanel\Admin\Controllers
 */

declare( strict_types=1 );

namespace SimplePanel\Admin\Controllers;

use SimplePanel\Admin\Services\DashboardService;
use SimplePanel\Admin\Repositories\PostRepository;
use SimplePanel\Admin\Repositories\OptionsRepository;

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
			'page_title' => __( 'Inicio', 'simple-panel' ),
			'dashboard'  => $service->get_dashboard_data(),
		];
	}
}
