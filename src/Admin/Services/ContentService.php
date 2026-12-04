<?php
/**
 * Servicio de gestión de contenido.
 *
 * Orquesta el CRUD de posts, páginas y CPTs.
 * Delega las consultas de base de datos al PostRepository.
 *
 * @package SimplePanel\Admin\Services
 */

declare( strict_types=1 );

namespace SimplePanel\Admin\Services;

use SimplePanel\Admin\Repositories\PostRepository;

/**
 * Class ContentService
 */
final class ContentService {

	public function __construct(
		private readonly PostRepository $post_repo,
	) {}

	/**
	 * Obtiene la lista de contenidos para una sección.
	 *
	 * @param string $post_type Tipo de post.
	 * @param int    $page      Página actual.
	 * @param string $search    Término de búsqueda.
	 * @param string $status    Estado del post ('all', 'publish', 'draft', etc.).
	 * @return array{posts: \WP_Post[], total: int, pages: int}
	 */
	public function get_list(
		string $post_type,
		int $page = 1,
		string $search = '',
		string $status = 'all'
	): array {
		return $this->post_repo->get_list(
			$post_type,
			[
				'paged'  => max( 1, $page ),
				'search' => $search,
				'status' => $status,
			]
		);
	}

	/**
	 * Duplica un post.
	 *
	 * @param int    $post_id ID del post.
	 * @param string $nonce   Nonce de seguridad.
	 * @return int|\WP_Error ID del nuevo post o error.
	 */
	public function duplicate( int $post_id, string $nonce ): int|\WP_Error {
		if ( ! wp_verify_nonce( $nonce, 'simple_panel_duplicate_' . $post_id ) ) {
			return new \WP_Error( 'invalid_nonce', __( 'Solicitud no válida.', 'simple-panel' ) );
		}

		$post = $this->post_repo->get_by_id( $post_id );
		if ( ! $post ) {
			return new \WP_Error( 'not_found', __( 'Post no encontrado.', 'simple-panel' ) );
		}

		$cap = get_post_type_object( $post->post_type )?->cap->create_posts ?? 'edit_posts';
		if ( ! current_user_can( $cap ) ) {
			return new \WP_Error( 'forbidden', __( 'No tienes permisos para duplicar este elemento.', 'simple-panel' ) );
		}

		/**
		 * Acción antes de duplicar un post.
		 *
		 * @param int $post_id ID del post original.
		 */
		do_action( 'simple_panel_before_duplicate_post', $post_id );

		$new_id = $this->post_repo->duplicate( $post_id );

		if ( ! is_wp_error( $new_id ) ) {
			/**
			 * Acción después de duplicar un post.
			 *
			 * @param int $new_id    ID del post duplicado.
			 * @param int $post_id   ID del post original.
			 */
			do_action( 'simple_panel_after_duplicate_post', $new_id, $post_id );
		}

		return $new_id;
	}

	/**
	 * Mueve un post a la papelera.
	 *
	 * @param int    $post_id ID del post.
	 * @param string $nonce   Nonce de seguridad.
	 * @return bool|\WP_Error
	 */
	public function trash( int $post_id, string $nonce ): bool|\WP_Error {
		if ( ! wp_verify_nonce( $nonce, 'simple_panel_trash_' . $post_id ) ) {
			return new \WP_Error( 'invalid_nonce', __( 'Solicitud no válida.', 'simple-panel' ) );
		}

		$post = $this->post_repo->get_by_id( $post_id );
		if ( ! $post ) {
			return new \WP_Error( 'not_found', __( 'Post no encontrado.', 'simple-panel' ) );
		}

		$cap = get_post_type_object( $post->post_type )?->cap->delete_posts ?? 'delete_posts';
		if ( ! current_user_can( $cap, $post_id ) ) {
			return new \WP_Error( 'forbidden', __( 'No tienes permisos para eliminar este elemento.', 'simple-panel' ) );
		}

		/**
		 * Acción antes de eliminar un post.
		 *
		 * @param int $post_id ID del post.
		 */
		do_action( 'simple_panel_before_trash_post', $post_id );

		return $this->post_repo->trash( $post_id );
	}

	/**
	 * Construye la URL del editor de Gutenberg de WordPress para un post.
	 *
	 * @param int    $post_id   ID del post. 0 para post nuevo.
	 * @param string $post_type Tipo de post para posts nuevos.
	 * @return string URL del editor.
	 */
	public function get_editor_url( int $post_id = 0, string $post_type = 'post' ): string {
		if ( $post_id > 0 ) {
			return admin_url( "post.php?post={$post_id}&action=edit&simple-panel=1" );
		}

		return admin_url( "post-new.php?post_type={$post_type}&simple-panel=1" );
	}

	/**
	 * Retorna la etiqueta legible del estado de un post.
	 *
	 * @param string $status Estado del post.
	 * @return string
	 */
	public function get_status_label( string $status ): string {
		return match ( $status ) {
			'publish' => __( 'Publicado', 'simple-panel' ),
			'draft'   => __( 'Borrador', 'simple-panel' ),
			'pending' => __( 'Pendiente', 'simple-panel' ),
			'private' => __( 'Privado', 'simple-panel' ),
			'trash'   => __( 'Papelera', 'simple-panel' ),
			default   => ucfirst( $status ),
		};
	}

	/**
	 * Retorna la clase CSS para un estado de post.
	 *
	 * @param string $status Estado del post.
	 * @return string
	 */
	public function get_status_class( string $status ): string {
		return match ( $status ) {
			'publish' => 'success',
			'draft'   => 'secondary',
			'pending' => 'warning',
			'private' => 'info',
			'trash'   => 'danger',
			default   => 'secondary',
		};
	}
}
