<?php
/**
 * Gabarit de secours (articles, archives, recherche).
 */
$cms = asroc_cms();
asroc_page_start('', true);
asroc_site_header();
asroc_hero('', is_search() ? 'Recherche' : wp_strip_all_tags(get_the_archive_title() ?: get_bloginfo('name')), '', '');
?><main><section class="section"><div class="container article-body"><?php
if (have_posts()) {
    while (have_posts()) { the_post(); echo '<h2><a href="' . esc_url(get_permalink()) . '">' . esc_html(get_the_title()) . '</a></h2>'; the_excerpt(); }
    the_posts_pagination();
} else {
    echo '<p>Aucun contenu.</p>';
}
?></div></section></main><?php
asroc_footer_markup($cms);
asroc_page_end();
