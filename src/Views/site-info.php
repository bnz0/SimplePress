<?php
/**
 * Vista de información general del sitio.
 *
 * Variables disponibles:
 * @var array  $data['site_info']  Datos actuales del sitio.
 * @var string $data['notice']     Tipo de notice.
 *
 * @package SimplePanel\Views
 */

// Template file: variables are local to the including method, not true globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

defined( 'ABSPATH' ) || exit;

$info    = $data['site_info'] ?? [];
$logo_id = (int) ( $info['logo_id'] ?? 0 );
$logo_url = $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : '';

$social_networks = [
	'instagram' => [ 'label' => 'Instagram', 'icon' => 'bi-instagram', 'placeholder' => 'https://instagram.com/tu_usuario' ],
	'facebook'  => [ 'label' => 'Facebook',  'icon' => 'bi-facebook',  'placeholder' => 'https://facebook.com/tu_pagina' ],
	'x'         => [ 'label' => 'X (Twitter)', 'icon' => 'bi-twitter-x', 'placeholder' => 'https://x.com/tu_usuario' ],
	'linkedin'  => [ 'label' => 'LinkedIn',  'icon' => 'bi-linkedin',  'placeholder' => 'https://linkedin.com/company/tu_empresa' ],
	'youtube'   => [ 'label' => 'YouTube',   'icon' => 'bi-youtube',   'placeholder' => 'https://youtube.com/@tu_canal' ],
	'tiktok'    => [ 'label' => 'TikTok',    'icon' => 'bi-tiktok',    'placeholder' => 'https://tiktok.com/@tu_usuario' ],
];
?>

<div class="sp-site-info" x-data="spMediaUpload()">

	<form
		method="post"
		action="<?php echo esc_url( add_query_arg( [ 'page' => 'simple-panel', 'section' => 'site-info', 'action' => 'save' ], admin_url( 'admin.php' ) ) ); ?>"
		class="sp-form"
		novalidate
	>
		<?php wp_nonce_field( 'simple_panel_save_site_info' ); ?>
		<input type="hidden" name="simple_panel_action" value="save_site_info">

		<div class="sp-form-layout">

			<!-- Columna principal -->
			<div class="sp-form-col">

				<!-- Logo -->
				<div class="sp-form-section">
					<h2 class="sp-form-section-title">
						<i class="bi bi-image" aria-hidden="true"></i>
						<?php esc_html_e( 'Site logo', 'simple-panel' ); ?>
					</h2>
					<div class="sp-logo-uploader">
						<div class="sp-logo-preview" id="sp-logo-preview" aria-label="<?php esc_attr_e( 'Logo preview', 'simple-panel' ); ?>">
							<template x-if="logoUrl">
								<img :src="logoUrl" alt="<?php esc_attr_e( 'Site logo', 'simple-panel' ); ?>" class="sp-logo-img">
							</template>
							<template x-if="!logoUrl">
								<div class="sp-logo-placeholder" aria-hidden="true">
									<i class="bi bi-building"></i>
									<span><?php esc_html_e( 'No logo', 'simple-panel' ); ?></span>
								</div>
							</template>
						</div>
						<div class="sp-logo-controls">
							<button
								type="button"
								class="sp-btn sp-btn-secondary"
								@click="openMediaLibrary()"
								id="sp-logo-select-btn"
							>
								<i class="bi bi-image" aria-hidden="true"></i>
								<span x-text="logoId ? '<?php esc_attr_e( 'Change logo', 'simple-panel' ); ?>' : '<?php esc_attr_e( 'Select logo', 'simple-panel' ); ?>'"></span>
							</button>
							<button
								type="button"
								class="sp-btn sp-btn-ghost"
								x-show="logoId"
								@click="removeLogo()"
								id="sp-logo-remove-btn"
							>
								<i class="bi bi-x-lg" aria-hidden="true"></i>
								<?php esc_html_e( 'Remove', 'simple-panel' ); ?>
							</button>
						</div>
						<input
							type="hidden"
							name="logo_id"
							:value="logoId"
							id="sp-logo-id"
						>
					</div>
				</div>

				<!-- Datos básicos -->
				<div class="sp-form-section">
					<h2 class="sp-form-section-title">
						<i class="bi bi-info-circle" aria-hidden="true"></i>
						<?php esc_html_e( 'Basic information', 'simple-panel' ); ?>
					</h2>

					<div class="sp-field">
						<label for="sp-blogname" class="sp-label">
							<?php esc_html_e( 'Site name', 'simple-panel' ); ?>
						</label>
						<input
							type="text"
							id="sp-blogname"
							name="blogname"
							class="sp-input"
							value="<?php echo esc_attr( $info['blogname'] ?? '' ); ?>"
							required
							autocomplete="organization"
						>
					</div>

					<div class="sp-field">
						<label for="sp-blogdescription" class="sp-label">
							<?php esc_html_e( 'Description / Tagline', 'simple-panel' ); ?>
						</label>
						<input
							type="text"
							id="sp-blogdescription"
							name="blogdescription"
							class="sp-input"
							value="<?php echo esc_attr( $info['blogdescription'] ?? '' ); ?>"
							autocomplete="off"
						>
					</div>

					<div class="sp-field">
						<label for="sp-admin-email" class="sp-label">
							<?php esc_html_e( 'Email', 'simple-panel' ); ?>
						</label>
						<input
							type="email"
							id="sp-admin-email"
							name="admin_email"
							class="sp-input"
							value="<?php echo esc_attr( $info['admin_email'] ?? '' ); ?>"
							autocomplete="email"
						>
					</div>
				</div>

			</div><!-- .sp-form-col -->

			<!-- Columna derecha -->
			<div class="sp-form-col">

				<!-- Contacto -->
				<div class="sp-form-section">
					<h2 class="sp-form-section-title">
						<i class="bi bi-telephone" aria-hidden="true"></i>
						<?php esc_html_e( 'Contact', 'simple-panel' ); ?>
					</h2>

					<div class="sp-field">
						<label for="sp-phone" class="sp-label">
							<?php esc_html_e( 'Phone', 'simple-panel' ); ?>
						</label>
						<div class="sp-input-with-icon">
							<i class="bi bi-telephone" aria-hidden="true"></i>
							<input
								type="tel"
								id="sp-phone"
								name="phone"
								class="sp-input"
								value="<?php echo esc_attr( $info['phone'] ?? '' ); ?>"
								autocomplete="tel"
								placeholder="+1 234 567 8900"
							>
						</div>
					</div>

					<div class="sp-field">
						<label for="sp-whatsapp" class="sp-label">
							<?php esc_html_e( 'WhatsApp', 'simple-panel' ); ?>
						</label>
						<div class="sp-input-with-icon">
							<i class="bi bi-whatsapp" aria-hidden="true"></i>
							<input
								type="tel"
								id="sp-whatsapp"
								name="whatsapp"
								class="sp-input"
								value="<?php echo esc_attr( $info['whatsapp'] ?? '' ); ?>"
								autocomplete="tel"
								placeholder="+1 234 567 8900"
							>
						</div>
					</div>

					<div class="sp-field">
						<label for="sp-address" class="sp-label">
							<?php esc_html_e( 'Address', 'simple-panel' ); ?>
						</label>
						<div class="sp-input-with-icon">
							<i class="bi bi-geo-alt" aria-hidden="true"></i>
							<input
								type="text"
								id="sp-address"
								name="address"
								class="sp-input"
								value="<?php echo esc_attr( $info['address'] ?? '' ); ?>"
								autocomplete="street-address"
								placeholder="<?php esc_attr_e( 'Street, number, city, country', 'simple-panel' ); ?>"
							>
						</div>
					</div>
				</div>

				<!-- Redes sociales -->
				<div class="sp-form-section">
					<h2 class="sp-form-section-title">
						<i class="bi bi-share" aria-hidden="true"></i>
						<?php esc_html_e( 'Social media', 'simple-panel' ); ?>
					</h2>

					<?php foreach ( $social_networks as $key => $network ) : ?>
					<div class="sp-field">
						<label for="sp-social-<?php echo esc_attr( $key ); ?>" class="sp-label">
							<?php echo esc_html( $network['label'] ); ?>
						</label>
						<div class="sp-input-with-icon">
							<i class="bi <?php echo esc_attr( $network['icon'] ); ?>" aria-hidden="true"></i>
							<input
								type="url"
								id="sp-social-<?php echo esc_attr( $key ); ?>"
								name="<?php echo esc_attr( $key ); ?>"
								class="sp-input"
								value="<?php echo esc_attr( $info[ $key ] ?? '' ); ?>"
								placeholder="<?php echo esc_attr( $network['placeholder'] ); ?>"
								autocomplete="url"
							>
						</div>
					</div>
					<?php endforeach; ?>

				</div>

			</div><!-- .sp-form-col -->

		</div><!-- .sp-form-layout -->

		<!-- Acciones del formulario -->
		<div class="sp-form-actions">
			<button type="submit" class="sp-btn sp-btn-primary sp-btn-lg" id="sp-save-site-info">
				<i class="bi bi-check-lg" aria-hidden="true"></i>
				<?php esc_html_e( 'Save changes', 'simple-panel' ); ?>
			</button>
		</div>

	</form>

</div><!-- .sp-site-info -->

<script>
function spMediaUpload() {
	return {
		logoId: <?php echo $logo_id ? esc_js( (string) $logo_id ) : 'null'; ?>,
		logoUrl: <?php echo $logo_url ? "'" . esc_js( $logo_url ) . "'" : 'null'; ?>,
		frame: null,

		openMediaLibrary() {
			if ( ! window.wp || ! window.wp.media ) {
				alert( '<?php esc_attr_e( 'The media library is not available.', 'simple-panel' ); ?>' );
				return;
			}

			if ( this.frame ) {
				this.frame.open();
				return;
			}

			this.frame = wp.media({
				title: '<?php esc_attr_e( 'Select logo', 'simple-panel' ); ?>',
				multiple: false,
				library: { type: 'image' },
				button: { text: '<?php esc_attr_e( 'Use as logo', 'simple-panel' ); ?>' }
			});

			this.frame.on( 'select', () => {
				const attachment = this.frame.state().get('selection').first().toJSON();
				this.logoId  = attachment.id;
				this.logoUrl = attachment.sizes?.medium?.url || attachment.url;
			});

			this.frame.open();
		},

		removeLogo() {
			this.logoId  = null;
			this.logoUrl = null;
		}
	}
}
</script>
