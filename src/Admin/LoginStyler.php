<?php
/**
 * Personaliza la pantalla de inicio de sesión (wp-login.php) con el estilo de SimplePress.
 *
 * - Usa el logo configurado en "Info del sitio" (o el ícono de SimplePress si no hay).
 * - El logo enlaza al sitio y su texto alternativo es el nombre del sitio.
 * - Solo toca la apariencia: no cambia el flujo de autenticación.
 *
 * @package SimplePress\Admin
 */

declare( strict_types=1 );

namespace SimplePress\Admin;

use SimplePress\Admin\Repositories\OptionsRepository;

/**
 * Class LoginStyler
 */
final class LoginStyler {

	/**
	 * Registra los hooks de la pantalla de login.
	 */
	public function init(): void {
		add_action( 'login_enqueue_scripts', [ $this, 'print_styles' ] );
		add_filter( 'login_headerurl',       static fn(): string => home_url( '/' ) );
		add_filter( 'login_headertext',      static fn(): string => get_bloginfo( 'name' ) );
	}

	/**
	 * Imprime el CSS del login.
	 */
	public function print_styles(): void {
		$logo_url = $this->get_logo_url();

		// Ícono de SimplePress como respaldo si el sitio no tiene logo.
		$fallback = 'data:image/svg+xml;base64,' . base64_encode(
			'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#2a4a48" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>'
		);
		// La URL del adjunto se escapa; el data-URI propio es base64 estático (esc_url_raw lo descartaría).
		$logo = '' !== $logo_url ? esc_url_raw( $logo_url ) : $fallback;

		$css = '
		@import url("https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:wght@600;700&display=swap");
		:root,body.login{--wp-admin-theme-color:hsl(178 37% 17%);--wp-admin-theme-color-darker-10:hsl(178 37% 12%);--wp-admin-theme-color-darker-20:hsl(178 37% 9%);--spl-primary:hsl(178 37% 17%);--spl-primary-hover:hsl(178 37% 12%);--spl-bg:hsl(145 25% 95%);--spl-border:hsl(145 15% 86%);--spl-text:hsl(178 40% 15%);--spl-muted:hsl(178 20% 40%)}
		body.login{background:var(--spl-bg);font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:var(--spl-text)}
		body.login #login h1 a{background-image:url("' . $logo . '");background-size:contain;background-position:center;background-repeat:no-repeat;width:100%;max-width:220px;height:84px;margin:0 auto 24px}
		.login form{background:#fff;border:1px solid var(--spl-border);border-radius:16px;box-shadow:0 4px 16px hsl(220 25% 10% / .08);padding:28px 28px 24px}
		.login label{font-size:13px;font-weight:500;color:var(--spl-text)}
		.login form .input,.login input[type=text],.login input[type=password]{border:1px solid var(--spl-border);border-radius:8px;min-height:44px;font-size:15px;padding:4px 12px;box-shadow:none;background:#fff;color:var(--spl-text)}
		.login form .input:focus,.login input[type=text]:focus,.login input[type=password]:focus{border-color:var(--spl-primary);box-shadow:0 0 0 3px hsl(178 37% 17% / .15);outline:none}
		.login .button.wp-hide-pw{color:var(--spl-muted)}
		body.login.wp-core-ui .button-primary{background:var(--spl-primary);border:0;border-radius:8px;min-height:44px;padding:0 22px;font-weight:600;text-shadow:none;box-shadow:none;transition:background 150ms ease}
		body.login.wp-core-ui .button-primary:hover,body.login.wp-core-ui .button-primary:focus{background:var(--spl-primary-hover)}
		.login input[type=checkbox]:checked{background:var(--spl-primary);border-color:var(--spl-primary)}
		.login input[type=checkbox]:checked::before{filter:brightness(0) invert(1)}
		.login #nav a,.login #backtoblog a,.login .privacy-policy-page-link a{color:var(--spl-muted);font-size:13px}
		.login #nav a:hover,.login #backtoblog a:hover{color:var(--spl-primary)}
		.login .message,.login .success,.login #login_error{border-radius:8px;border-left-width:4px;box-shadow:none}
		.language-switcher{display:none}
		';

		// Minificar espacios sobrantes.
		echo '<style id="simplepress-login">' . preg_replace( '/\s+/', ' ', $css ) . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS estático; URL escapada arriba.
	}

	/**
	 * Devuelve la URL del logo configurado en Info del sitio, o cadena vacía.
	 */
	private function get_logo_url(): string {
		$logo_id = (int) get_option( OptionsRepository::KEY_SITE_LOGO, 0 );

		if ( $logo_id > 0 ) {
			$url = wp_get_attachment_image_url( $logo_id, 'medium' );
			if ( is_string( $url ) ) {
				return $url;
			}
		}

		return '';
	}
}
