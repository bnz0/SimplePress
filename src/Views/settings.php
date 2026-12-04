<?php
/**
 * Vista de Configuración del Plugin.
 *
 * Variables disponibles:
 * @var array  $data['wp_roles']          Todos los roles de WordPress.
 * @var array  $data['enabled_roles']     Roles habilitados actualmente.
 * @var array  $data['cpts']              CPTs con su configuración.
 * @var array  $data['dashboard_widgets'] Widgets disponibles.
 * @var array  $data['active_widgets']    Widgets activos.
 *
 * @package SimplePanel\Views
 */

// Template file: variables are local to the including method, not true globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

defined( 'ABSPATH' ) || exit;

$wp_roles    = $data['wp_roles']          ?? [];
$enabled     = $data['enabled_roles']     ?? [ 'administrator' ];
$cpts        = $data['cpts']              ?? [];
$widgets     = $data['dashboard_widgets'] ?? [];
$active_w    = $data['active_widgets']    ?? [];
?>

<div class="sp-settings">

	<form
		method="post"
		action="<?php echo esc_url( add_query_arg( [ 'page' => 'simple-panel', 'section' => 'settings', 'action' => 'save' ], admin_url( 'admin.php' ) ) ); ?>"
		class="sp-form"
	>
		<?php wp_nonce_field( 'simple_panel_save_settings' ); ?>
		<input type="hidden" name="simple_panel_action" value="save_settings">

		<!-- ── Sección 1: Roles ──────────────────────────────────────────── -->
		<div class="sp-settings-section" id="sp-settings-roles" x-data="{ open: true }">
			<button
				type="button"
				class="sp-settings-section__header"
				@click="open = !open"
				:aria-expanded="open.toString()"
				aria-controls="sp-roles-body"
			>
				<div class="sp-settings-section__title">
					<i class="bi bi-people" aria-hidden="true"></i>
					<span><?php esc_html_e( 'Enabled roles', 'simple-panel' ); ?></span>
				</div>
				<i class="bi bi-chevron-down sp-settings-section__chevron" :class="{ 'rotate-180': open }" aria-hidden="true"></i>
			</button>

			<div class="sp-settings-section__body" id="sp-roles-body" x-show="open" x-collapse>
				<p class="sp-settings-section__desc">
					<?php esc_html_e( 'Users with these roles will see Simple Panel instead of the classic WordPress dashboard.', 'simple-panel' ); ?>
				</p>
				<div class="sp-roles-grid">
					<?php foreach ( $wp_roles as $role_key => $role_name ) :
						$is_admin   = $role_key === 'administrator';
						$is_checked = in_array( $role_key, $enabled, true );
					?>
					<label class="sp-role-card <?php echo $is_checked ? 'sp-role-card--active' : ''; ?>" for="sp-role-<?php echo esc_attr( $role_key ); ?>">
						<input
							type="checkbox"
							name="enabled_roles[]"
							value="<?php echo esc_attr( $role_key ); ?>"
							id="sp-role-<?php echo esc_attr( $role_key ); ?>"
							class="sp-role-checkbox"
							<?php checked( $is_checked ); ?>
							<?php disabled( $is_admin ); ?>
						>
						<div class="sp-role-icon" aria-hidden="true">
							<i class="bi bi-person-circle"></i>
						</div>
						<span class="sp-role-name"><?php echo esc_html( translate_user_role( $role_name ) ); ?></span>
						<?php if ( $is_admin ) : ?>
						<span class="sp-role-locked" aria-label="<?php esc_attr_e( 'Required', 'simple-panel' ); ?>">
							<i class="bi bi-lock" aria-hidden="true"></i>
						</span>
						<?php endif; ?>
					</label>
					<?php endforeach; ?>
				</div>
			</div>
		</div>

		<!-- ── Sección 2: Custom Post Types ─────────────────────────────── -->
		<div class="sp-settings-section" id="sp-settings-cpts" x-data="{ open: true }">
			<button
				type="button"
				class="sp-settings-section__header"
				@click="open = !open"
				:aria-expanded="open.toString()"
				aria-controls="sp-cpts-body"
			>
				<div class="sp-settings-section__title">
					<i class="bi bi-collection" aria-hidden="true"></i>
					<span><?php esc_html_e( 'Custom Post Types', 'simple-panel' ); ?></span>
				</div>
				<i class="bi bi-chevron-down sp-settings-section__chevron" :class="{ 'rotate-180': open }" aria-hidden="true"></i>
			</button>

			<div class="sp-settings-section__body" id="sp-cpts-body" x-show="open" x-collapse>
				<?php if ( empty( $cpts ) ) : ?>
				<div class="sp-empty-state sp-empty-state--sm" role="status">
					<i class="bi bi-collection" aria-hidden="true"></i>
					<p><?php esc_html_e( 'No Custom Post Types were detected on this installation.', 'simple-panel' ); ?></p>
				</div>
				<?php else : ?>
				<p class="sp-settings-section__desc">
					<?php esc_html_e( 'Enable the content types you want to manage from Simple Panel.', 'simple-panel' ); ?>
				</p>
				<div class="sp-cpts-list">
					<?php foreach ( $cpts as $post_type => $config ) : ?>
					<div
						class="sp-cpt-row"
						x-data="{ enabled: <?php echo $config['enabled'] ? 'true' : 'false'; ?> }"
						id="sp-cpt-<?php echo esc_attr( $post_type ); ?>"
					>
						<!-- Toggle de habilitación -->
						<div class="sp-cpt-main">
							<label class="sp-toggle" :class="{ 'sp-toggle--active': enabled }">
								<input
									type="hidden"
									name="cpts[<?php echo esc_attr( $post_type ); ?>][enabled]"
									:value="enabled ? '1' : '0'"
								>
								<button
									type="button"
									class="sp-toggle__btn"
									@click="enabled = !enabled"
									:aria-pressed="enabled.toString()"
									:aria-label="'<?php echo esc_js( __( 'Enable', 'simple-panel' ) ); ?> ' + '<?php echo esc_js( $config['original_label'] ); ?>'"
									role="switch"
								>
									<span class="sp-toggle__thumb"></span>
								</button>
								<span class="sp-cpt-label">
									<strong><?php echo esc_html( $config['original_label'] ); ?></strong>
									<code class="sp-cpt-slug"><?php echo esc_html( $post_type ); ?></code>
								</span>
							</label>
						</div>

						<!-- Configuración expandida (visible solo si habilitado) -->
						<div class="sp-cpt-config" x-show="enabled" x-collapse>
							<div class="sp-cpt-config-grid">
								<div class="sp-field">
									<label for="sp-cpt-label-<?php echo esc_attr( $post_type ); ?>" class="sp-label sp-label--sm">
										<?php esc_html_e( 'Display name', 'simple-panel' ); ?>
									</label>
									<input
										type="text"
										id="sp-cpt-label-<?php echo esc_attr( $post_type ); ?>"
										name="cpts[<?php echo esc_attr( $post_type ); ?>][label]"
										class="sp-input sp-input--sm"
										value="<?php echo esc_attr( $config['label'] ); ?>"
									>
								</div>

								<div class="sp-field">
									<label for="sp-cpt-icon-<?php echo esc_attr( $post_type ); ?>" class="sp-label sp-label--sm">
										<?php esc_html_e( 'Bootstrap Icons icon', 'simple-panel' ); ?>
									</label>
									<div class="sp-input-with-icon">
										<i class="bi <?php echo esc_attr( $config['icon'] ); ?>" id="sp-cpt-icon-preview-<?php echo esc_attr( $post_type ); ?>" aria-hidden="true"></i>
										<input
											type="text"
											id="sp-cpt-icon-<?php echo esc_attr( $post_type ); ?>"
											name="cpts[<?php echo esc_attr( $post_type ); ?>][icon]"
											class="sp-input sp-input--sm"
											value="<?php echo esc_attr( $config['icon'] ); ?>"
											placeholder="bi-collection"
											oninput="document.getElementById('sp-cpt-icon-preview-<?php echo esc_attr( $post_type ); ?>').className = 'bi ' + this.value"
										>
									</div>
								</div>

								<div class="sp-field">
									<label for="sp-cpt-color-<?php echo esc_attr( $post_type ); ?>" class="sp-label sp-label--sm">
										<?php esc_html_e( 'Accent color', 'simple-panel' ); ?>
									</label>
									<input
										type="color"
										id="sp-cpt-color-<?php echo esc_attr( $post_type ); ?>"
										name="cpts[<?php echo esc_attr( $post_type ); ?>][color]"
										class="sp-color-input"
										value="<?php echo esc_attr( $config['color'] ); ?>"
									>
								</div>

								<div class="sp-field">
									<label for="sp-cpt-order-<?php echo esc_attr( $post_type ); ?>" class="sp-label sp-label--sm">
										<?php esc_html_e( 'Sidebar order', 'simple-panel' ); ?>
									</label>
									<input
										type="number"
										id="sp-cpt-order-<?php echo esc_attr( $post_type ); ?>"
										name="cpts[<?php echo esc_attr( $post_type ); ?>][order]"
										class="sp-input sp-input--sm"
										value="<?php echo esc_attr( $config['order'] ); ?>"
										min="1"
										max="99"
									>
								</div>
							</div>
						</div>

					</div>
					<?php endforeach; ?>
				</div>
				<?php endif; ?>
			</div>
		</div>

		<!-- ── Sección 3: Widgets del Dashboard ─────────────────────────── -->
		<div class="sp-settings-section" id="sp-settings-widgets" x-data="{ open: false }">
			<button
				type="button"
				class="sp-settings-section__header"
				@click="open = !open"
				:aria-expanded="open.toString()"
				aria-controls="sp-widgets-body"
			>
				<div class="sp-settings-section__title">
					<i class="bi bi-grid" aria-hidden="true"></i>
					<span><?php esc_html_e( 'Dashboard widgets', 'simple-panel' ); ?></span>
				</div>
				<i class="bi bi-chevron-down sp-settings-section__chevron" :class="{ 'rotate-180': open }" aria-hidden="true"></i>
			</button>

			<div class="sp-settings-section__body" id="sp-widgets-body" x-show="open" x-collapse>
				<p class="sp-settings-section__desc">
					<?php esc_html_e( 'Select which cards to show on the Dashboard.', 'simple-panel' ); ?>
				</p>
				<div class="sp-widgets-grid">
					<?php foreach ( $widgets as $widget_key => $widget_label ) :
						$is_active = (bool) ( $active_w[ $widget_key ] ?? true );
					?>
					<label class="sp-widget-toggle <?php echo $is_active ? 'sp-widget-toggle--active' : ''; ?>" x-data="{ active: <?php echo $is_active ? 'true' : 'false'; ?> }" :class="{ 'sp-widget-toggle--active': active }">
						<input
							type="hidden"
							name="dashboard_widgets[<?php echo esc_attr( $widget_key ); ?>]"
							:value="active ? '1' : '0'"
						>
						<button
							type="button"
							class="sp-toggle"
							@click="active = !active"
							:aria-pressed="active.toString()"
							role="switch"
						>
							<span class="sp-toggle__thumb"></span>
						</button>
						<span class="sp-widget-label"><?php echo esc_html( $widget_label ); ?></span>
					</label>
					<?php endforeach; ?>
				</div>
			</div>
		</div>

		<!-- Guardar -->
		<div class="sp-form-actions">
			<button type="submit" class="sp-btn sp-btn-primary sp-btn-lg" id="sp-save-settings">
				<i class="bi bi-check-lg" aria-hidden="true"></i>
				<?php esc_html_e( 'Save settings', 'simple-panel' ); ?>
			</button>
		</div>

	</form>

</div><!-- .sp-settings -->
