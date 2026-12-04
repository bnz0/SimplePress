<?php
/**
 * Servicio de Custom Post Types.
 *
 * Detecta, filtra y gestiona la configuración de CPTs públicos de WordPress.
 *
 * @package SimplePanel\Admin\Services
 */

declare( strict_types=1 );

namespace SimplePanel\Admin\Services;

use SimplePanel\Admin\Repositories\OptionsRepository;

/**
 * Class CptService
 */
final class CptService {

	/** CPTs nativos de WordPress a excluir siempre. */
	private const EXCLUDED_BUILT_IN = [ 'post', 'page', 'attachment', 'revision', 'nav_menu_item', 'custom_css', 'customize_changeset', 'wp_block', 'wp_template', 'wp_template_part', 'wp_global_styles', 'wp_navigation', 'wp_font_family', 'wp_font_face' ];

	public function __construct(
		private readonly OptionsRepository $options_repo = new OptionsRepository(),
	) {}

	/**
	 * Retorna todos los CPTs públicos detectados en la instalación,
	 * excluyendo los nativos de WordPress.
	 *
	 * @return array<string, \WP_Post_Type>
	 */
	public function get_all_public_cpts(): array {
		$post_types = get_post_types(
			[
				'public'   => true,
				'_builtin' => false,
			],
			'objects'
		);

		return array_filter(
			$post_types,
			fn( $pt ) => ! in_array( $pt->name, self::EXCLUDED_BUILT_IN, true )
		);
	}

	/**
	 * Retorna solo los CPTs habilitados en la configuración de Simple Panel,
	 * con su configuración personalizada (label, icon, color, order).
	 *
	 * @return array<string, array{label: string, icon: string, color: string, order: int}>
	 */
	public function get_enabled_cpts(): array {
		$all_cpts  = $this->get_all_public_cpts();
		$cpt_config = $this->options_repo->get_cpt_config();

		$enabled = [];

		foreach ( $all_cpts as $post_type => $pt_object ) {
			$config = $cpt_config[ $post_type ] ?? [];

			if ( ! ( $config['enabled'] ?? false ) ) {
				continue;
			}

			$enabled[ $post_type ] = [
				'label' => $config['label'] ?? $pt_object->labels->name,
				'icon'  => $config['icon']  ?? 'bi-collection',
				'color' => $config['color'] ?? '#6366f1',
				'order' => $config['order'] ?? 99,
			];
		}

		// Ordenar por campo 'order'.
		uasort( $enabled, fn( $a, $b ) => $a['order'] <=> $b['order'] );

		/**
		 * Filtro para modificar los CPTs visibles en Simple Panel.
		 *
		 * @param array $enabled CPTs habilitados (post_type => config).
		 */
		return apply_filters( 'simple_panel_visible_cpts', $enabled );
	}

	/**
	 * Retorna la configuración de todos los CPTs (habilitados y deshabilitados)
	 * con los defaults, para mostrarlos en la pantalla de Configuración.
	 *
	 * @return array<string, array>
	 */
	public function get_all_cpts_with_config(): array {
		$all_cpts   = $this->get_all_public_cpts();
		$cpt_config = $this->options_repo->get_cpt_config();
		$result     = [];

		foreach ( $all_cpts as $post_type => $pt_object ) {
			$saved = $cpt_config[ $post_type ] ?? [];

			$result[ $post_type ] = [
				'enabled'        => (bool) ( $saved['enabled'] ?? false ),
				'label'          => $saved['label']  ?? $pt_object->labels->name,
				'icon'           => $saved['icon']   ?? 'bi-collection',
				'color'          => $saved['color']  ?? '#6366f1',
				'order'          => (int) ( $saved['order'] ?? 99 ),
				'original_label' => $pt_object->labels->name,
			];
		}

		return $result;
	}
}
