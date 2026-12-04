<?php
/**
 * Repositorio de posts para Simple Panel.
 *
 * Abstrae todas las consultas WP_Query y funciones nativas de WordPress
 * relacionadas con posts, páginas y CPTs.
 *
 * @package SimplePanel\Admin\Repositories
 */

declare( strict_types=1 );

namespace SimplePanel\Admin\Repositories;

/**
 * Class PostRepository
 */
final class PostRepository {

	private const CACHE_GROUP = 'simple_panel_posts';
	private const CACHE_TTL   = 5 * MINUTE_IN_SECONDS;

	// ─── Consultas ───────────────────────────────────────────────────────────

	/**
	 * Obtiene una lista de posts con paginación.
	 *
	 * @param string $post_type Tipo de post.
	 * @param array  $args      Argumentos adicionales para WP_Query.
	 * @return array{posts: \WP_Post[], total: int, pages: int}
	 */
	public function get_list( string $post_type, array $args = [] ): array {
		$defaults = [
			'post_type'      => $post_type,
			'post_status'    => [ 'publish', 'draft', 'pending' ],
			'posts_per_page' => 12,
			'paged'          => 1,
			'orderby'        => 'modified',
			'order'          => 'DESC',
		];

		$query_args = array_merge( $defaults, $args );

		// Búsqueda.
		if ( ! empty( $args['search'] ) ) {
			$query_args['s'] = sanitize_text_field( $args['search'] );
		}

		// Filtro por estado.
		if ( ! empty( $args['status'] ) && $args['status'] !== 'all' ) {
			$query_args['post_status'] = sanitize_key( $args['status'] );
		}

		$query = new \WP_Query( $query_args );

		return [
			'posts' => $query->posts,
			'total' => (int) $query->found_posts,
			'pages' => (int) $query->max_num_pages,
		];
	}

	/**
	 * Obtiene un post por ID.
	 *
	 * @param int $post_id ID del post.
	 * @return \WP_Post|null
	 */
	public function get_by_id( int $post_id ): ?\WP_Post {
		$post = get_post( $post_id );
		return $post instanceof \WP_Post ? $post : null;
	}

	/**
	 * Duplica un post y retorna el ID del nuevo post.
	 *
	 * @param int $post_id ID del post a duplicar.
	 * @return int|\WP_Error ID del nuevo post o error.
	 */
	public function duplicate( int $post_id ): int|\WP_Error {
		$original = $this->get_by_id( $post_id );

		if ( ! $original ) {
			return new \WP_Error( 'not_found', __( 'Post no encontrado.', 'simple-panel' ) );
		}

		// Crear copia del post.
		$new_post_args = [
			'post_title'   => sprintf(
				/* translators: %s: Título del post original. */
				__( 'Copia de %s', 'simple-panel' ),
				$original->post_title
			),
			'post_content' => $original->post_content,
			'post_excerpt' => $original->post_excerpt,
			'post_type'    => $original->post_type,
			'post_status'  => 'draft',
			'post_author'  => get_current_user_id(),
		];

		$new_post_id = wp_insert_post( $new_post_args );

		if ( is_wp_error( $new_post_id ) ) {
			return $new_post_id;
		}

		// Copiar meta data.
		$meta = get_post_meta( $post_id );
		foreach ( $meta as $key => $values ) {
			foreach ( $values as $value ) {
				add_post_meta( $new_post_id, $key, maybe_unserialize( $value ) );
			}
		}

		// Copiar taxonomías.
		$taxonomies = get_object_taxonomies( $original->post_type );
		foreach ( $taxonomies as $taxonomy ) {
			$terms = wp_get_object_terms( $post_id, $taxonomy, [ 'fields' => 'ids' ] );
			if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
				wp_set_object_terms( $new_post_id, $terms, $taxonomy );
			}
		}

		// Limpiar caché.
		wp_cache_flush_group( self::CACHE_GROUP );

		return $new_post_id;
	}

	/**
	 * Mueve un post a la papelera.
	 *
	 * @param int $post_id ID del post.
	 * @return bool|\WP_Error
	 */
	public function trash( int $post_id ): bool|\WP_Error {
		$result = wp_trash_post( $post_id );

		if ( ! $result ) {
			return new \WP_Error( 'trash_failed', __( 'No se pudo eliminar el elemento.', 'simple-panel' ) );
		}

		wp_cache_flush_group( self::CACHE_GROUP );
		return true;
	}

	// ─── Conteos ─────────────────────────────────────────────────────────────

	/**
	 * Retorna el número de posts publicados de un tipo.
	 *
	 * @param string $post_type Tipo de post.
	 * @return int
	 */
	public function count_published( string $post_type ): int {
		$cache_key = "count_{$post_type}_published";
		$cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );

		if ( $cached !== false ) {
			return (int) $cached;
		}

		$counts = wp_count_posts( $post_type );
		$count  = isset( $counts->publish ) ? (int) $counts->publish : 0;

		wp_cache_set( $cache_key, $count, self::CACHE_GROUP, self::CACHE_TTL );

		return $count;
	}

	/**
	 * Retorna actividad reciente (últimos posts modificados).
	 *
	 * @param int $limit Número de items a retornar.
	 * @return \WP_Post[]
	 */
	public function get_recent_activity( int $limit = 5 ): array {
		$cache_key = "recent_activity_{$limit}";
		$cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );

		if ( $cached !== false ) {
			return $cached;
		}

		$query = new \WP_Query(
			[
				'post_type'      => [ 'post', 'page' ],
				'post_status'    => [ 'publish', 'draft' ],
				'posts_per_page' => $limit,
				'orderby'        => 'modified',
				'order'          => 'DESC',
			]
		);

		$posts = $query->posts;
		wp_cache_set( $cache_key, $posts, self::CACHE_GROUP, self::CACHE_TTL );

		return $posts;
	}
}
