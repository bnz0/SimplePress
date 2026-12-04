<?php
/**
 * Loader principal del área de administración.
 *
 * Responsabilidades:
 * - Registrar el menú de WordPress
 * - Enqueue condicional de assets
 * - Routing de secciones a controladores
 * - Gestión de roles (redirect al activar Simple Panel)
 * - Inyección de CSS/JS sobre el editor de bloques (Gutenberg)
 *
 * @package SimplePanel\Admin
 */

declare( strict_types=1 );

namespace SimplePanel\Admin;

use SimplePanel\Admin\Controllers\DashboardController;
use SimplePanel\Admin\Controllers\PostsController;
use SimplePanel\Admin\Controllers\SiteInfoController;
use SimplePanel\Admin\Controllers\SettingsController;
use SimplePanel\Admin\Services\CptService;
use SimplePanel\Admin\Repositories\OptionsRepository;

/**
 * Class AdminLoader
 */
final class AdminLoader {

	/** Slug de la página principal. */
	private const PAGE_SLUG = 'simple-panel';

	/** Hook name de la página registrada en WP. */
	private string $page_hook = '';

	/**
	 * Registra todos los hooks de WordPress.
	 */
	public function init(): void {
		add_action( 'admin_menu',              [ $this, 'register_menu' ] );
		add_action( 'admin_enqueue_scripts',   [ $this, 'enqueue_assets' ] );
		add_action( 'admin_init',              [ $this, 'handle_redirects' ] );
		add_action( 'admin_init',              [ $this, 'handle_form_submissions' ] );
		add_action( 'admin_print_styles',      [ $this, 'inject_editor_styles' ] );
		add_action( 'admin_print_scripts',     [ $this, 'inject_editor_scripts' ] );
		add_action( 'wp_before_admin_bar_render', [ $this, 'maybe_remove_admin_bar' ] );
		add_action( 'admin_bar_menu',          [ $this, 'add_simple_panel_admin_bar_link' ], 999 );
		add_filter( 'admin_body_class',        [ $this, 'add_body_class' ] );

		// Pantalla de login con el estilo de Simple Panel.
		( new LoginStyler() )->init();
	}

	// ─── Activación / Desactivación ──────────────────────────────────────────

	/**
	 * Ejecutado al activar el plugin.
	 */
	public static function activate(): void {
		// Rol habilitado por defecto: administrator.
		if ( ! get_option( 'simple_panel_enabled_roles' ) ) {
			update_option( 'simple_panel_enabled_roles', [ 'administrator' ] );
		}

		// Widgets del dashboard activados por defecto.
		if ( ! get_option( 'simple_panel_dashboard_widgets' ) ) {
			update_option(
				'simple_panel_dashboard_widgets',
				[
					'greeting'      => true,
					'posts'         => true,
					'pages'         => true,
					'comments'      => true,
					'storage'       => true,
					'updates'       => true,
					'recent'        => true,
				]
			);
		}

		flush_rewrite_rules();
	}

	/**
	 * Ejecutado al desactivar el plugin.
	 */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}

	// ─── Menú ────────────────────────────────────────────────────────────────

	/**
	 * Registra el menú principal de Simple Panel en wp-admin.
	 */
	public function register_menu(): void {
		$this->page_hook = add_menu_page(
			__( 'Simple Panel', 'simple-panel' ),
			__( 'Simple Panel', 'simple-panel' ),
			'read',
			self::PAGE_SLUG,
			[ $this, 'render_page' ],
			'data:image/svg+xml;base64,' . base64_encode( $this->get_menu_icon() ),
			2
		);
	}

	// ─── Assets ──────────────────────────────────────────────────────────────

	/**
	 * Registra y encola assets SOLO en páginas de Simple Panel.
	 *
	 * @param string $hook_suffix El hook de la página actual.
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		// Solo cargar en nuestra página.
		if ( $hook_suffix !== $this->page_hook ) {
			return;
		}

		// Bootstrap 5.3 CSS (CDN con integridad verificada).
		wp_enqueue_style(
			'simple-panel-bootstrap',
			SIMPLE_PANEL_URL . 'assets/vendor/bootstrap/bootstrap.min.css',
			[],
			'5.3.3'
		);

		// Bootstrap Icons.
		wp_enqueue_style(
			'simple-panel-bootstrap-icons',
			SIMPLE_PANEL_URL . 'assets/vendor/bootstrap-icons/bootstrap-icons.min.css',
			[],
			'1.11.3'
		);

		// Fuentes (Inter, Playfair Display) alojadas localmente.
		wp_enqueue_style(
			'simple-panel-fonts',
			SIMPLE_PANEL_URL . 'assets/vendor/fonts/fonts.css',
			[],
			SIMPLE_PANEL_VERSION
		);

		// CSS propio de Simple Panel.
		wp_enqueue_style(
			'simple-panel',
			SIMPLE_PANEL_URL . 'assets/css/simple-panel.css',
			[ 'simple-panel-bootstrap', 'simple-panel-bootstrap-icons', 'simple-panel-fonts' ],
			SIMPLE_PANEL_VERSION
		);

		// Bootstrap JS (solo bundle, sin Popper separado).
		wp_enqueue_script(
			'simple-panel-bootstrap',
			SIMPLE_PANEL_URL . 'assets/vendor/bootstrap/bootstrap.bundle.min.js',
			[],
			'5.3.3',
			true
		);

		// Alpine.js (defer).
		wp_enqueue_script(
			'simple-panel-alpine',
			SIMPLE_PANEL_URL . 'assets/vendor/alpine/alpine.min.js',
			[],
			'3.14.1',
			true
		);

		// Chart.js — solo en dashboard.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing/filter parameter; no state is changed.
		$section = sanitize_key( wp_unslash( $_GET['section'] ?? 'dashboard' ) );
		if ( $section === 'dashboard' || $section === '' ) {
			wp_enqueue_script(
				'simple-panel-chartjs',
				SIMPLE_PANEL_URL . 'assets/vendor/chartjs/chart.umd.min.js',
				[],
				'4.4.3',
				true
			);
		}

		// JS propio de Simple Panel.
		wp_enqueue_script(
			'simple-panel',
			SIMPLE_PANEL_URL . 'assets/js/simple-panel.js',
			[ 'simple-panel-bootstrap', 'simple-panel-alpine' ],
			SIMPLE_PANEL_VERSION,
			true
		);

		// Pasar datos al JS.
		wp_localize_script(
			'simple-panel',
			'SimplePanelData',
			[
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'simple_panel_ajax' ),
				'siteUrl' => get_site_url(),
				'adminUrl' => admin_url(),
				'i18n'    => [
					'confirmDelete'   => __( 'Delete this item?', 'simple-panel' ),
					'confirmDuplicate' => __( 'Duplicate this item?', 'simple-panel' ),
					'saving'          => __( 'Saving…', 'simple-panel' ),
					'saved'           => __( 'Saved successfully.', 'simple-panel' ),
				],
			]
		);
	}

	// ─── Routing ─────────────────────────────────────────────────────────────

	/**
	 * Renderiza la página principal de Simple Panel.
	 * Actúa como front-controller enrutando a cada sección.
	 */
	public function render_page(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing/filter parameter; no state is changed.
		$section = sanitize_key( wp_unslash( $_GET['section'] ?? 'dashboard' ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing/filter parameter; no state is changed.
		$action  = sanitize_key( wp_unslash( $_GET['action'] ?? 'list' ) );

		// Verificar capacidad mínima.
		if ( ! current_user_can( 'read' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'simple-panel' ) );
		}

		// Obtener datos del controlador.
		$controller = $this->resolve_controller( $section );
		$view_data  = $controller->handle( $action );

		// Determinar la vista a renderizar.
		$view_name  = $view_data['view'] ?? $section;

		// Renderizar layout con la vista.
		$cpt_service    = new CptService();
		$sidebar_items  = $this->build_sidebar_items( $cpt_service );
		$current_section = $section;
		$current_action  = $action;
		$page_title     = $view_data['page_title'] ?? __( 'Simple Panel', 'simple-panel' );
		$data           = $view_data;

		include SIMPLE_PANEL_DIR . 'src/Views/layout.php';
	}

	/**
	 * Resuelve el controlador adecuado para una sección.
	 */
	private function resolve_controller( string $section ): object {
		return match ( $section ) {
			'posts', 'pages', 'cpt' => new PostsController(),
			'site-info'             => new SiteInfoController(),
			'settings'              => new SettingsController(),
			default                 => new DashboardController(),
		};
	}

	/**
	 * Construye los ítems del sidebar incluyendo CPTs habilitados.
	 */
	private function build_sidebar_items( CptService $cpt_service ): array {
		$base = [
			[
				'section' => 'dashboard',
				'label'   => __( 'Home', 'simple-panel' ),
				'icon'    => 'bi-house',
			],
			[
				'section' => 'posts',
				'label'   => __( 'Posts', 'simple-panel' ),
				'icon'    => 'bi-file-text',
			],
			[
				'section' => 'pages',
				'label'   => __( 'Pages', 'simple-panel' ),
				'icon'    => 'bi-file-earmark',
			],
		];

		// Añadir CPTs habilitados.
		$enabled_cpts = $cpt_service->get_enabled_cpts();
		foreach ( $enabled_cpts as $post_type => $config ) {
			$base[] = [
				'section'    => 'cpt',
				'post_type'  => $post_type,
				'label'      => $config['label'],
				'icon'       => $config['icon'] ?? 'bi-collection',
			];
		}

		$base[] = [
			'section' => 'site-info',
			'label'   => __( 'Site info', 'simple-panel' ),
			'icon'    => 'bi-building',
		];
		$base[] = [
			'section' => 'settings',
			'label'   => __( 'Settings', 'simple-panel' ),
			'icon'    => 'bi-gear',
		];

		/**
		 * Filtro para modificar los ítems del sidebar.
		 *
		 * @param array $items Lista de ítems.
		 */
		return apply_filters( 'simple_panel_sidebar_items', $base );
	}

	// ─── Redirects ───────────────────────────────────────────────────────────

	/**
	 * Redirige a los usuarios con Simple Panel habilitado al dashboard del plugin.
	 */
	public function handle_redirects(): void {
		if ( ! is_admin() || wp_doing_ajax() ) {
			return;
		}

		$user = wp_get_current_user();
		if ( ! $user->ID ) {
			return;
		}

		// Obtener roles habilitados.
		$enabled_roles = (array) get_option( 'simple_panel_enabled_roles', [ 'administrator' ] );
		$user_roles    = (array) $user->roles;

		if ( empty( array_intersect( $user_roles, $enabled_roles ) ) ) {
			return;
		}

		global $pagenow;

		// Redirigir index.php al dashboard de Simple Panel, a menos que se solicite el clásico.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing/filter parameter; no state is changed.
		if ( $pagenow === 'index.php' && ! isset( $_GET['sp_classic'] ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG ) );
			exit;
		}
	}

	// ─── Form Submissions ────────────────────────────────────────────────────

	/**
	 * Procesa los envíos de formularios POST de Simple Panel.
	 */
	public function handle_form_submissions(): void {
		if (
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only checks whether a Simple Panel action was requested; each handler verifies its own nonce before changing anything.
			! isset( $_POST['simple_panel_action'] ) ||
			! wp_doing_ajax() === false
		) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- See above: nonces are verified inside each handler.
		$action = sanitize_key( wp_unslash( $_POST['simple_panel_action'] ) );

		// Despachar al controlador correspondiente.
		match ( $action ) {
			'save_post'      => ( new PostsController() )->handle( 'save' ),
			'save_site_info' => ( new SiteInfoController() )->handle( 'save' ),
			'save_settings'  => ( new SettingsController() )->handle( 'save' ),
			default          => null,
		};
	}

	// ─── Editor de Bloques (Gutenberg) ───────────────────────────────────────

	/**
	 * Inyecta CSS en el editor de bloques (post.php) para usuarios de Simple Panel.
	 * Oculta la UI nativa de WordPress y los paneles avanzados no deseados.
	 */
	public function inject_editor_styles(): void {
		if ( ! $this->is_simple_panel_editor_page() ) {
			return;
		}

		$css = $this->get_editor_overlay_css();
		echo '<style id="simple-panel-editor-overlay">' . $css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Inyecta JS en el editor de bloques para añadir la barra de navegación de Simple Panel.
	 */
	public function inject_editor_scripts(): void {
		if ( ! $this->is_simple_panel_editor_page() ) {
			return;
		}

		$back_url    = esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&section=posts' ) );
		$plugin_url  = esc_url( SIMPLE_PANEL_URL );
		$back_label  = esc_js( __( 'Back to posts', 'simple-panel' ) );
		$save_label  = esc_js( __( 'Save', 'simple-panel' ) );
		$preview_label = esc_js( __( 'View', 'simple-panel' ) );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Every interpolated value is escaped above with esc_url() / esc_js(); the rest is static markup.
		echo "<script>
		document.addEventListener('DOMContentLoaded', function() {
			// Inyectar barra de navegación de Simple Panel.
			var nav = document.createElement('div');
			nav.id = 'sp-editor-nav';
			nav.innerHTML = `
				<div class=\"sp-editor-nav-inner\">
					<a href=\"{$back_url}\" class=\"sp-editor-back\">
						<i class=\"bi bi-arrow-left\"></i> {$back_label}
					</a>
					<div class=\"sp-editor-brand\">
						<span>Simple Panel</span>
					</div>
				</div>
			`;
			document.body.prepend(nav);

			// Cargar Bootstrap Icons en el editor.
			var link = document.createElement('link');
			link.rel = 'stylesheet';
			link.href = '{$plugin_url}assets/vendor/bootstrap-icons/bootstrap-icons.min.css';
			document.head.appendChild(link);
		});
		</script>";
	}

	/**
	 * Verifica si estamos en el editor de bloques con Simple Panel activo.
	 */
	private function is_simple_panel_editor_page(): bool {
		global $pagenow;

		if ( ! in_array( $pagenow, [ 'post.php', 'post-new.php' ], true ) ) {
			return false;
		}

		$user = wp_get_current_user();
		if ( ! $user->ID ) {
			return false;
		}

		$enabled_roles = (array) get_option( 'simple_panel_enabled_roles', [ 'administrator' ] );
		$user_roles    = (array) $user->roles;

		return ! empty( array_intersect( $user_roles, $enabled_roles ) );
	}

	/**
	 * Retorna el CSS de overlay para el editor de bloques.
	 */
	private function get_editor_overlay_css(): string {
		return '
			/* Ocultar UI nativa de WordPress y paneles extra (ej. WooCommerce) */
			#adminmenuback, #adminmenuwrap, #wpadminbar,
			#wpfooter, #screen-meta, #screen-meta-links,
			.woocommerce-layout__activity-panel-wrapper { display: none !important; }

			/* Ajustar layout sin sidebar */
			#wpcontent, #wpbody { margin-left: 0 !important; }
			html.wp-toolbar { padding-top: 0 !important; }

			/* Espacio para nuestra barra de navegación */
			.editor-visual-editor, .interface-interface-skeleton { margin-top: 48px !important; }
			.interface-interface-skeleton__header { top: 48px !important; }

			/* Ocultar paneles avanzados del editor */
			.editor-post-author__panel,
			.edit-post-post-author,
			.editor-post-excerpt__panel,
			.edit-post-post-excerpt,
			.editor-post-discussion__panel,
			.edit-post-discussion-panel,
			.editor-post-trackbacks__panel,
			.edit-post-post-trackbacks,
			.editor-post-slug__panel,
			.edit-post-last-revision__panel,
			.editor-post-template__panel,
			.edit-post-page-attributes__panel,
			.edit-post-post-schedule,
			.edit-post-post-sticky__panel,
			.edit-post-format,
			.components-panel__body:has(.editor-post-author),
			.components-panel__body:has(.editor-post-excerpt),
			.components-panel__body:has(.editor-post-slug) { display: none !important; }

			/* Barra de navegación Simple Panel */
			#sp-editor-nav {
				position: fixed;
				top: 0; left: 0; right: 0;
				height: 48px;
				background: #ffffff;
				border-bottom: 1px solid #e5e7eb;
				z-index: 99999;
				display: flex;
				align-items: center;
				padding: 0 16px;
				font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
				box-shadow: 0 1px 3px rgba(0,0,0,.06);
			}
			.sp-editor-nav-inner {
				display: flex;
				align-items: center;
				width: 100%;
				gap: 16px;
			}
			.sp-editor-back {
				display: flex;
				align-items: center;
				gap: 6px;
				color: #374151;
				text-decoration: none;
				font-size: 13px;
				font-weight: 500;
				padding: 6px 10px;
				border-radius: 6px;
				transition: background .15s;
			}
			.sp-editor-back:hover { background: #f3f4f6; color: #111827; }
			.sp-editor-brand {
				font-weight: 600;
				font-size: 14px;
				color: #2d63e2;
				letter-spacing: -0.01em;
			}
		';
	}

	// ─── Admin Bar ───────────────────────────────────────────────────────────

	/**
	 * Oculta la admin bar para usuarios de Simple Panel (en páginas del plugin).
	 */
	public function maybe_remove_admin_bar(): void {
		global $pagenow;

		// Solo afecta en las páginas de Simple Panel o en post.php con overlay.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing/filter parameter; no state is changed.
		$is_sp_page     = isset( $_GET['page'] ) && self::PAGE_SLUG === sanitize_key( wp_unslash( $_GET['page'] ) );
		$is_editor_page = $this->is_simple_panel_editor_page();

		if ( ! $is_sp_page && ! $is_editor_page ) {
			return;
		}

		// No modificar la admin bar en páginas de Simple Panel (ya está oculta en el editor).
	}

	/**
	 * Añade una clase al body de WordPress para poder aplicar CSS de ocultación.
	 *
	 * @param string $classes Clases actuales.
	 * @return string
	 */
	public function add_body_class( string $classes ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing/filter parameter; no state is changed.
		$is_sp_page = isset( $_GET['page'] ) && self::PAGE_SLUG === sanitize_key( wp_unslash( $_GET['page'] ) );
		if ( $is_sp_page ) {
			$classes .= ' sp-body';
		}
		return $classes;
	}

	/**
	 * Añade un enlace a Simple Panel en la admin bar de WP (para acceso rápido).
	 *
	 * @param \WP_Admin_Bar $admin_bar Objeto admin bar.
	 */
	public function add_simple_panel_admin_bar_link( \WP_Admin_Bar $admin_bar ): void {
		$user = wp_get_current_user();
		if ( ! $user->ID ) {
			return;
		}

		$enabled_roles = (array) get_option( 'simple_panel_enabled_roles', [ 'administrator' ] );
		if ( empty( array_intersect( (array) $user->roles, $enabled_roles ) ) ) {
			return;
		}

		$admin_bar->add_node(
			[
				'id'    => 'simple-panel',
				'title' => '✦ Simple Panel',
				'href'  => admin_url( 'admin.php?page=' . self::PAGE_SLUG ),
				'meta'  => [ 'title' => __( 'Go to Simple Panel', 'simple-panel' ) ],
			]
		);
	}

	// ─── Helpers ─────────────────────────────────────────────────────────────

	/**
	 * Retorna el SVG del ícono del menú.
	 */
	private function get_menu_icon(): string {
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>';
	}
}
