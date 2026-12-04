<?php
/**
 * Servicio del Dashboard.
 *
 * Recopila todas las métricas y datos necesarios para la pantalla de inicio.
 *
 * @package SimplePanel\Admin\Services
 */

declare( strict_types=1 );

namespace SimplePanel\Admin\Services;

use SimplePanel\Admin\Repositories\PostRepository;
use SimplePanel\Admin\Repositories\OptionsRepository;

/**
 * Class DashboardService
 */
final class DashboardService {

	public function __construct(
		private readonly PostRepository    $post_repo,
		private readonly OptionsRepository $options_repo,
	) {}

	/**
	 * Retorna todos los datos necesarios para el dashboard.
	 *
	 * @return array<string, mixed>
	 */
	public function get_dashboard_data(): array {
		$widgets = $this->options_repo->get_dashboard_widgets();
		$user    = wp_get_current_user();

		/**
		 * Filtro para los widgets del dashboard.
		 *
		 * @param array $widgets Configuración de widgets (key => bool).
		 */
		$widgets = apply_filters( 'simple_panel_dashboard_widgets', $widgets );

		$data = [
			'widgets'  => $widgets,
			'user'     => $user,
			'greeting' => $this->get_greeting( $user->display_name ),
		];

		if ( $widgets['posts'] ?? true ) {
			$data['posts_count'] = $this->post_repo->count_published( 'post' );
		}

		if ( $widgets['pages'] ?? true ) {
			$data['pages_count'] = $this->post_repo->count_published( 'page' );
		}

		if ( $widgets['comments'] ?? true ) {
			$data['comments_count'] = $this->get_pending_comments_count();
		}

		if ( $widgets['storage'] ?? true ) {
			$data['storage'] = $this->get_storage_info();
		}

		if ( $widgets['updates'] ?? true ) {
			$data['updates_count'] = $this->get_updates_count();
		}

		if ( $widgets['recent'] ?? true ) {
			$data['recent_activity'] = $this->post_repo->get_recent_activity( 6 );
		}

		if ( $widgets['greeting'] ?? true ) {
			$data['last_login'] = $this->get_last_login( $user->ID );
		}

		return $data;
	}

	// ─── Helpers privados ────────────────────────────────────────────────────

	/**
	 * Genera un saludo personalizado según la hora del día.
	 *
	 * @param string $name Nombre del usuario.
	 * @return string
	 */
	private function get_greeting( string $name ): string {
		$hour = (int) current_time( 'G' );

		$greeting = match ( true ) {
			$hour >= 5  && $hour < 12 => __( 'Buenos días', 'simple-panel' ),
			$hour >= 12 && $hour < 19 => __( 'Buenas tardes', 'simple-panel' ),
			default                   => __( 'Buenas noches', 'simple-panel' ),
		};

		return sprintf( '%s, %s.', $greeting, esc_html( $name ) );
	}

	/**
	 * Retorna el conteo de comentarios pendientes de moderación.
	 *
	 * @return int
	 */
	private function get_pending_comments_count(): int {
		$cache_key = 'pending_comments';
		$cached    = wp_cache_get( $cache_key, 'simple-panel' );

		if ( $cached !== false ) {
			return (int) $cached;
		}

		$counts = wp_count_comments();
		$count  = isset( $counts->moderated ) ? (int) $counts->moderated : 0;

		wp_cache_set( $cache_key, $count, 'simple-panel', 5 * MINUTE_IN_SECONDS );

		return $count;
	}

	/**
	 * Retorna información del espacio utilizado.
	 *
	 * @return array{used_mb: float, limit_mb: int|null, percent: float}
	 */
	private function get_storage_info(): array {
		$cache_key = 'storage_info';
		$cached    = wp_cache_get( $cache_key, 'simple-panel' );

		if ( $cached !== false ) {
			return $cached;
		}

		$upload_dir = wp_upload_dir();
		$used_bytes = $this->get_directory_size( $upload_dir['basedir'] );
		$used_mb    = round( $used_bytes / MB_IN_BYTES, 1 );

		$info = [
			'used_mb'  => $used_mb,
			'limit_mb' => null,
			'percent'  => 0.0,
		];

		// En WordPress.com multisite, get_space_allowed() está disponible.
		if ( function_exists( 'get_space_allowed' ) ) {
			$limit_mb        = (float) get_space_allowed();
			$info['limit_mb'] = (int) $limit_mb;
			$info['percent']  = $limit_mb > 0 ? round( ( $used_mb / $limit_mb ) * 100, 1 ) : 0.0;
		}

		wp_cache_set( $cache_key, $info, 'simple-panel', 15 * MINUTE_IN_SECONDS );

		return $info;
	}

	/**
	 * Calcula el tamaño de un directorio recursivamente.
	 *
	 * @param string $path Ruta al directorio.
	 * @return int Tamaño en bytes.
	 */
	private function get_directory_size( string $path ): int {
		$size = 0;

		if ( ! is_dir( $path ) ) {
			return 0;
		}

		$iterator = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator( $path, \FilesystemIterator::SKIP_DOTS )
		);

		foreach ( $iterator as $file ) {
			if ( $file->isFile() ) {
				$size += $file->getSize();
			}
		}

		return $size;
	}

	/**
	 * Retorna el número total de actualizaciones disponibles.
	 *
	 * @return int
	 */
	private function get_updates_count(): int {
		$cache_key = 'updates_count';
		$cached    = wp_cache_get( $cache_key, 'simple-panel' );

		if ( $cached !== false ) {
			return (int) $cached;
		}

		$count = 0;

		// Plugins.
		$plugin_updates = get_site_transient( 'update_plugins' );
		if ( is_object( $plugin_updates ) && ! empty( $plugin_updates->response ) ) {
			$count += count( $plugin_updates->response );
		}

		// Temas.
		$theme_updates = get_site_transient( 'update_themes' );
		if ( is_object( $theme_updates ) && ! empty( $theme_updates->response ) ) {
			$count += count( $theme_updates->response );
		}

		// Core de WordPress.
		$core_updates = get_site_transient( 'update_core' );
		if ( is_object( $core_updates ) && ! empty( $core_updates->updates ) ) {
			foreach ( $core_updates->updates as $update ) {
				if ( $update->response === 'upgrade' ) {
					++$count;
					break;
				}
			}
		}

		wp_cache_set( $cache_key, $count, 'simple-panel', 30 * MINUTE_IN_SECONDS );

		return $count;
	}

	/**
	 * Obtiene la fecha del último acceso del usuario.
	 *
	 * @param int $user_id ID del usuario.
	 * @return string Fecha formateada o cadena vacía.
	 */
	private function get_last_login( int $user_id ): string {
		$last = get_user_meta( $user_id, 'simple_panel_last_login', true );

		if ( ! $last ) {
			// Guardar el acceso actual para la próxima vez.
			update_user_meta( $user_id, 'simple_panel_last_login', current_time( 'mysql' ) );
			return '';
		}

		// Actualizar para la próxima visita.
		update_user_meta( $user_id, 'simple_panel_last_login', current_time( 'mysql' ) );

		return sprintf(
			/* translators: %s: fecha relativa */
			__( 'Último acceso: %s', 'simple-panel' ),
			human_time_diff( strtotime( $last ), current_time( 'timestamp' ) ) . ' ' . __( 'atrás', 'simple-panel' )
		);
	}
}
