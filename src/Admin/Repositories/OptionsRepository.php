<?php
/**
 * Repositorio de opciones de Simple Panel.
 *
 * Abstrae la lectura y escritura de opciones de WordPress,
 * centraliza los nombres de las keys y aplica caché.
 *
 * @package SimplePanel\Admin\Repositories
 */

declare( strict_types=1 );

namespace SimplePanel\Admin\Repositories;

/**
 * Class OptionsRepository
 */
final class OptionsRepository {

	private const CACHE_GROUP = 'simple-panel';
	private const CACHE_TTL   = HOUR_IN_SECONDS;

	// ─── Keys de opciones ────────────────────────────────────────────────────

	public const KEY_ENABLED_ROLES       = 'simple_panel_enabled_roles';
	public const KEY_ENABLED_CPTS        = 'simple_panel_enabled_cpts';
	public const KEY_CPT_CONFIG          = 'simple_panel_cpt_config';
	public const KEY_DASHBOARD_WIDGETS   = 'simple_panel_dashboard_widgets';
	public const KEY_SITE_LOGO           = 'simple_panel_site_logo';
	public const KEY_SITE_PHONE          = 'simple_panel_site_phone';
	public const KEY_SITE_WHATSAPP       = 'simple_panel_site_whatsapp';
	public const KEY_SITE_ADDRESS        = 'simple_panel_site_address';
	public const KEY_SOCIAL_INSTAGRAM    = 'simple_panel_social_instagram';
	public const KEY_SOCIAL_FACEBOOK     = 'simple_panel_social_facebook';
	public const KEY_SOCIAL_X            = 'simple_panel_social_x';
	public const KEY_SOCIAL_LINKEDIN     = 'simple_panel_social_linkedin';
	public const KEY_SOCIAL_YOUTUBE      = 'simple_panel_social_youtube';
	public const KEY_SOCIAL_TIKTOK       = 'simple_panel_social_tiktok';

	// ─── Métodos públicos ────────────────────────────────────────────────────

	/**
	 * Obtiene el valor de una opción con caché.
	 *
	 * @param string $key     Nombre de la opción.
	 * @param mixed  $default Valor por defecto.
	 * @return mixed
	 */
	public function get( string $key, mixed $default = false ): mixed {
		$cached = wp_cache_get( $key, self::CACHE_GROUP );

		if ( $cached !== false ) {
			return $cached;
		}

		$value = get_option( $key, $default );
		wp_cache_set( $key, $value, self::CACHE_GROUP, self::CACHE_TTL );

		return $value;
	}

	/**
	 * Guarda el valor de una opción e invalida la caché.
	 *
	 * @param string $key   Nombre de la opción.
	 * @param mixed  $value Valor a guardar.
	 * @return bool
	 */
	public function set( string $key, mixed $value ): bool {
		$result = update_option( $key, $value );
		wp_cache_delete( $key, self::CACHE_GROUP );
		return $result;
	}

	/**
	 * Obtiene los roles habilitados para Simple Panel.
	 *
	 * @return string[]
	 */
	public function get_enabled_roles(): array {
		return (array) $this->get( self::KEY_ENABLED_ROLES, [ 'administrator' ] );
	}

	/**
	 * Obtiene los CPTs habilitados y su configuración.
	 *
	 * @return array<string, array>
	 */
	public function get_cpt_config(): array {
		return (array) $this->get( self::KEY_CPT_CONFIG, [] );
	}

	/**
	 * Obtiene la configuración de widgets del dashboard.
	 *
	 * @return array<string, bool>
	 */
	public function get_dashboard_widgets(): array {
		$defaults = [
			'greeting'  => true,
			'posts'     => true,
			'pages'     => true,
			'comments'  => true,
			'storage'   => true,
			'updates'   => true,
			'recent'    => true,
		];

		return array_merge( $defaults, (array) $this->get( self::KEY_DASHBOARD_WIDGETS, [] ) );
	}

	/**
	 * Obtiene todos los datos de información del sitio.
	 *
	 * @return array<string, string>
	 */
	public function get_site_info(): array {
		return [
			'blogname'    => get_option( 'blogname', '' ),
			'blogdescription' => get_option( 'blogdescription', '' ),
			'admin_email' => get_option( 'admin_email', '' ),
			'logo_id'     => $this->get( self::KEY_SITE_LOGO, '' ),
			'phone'       => $this->get( self::KEY_SITE_PHONE, '' ),
			'whatsapp'    => $this->get( self::KEY_SITE_WHATSAPP, '' ),
			'address'     => $this->get( self::KEY_SITE_ADDRESS, '' ),
			'instagram'   => $this->get( self::KEY_SOCIAL_INSTAGRAM, '' ),
			'facebook'    => $this->get( self::KEY_SOCIAL_FACEBOOK, '' ),
			'x'           => $this->get( self::KEY_SOCIAL_X, '' ),
			'linkedin'    => $this->get( self::KEY_SOCIAL_LINKEDIN, '' ),
			'youtube'     => $this->get( self::KEY_SOCIAL_YOUTUBE, '' ),
			'tiktok'      => $this->get( self::KEY_SOCIAL_TIKTOK, '' ),
		];
	}
}
