<?php
/**
 * Servicio de Información General del Sitio.
 *
 * Gestiona la lectura y escritura de datos del sitio:
 * - Nombre, descripción, email (Settings API nativa de WordPress)
 * - Logo, teléfono, WhatsApp, dirección, redes sociales (opciones de Simple Panel)
 *
 * @package SimplePanel\Admin\Services
 */

declare( strict_types=1 );

namespace SimplePanel\Admin\Services;

use SimplePanel\Admin\Repositories\OptionsRepository;

/**
 * Class SiteInfoService
 */
final class SiteInfoService {

	public function __construct(
		private readonly OptionsRepository $options_repo,
	) {}

	/**
	 * Retorna todos los datos de información del sitio.
	 *
	 * @return array<string, mixed>
	 */
	public function get(): array {
		return $this->options_repo->get_site_info();
	}

	/**
	 * Guarda los datos del sitio enviados desde el formulario.
	 *
	 * @param array $raw_data Datos crudos del formulario ($_POST).
	 * @return true|\WP_Error
	 */
	public function save( array $raw_data ): true|\WP_Error {
		// Verificar nonce.
		if ( ! wp_verify_nonce( $raw_data['_wpnonce'] ?? '', 'simple_panel_save_site_info' ) ) {
			return new \WP_Error( 'invalid_nonce', __( 'Solicitud no válida. Por favor recarga la página.', 'simple-panel' ) );
		}

		// Verificar capacidad.
		if ( ! current_user_can( 'manage_options' ) ) {
			return new \WP_Error( 'forbidden', __( 'No tienes permisos para modificar la información del sitio.', 'simple-panel' ) );
		}

		// Opciones nativas de WordPress.
		update_option( 'blogname',        sanitize_text_field( $raw_data['blogname']        ?? '' ) );
		update_option( 'blogdescription', sanitize_text_field( $raw_data['blogdescription'] ?? '' ) );
		update_option( 'admin_email',     sanitize_email( $raw_data['admin_email']          ?? '' ) );

		// Opciones de Simple Panel.
		$sp_fields = [
			'logo_id'   => OptionsRepository::KEY_SITE_LOGO,
			'phone'     => OptionsRepository::KEY_SITE_PHONE,
			'whatsapp'  => OptionsRepository::KEY_SITE_WHATSAPP,
			'address'   => OptionsRepository::KEY_SITE_ADDRESS,
			'instagram' => OptionsRepository::KEY_SOCIAL_INSTAGRAM,
			'facebook'  => OptionsRepository::KEY_SOCIAL_FACEBOOK,
			'x'         => OptionsRepository::KEY_SOCIAL_X,
			'linkedin'  => OptionsRepository::KEY_SOCIAL_LINKEDIN,
			'youtube'   => OptionsRepository::KEY_SOCIAL_YOUTUBE,
			'tiktok'    => OptionsRepository::KEY_SOCIAL_TIKTOK,
		];

		foreach ( $sp_fields as $field => $option_key ) {
			$value = $raw_data[ $field ] ?? '';

			// Sanitizar según tipo de campo.
			$sanitized = match ( $field ) {
				'logo_id' => (int) $value,
				'instagram', 'facebook', 'x', 'linkedin', 'youtube', 'tiktok' => esc_url_raw( $value ),
				default   => sanitize_text_field( $value ),
			};

			$this->options_repo->set( $option_key, $sanitized );
		}

		/**
		 * Acción tras guardar la información del sitio.
		 *
		 * @param array $raw_data Datos originales del formulario (ya sanitizados internamente).
		 */
		do_action( 'simple_panel_after_save_site_info', $raw_data );

		return true;
	}
}
