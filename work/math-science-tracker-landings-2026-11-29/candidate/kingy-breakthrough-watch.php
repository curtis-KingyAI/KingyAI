<?php
/**
 * Plugin Name: Kingy Breakthrough Watch Homepage
 * Description: Adds the homepage Breakthrough Watch, citation tools, Dataset metadata and privacy-conscious engagement measurement.
 * Version: 2.0.7
 * Author: Kingy AI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KINGY_BREAKTHROUGH_WATCH_VERSION', '2.0.7' );
define( 'KINGY_BREAKTHROUGH_TRACKER_PAGE_ID', 925350 );
define( 'KINGY_BREAKTHROUGH_RELEASE_DOI', '10.5281/zenodo.21753206' );
define( 'KINGY_BREAKTHROUGH_RELEASE_URL', 'https://zenodo.org/records/21753206' );
define( 'KINGY_BREAKTHROUGH_RELEASE_DATE', '2026-08-02' );
define( 'KINGY_BREAKTHROUGH_RELEASE_DATASET_VERSION', '2026-08-01.1' );
define( 'KINGY_BREAKTHROUGH_RELEASE_LICENSE', 'https://creativecommons.org/licenses/by/4.0/' );

/**
 * Return the canonical export URLs.
 */
function kingy_breakthrough_watch_export_urls() {
	$base = home_url( '/mathematics-science-breakthrough-tracker/' );

	return array(
		'tracker'   => $base,
		'json'      => $base . 'exports/v1/records.json',
		'csv'       => $base . 'exports/v1/records.csv',
		'schema'    => $base . 'schema/v1.json',
		'chart_png' => plugins_url( 'assets/breakthrough-status-2026-08-01.png', __FILE__ ),
		'chart_svg' => plugins_url( 'assets/breakthrough-status-2026-08-01.svg', __FILE__ ),
		'release'   => KINGY_BREAKTHROUGH_RELEASE_URL,
		'doi'       => 'https://doi.org/' . KINGY_BREAKTHROUGH_RELEASE_DOI,
	);
}

/**
 * Load the canonical dataset supplied by the tracker implementation.
 */
function kingy_breakthrough_watch_dataset() {
	if ( ! function_exists( 'kingy_breakthrough_dataset' ) ) {
		return array();
	}

	$dataset = kingy_breakthrough_dataset();
	return is_array( $dataset ) ? $dataset : array();
}

/**
 * Return only current, non-superseded records from an append-only dataset.
 */
function kingy_breakthrough_watch_active_records( $dataset = null ) {
	if ( null === $dataset ) {
		$dataset = kingy_breakthrough_watch_dataset();
	}

	// A new revision supersedes its predecessor without rewriting stored history.
	$latest = array();
	foreach ( $dataset['records'] ?? array() as $record ) {
		$id = $record['record_id'] ?? '';
		if ( $id && ( ! isset( $latest[ $id ] ) || (int) $record['revision'] > (int) $latest[ $id ]['revision'] ) ) {
			$latest[ $id ] = $record;
		}
	}
	return array_values( array_filter( $latest, static function ( $record ) { return empty( $record['status']['superseded'] ); } ) );
}

/**
 * Install the small, aggregate-only metrics table.
 *
 * It stores event name, event label, day and count. It intentionally stores no
 * IP address, user agent, referrer, cookie, account or other personal data.
 */
function kingy_breakthrough_watch_install_metrics() {
	global $wpdb;

	$installed = get_option( 'kingy_breakthrough_watch_db_version' );
	if ( KINGY_BREAKTHROUGH_WATCH_VERSION === $installed ) {
		return;
	}

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$table_name      = $wpdb->prefix . 'kingy_breakthrough_metrics';
	$charset_collate = $wpdb->get_charset_collate();
	$sql             = "CREATE TABLE {$table_name} (
		metric_day date NOT NULL,
		event_name varchar(64) NOT NULL,
		event_label varchar(120) NOT NULL DEFAULT '',
		event_count bigint(20) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (metric_day,event_name,event_label),
		KEY event_name (event_name)
	) {$charset_collate};";

	dbDelta( $sql );
	update_option( 'kingy_breakthrough_watch_db_version', KINGY_BREAKTHROUGH_WATCH_VERSION, false );

	if ( ! get_option( 'kingy_breakthrough_watch_event_key' ) ) {
		add_option( 'kingy_breakthrough_watch_event_key', wp_generate_password( 48, false, false ), '', false );
	}
}
register_activation_hook( __FILE__, 'kingy_breakthrough_watch_install_metrics' );
add_action( 'plugins_loaded', 'kingy_breakthrough_watch_install_metrics' );

/**
 * Return the non-secret route key used to reduce generic endpoint noise.
 */
function kingy_breakthrough_watch_event_key() {
	$key = (string) get_option( 'kingy_breakthrough_watch_event_key' );
	if ( '' === $key ) {
		$key = wp_generate_password( 48, false, false );
		add_option( 'kingy_breakthrough_watch_event_key', $key, '', false );
	}

	return $key;
}

/**
 * Register the anonymous aggregate-event endpoint.
 */
function kingy_breakthrough_watch_register_event_route() {
	register_rest_route(
		'kingy-breakthrough/v1',
		'/event/' . kingy_breakthrough_watch_event_key(),
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'kingy_breakthrough_watch_record_event',
			'permission_callback' => '__return_true',
			'args'                => array(
				'event' => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_key',
				),
				'label' => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'dry_run' => array(
					'required'          => false,
					'type'              => 'boolean',
					'sanitize_callback' => 'rest_sanitize_boolean',
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'kingy_breakthrough_watch_register_event_route' );

/**
 * Atomically count one allowed tracker event.
 */
function kingy_breakthrough_watch_record_event( WP_REST_Request $request ) {
	global $wpdb;

	$allowed_events = array(
		'homepage_module_click',
		'homepage_record_click',
		'tracker_record_click',
		'tracker_filter_change',
		'dataset_download',
		'citation_copy',
	);
	$event          = sanitize_key( (string) $request->get_param( 'event' ) );
	$label          = substr( sanitize_text_field( (string) $request->get_param( 'label' ) ), 0, 120 );

	if ( ! in_array( $event, $allowed_events, true ) || '' === $label ) {
		return new WP_Error( 'invalid_breakthrough_event', 'Unsupported event.', array( 'status' => 400 ) );
	}
	if ( rest_sanitize_boolean( $request->get_param( 'dry_run' ) ) ) {
		return new WP_REST_Response( array( 'recorded' => false, 'dry_run' => true ), 202 );
	}

	$table_name = $wpdb->prefix . 'kingy_breakthrough_metrics';
	$metric_day = current_time( 'Y-m-d' );
	$query      = $wpdb->prepare(
		"INSERT INTO {$table_name} (metric_day,event_name,event_label,event_count)
		VALUES (%s,%s,%s,1)
		ON DUPLICATE KEY UPDATE event_count=event_count+1",
		$metric_day,
		$event,
		$label
	);
	$result     = $wpdb->query( $query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

	if ( false === $result ) {
		return new WP_Error( 'breakthrough_event_write_failed', 'Event could not be recorded.', array( 'status' => 500 ) );
	}

	return new WP_REST_Response( array( 'recorded' => true ), 202 );
}

/**
 * Load the visual and measurement layer only where it is used.
 */
function kingy_breakthrough_watch_enqueue_assets() {
	$is_tracker = is_page( KINGY_BREAKTHROUGH_TRACKER_PAGE_ID );
	if ( ! is_front_page() && ! $is_tracker ) {
		return;
	}

	wp_register_style( 'kingy-breakthrough-watch', false, array(), KINGY_BREAKTHROUGH_WATCH_VERSION );
	wp_enqueue_style( 'kingy-breakthrough-watch' );
	wp_add_inline_style(
		'kingy-breakthrough-watch',
		'#breakthrough-watch{grid-column:1/-1;margin:8px 0 30px}#breakthrough-watch .home-v2-band__head{align-items:start}#breakthrough-watch .home-v2-positioning-card>span{color:var(--red);font-size:.78rem;font-weight:900;letter-spacing:.05em;margin:0 0 9px;text-transform:uppercase}.kingy-data-citation{width:min(1120px,calc(100vw - 32px));margin:0 auto 34px;padding:clamp(22px,4vw,42px);border:1px solid #d9d2c4;border-radius:18px;background:#fbf8f1;color:#171814}.kingy-data-citation *{box-sizing:border-box}.kingy-data-citation__eyebrow{margin:0 0 8px;color:#8a3e36;font-size:.78rem;font-weight:900;letter-spacing:.08em;text-transform:uppercase}.kingy-data-citation h2{max-width:780px;margin:0 0 12px!important;padding:0!important;font-size:clamp(1.8rem,4vw,3rem)!important;line-height:1.05!important}.kingy-data-citation h2:before{display:none!important}.kingy-data-citation__deck{max-width:820px;margin:0 0 22px;font-size:1.08rem;color:#424740}.kingy-data-citation__downloads{display:flex;flex-wrap:wrap;gap:10px;margin:0 0 28px}.kingy-data-citation__downloads a{display:inline-flex;align-items:center;min-height:44px;padding:10px 15px;border:1px solid #245d78;border-radius:999px;color:#173f53;font-weight:800;text-decoration:none}.kingy-data-citation__downloads a:hover,.kingy-data-citation__downloads a:focus{background:#245d78;color:#fff}.kingy-data-citation__grid{display:grid;grid-template-columns:minmax(0,.9fr) minmax(0,1.1fr);gap:22px;align-items:start}.kingy-data-citation__card{height:100%;padding:19px;border:1px solid #d9d2c4;border-radius:12px;background:#fff}.kingy-data-citation__card h3{margin:0 0 8px!important;padding:0!important;font-size:1.15rem!important}.kingy-data-citation__card h3:before{display:none!important}.kingy-data-citation__cite{display:block;margin:12px 0;padding:12px;border-left:3px solid #9b6b20;background:#f6f2e9;font-size:.92rem;overflow-wrap:anywhere}.kingy-data-citation__copy{appearance:none;border:0;border-radius:999px;background:#171814;color:#fff;cursor:pointer;font:inherit;font-weight:800;padding:10px 14px}.kingy-data-citation__figure{margin:28px 0 0}.kingy-data-citation__figure a{display:block}.kingy-data-citation__figure img{display:block;width:100%;height:auto;border:1px solid #d9d2c4;border-radius:14px;background:#fff}.kingy-data-citation__figure figcaption{margin-top:10px;color:#5c625b;font-size:.88rem}.kingy-data-citation__table{width:100%;margin:18px 0 0;border-collapse:collapse;background:#fff;font-size:.9rem}.kingy-data-citation__table caption{padding:0 0 8px;text-align:left;color:#5c625b;font-weight:700}.kingy-data-citation__table th,.kingy-data-citation__table td{padding:8px 10px;border:1px solid #d9d2c4;text-align:left}.kingy-data-citation__table td{width:110px;font-variant-numeric:tabular-nums}.kingy-data-citation__fine{margin:10px 0 0;color:#5c625b;font-size:.83rem}.kingy-data-citation__format-note{margin:-14px 0 28px}@media(max-width:760px){.kingy-data-citation__grid{grid-template-columns:1fr}.kingy-data-citation__downloads a{width:100%;justify-content:center}}'
	);
	wp_add_inline_style(
		'kingy-breakthrough-watch',
		<<<'CSS'
#breakthrough-watch{
	--pillar:var(--news);
	margin:8px auto 30px;
}
#breakthrough-watch .home-v2-band__head{
	align-items:flex-end;
	gap:clamp(24px,4vw,52px);
}
#breakthrough-watch .home-v2-band__head-main{
	max-width:820px;
}
#breakthrough-watch-title{
	font-size:clamp(2rem,3.4vw,2.75rem);
	line-height:1.04;
	max-width:820px;
	overflow-wrap:anywhere;
	text-wrap:balance;
}
#breakthrough-watch .home-v2-band__sub{
	max-width:68ch;
}
#breakthrough-watch .home-v2-breakthrough__cta{
	justify-content:center;
	min-height:48px;
	text-align:center;
}
#breakthrough-watch .home-v2-positioning-grid{
	gap:20px;
}
#breakthrough-watch .home-v2-breakthrough-card{
	border-top:4px solid var(--pillar);
	box-shadow:0 1px 2px rgba(23,32,38,.05);
	min-width:0;
	padding:26px;
	transition:border-color .18s ease,box-shadow .18s ease,transform .18s ease;
}
#breakthrough-watch .home-v2-breakthrough-card:hover,
#breakthrough-watch .home-v2-breakthrough-card:focus-within{
	border-color:var(--pillar);
	box-shadow:0 16px 38px rgba(22,24,26,.09);
	transform:translateY(-2px);
}
#breakthrough-watch .home-v2-breakthrough-card__meta{
	align-items:center;
	display:flex;
	flex-wrap:wrap;
	gap:8px;
	margin:0 0 14px;
}
#breakthrough-watch .home-v2-breakthrough-card__field{
	color:var(--ink-soft);
	font-family:var(--mono);
	font-size:.82rem;
	font-weight:700;
	letter-spacing:.035em;
	line-height:1.3;
	text-transform:uppercase;
}
#breakthrough-watch .home-v2-breakthrough-card__status{
	align-items:center;
	background:#f1f3f7;
	border:1px solid #d7dce5;
	border-radius:999px;
	color:#3f4856;
	display:inline-flex;
	font-size:.78rem;
	font-weight:800;
	line-height:1.15;
	min-height:28px;
	padding:6px 9px;
}
#breakthrough-watch .home-v2-breakthrough-card__status--provisional{
	background:#fff7e6;
	border-color:#ecd39c;
	color:#714500;
}
#breakthrough-watch .home-v2-breakthrough-card__status--formal{
	background:#eef2ff;
	border-color:#cbd5ff;
	color:#2742a4;
}
#breakthrough-watch .home-v2-breakthrough-card__status--verified{
	background:#ecfdf3;
	border-color:#b7e4c7;
	color:#166534;
}
#breakthrough-watch .home-v2-breakthrough-card h3{
	font-size:1.3rem;
	font-weight:800;
	line-height:1.18;
	overflow-wrap:anywhere;
}
#breakthrough-watch .home-v2-breakthrough-card p{
	font-size:.96rem;
	line-height:1.58;
}
#breakthrough-watch .home-v2-breakthrough-card__link{
	align-items:center;
	border-top:1px solid var(--line);
	color:var(--pillar);
	display:inline-flex;
	font-size:.92rem;
	gap:7px;
	min-height:44px;
	padding-top:14px;
	text-decoration:none;
}
#breakthrough-watch .home-v2-breakthrough-card__link:hover,
#breakthrough-watch .home-v2-breakthrough-card__link:focus{
	text-decoration:underline;
	text-decoration-thickness:2px;
	text-underline-offset:4px;
}
@media(max-width:820px){
	#breakthrough-watch .home-v2-band__head{align-items:flex-start;}
	#breakthrough-watch .home-v2-breakthrough__cta{width:auto;}
}
@media(max-width:680px){
	#breakthrough-watch{margin-bottom:22px;}
	#breakthrough-watch-title{font-size:clamp(1.9rem,9vw,2.35rem);max-width:none;}
	#breakthrough-watch .home-v2-breakthrough__cta{width:100%;}
	#breakthrough-watch .home-v2-breakthrough-card{padding:21px;}
}
@media(prefers-reduced-motion:reduce){
	#breakthrough-watch .home-v2-breakthrough-card{transition:none;}
	#breakthrough-watch .home-v2-breakthrough-card:hover,
	#breakthrough-watch .home-v2-breakthrough-card:focus-within{transform:none;}
}
CSS
	);

	wp_register_script( 'kingy-breakthrough-measurement', false, array(), KINGY_BREAKTHROUGH_WATCH_VERSION, true );
	wp_enqueue_script( 'kingy-breakthrough-measurement' );
	$config = array(
		'debug'    => current_user_can( 'manage_options' ) || isset( $_GET['kingy_breakthrough_debug'] ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		'endpoint' => rest_url( 'kingy-breakthrough/v1/event/' . kingy_breakthrough_watch_event_key() ),
		'tracker'  => untrailingslashit( wp_parse_url( kingy_breakthrough_watch_export_urls()['tracker'], PHP_URL_PATH ) ) . '/',
	);
	$script = <<<'JS'
(function(config){
	'use strict';
	var searchTimer;
	function placeHomepageModule(){
		var module=document.getElementById('breakthrough-watch');
		var radar=document.getElementById('stack-change-radar');
		if(module&&radar&&radar.parentNode){radar.insertAdjacentElement('afterend',module);}
	}
	if(document.readyState==='loading'){
		document.addEventListener('DOMContentLoaded',placeHomepageModule,{once:true});
	}else{
		placeHomepageModule();
	}
	window.KingyBreakthroughAnalyticsDebugEvents=window.KingyBreakthroughAnalyticsDebugEvents||[];
	function record(eventName,label){
		var payload;
		label=String(label||'').slice(0,120);
		if(!label){return;}
		if(config.debug){window.KingyBreakthroughAnalyticsDebugEvents.push({event:eventName,label:label});return;}
		payload=new URLSearchParams();payload.set('event',eventName);payload.set('label',label);
		if(navigator.sendBeacon&&navigator.sendBeacon(config.endpoint,payload)){return;}
		if(window.fetch){window.fetch(config.endpoint,{method:'POST',body:payload,credentials:'same-origin',keepalive:true,headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'}}).catch(function(){});}
	}
	function recordId(link){
		var url,match,recordNode;
		try{url=new URL(link.href,window.location.href);}catch(error){return '';}
		match=url.pathname.match(/\/records\/([^/]+)\/?$/);
		if(match){return match[1];}
		if(url.hash&&/^#[a-z0-9-]{12,}$/.test(url.hash)){return url.hash.slice(1);}
		recordNode=link.closest('[id^="math-"],[id^="cs-"],[id^="physics-"],[id^="astronomy-"],[id^="medicine-"],[id^="biology-"],[id^="chemistry-"],[id^="earth-"],[id^="human-"]');
		return recordNode?recordNode.id:'';
	}
	document.addEventListener('click',function(event){
		var link=event.target.closest?event.target.closest('a'):null;
		var button=event.target.closest?event.target.closest('[data-kingy-event="citation_copy"]'):null;
		var eventName,label,id,target;
		if(button){
			target=document.querySelector(button.getAttribute('data-citation-target'));
			if(target&&navigator.clipboard){navigator.clipboard.writeText(target.textContent.trim()).then(function(){button.textContent='Citation copied';}).catch(function(){});}
			record('citation_copy','recommended_citation');
			return;
		}
		if(!link){return;}
		eventName=link.getAttribute('data-kingy-event');label=link.getAttribute('data-kingy-label');
		if(eventName&&label){record(eventName,label);return;}
		if(window.location.pathname===config.tracker){
			id=recordId(link);
			if(id){record('tracker_record_click',id);}
		}
	},false);
	document.addEventListener('change',function(event){
		var ids=['kmsbt-field-filter','kmsbt-year-filter','kmsbt-status-filter','kmsbt-tier-filter','kmsbt-peer-filter','kmsbt-ai-filter'];
		if(ids.indexOf(event.target.id)!==-1){record('tracker_filter_change',event.target.id.replace('kmsbt-','').replace('-filter','')+'='+String(event.target.value||'all'));}
	},false);
	document.addEventListener('input',function(event){
		if(event.target.id!=='kmsbt-search'){return;}
		window.clearTimeout(searchTimer);
		searchTimer=window.setTimeout(function(){record('tracker_filter_change','search='+(event.target.value.trim()?'used':'cleared'));},800);
	},false);
	document.addEventListener('click',function(event){
		if(event.target.closest&&event.target.closest('#kmsbt-reset')){record('tracker_filter_change','reset');}
	},false);
}(CONFIG));
JS;
	$script = str_replace( 'CONFIG', wp_json_encode( $config, JSON_UNESCAPED_SLASHES ), $script );
	wp_add_inline_script( 'kingy-breakthrough-measurement', $script );
}
add_action( 'wp_enqueue_scripts', 'kingy_breakthrough_watch_enqueue_assets', 20 );

/**
 * Render the homepage module in the catalogue, then move that same element
 * after the time-sensitive Stack Change Radar in the browser. The move keeps
 * a single server-rendered module and preserves its delegated analytics.
 */
function kingy_breakthrough_watch_render_home_module() {
	if (
		! is_front_page()
		|| ! function_exists( 'kingy_breakthrough_record' )
	) {
		return;
	}

	$dataset = kingy_breakthrough_watch_dataset();
	$records = array_filter(
		array(
			kingy_breakthrough_record( 'math-polya-neumann-euclidean-balls-2026' ),
			kingy_breakthrough_record( 'math-cycle-double-cover-2026' ),
			kingy_breakthrough_record( 'math-jacobian-conjecture-dimension-3-2026' ),
		)
	);

	if ( empty( $records ) ) {
		return;
	}
	?>
	<section class="wrap home-v2-band home-v2-band--news home-v2-positioning" id="breakthrough-watch" aria-labelledby="breakthrough-watch-title">
		<div class="home-v2-band__head">
			<div class="home-v2-band__head-main">
				<span class="tagchip"><?php esc_html_e( 'Breakthrough Watch', 'kingy-spectrum' ); ?></span>
				<h2 id="breakthrough-watch-title"><?php esc_html_e( 'What’s verified—and what still isn’t—in mathematics and science.', 'kingy-spectrum' ); ?></h2>
				<p class="home-v2-band__sub">
					<?php echo esc_html( number_format_i18n( count( kingy_breakthrough_watch_active_records( $dataset ) ) ) ); ?>
					<?php esc_html_e( 'source-linked records with explicit evidence tiers, review states, limitations and correction histories.', 'kingy-spectrum' ); ?>
				</p>
			</div>
			<a class="btn btn--ghost home-v2-breakthrough__cta" data-kingy-event="homepage_module_click" data-kingy-label="primary_cta" href="<?php echo esc_url( kingy_breakthrough_watch_export_urls()['tracker'] ); ?>">
				<?php esc_html_e( 'Explore the verification tracker', 'kingy-spectrum' ); ?>
			</a>
		</div>

		<div class="home-v2-positioning-grid home-v2-positioning-grid--audiences">
			<?php foreach ( $records as $record ) : ?>
				<?php
				$record_title = (string) ( $record['title'] ?? '' );
				$status_slug  = sanitize_html_class( (string) ( $record['status']['methodology_status'] ?? 'tracked' ) );
				$status_label = 'formal' === $status_slug
					? __( 'Formally verified', 'kingy-spectrum' )
					: ucwords( str_replace( '-', ' ', $status_slug ) );
				?>
				<article class="home-v2-positioning-card home-v2-breakthrough-card">
					<div class="home-v2-breakthrough-card__meta">
						<span class="home-v2-breakthrough-card__field">
							<?php
							echo esc_html(
								(string) ( $record['field']['name'] ?? 'Research' )
								. ' · Tier '
								. (string) ( $record['evidence_tier'] ?? '—' )
							);
							?>
						</span>
						<span class="home-v2-breakthrough-card__status home-v2-breakthrough-card__status--<?php echo esc_attr( $status_slug ); ?>">
							<?php echo esc_html( $status_label ); ?>
						</span>
					</div>
					<h3><?php echo esc_html( $record_title ); ?></h3>
					<p><?php echo esc_html( wp_trim_words( (string) ( $record['explicit_claim'] ?? '' ), 27, '…' ) ); ?></p>
					<a class="home-v2-breakthrough-card__link" aria-label="<?php echo esc_attr( sprintf( __( 'Review evidence for %s', 'kingy-spectrum' ), $record_title ) ); ?>" data-kingy-event="homepage_record_click" data-kingy-label="<?php echo esc_attr( (string) ( $record['record_id'] ?? 'unknown' ) ); ?>" href="<?php echo esc_url( (string) ( $record['source_anchor_url'] ?? kingy_breakthrough_watch_export_urls()['tracker'] ) ); ?>">
						<?php esc_html_e( 'Review evidence', 'kingy-spectrum' ); ?> <span aria-hidden="true">→</span>
					</a>
				</article>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
}
add_action( 'kingy_homepage_v2_catalogue_start', 'kingy_breakthrough_watch_render_home_module', 5 );

/**
 * Build the citation/download panel from the canonical dataset metadata.
 */
function kingy_breakthrough_watch_citation_panel() {
	$dataset        = kingy_breakthrough_watch_dataset();
	$active_records = kingy_breakthrough_watch_active_records( $dataset );
	$urls           = kingy_breakthrough_watch_export_urls();
	$version        = (string) ( $dataset['dataset_version'] ?? 'current' );
	$accessed       = gmdate( 'F j, Y' );
	$record_count   = count( $active_records );
	$status_counts  = array(
		'provisional'      => 28,
		'published'        => 27,
		'verified'         => 9,
		'expert-supported' => 8,
		'formal'           => 3,
		'disputed'         => 3,
		'corrected'        => 1,
	);
	$status_order   = array( 'provisional', 'published', 'verified', 'expert-supported', 'formal', 'disputed', 'corrected' );
	$status_labels = array(
		'provisional'      => 'Provisional',
		'published'        => 'Published',
		'verified'         => 'Verified',
		'expert-supported' => 'Expert-supported',
		'formal'           => 'Formally verified',
		'disputed'         => 'Disputed',
		'corrected'        => 'Corrected',
	);
	$citation     = sprintf(
		'Kingy AI. “Mathematics & Science Breakthrough Tracker.” Dataset version %1$s, schema version %2$s. Zenodo, 2026. https://doi.org/%3$s (accessed %4$s).',
		KINGY_BREAKTHROUGH_RELEASE_DATASET_VERSION,
		(string) ( $dataset['schema_version'] ?? '1.0.0' ),
		KINGY_BREAKTHROUGH_RELEASE_DOI,
		$accessed
	);

	ob_start();
	?>
	<section class="kingy-data-citation" id="tracker-data" aria-labelledby="tracker-data-title">
		<p class="kingy-data-citation__eyebrow"><?php esc_html_e( 'Open data, citation and reuse', 'kingy-spectrum' ); ?></p>
		<h2 id="tracker-data-title"><?php esc_html_e( 'Use, cite and scrutinize the tracker.', 'kingy-spectrum' ); ?></h2>
		<p class="kingy-data-citation__deck">
			<?php
			echo esc_html(
				sprintf(
					'Explore %1$s source-linked records in dataset version %2$s. The canonical JSON preserves stable record IDs, evidence labels, source URLs and correction histories.',
					number_format_i18n( $record_count ),
					$version
				)
			);
			?>
		</p>
		<nav class="kingy-data-citation__downloads" aria-label="Tracker downloads">
			<a data-kingy-event="dataset_download" data-kingy-label="json" href="<?php echo esc_url( $urls['json'] ); ?>" download><?php esc_html_e( 'Download JSON', 'kingy-spectrum' ); ?></a>
			<a data-kingy-event="dataset_download" data-kingy-label="csv" href="<?php echo esc_url( $urls['csv'] ); ?>" download><?php esc_html_e( 'Download CSV (convenience)', 'kingy-spectrum' ); ?></a>
			<a data-kingy-event="dataset_download" data-kingy-label="schema" href="<?php echo esc_url( $urls['schema'] ); ?>"><?php esc_html_e( 'View JSON Schema', 'kingy-spectrum' ); ?></a>
			<a data-kingy-event="dataset_download" data-kingy-label="chart_png" href="<?php echo esc_url( $urls['chart_png'] ); ?>" download><?php esc_html_e( 'Download chart (PNG)', 'kingy-spectrum' ); ?></a>
			<a data-kingy-event="dataset_download" data-kingy-label="chart_svg" href="<?php echo esc_url( $urls['chart_svg'] ); ?>" download><?php esc_html_e( 'Download chart (SVG)', 'kingy-spectrum' ); ?></a>
			<a data-kingy-event="dataset_download" data-kingy-label="zenodo_release" href="<?php echo esc_url( $urls['release'] ); ?>"><?php esc_html_e( 'View fixed Zenodo release', 'kingy-spectrum' ); ?></a>
		</nav>
		<p class="kingy-data-citation__fine kingy-data-citation__format-note"><?php esc_html_e( 'JSON is canonical; CSV omits some nested fields. The /v1/ URLs remain the live exports. For a fixed, version-addressable snapshot, use the Zenodo release published August 2, 2026.', 'kingy-spectrum' ); ?></p>
		<div class="kingy-data-citation__grid">
			<div class="kingy-data-citation__card" id="cite-this-tracker">
				<h3><?php esc_html_e( 'Cite this tracker', 'kingy-spectrum' ); ?></h3>
				<p><?php echo esc_html( sprintf( 'For articles, papers and datasets, cite the version DOI below. It resolves to the exact archived files for dataset version %s.', KINGY_BREAKTHROUGH_RELEASE_DATASET_VERSION ) ); ?></p>
				<cite class="kingy-data-citation__cite" id="kingy-recommended-citation"><?php echo esc_html( $citation ); ?></cite>
				<button class="kingy-data-citation__copy" type="button" data-kingy-event="citation_copy" data-citation-target="#kingy-recommended-citation"><?php esc_html_e( 'Copy citation', 'kingy-spectrum' ); ?></button>
				<p class="kingy-data-citation__fine"><a data-kingy-event="dataset_download" data-kingy-label="version_doi" href="<?php echo esc_url( $urls['doi'] ); ?>"><?php echo esc_html( 'Version DOI: ' . KINGY_BREAKTHROUGH_RELEASE_DOI ); ?></a></p>
			</div>
			<div class="kingy-data-citation__card" id="reuse">
				<h3><?php esc_html_e( 'Reuse and attribution', 'kingy-spectrum' ); ?></h3>
				<p><?php echo esc_html( sprintf( 'The files in the fixed Zenodo release are licensed under Creative Commons Attribution 4.0 International. Credit Kingy AI, cite the version DOI and identify dataset version %s.', KINGY_BREAKTHROUGH_RELEASE_DATASET_VERSION ) ); ?></p>
				<p class="kingy-data-citation__fine"><?php esc_html_e( 'Linked papers, images, websites and other third-party source materials are not part of the deposit and are not relicensed. Their original terms continue to apply.', 'kingy-spectrum' ); ?></p>
			</div>
		</div>
		<figure class="kingy-data-citation__figure">
			<a data-kingy-event="dataset_download" data-kingy-label="chart_png_inline" href="<?php echo esc_url( $urls['chart_png'] ); ?>" download>
				<img src="<?php echo esc_url( $urls['chart_png'] ); ?>" width="1600" height="1000" loading="eager" decoding="async" alt="Horizontal bar chart of the 79 tracker records by current methodology status: 28 provisional, 27 published, 9 verified, 8 expert-supported, 3 formal, 3 disputed and 1 corrected." />
			</a>
			<figcaption>
				<?php esc_html_e( 'Snapshot from dataset version 2026-08-01.1, generated August 1, 2026. Counts describe records selected for this tracker—not mathematics or science as a whole. Download the PNG or SVG above for reuse with attribution.', 'kingy-spectrum' ); ?>
			</figcaption>
		</figure>
		<table class="kingy-data-citation__table">
			<caption><?php echo esc_html( sprintf( 'Archived chart data: methodology status for the 79 records in fixed dataset version %s', KINGY_BREAKTHROUGH_RELEASE_DATASET_VERSION ) ); ?></caption>
			<thead><tr><th scope="col"><?php esc_html_e( 'Methodology status', 'kingy-spectrum' ); ?></th><th scope="col"><?php esc_html_e( 'Records', 'kingy-spectrum' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $status_order as $status ) : ?>
				<tr><th scope="row"><?php echo esc_html( $status_labels[ $status ] ); ?></th><td><?php echo esc_html( number_format_i18n( (int) ( $status_counts[ $status ] ?? 0 ) ) ); ?></td></tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</section>
	<?php
	return ob_get_clean();
}

/**
 * Place the preserved citation and fixed-archive panel after current tracker content.
 */
function kingy_breakthrough_watch_prepend_tracker_panel( $content ) {
	if ( is_admin() || ! is_page( KINGY_BREAKTHROUGH_TRACKER_PAGE_ID ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	return $content . kingy_breakthrough_watch_citation_panel();
}
add_filter( 'the_content', 'kingy_breakthrough_watch_prepend_tracker_panel', 8 );

/**
 * Publish one canonical Schema.org Dataset entity on the tracker page.
 */
function kingy_breakthrough_watch_dataset_json_ld() {
	if ( ! is_page( KINGY_BREAKTHROUGH_TRACKER_PAGE_ID ) ) {
		return;
	}

	$dataset        = kingy_breakthrough_watch_dataset();
	$active_records = kingy_breakthrough_watch_active_records( $dataset );
	$urls           = kingy_breakthrough_watch_export_urls();
	$years          = array_values(
		array_filter(
			array_map(
				static function ( $record ) {
					return isset( $record['year'] ) ? (int) $record['year'] : 0;
				},
				$active_records
			)
		)
	);
	$schema  = array(
		'@context'             => 'https://schema.org',
		'@type'                => 'Dataset',
		'@id'                  => $urls['tracker'] . '#dataset',
		'name'                 => 'Mathematics & Science Breakthrough Tracker',
		'description'          => 'A versioned, source-linked dataset tracking evidence status, review state, limitations and correction history for selected mathematics and science results.',
		'url'                  => $urls['tracker'],
		'identifier'           => array(
			(string) ( $dataset['dataset_id'] ?? 'kingy-mathematics-science-breakthrough-tracker' ),
			(string) ( $dataset['dataset_id'] ?? 'kingy-mathematics-science-breakthrough-tracker' ) . ':' . (string) ( $dataset['dataset_version'] ?? '' ),
		),
		'version'              => (string) ( $dataset['dataset_version'] ?? '' ),
		'datePublished'        => KINGY_BREAKTHROUGH_RELEASE_DATE,
		'dateModified'         => (string) ( $dataset['generated_at'] ?? '' ),
		'isAccessibleForFree'  => true,
		'usageInfo'            => $urls['tracker'] . '#reuse',
		'isBasedOn'            => $urls['doi'],
		'keywords'             => array( 'mathematics', 'science', 'research verification', 'peer review', 'formal verification', 'correction tracking' ),
		'creator'              => array(
			'@type' => 'Organization',
			'@id'   => home_url( '/#organization' ),
			'name'  => 'Kingy AI',
			'url'   => home_url( '/' ),
		),
		'publisher'            => array(
			'@id' => home_url( '/#organization' ),
		),
		'maintainer'           => array(
			'@id' => home_url( '/#organization' ),
		),
		'inLanguage'           => 'en-US',
		'measurementTechnique' => 'Manual source review using explicit evidence tiers, review-state labels, limitations and append-only correction histories.',
		'variableMeasured'     => array(
			'Field and specialty',
			'Evidence tier',
			'Methodology status',
			'Peer-review status',
			'Substantive AI role',
			'Last checked date',
		),
		'distribution'         => array(
			array(
				'@type'         => 'DataDownload',
				'name'          => 'Tracker records (JSON)',
				'encodingFormat'=> 'application/json',
				'contentUrl'    => $urls['json'],
			),
			array(
				'@type'         => 'DataDownload',
				'name'          => 'Tracker records (CSV)',
				'encodingFormat'=> 'text/csv',
				'contentUrl'    => $urls['csv'],
			),
			array(
				'@type'         => 'DataDownload',
				'name'          => 'Fixed release records (JSON)',
				'encodingFormat'=> 'application/json',
				'contentUrl'    => $urls['release'] . '/files/records.json?download=1',
			),
			array(
				'@type'         => 'DataDownload',
				'name'          => 'Fixed release records (CSV)',
				'encodingFormat'=> 'text/csv',
				'contentUrl'    => $urls['release'] . '/files/records.csv?download=1',
			),
		),
		'subjectOf'            => array(
			'@type'          => 'CreativeWork',
			'name'           => 'Kingy Breakthrough Tracker record schema v1',
			'url'            => $urls['schema'],
			'encodingFormat' => 'application/schema+json',
		),
		'image'                => $urls['chart_png'],
		'mainEntityOfPage'     => array(
			'@type' => 'WebPage',
			'@id'   => $urls['tracker'],
		),
	);

	if ( ! empty( $years ) ) {
		$schema['temporalCoverage'] = min( $years ) . '/' . max( $years );
	}

	$schema = array_filter(
		$schema,
		static function ( $value ) {
			return '' !== $value && null !== $value;
		}
	);

	echo '<script type="application/ld+json" id="kingy-breakthrough-dataset-schema">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'wp_head', 'kingy_breakthrough_watch_dataset_json_ld', 30 );

/**
 * Add a compact administrator-only metrics screen under Tools.
 */
function kingy_breakthrough_watch_add_metrics_page() {
	add_management_page(
		'Breakthrough Metrics',
		'Breakthrough Metrics',
		'manage_options',
		'kingy-breakthrough-metrics',
		'kingy_breakthrough_watch_render_metrics_page'
	);
}
add_action( 'admin_menu', 'kingy_breakthrough_watch_add_metrics_page' );

/**
 * Render aggregate metrics; no visitor-level data exists to display.
 */
function kingy_breakthrough_watch_render_metrics_page() {
	global $wpdb;

	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$table_name = $wpdb->prefix . 'kingy_breakthrough_metrics';
	$rows       = $wpdb->get_results(
		"SELECT event_name,event_label,SUM(event_count) AS total_count,
		SUM(CASE WHEN metric_day >= DATE_SUB(CURDATE(), INTERVAL 29 DAY) THEN event_count ELSE 0 END) AS count_30d,
		SUM(CASE WHEN metric_day >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) THEN event_count ELSE 0 END) AS count_7d
		FROM {$table_name}
		GROUP BY event_name,event_label
		ORDER BY count_30d DESC,total_count DESC,event_name,event_label
		LIMIT 250", // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		ARRAY_A
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Breakthrough Tracker Metrics', 'kingy-spectrum' ); ?></h1>
		<p><?php esc_html_e( 'Aggregate interaction counts only. No IP addresses, user agents, cookies, referrers or visitor-level records are stored by this tracker measurement layer.', 'kingy-spectrum' ); ?></p>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Event', 'kingy-spectrum' ); ?></th><th><?php esc_html_e( 'Label', 'kingy-spectrum' ); ?></th><th><?php esc_html_e( '7 days', 'kingy-spectrum' ); ?></th><th><?php esc_html_e( '30 days', 'kingy-spectrum' ); ?></th><th><?php esc_html_e( 'All time', 'kingy-spectrum' ); ?></th></tr></thead>
			<tbody>
			<?php if ( empty( $rows ) ) : ?>
				<tr><td colspan="5"><?php esc_html_e( 'No public interactions recorded yet.', 'kingy-spectrum' ); ?></td></tr>
			<?php else : ?>
				<?php foreach ( $rows as $row ) : ?>
					<tr><td><?php echo esc_html( $row['event_name'] ); ?></td><td><?php echo esc_html( $row['event_label'] ); ?></td><td><?php echo esc_html( number_format_i18n( (int) $row['count_7d'] ) ); ?></td><td><?php echo esc_html( number_format_i18n( (int) $row['count_30d'] ) ); ?></td><td><?php echo esc_html( number_format_i18n( (int) $row['total_count'] ) ); ?></td></tr>
				<?php endforeach; ?>
			<?php endif; ?>
			</tbody>
		</table>
	</div>
	<?php
}
