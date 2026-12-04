<?php
/**
 * Layout principal de Simple Panel.
 *
 * Variables disponibles (inyectadas por AdminLoader::render_page):
 * @var array        $sidebar_items   Ítems de navegación del sidebar.
 * @var string       $current_section Sección activa.
 * @var string       $current_action  Acción activa.
 * @var string       $page_title      Título de la página actual.
 * @var array        $data            Datos completos del controlador.
 *
 * @package SimplePanel\Views
 */

// Template file: variables are local to the including method, not true globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

defined( 'ABSPATH' ) || exit;

$view_file = SIMPLE_PANEL_DIR . 'src/Views/' . ( $data['view'] ?? 'dashboard' ) . '.php';

if ( ! file_exists( $view_file ) ) {
	wp_die( esc_html__( 'View not found.', 'simple-panel' ) );
}

$user        = wp_get_current_user();
$avatar_url  = get_avatar_url( $user->ID, [ 'size' => 40 ] );
$logout_url  = wp_logout_url( admin_url( 'admin.php?page=simple-panel' ) );
$site_name   = get_bloginfo( 'name' );

// Detectar notices de query string.
$notice = isset( $_GET['notice'] ) ? sanitize_key( wp_unslash( $_GET['notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice flag.
?>
<div class="sp-app" data-theme="light" x-data="{ sidebarOpen: window.innerWidth >= 992 }" x-init="$watch('sidebarOpen', val => document.body.classList.toggle('sp-sidebar-open', val))">

	<!-- ── Sidebar ──────────────────────────────────────────────────────── -->
	<aside
		class="sp-sidebar"
		:class="{ 'sp-sidebar--open': sidebarOpen }"
		role="navigation"
		aria-label="<?php esc_attr_e( 'Main navigation', 'simple-panel' ); ?>"
		id="sp-sidebar"
	>
		<!-- Brand -->
		<div class="sp-sidebar__brand">
			<div class="sp-brand-logo">
				<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
			</div>
			<span class="sp-brand-name">Simple Panel</span>
			<button
				class="sp-sidebar__close"
				@click="sidebarOpen = false"
				aria-label="<?php esc_attr_e( 'Close menu', 'simple-panel' ); ?>"
				aria-expanded="true"
			>
				<i class="bi bi-x-lg" aria-hidden="true"></i>
			</button>
		</div>

		<!-- Site info -->
		<div class="sp-sidebar__site">
			<span class="sp-sidebar__site-name"><?php echo esc_html( $site_name ); ?></span>
		</div>

		<!-- Navigation -->
		<nav class="sp-sidebar__nav" aria-label="<?php esc_attr_e( 'Main menu', 'simple-panel' ); ?>">
			<ul class="sp-nav-list" role="list">
				<?php foreach ( $sidebar_items as $item ) :
					$is_cpt = isset( $item['post_type'] );
					$args   = [ 'page' => 'simple-panel', 'section' => $item['section'] ];
					if ( $is_cpt ) {
						$args['post_type'] = $item['post_type'];
					}
					$url = add_query_arg( $args, admin_url( 'admin.php' ) );

					$is_active = $current_section === $item['section'] &&
						( ! $is_cpt || ( ( isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '' ) === ( $item['post_type'] ?? '' ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only menu highlight.
						 );
				?>
				<li class="sp-nav-item" role="listitem">
					<a
						href="<?php echo esc_url( $url ); ?>"
						class="sp-nav-link <?php echo $is_active ? 'sp-nav-link--active' : ''; ?>"
						<?php if ( $is_active ) : ?>aria-current="page"<?php endif; ?>
					>
						<i class="bi <?php echo esc_attr( $item['icon'] ); ?> sp-nav-icon" aria-hidden="true"></i>
						<span class="sp-nav-label"><?php echo esc_html( $item['label'] ); ?></span>
					</a>
				</li>
				<?php endforeach; ?>
			</ul>
		</nav>

		<!-- User block -->
		<div class="sp-sidebar__user">
			<img
				src="<?php echo esc_url( $avatar_url ); ?>"
				alt="<?php echo esc_attr( $user->display_name ); ?>"
				class="sp-user-avatar"
				width="36"
				height="36"
				loading="lazy"
			>
			<div class="sp-user-info">
				<span class="sp-user-name"><?php echo esc_html( $user->display_name ); ?></span>
				<span class="sp-user-role"><?php echo esc_html( ucfirst( $user->roles[0] ?? '' ) ); ?></span>
			</div>
			<a
				href="<?php echo esc_url( $logout_url ); ?>"
				class="sp-logout-btn"
				title="<?php esc_attr_e( 'Log out', 'simple-panel' ); ?>"
				aria-label="<?php esc_attr_e( 'Log out', 'simple-panel' ); ?>"
			>
				<i class="bi bi-box-arrow-right" aria-hidden="true"></i>
			</a>
		</div>
	</aside>

	<!-- Overlay para cerrar sidebar en móvil -->
	<div
		class="sp-sidebar-overlay"
		:class="{ 'sp-sidebar-overlay--visible': sidebarOpen }"
		@click="sidebarOpen = false"
		aria-hidden="true"
	></div>

	<!-- ── Main ─────────────────────────────────────────────────────────── -->
	<div class="sp-main-wrapper">

		<!-- Topbar -->
		<header class="sp-topbar" role="banner">
			<button
				class="sp-topbar__toggle"
				@click="sidebarOpen = !sidebarOpen"
				:aria-expanded="sidebarOpen.toString()"
				aria-controls="sp-sidebar"
				aria-label="<?php esc_attr_e( 'Toggle menu', 'simple-panel' ); ?>"
			>
				<i class="bi bi-list" aria-hidden="true"></i>
			</button>

			<div class="sp-topbar__title">
				<h1 class="sp-page-title"><?php echo esc_html( $page_title ); ?></h1>
			</div>

			<div class="sp-topbar__actions">
				<?php if ( isset( $data['new_url'] ) ) : ?>
				<a
					href="<?php echo esc_url( $data['new_url'] ); ?>"
					class="sp-btn sp-btn-primary"
					id="sp-new-content-btn"
				>
					<i class="bi bi-plus-lg" aria-hidden="true"></i>
					<span><?php esc_html_e( 'New', 'simple-panel' ); ?></span>
				</a>
				<?php endif; ?>

				<!-- Enlace al sitio -->
				<a
					href="<?php echo esc_url( get_site_url() ); ?>"
					target="_blank"
					rel="noopener noreferrer"
					class="sp-topbar__site-link"
					title="<?php esc_attr_e( 'View site', 'simple-panel' ); ?>"
					aria-label="<?php esc_attr_e( 'View site in a new tab', 'simple-panel' ); ?>"
				>
					<i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
				</a>
			</div>
		</header>

		<!-- Notices -->
		<?php if ( $notice ) : ?>
		<div class="sp-notice-bar" role="alert" aria-live="polite">
			<?php
			$notice_messages = [
				'save_success'      => [ 'type' => 'success', 'msg' => __( 'Changes saved successfully.', 'simple-panel' ) ],
				'save_error'        => [ 'type' => 'danger',  'msg' => __( 'Error saving. Please try again.', 'simple-panel' ) ],
				'duplicate_success' => [ 'type' => 'success', 'msg' => __( 'Item duplicated as a draft.', 'simple-panel' ) ],
				'duplicate_error'   => [ 'type' => 'danger',  'msg' => __( 'Error duplicating the item.', 'simple-panel' ) ],
				'trash_success'     => [ 'type' => 'success', 'msg' => __( 'Item moved to the trash.', 'simple-panel' ) ],
				'trash_error'       => [ 'type' => 'danger',  'msg' => __( 'Error deleting the item.', 'simple-panel' ) ],
			];

			if ( isset( $notice_messages[ $notice ] ) ) :
				$n = $notice_messages[ $notice ];
			?>
			<div class="sp-alert sp-alert-<?php echo esc_attr( $n['type'] ); ?>" role="alert">
				<i class="bi bi-<?php echo $n['type'] === 'success' ? 'check-circle' : 'exclamation-circle'; ?>" aria-hidden="true"></i>
				<?php echo esc_html( $n['msg'] ); ?>
				<button type="button" class="sp-alert-close" aria-label="<?php esc_attr_e( 'Dismiss notice', 'simple-panel' ); ?>" onclick="this.parentElement.remove()">
					<i class="bi bi-x" aria-hidden="true"></i>
				</button>
			</div>
			<?php endif; ?>
		</div>
		<?php endif; ?>

		<!-- Content area -->
		<main class="sp-content" id="sp-main-content" role="main" tabindex="-1">
			<?php include $view_file; ?>
		</main>

	</div><!-- .sp-main-wrapper -->

	<!-- FAB to return to Native WP -->
	<a href="<?php echo esc_url( admin_url( 'index.php?sp_classic=1' ) ); ?>" class="sp-fab-classic" title="<?php esc_attr_e( 'Back to classic WordPress', 'simple-panel' ); ?>" aria-label="<?php esc_attr_e( 'Back to classic WordPress', 'simple-panel' ); ?>">
		<i class="bi bi-wordpress" aria-hidden="true"></i>
	</a>

</div><!-- .sp-app -->
