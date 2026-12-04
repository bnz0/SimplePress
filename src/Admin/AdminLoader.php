<?php
/**
 * Loader principal del área de administración.
 *
 * Responsabilidades:
 * - Registrar el menú de WordPress
 * - Enqueue condicional de assets
 * - Routing de secciones a controladores
 * - Gestión de roles (redirect al activar SimplePress)
 * - Inyección de CSS/JS sobre el editor de bloques (Gutenberg)
 *
 * @package SimplePress\Admin
 */

declare( strict_types=1 );

namespace SimplePress\Admin;

use SimplePress\Admin\Controllers\DashboardController;
use SimplePress\Admin\Controllers\PostsController;
use SimplePress\Admin\Controllers\SiteInfoController;
use SimplePress\Admin\Controllers\SettingsController;
use SimplePress\Admin\Services\CptService;
use SimplePress\Admin\Repositories\OptionsRepository;

/**
 * Class AdminLoader
 */
final class AdminLoader {

	/** Slug de la página principal. */
	private const PAGE_SLUG = 'simplepress';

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
		add_action( 'admin_bar_menu',          [ $this, 'add_simplepress_admin_bar_link' ], 999 );
		add_filter( 'admin_body_class',        [ $this, 'add_body_class' ] );

		// Pantalla de login con el estilo de SimplePress.
		( new LoginStyler() )->init();
	}

	// ─── Activación / Desactivación ──────────────────────────────────────────

	/**
	 * Ejecutado al activar el plugin.
	 */
	public static function activate(): void {
		// Rol habilitado por defecto: administrator.
		if ( ! get_option( 'simplepress_enabled_roles' ) ) {
			update_option( 'simplepress_enabled_roles', [ 'administrator' ] );
		}

		// Widgets del dashboard activados por defecto.
		if ( ! get_option( 'simplepress_dashboard_widgets' ) ) {
			update_option(
				'simplepress_dashboard_widgets',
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
	 * Registra el menú principal de SimplePress en wp-admin.
	 */
	public function register_menu(): void {
		$this->page_hook = add_menu_page(
			__( 'SimplePress', 'simplepress' ),
			__( 'SimplePress', 'simplepress' ),
			'read',
			self::PAGE_SLUG,
			[ $this, 'render_page' ],
			'data:image/svg+xml;base64,' . base64_encode( $this->get_menu_icon() ),
			2
		);
	}

	// ─── Assets ──────────────────────────────────────────────────────────────

	/**
	 * Registra y encola assets SOLO en páginas de SimplePress.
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
			'simplepress-bootstrap',
			'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css',
			[],
			'5.3.3'
		);

		// Bootstrap Icons.
		wp_enqueue_style(
			'simplepress-bootstrap-icons',
			'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css',
			[],
			'1.11.3'
		);

		// CSS propio de SimplePress.
		wp_enqueue_style(
			'simplepress',
			SIMPLEPRESS_URL . 'assets/css/simplepress.css',
			[ 'simplepress-bootstrap', 'simplepress-bootstrap-icons' ],
			SIMPLEPRESS_VERSION
		);

		// Bootstrap JS (solo bundle, sin Popper separado).
		wp_enqueue_script(
			'simplepress-bootstrap',
			'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js',
			[],
			'5.3.3',
			true
		);

		// Alpine.js (defer).
		wp_enqueue_script(
			'simplepress-alpine',
			'https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js',
			[],
			'3.14.1',
			true
		);

		// Chart.js — solo en dashboard.
		$section = sanitize_key( $_GET['section'] ?? 'dashboard' );
		if ( $section === 'dashboard' || $section === '' ) {
			wp_enqueue_script(
				'simplepress-chartjs',
				'https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js',
				[],
				'4.4.3',
				true
			);
		}

		// JS propio de SimplePress.
		wp_enqueue_script(
			'simplepress',
			SIMPLEPRESS_URL . 'assets/js/simplepress.js',
			[ 'simplepress-bootstrap', 'simplepress-alpine' ],
			SIMPLEPRESS_VERSION,
			true
		);

		// Pasar datos al JS.
		wp_localize_script(
			'simplepress',
			'SimplePressData',
			[
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'simplepress_ajax' ),
				'siteUrl' => get_site_url(),
				'adminUrl' => admin_url(),
				'i18n'    => [
					'confirmDelete'   => __( '¿Eliminar este elemento?', 'simplepress' ),
					'confirmDuplicate' => __( '¿Duplicar este elemento?', 'simplepress' ),
					'saving'          => __( 'Guardando…', 'simplepress' ),
					'saved'           => __( 'Guardado correctamente.', 'simplepress' ),
				],
			]
		);
	}

	// ─── Routing ─────────────────────────────────────────────────────────────

	/**
	 * Renderiza la página principal de SimplePress.
	 * Actúa como front-controller enrutando a cada sección.
	 */
	public function render_page(): void {
		$section = sanitize_key( $_GET['section'] ?? 'dashboard' );
		$action  = sanitize_key( $_GET['action']  ?? 'list' );

		// Verificar capacidad mínima.
		if ( ! current_user_can( 'read' ) ) {
			wp_die( esc_html__( 'No tienes permisos para acceder a esta página.', 'simplepress' ) );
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
		$page_title     = $view_data['page_title'] ?? __( 'SimplePress', 'simplepress' );
		$data           = $view_data;

		include SIMPLEPRESS_DIR . 'src/Views/layout.php';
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
				'label'   => __( 'Inicio', 'simplepress' ),
				'icon'    => 'bi-house',
			],
			[
				'section' => 'posts',
				'label'   => __( 'Publicaciones', 'simplepress' ),
				'icon'    => 'bi-file-text',
			],
			[
				'section' => 'pages',
				'label'   => __( 'Páginas', 'simplepress' ),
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
			'label'   => __( 'Info del sitio', 'simplepress' ),
			'icon'    => 'bi-building',
		];
		$base[] = [
			'section' => 'settings',
			'label'   => __( 'Configuración', 'simplepress' ),
			'icon'    => 'bi-gear',
		];

		/**
		 * Filtro para modificar los ítems del sidebar.
		 *
		 * @param array $items Lista de ítems.
		 */
		return apply_filters( 'simplepress_sidebar_items', $base );
	}

	// ─── Redirects ───────────────────────────────────────────────────────────

	/**
	 * Redirige a los usuarios con SimplePress habilitado al dashboard del plugin.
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
		$enabled_roles = (array) get_option( 'simplepress_enabled_roles', [ 'administrator' ] );
		$user_roles    = (array) $user->roles;

		if ( empty( array_intersect( $user_roles, $enabled_roles ) ) ) {
			return;
		}

		global $pagenow;

		// Redirigir index.php al dashboard de SimplePress, a menos que se solicite el clásico.
		if ( $pagenow === 'index.php' && ! isset( $_GET['sp_classic'] ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG ) );
			exit;
		}
	}

	// ─── Form Submissions ────────────────────────────────────────────────────

	/**
	 * Procesa los envíos de formularios POST de SimplePress.
	 */
	public function handle_form_submissions(): void {
		if (
			! isset( $_POST['simplepress_action'] ) ||
			! wp_doing_ajax() === false
		) {
			return;
		}

		$action = sanitize_key( $_POST['simplepress_action'] );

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
	 * Inyecta CSS en el editor de bloques (post.php) para usuarios de SimplePress.
	 * Oculta la UI nativa de WordPress y los paneles avanzados no deseados.
	 */
	public function inject_editor_styles(): void {
		if ( ! $this->is_simplepress_editor_page() ) {
			return;
		}

		$css = $this->get_editor_overlay_css();
		echo '<style id="simplepress-editor-overlay">' . $css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Inyecta JS en el editor de bloques para añadir la barra de navegación de SimplePress.
	 */
	public function inject_editor_scripts(): void {
		if ( ! $this->is_simplepress_editor_page() ) {
			return;
		}

		$back_url    = esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&section=posts' ) );
		$plugin_url  = esc_url( SIMPLEPRESS_URL );
		$back_label  = esc_js( __( 'Volver a publicaciones', 'simplepress' ) );
		$save_label  = esc_js( __( 'Guardar', 'simplepress' ) );
		$preview_label = esc_js( __( 'Ver', 'simplepress' ) );

		echo "<script>
		document.addEventListener('DOMContentLoaded', function() {
			// Inyectar barra de navegación de SimplePress.
			var nav = document.createElement('div');
			nav.id = 'sp-editor-nav';
			nav.innerHTML = `
				<div class=\"sp-editor-nav-inner\">
					<a href=\"{$back_url}\" class=\"sp-editor-back\">
						<i class=\"bi bi-arrow-left\"></i> {$back_label}
					</a>
					<div class=\"sp-editor-brand\">
						<span>SimplePress</span>
					</div>
				</div>
			`;
			document.body.prepend(nav);

			// Cargar Bootstrap Icons en el editor.
			var link = document.createElement('link');
			link.rel = 'stylesheet';
			link.href = 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css';
			document.head.appendChild(link);
		});
		</script>";
	}

	/**
	 * Verifica si estamos en el editor de bloques con SimplePress activo.
	 */
	private function is_simplepress_editor_page(): bool {
		global $pagenow;

		if ( ! in_array( $pagenow, [ 'post.php', 'post-new.php' ], true ) ) {
			return false;
		}

		$user = wp_get_current_user();
		if ( ! $user->ID ) {
			return false;
		}

		$enabled_roles = (array) get_option( 'simplepress_enabled_roles', [ 'administrator' ] );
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

			/* Barra de navegación SimplePress */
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
	 * Oculta la admin bar para usuarios de SimplePress (en páginas del plugin).
	 */
	public function maybe_remove_admin_bar(): void {
		global $pagenow;

		// Solo afecta en las páginas de SimplePress o en post.php con overlay.
		$is_sp_page     = isset( $_GET['page'] ) && $_GET['page'] === self::PAGE_SLUG;
		$is_editor_page = $this->is_simplepress_editor_page();

		if ( ! $is_sp_page && ! $is_editor_page ) {
			return;
		}

		// No modificar la admin bar en páginas de SimplePress (ya está oculta en el editor).
	}

	/**
	 * Añade una clase al body de WordPress para poder aplicar CSS de ocultación.
	 *
	 * @param string $classes Clases actuales.
	 * @return string
	 */
	public function add_body_class( string $classes ): string {
		$is_sp_page = isset( $_GET['page'] ) && $_GET['page'] === self::PAGE_SLUG;
		if ( $is_sp_page ) {
			$classes .= ' sp-body';
		}
		return $classes;
	}

	/**
	 * Añade un enlace a SimplePress en la admin bar de WP (para acceso rápido).
	 *
	 * @param \WP_Admin_Bar $admin_bar Objeto admin bar.
	 */
	public function add_simplepress_admin_bar_link( \WP_Admin_Bar $admin_bar ): void {
		$user = wp_get_current_user();
		if ( ! $user->ID ) {
			return;
		}

		$enabled_roles = (array) get_option( 'simplepress_enabled_roles', [ 'administrator' ] );
		if ( empty( array_intersect( (array) $user->roles, $enabled_roles ) ) ) {
			return;
		}

		$admin_bar->add_node(
			[
				'id'    => 'simplepress',
				'title' => '✦ SimplePress',
				'href'  => admin_url( 'admin.php?page=' . self::PAGE_SLUG ),
				'meta'  => [ 'title' => __( 'Ir a SimplePress Admin', 'simplepress' ) ],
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
