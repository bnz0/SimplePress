<?php
/**
 * Vista de lista de contenido (posts, páginas, CPTs).
 *
 * Variables disponibles (del PostsController):
 * @var array  $data['posts']        Posts enriquecidos.
 * @var int    $data['total']        Total de posts.
 * @var int    $data['total_pages']  Total de páginas.
 * @var int    $data['current_page'] Página actual.
 * @var string $data['search']       Búsqueda activa.
 * @var string $data['status']       Filtro de estado.
 * @var string $data['post_type']    Tipo de post.
 * @var string $data['new_url']      URL para nuevo post.
 * @var string $data['section']      Sección activa.
 *
 * @package SimplePanel\Views
 */

// Template file: variables are local to the including method, not true globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

defined( 'ABSPATH' ) || exit;

$posts       = $data['posts']        ?? [];
$total       = $data['total']        ?? 0;
$total_pages = $data['total_pages']  ?? 1;
$current     = $data['current_page'] ?? 1;
$search      = $data['search']       ?? '';
$status      = $data['status']       ?? 'all';
$post_type   = $data['post_type']    ?? 'post';
$new_url     = $data['new_url']      ?? '';
$section     = $data['section']      ?? 'posts';

// Construir URL base de paginación.
$base_url_args = [
	'page'      => 'simple-panel',
	'section'   => $section,
];
if ( $post_type !== 'post' && $post_type !== 'page' ) {
	$base_url_args['post_type'] = $post_type;
}
if ( $search ) {
	$base_url_args['search'] = $search;
}
if ( $status !== 'all' ) {
	$base_url_args['status'] = $status;
}

// Estados para el filtro.
$statuses = [
	'all'     => __( 'All', 'simple-panel' ),
	'publish' => _x( 'Published', 'status filter tab', 'simple-panel' ),
	'draft'   => __( 'Drafts', 'simple-panel' ),
	'pending' => _x( 'Pending', 'status filter tab', 'simple-panel' ),
];
?>

<div class="sp-content-list" x-data="{ confirmDelete: null }">

	<!-- Barra de herramientas -->
	<div class="sp-toolbar">

		<!-- Búsqueda -->
		<form
			class="sp-search-form"
			method="get"
			action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>"
			role="search"
			aria-label="<?php esc_attr_e( 'Search content', 'simple-panel' ); ?>"
		>
			<input type="hidden" name="page" value="simple-panel">
			<input type="hidden" name="section" value="<?php echo esc_attr( $section ); ?>">
			<?php if ( $post_type !== 'post' && $post_type !== 'page' ) : ?>
			<input type="hidden" name="post_type" value="<?php echo esc_attr( $post_type ); ?>">
			<?php endif; ?>
			<?php if ( $status !== 'all' ) : ?>
			<input type="hidden" name="status" value="<?php echo esc_attr( $status ); ?>">
			<?php endif; ?>

			<div class="sp-search-wrapper">
				<label for="sp-search-input" class="visually-hidden"><?php esc_html_e( 'Search', 'simple-panel' ); ?></label>
				<i class="bi bi-search sp-search-icon" aria-hidden="true"></i>
				<input
					type="search"
					id="sp-search-input"
					name="search"
					class="sp-search-input"
					placeholder="<?php esc_attr_e( 'Search…', 'simple-panel' ); ?>"
					value="<?php echo esc_attr( $search ); ?>"
					autocomplete="off"
				>
				<?php if ( $search ) : ?>
				<a href="<?php echo esc_url( add_query_arg( $base_url_args, admin_url( 'admin.php' ) ) ); ?>" class="sp-search-clear" aria-label="<?php esc_attr_e( 'Clear search', 'simple-panel' ); ?>">
					<i class="bi bi-x" aria-hidden="true"></i>
				</a>
				<?php endif; ?>
			</div>
		</form>

		<!-- Filtros por estado -->
		<div class="sp-status-filters" role="group" aria-label="<?php esc_attr_e( 'Filter by status', 'simple-panel' ); ?>">
			<?php foreach ( $statuses as $status_key => $status_label ) :
				$is_active   = $status === $status_key;
				$filter_args = array_merge( $base_url_args, [ 'status' => $status_key, 'paged' => 1 ] );
				if ( $search ) $filter_args['search'] = $search;
				$filter_url  = add_query_arg( $filter_args, admin_url( 'admin.php' ) );
			?>
			<a
				href="<?php echo esc_url( $filter_url ); ?>"
				class="sp-filter-btn <?php echo $is_active ? 'sp-filter-btn--active' : ''; ?>"
				aria-pressed="<?php echo $is_active ? 'true' : 'false'; ?>"
			>
				<?php echo esc_html( $status_label ); ?>
			</a>
			<?php endforeach; ?>
		</div>

		<!-- Contador -->
		<div class="sp-content-count" aria-live="polite">
			<?php
			printf(
				/* translators: %d: number of items */
				esc_html( _n( '%d item', '%d items', $total, 'simple-panel' ) ),
				(int) $total
			);
			?>
		</div>

	</div><!-- .sp-toolbar -->

	<!-- Grid de tarjetas -->
	<?php if ( empty( $posts ) ) : ?>

	<div class="sp-empty-state" role="status">
		<div class="sp-empty-icon" aria-hidden="true">
			<i class="bi bi-file-earmark-plus"></i>
		</div>
		<h2 class="sp-empty-title">
			<?php
			if ( $search ) {
				echo esc_html( sprintf(
					/* translators: %s: término de búsqueda */
					__( 'No results for "%s"', 'simple-panel' ),
					$search
				) );
			} else {
				esc_html_e( 'No content yet', 'simple-panel' );
			}
			?>
		</h2>
		<p class="sp-empty-desc">
			<?php
			if ( $search ) {
				esc_html_e( 'Try different words or remove the filter.', 'simple-panel' );
			} else {
				esc_html_e( 'Create your first item by clicking the "New" button.', 'simple-panel' );
			}
			?>
		</p>
		<?php if ( $new_url && ! $search ) : ?>
		<a href="<?php echo esc_url( $new_url ); ?>" class="sp-btn sp-btn-primary">
			<i class="bi bi-plus-lg" aria-hidden="true"></i>
			<?php esc_html_e( 'Create now', 'simple-panel' ); ?>
		</a>
		<?php endif; ?>
	</div>

	<?php else : ?>

	<div class="sp-cards-grid" role="list" aria-label="<?php esc_attr_e( 'Content list', 'simple-panel' ); ?>">

		<?php foreach ( $posts as $item ) :
			/** @var \WP_Post $post */
			$post       = $item['post'];
			$thumb      = $item['thumbnail_url'];
			$edit_url   = $item['editor_url'];
			$dup_url    = $item['duplicate_url'];
			$trash_url  = $item['trash_url'];
			$s_label    = $item['status_label'];
			$s_class    = $item['status_class'];
			$cats       = $item['categories'];
		?>
		<article class="sp-card" role="listitem" id="sp-card-<?php echo esc_attr( $post->ID ); ?>">

			<!-- Imagen -->
			<div class="sp-card__image">
				<?php if ( $thumb ) : ?>
				<img
					src="<?php echo esc_url( $thumb ); ?>"
					alt=""
					class="sp-card__img"
					loading="lazy"
					decoding="async"
				>
				<?php else : ?>
				<div class="sp-card__img-placeholder" aria-hidden="true">
					<i class="bi bi-image"></i>
				</div>
				<?php endif; ?>

				<span class="sp-badge sp-badge-<?php echo esc_attr( $s_class ); ?> sp-card__status">
					<?php echo esc_html( $s_label ); ?>
				</span>
			</div>

			<!-- Contenido -->
			<div class="sp-card__body">
				<h3 class="sp-card__title">
					<a href="<?php echo esc_url( $edit_url ); ?>" class="sp-card__title-link">
						<?php echo esc_html( $post->post_title ?: __( '(No title)', 'simple-panel' ) ); ?>
					</a>
				</h3>

				<div class="sp-card__meta">
					<?php if ( ! empty( $cats ) ) : ?>
					<span class="sp-card__category">
						<i class="bi bi-tag" aria-hidden="true"></i>
						<?php echo esc_html( implode( ', ', array_slice( $cats, 0, 2 ) ) ); ?>
					</span>
					<?php endif; ?>
					<time class="sp-card__date" datetime="<?php echo esc_attr( $post->post_modified ); ?>">
						<i class="bi bi-clock" aria-hidden="true"></i>
						<?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $post->post_modified ) ) ); ?>
					</time>
				</div>
			</div>

			<!-- Acciones -->
			<div class="sp-card__actions">
				<a
					href="<?php echo esc_url( $edit_url ); ?>"
					class="sp-card-btn sp-card-btn--primary"
					id="sp-edit-<?php echo esc_attr( $post->ID ); ?>"
				>
					<i class="bi bi-pencil" aria-hidden="true"></i>
					<?php esc_html_e( 'Edit', 'simple-panel' ); ?>
				</a>

				<a
					href="<?php echo esc_url( $dup_url ); ?>"
					class="sp-card-btn sp-card-btn--secondary"
					id="sp-duplicate-<?php echo esc_attr( $post->ID ); ?>"
					aria-label="<?php /* translators: %s: item title */ printf( esc_attr__( 'Duplicate: %s', 'simple-panel' ), esc_attr( $post->post_title ) ); ?>"
				>
					<i class="bi bi-copy" aria-hidden="true"></i>
					<?php esc_html_e( 'Duplicate', 'simple-panel' ); ?>
				</a>

				<button
					type="button"
					class="sp-card-btn sp-card-btn--danger"
					id="sp-delete-<?php echo esc_attr( $post->ID ); ?>"
					aria-label="<?php /* translators: %s: item title */ printf( esc_attr__( 'Delete: %s', 'simple-panel' ), esc_attr( $post->post_title ) ); ?>"
					@click="confirmDelete = { id: <?php echo esc_js( $post->ID ); ?>, title: '<?php echo esc_js( $post->post_title ); ?>', url: '<?php echo esc_js( $trash_url ); ?>' }"
				>
					<i class="bi bi-trash3" aria-hidden="true"></i>
				</button>
			</div>

		</article>
		<?php endforeach; ?>

	</div><!-- .sp-cards-grid -->

	<!-- Paginación -->
	<?php if ( $total_pages > 1 ) : ?>
	<nav class="sp-pagination" aria-label="<?php esc_attr_e( 'Pagination', 'simple-panel' ); ?>">
		<ul class="sp-pagination__list" role="list">

			<!-- Anterior -->
			<?php if ( $current > 1 ) :
				$prev_url = add_query_arg( array_merge( $base_url_args, [ 'paged' => $current - 1 ] ), admin_url( 'admin.php' ) );
			?>
			<li>
				<a href="<?php echo esc_url( $prev_url ); ?>" class="sp-pagination__btn" aria-label="<?php esc_attr_e( 'Previous page', 'simple-panel' ); ?>">
					<i class="bi bi-chevron-left" aria-hidden="true"></i>
				</a>
			</li>
			<?php endif; ?>

			<!-- Páginas -->
			<?php
			$page_range = range( max( 1, $current - 2 ), min( $total_pages, $current + 2 ) );
			foreach ( $page_range as $p ) :
				$p_url  = add_query_arg( array_merge( $base_url_args, [ 'paged' => $p ] ), admin_url( 'admin.php' ) );
				$is_cur = $p === $current;
			?>
			<li>
				<a
					href="<?php echo esc_url( $p_url ); ?>"
					class="sp-pagination__btn <?php echo $is_cur ? 'sp-pagination__btn--active' : ''; ?>"
					aria-label="<?php /* translators: %d: page number */ printf( esc_attr__( 'Page %d', 'simple-panel' ), absint( $p ) ); ?>"
					<?php if ( $is_cur ) : ?>aria-current="page"<?php endif; ?>
				>
					<?php echo esc_html( $p ); ?>
				</a>
			</li>
			<?php endforeach; ?>

			<!-- Siguiente -->
			<?php if ( $current < $total_pages ) :
				$next_url = add_query_arg( array_merge( $base_url_args, [ 'paged' => $current + 1 ] ), admin_url( 'admin.php' ) );
			?>
			<li>
				<a href="<?php echo esc_url( $next_url ); ?>" class="sp-pagination__btn" aria-label="<?php esc_attr_e( 'Next page', 'simple-panel' ); ?>">
					<i class="bi bi-chevron-right" aria-hidden="true"></i>
				</a>
			</li>
			<?php endif; ?>

		</ul>
	</nav>
	<?php endif; ?>

	<?php endif; // fin if empty posts ?>

	<!-- Modal de confirmación de eliminación (Alpine.js) -->
	<div
		class="sp-modal-backdrop"
		x-show="confirmDelete !== null"
		x-transition:enter="sp-fade-enter"
		x-transition:enter-start="sp-fade-start"
		x-transition:enter-end="sp-fade-end"
		x-transition:leave="sp-fade-enter"
		x-transition:leave-start="sp-fade-end"
		x-transition:leave-end="sp-fade-start"
		style="display:none;"
		role="dialog"
		aria-modal="true"
		:aria-label="'Eliminar: ' + (confirmDelete?.title ?? '')"
		@keydown.escape.window="confirmDelete = null"
	>
		<div class="sp-modal" @click.stop>
			<div class="sp-modal__icon sp-modal__icon--danger" aria-hidden="true">
				<i class="bi bi-trash3"></i>
			</div>
			<h2 class="sp-modal__title"><?php esc_html_e( 'Delete this item?', 'simple-panel' ); ?></h2>
			<p class="sp-modal__desc" x-text="'\"' + (confirmDelete?.title || '<?php esc_attr_e( 'Untitled', 'simple-panel' ); ?>') + '\"' + ' <?php esc_attr_e( 'will be moved to the trash.', 'simple-panel' ); ?>'"></p>
			<div class="sp-modal__actions">
				<button
					type="button"
					class="sp-btn sp-btn-secondary"
					@click="confirmDelete = null"
				>
					<?php esc_html_e( 'Cancel', 'simple-panel' ); ?>
				</button>
				<a
					:href="confirmDelete?.url"
					class="sp-btn sp-btn-danger"
					@click="confirmDelete = null"
				>
					<i class="bi bi-trash3" aria-hidden="true"></i>
					<?php esc_html_e( 'Delete', 'simple-panel' ); ?>
				</a>
			</div>
		</div>
	</div>

</div><!-- .sp-content-list -->
