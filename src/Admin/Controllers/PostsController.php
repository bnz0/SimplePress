<?php
/**
 * Controlador de Publicaciones, Páginas y CPTs.
 *
 * Gestiona el listado de contenidos, duplicación y eliminación.
 * La edición redirige al editor Gutenberg nativo de WordPress
 * con el overlay de Simple Panel inyectado por AdminLoader.
 *
 * @package SimplePanel\Admin\Controllers
 */

declare( strict_types=1 );

namespace SimplePanel\Admin\Controllers;

use SimplePanel\Admin\Services\ContentService;
use SimplePanel\Admin\Repositories\PostRepository;

/**
 * Class PostsController
 */
final class PostsController {

	/**
	 * Maneja las acciones del controlador.
	 *
	 * @param string $action Acción a ejecutar.
	 * @return array<string, mixed> Datos para la vista.
	 */
	public function handle( string $action ): array {
		$service = new ContentService( new PostRepository() );

		return match ( $action ) {
			'duplicate' => $this->do_duplicate( $service ),
			'trash'     => $this->do_trash( $service ),
			default     => $this->do_list( $service ),
		};
	}

	// ─── Acciones ────────────────────────────────────────────────────────────

	/**
	 * Construye datos para la vista de lista.
	 */
	private function do_list( ContentService $service ): array {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only list filters; no state is changed.
		$section   = sanitize_key( wp_unslash( $_GET['section'] ?? 'posts' ) );
		$post_type = $this->resolve_post_type( $section );
		$page      = max( 1, absint( wp_unslash( $_GET['paged'] ?? 1 ) ) );
		$search    = sanitize_text_field( wp_unslash( $_GET['search'] ?? '' ) );
		$status    = sanitize_key( wp_unslash( $_GET['status'] ?? 'all' ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$result = $service->get_list( $post_type, $page, $search, $status );

		// Enriquecer posts con datos de imagen y editor URL.
		$posts_enriched = array_map(
			function ( \WP_Post $post ) use ( $service, $post_type ): array {
				$thumbnail_id  = get_post_thumbnail_id( $post->ID );
				$thumbnail_url = $thumbnail_id
					? wp_get_attachment_image_url( $thumbnail_id, 'medium' )
					: '';

				$categories = wp_get_post_categories( $post->ID, [ 'fields' => 'names' ] );

				return [
					'post'          => $post,
					'thumbnail_url' => $thumbnail_url,
					'editor_url'    => $service->get_editor_url( $post->ID ),
					'duplicate_url' => $this->build_action_url( 'duplicate', $post->ID, $post_type ),
					'trash_url'     => $this->build_action_url( 'trash', $post->ID, $post_type ),
					'status_label'  => $service->get_status_label( $post->post_status ),
					'status_class'  => $service->get_status_class( $post->post_status ),
					'categories'    => $categories,
				];
			},
			$result['posts']
		);

		$pt_object    = get_post_type_object( $post_type );
		$new_post_url = $service->get_editor_url( 0, $post_type );

		return [
			'view'        => 'content-list',
			'page_title'  => $pt_object?->labels->name ?? __( 'Content', 'simple-panel' ),
			'post_type'   => $post_type,
			'posts'       => $posts_enriched,
			'total'       => $result['total'],
			'total_pages' => $result['pages'],
			'current_page' => $page,
			'search'      => $search,
			'status'      => $status,
			'new_url'     => $new_post_url,
			'section'     => $section,
		];
	}

	/**
	 * Ejecuta la duplicación de un post y redirige.
	 */
	private function do_duplicate( ContentService $service ): array {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The nonce is read here and verified in ContentService before any change.
		$post_id   = absint( wp_unslash( $_GET['post_id'] ?? 0 ) );
		$section   = sanitize_key( wp_unslash( $_GET['section'] ?? 'posts' ) );
		$post_type = $this->resolve_post_type( $section );
		$nonce     = sanitize_key( wp_unslash( $_GET['_wpnonce'] ?? '' ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission.', 'simple-panel' ) );
		}

		$result = $service->duplicate( $post_id, $nonce );

		$redirect_url = add_query_arg(
			[
				'page'    => 'simple-panel',
				'section' => $section,
				'notice'  => is_wp_error( $result ) ? 'duplicate_error' : 'duplicate_success',
			],
			admin_url( 'admin.php' )
		);

		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Ejecuta el envío a papelera y redirige.
	 */
	private function do_trash( ContentService $service ): array {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The nonce is read here and verified in ContentService before any change.
		$post_id   = absint( wp_unslash( $_GET['post_id'] ?? 0 ) );
		$section   = sanitize_key( wp_unslash( $_GET['section'] ?? 'posts' ) );
		$nonce     = sanitize_key( wp_unslash( $_GET['_wpnonce'] ?? '' ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( ! current_user_can( 'delete_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission.', 'simple-panel' ) );
		}

		$result = $service->trash( $post_id, $nonce );

		$redirect_url = add_query_arg(
			[
				'page'    => 'simple-panel',
				'section' => $section,
				'notice'  => is_wp_error( $result ) ? 'trash_error' : 'trash_success',
			],
			admin_url( 'admin.php' )
		);

		wp_safe_redirect( $redirect_url );
		exit;
	}

	// ─── Helpers ─────────────────────────────────────────────────────────────

	/**
	 * Resuelve el post_type a partir de la sección URL.
	 */
	private function resolve_post_type( string $section ): string {
		return match ( $section ) {
			'posts'  => 'post',
			'pages'  => 'page',
			'cpt'    => isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : 'post', // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing parameter.
			default  => 'post',
		};
	}

	/**
	 * Construye la URL de una acción (duplicate / trash) con nonce.
	 */
	private function build_action_url( string $action, int $post_id, string $post_type ): string {
		$section = match ( $post_type ) {
			'post'  => 'posts',
			'page'  => 'pages',
			default => 'cpt',
		};

		$args = [
			'page'    => 'simple-panel',
			'section' => $section,
			'action'  => $action,
			'post_id' => $post_id,
		];

		if ( $post_type !== 'post' && $post_type !== 'page' ) {
			$args['post_type'] = $post_type;
		}

		return wp_nonce_url(
			add_query_arg( $args, admin_url( 'admin.php' ) ),
			"simple_panel_{$action}_{$post_id}"
		);
	}
}
