<?php
/**
 * Template Name: Kingy Tracker Featured Hero
 * Template Post Type: page
 *
 * Production page template for the Mathematics & Science Breakthrough
 * Tracker. The selected WordPress featured image is the sole page hero;
 * post_content must remain image-free.
 */

$kingy_tracker_expected_host    = 'kingy.ai';
$kingy_tracker_expected_root    = '/home/r8hacna/public_html/';
$kingy_tracker_expected_page_id = 925350;
$kingy_tracker_home_host        = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
$kingy_tracker_root             = trailingslashit( wp_normalize_path( ABSPATH ) );
$kingy_tracker_page_id          = (int) get_queried_object_id();

if (
	$kingy_tracker_expected_host !== $kingy_tracker_home_host
	|| $kingy_tracker_expected_root !== $kingy_tracker_root
	|| $kingy_tracker_expected_page_id !== $kingy_tracker_page_id
) {
	status_header( 500 );
	wp_die( esc_html__( 'The tracker template is unavailable in this environment.', 'kingy-spectrum-child' ) );
}

get_header();
?>
<style id="kingy-tracker-template-css">
	body.page-template-page-kingy-tracker .kingy-tracker-featured {
		background: #fff;
		border: 1px solid var(--line);
		border-radius: 18px;
		box-shadow: 0 18px 50px rgba(30, 25, 18, .16);
		margin: 0 0 28px;
		overflow: hidden;
		width: min(1120px, 100%);
	}
	body.page-template-page-kingy-tracker .kingy-tracker-featured img {
		aspect-ratio: 4 / 1;
		display: block;
		height: clamp(130px, 20vw, 240px);
		object-fit: cover;
		width: 100%;
	}
</style>
<main id="main-content">
	<?php while ( have_posts() ) : ?>
		<?php the_post(); ?>
		<article <?php post_class(); ?>>
			<header class="single-head">
				<div class="wrap">
					<span class="tagchip"><?php echo esc_html( kingy_spectrum_pillar_label() ); ?></span>
					<h1><?php the_title(); ?></h1>
				</div>
			</header>
			<div class="wrap content-area">
				<?php if ( has_post_thumbnail() ) : ?>
					<figure
						class="featured kingy-tracker-featured"
						data-kingy-tracker-featured-hero="theme"
					>
						<?php
						the_post_thumbnail(
							'full',
							array(
								'loading'       => 'eager',
								'fetchpriority' => 'high',
								'decoding'      => 'async',
							)
						);
						?>
					</figure>
				<?php endif; ?>
				<div class="entry-content"><?php the_content(); ?></div>
			</div>
		</article>
	<?php endwhile; ?>
</main>
<?php get_footer(); ?>
