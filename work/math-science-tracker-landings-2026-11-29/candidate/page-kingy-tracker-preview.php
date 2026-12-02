<?php
/**
 * Template Name: Kingy Tracker Candidate Preview
 * Template Post Type: page
 * Authenticated, draft-only rendering of tracker candidate page 925354.
 */
$expected_host = 'kingy.ai';
$expected_root = '/home/r8hacna/public_html/';
$preview_id = 925354;
$home_host = (string) wp_parse_url(home_url('/'), PHP_URL_HOST);
$root = trailingslashit(wp_normalize_path(ABSPATH));
$page_id = (int) get_queried_object_id();
$page = get_post($page_id);
if ($expected_host !== $home_host || $expected_root !== $root || $preview_id !== $page_id
    || !$page instanceof WP_Post || 'draft' !== $page->post_status || !is_user_logged_in()
    || !current_user_can('edit_post', $page_id)) {
    status_header(404);
    wp_die(esc_html__('The tracker candidate preview is unavailable.', 'kingy-spectrum-child'));
}

$citation_css = '#tracker-candidate-preview .kingy-data-citation{width:min(1120px,100%);margin:0 0 34px;padding:clamp(22px,4vw,42px);border:1px solid #d9d2c4;border-radius:18px;background:#fbf8f1;color:#171814}#tracker-candidate-preview .kingy-data-citation *{box-sizing:border-box}#tracker-candidate-preview .kingy-data-citation__eyebrow{margin:0 0 8px;color:#8a3e36;font-size:.78rem;font-weight:900;letter-spacing:.08em;text-transform:uppercase}#tracker-candidate-preview .kingy-data-citation h2{max-width:780px;margin:0 0 12px!important;padding:0!important;font-size:clamp(1.8rem,4vw,3rem)!important;line-height:1.05!important}#tracker-candidate-preview .kingy-data-citation h2:before{display:none!important}#tracker-candidate-preview .kingy-data-citation__deck{max-width:820px;margin:0 0 22px;font-size:1.08rem;color:#424740}#tracker-candidate-preview .kingy-data-citation__downloads{display:flex;flex-wrap:wrap;gap:10px;margin:0 0 28px}#tracker-candidate-preview .kingy-data-citation__downloads a{display:inline-flex;align-items:center;min-height:44px;padding:10px 15px;border:1px solid #245d78;border-radius:999px;color:#173f53;font-weight:800;text-decoration:none}#tracker-candidate-preview .kingy-data-citation__grid{display:grid;grid-template-columns:minmax(0,.9fr) minmax(0,1.1fr);gap:22px;align-items:start}#tracker-candidate-preview .kingy-data-citation__card{height:100%;padding:19px;border:1px solid #d9d2c4;border-radius:12px;background:#fff}#tracker-candidate-preview .kingy-data-citation__card h3{margin:0 0 8px!important;padding:0!important;font-size:1.15rem!important}#tracker-candidate-preview .kingy-data-citation__cite{display:block;margin:12px 0;padding:12px;border-left:3px solid #9b6b20;background:#f6f2e9;font-size:.92rem;overflow-wrap:anywhere}#tracker-candidate-preview .kingy-data-citation__copy{border:0;border-radius:999px;background:#171814;color:#fff;font:inherit;font-weight:800;padding:10px 14px}#tracker-candidate-preview .kingy-data-citation__figure{margin:28px 0 0}#tracker-candidate-preview .kingy-data-citation__figure img{display:block;width:100%;height:auto;border:1px solid #d9d2c4;border-radius:14px;background:#fff}#tracker-candidate-preview .kingy-data-citation__figure figcaption,#tracker-candidate-preview .kingy-data-citation__fine{margin-top:10px;color:#5c625b;font-size:.88rem}#tracker-candidate-preview .kingy-data-citation__table{width:100%;margin:18px 0 0;border-collapse:collapse;background:#fff;font-size:.9rem}#tracker-candidate-preview .kingy-data-citation__table th,#tracker-candidate-preview .kingy-data-citation__table td{padding:8px 10px;border:1px solid #d9d2c4;text-align:left}@media(max-width:760px){#tracker-candidate-preview .kingy-data-citation__grid{grid-template-columns:1fr}#tracker-candidate-preview .kingy-data-citation__downloads a{width:100%;justify-content:center}}';
wp_register_style('kingy-tracker-candidate-preview', false, [], '2026-10-26.1');
wp_enqueue_style('kingy-tracker-candidate-preview');
wp_add_inline_style('kingy-tracker-candidate-preview', $citation_css);

get_header();
$panel = function_exists('kingy_breakthrough_watch_citation_panel') ? kingy_breakthrough_watch_citation_panel() : '';
$panel = preg_replace(
    '/Explore [0-9,]+ source-linked records in dataset version [0-9]{4}-[0-9]{2}-[0-9]{2}\.[0-9]+\./',
    'Explore 174 source-linked records in dataset version 2026-10-26.2.',
    $panel,
    1
);
?>
<style id="kingy-tracker-candidate-template-css">
body.page-template-page-kingy-tracker-preview .kingy-tracker-featured{background:#fff;border:1px solid var(--line);border-radius:18px;box-shadow:0 18px 50px rgba(30,25,18,.16);margin:0 0 28px;overflow:hidden;width:min(1120px,100%)}
body.page-template-page-kingy-tracker-preview .kingy-tracker-featured img{aspect-ratio:4/1;display:block;height:clamp(130px,20vw,240px);object-fit:cover;width:100%}
</style>
<main id="main-content">
    <?php while (have_posts()) : the_post(); ?>
        <article <?php post_class(); ?>>
            <header class="single-head"><div class="wrap"><span class="tagchip"><?php echo esc_html(kingy_spectrum_pillar_label()); ?></span><h1><?php the_title(); ?></h1></div></header>
            <div class="wrap content-area" id="tracker-candidate-preview">
                <?php if (has_post_thumbnail()) : ?>
                    <figure class="featured kingy-tracker-featured" data-kingy-tracker-featured-hero="preview"><?php the_post_thumbnail('full', ['loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async']); ?></figure>
                <?php endif; ?>
                <div class="entry-content"><?php the_content(); ?><?php echo $panel; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
            </div>
        </article>
    <?php endwhile; ?>
</main>
<?php get_footer(); ?>
