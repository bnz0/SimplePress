<?php
/**
 * Vista del Dashboard.
 *
 * Variables disponibles (del DashboardController):
 * @var array $data['dashboard'] Datos del DashboardService.
 *
 * @package SimplePanel\Views
 */

// Template file: variables are local to the including method, not true globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

defined( 'ABSPATH' ) || exit;

$dashboard = $data['dashboard'];
$widgets   = $dashboard['widgets'];
?>

<div class="sp-dashboard">

	<!-- Saludo -->
	<?php if ( $widgets['greeting'] ?? true ) : ?>
	<div class="sp-greeting-block">
		<div class="sp-greeting-text">
			<h2 class="sp-greeting"><?php echo esc_html( $dashboard['greeting'] ); ?></h2>
			<?php if ( ! empty( $dashboard['last_login'] ) ) : ?>
			<p class="sp-last-login"><?php echo esc_html( $dashboard['last_login'] ); ?></p>
			<?php endif; ?>
		</div>
		<div class="sp-greeting-date">
			<span><?php echo esc_html( date_i18n( _x( 'l, F j', 'dashboard date format', 'simple-panel' ), current_time( 'timestamp' ) ) ); ?></span>
		</div>
	</div>
	<?php endif; ?>

	<!-- Grid de métricas -->
	<div class="sp-metrics-grid">

		<?php if ( $widgets['posts'] ?? true ) : ?>
		<a href="<?php echo esc_url( add_query_arg( [ 'page' => 'simple-panel', 'section' => 'posts' ], admin_url( 'admin.php' ) ) ); ?>" class="sp-metric-card sp-metric-card--blue" id="sp-metric-posts">
			<div class="sp-metric-icon">
				<i class="bi bi-file-text" aria-hidden="true"></i>
			</div>
			<div class="sp-metric-body">
				<div class="sp-metric-number"><?php echo esc_html( number_format_i18n( $dashboard['posts_count'] ?? 0 ) ); ?></div>
				<div class="sp-metric-label"><?php esc_html_e( 'Posts', 'simple-panel' ); ?></div>
			</div>
			<i class="bi bi-arrow-right sp-metric-arrow" aria-hidden="true"></i>
		</a>
		<?php endif; ?>

		<?php if ( $widgets['pages'] ?? true ) : ?>
		<a href="<?php echo esc_url( add_query_arg( [ 'page' => 'simple-panel', 'section' => 'pages' ], admin_url( 'admin.php' ) ) ); ?>" class="sp-metric-card sp-metric-card--purple" id="sp-metric-pages">
			<div class="sp-metric-icon">
				<i class="bi bi-file-earmark" aria-hidden="true"></i>
			</div>
			<div class="sp-metric-body">
				<div class="sp-metric-number"><?php echo esc_html( number_format_i18n( $dashboard['pages_count'] ?? 0 ) ); ?></div>
				<div class="sp-metric-label"><?php esc_html_e( 'Pages', 'simple-panel' ); ?></div>
			</div>
			<i class="bi bi-arrow-right sp-metric-arrow" aria-hidden="true"></i>
		</a>
		<?php endif; ?>

		<?php if ( $widgets['comments'] ?? true ) : ?>
		<div class="sp-metric-card sp-metric-card--amber" id="sp-metric-comments">
			<div class="sp-metric-icon">
				<i class="bi bi-chat-dots" aria-hidden="true"></i>
			</div>
			<div class="sp-metric-body">
				<div class="sp-metric-number"><?php echo esc_html( number_format_i18n( $dashboard['comments_count'] ?? 0 ) ); ?></div>
				<div class="sp-metric-label"><?php esc_html_e( 'Pending comments', 'simple-panel' ); ?></div>
			</div>
		</div>
		<?php endif; ?>

		<?php if ( $widgets['updates'] ?? true ) : ?>
		<div class="sp-metric-card <?php echo ( $dashboard['updates_count'] ?? 0 ) > 0 ? 'sp-metric-card--red' : 'sp-metric-card--green'; ?>" id="sp-metric-updates">
			<div class="sp-metric-icon">
				<i class="bi bi-arrow-repeat" aria-hidden="true"></i>
			</div>
			<div class="sp-metric-body">
				<div class="sp-metric-number"><?php echo esc_html( number_format_i18n( $dashboard['updates_count'] ?? 0 ) ); ?></div>
				<div class="sp-metric-label"><?php esc_html_e( 'Available updates', 'simple-panel' ); ?></div>
			</div>
		</div>
		<?php endif; ?>

		<?php if ( ( $widgets['storage'] ?? true ) && isset( $dashboard['storage'] ) ) :
			$storage = $dashboard['storage'];
		?>
		<div class="sp-metric-card sp-metric-card--teal sp-metric-card--wide" id="sp-metric-storage">
			<div class="sp-metric-icon">
				<i class="bi bi-hdd" aria-hidden="true"></i>
			</div>
			<div class="sp-metric-body sp-metric-body--storage">
				<div class="sp-metric-number">
					<?php echo esc_html( $storage['used_mb'] ); ?> MB
					<?php if ( $storage['limit_mb'] ) : ?>
					<span class="sp-metric-limit">/ <?php echo esc_html( $storage['limit_mb'] ); ?> MB</span>
					<?php endif; ?>
				</div>
				<div class="sp-metric-label"><?php esc_html_e( 'Storage used', 'simple-panel' ); ?></div>
				<?php if ( $storage['limit_mb'] && $storage['percent'] > 0 ) : ?>
				<div class="sp-storage-bar" role="progressbar" aria-valuenow="<?php echo esc_attr( $storage['percent'] ); ?>" aria-valuemin="0" aria-valuemax="100">
					<div class="sp-storage-bar__fill" style="width: <?php echo esc_attr( min( 100, $storage['percent'] ) ); ?>%"></div>
				</div>
				<?php endif; ?>
			</div>
		</div>
		<?php endif; ?>

	</div><!-- .sp-metrics-grid -->

	<!-- Actividad reciente -->
	<?php if ( ( $widgets['recent'] ?? true ) && ! empty( $dashboard['recent_activity'] ) ) : ?>
	<section class="sp-recent-section" aria-labelledby="sp-recent-title">
		<h2 class="sp-section-title" id="sp-recent-title"><?php esc_html_e( 'Recent activity', 'simple-panel' ); ?></h2>
		<div class="sp-recent-list">
			<?php foreach ( $dashboard['recent_activity'] as $recent_post ) :
				$service      = new \SimplePanel\Admin\Services\ContentService( new \SimplePanel\Admin\Repositories\PostRepository() );
				$editor_url   = $service->get_editor_url( $recent_post->ID );
				$status_label = $service->get_status_label( $recent_post->post_status );
				$status_class = $service->get_status_class( $recent_post->post_status );
				$pt_object    = get_post_type_object( $recent_post->post_type );
				$icon         = $recent_post->post_type === 'page' ? 'bi-file-earmark' : 'bi-file-text';
				$date_diff    = human_time_diff( strtotime( $recent_post->post_modified ), current_time( 'timestamp' ) );
			?>
			<article class="sp-recent-item" aria-label="<?php echo esc_attr( $recent_post->post_title ); ?>">
				<div class="sp-recent-icon" aria-hidden="true">
					<i class="bi <?php echo esc_attr( $icon ); ?>"></i>
				</div>
				<div class="sp-recent-info">
					<a href="<?php echo esc_url( $editor_url ); ?>" class="sp-recent-title">
						<?php echo esc_html( $recent_post->post_title ?: __( '(No title)', 'simple-panel' ) ); ?>
					</a>
					<div class="sp-recent-meta">
						<span class="sp-badge sp-badge-<?php echo esc_attr( $status_class ); ?>"><?php echo esc_html( $status_label ); ?></span>
						<span class="sp-recent-type"><?php echo esc_html( $pt_object?->labels->singular_name ?? $recent_post->post_type ); ?></span>
						<time datetime="<?php echo esc_attr( $recent_post->post_modified ); ?>" class="sp-recent-date">
							<?php
							printf(
								/* translators: %s: tiempo relativo */
								esc_html__( '%s ago', 'simple-panel' ),
								esc_html( $date_diff )
							);
							?>
						</time>
					</div>
				</div>
				<a
					href="<?php echo esc_url( $editor_url ); ?>"
					class="sp-recent-edit"
					aria-label="<?php /* translators: %s: item title */ printf( esc_attr__( 'Edit: %s', 'simple-panel' ), esc_attr( $recent_post->post_title ) ); ?>"
				>
					<i class="bi bi-pencil" aria-hidden="true"></i>
				</a>
			</article>
			<?php endforeach; ?>
		</div>
	</section>
	<?php endif; ?>

</div><!-- .sp-dashboard -->
