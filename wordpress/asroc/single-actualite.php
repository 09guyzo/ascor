<?php
/**
 * Actualité ou communiqué publié sur le site (sans lien externe).
 */
$cms = asroc_cms();
asroc_page_start('', true);
asroc_site_header();
while (have_posts()) : the_post();
    $a = asroc_actualite_data(get_post());
    asroc_hero('<span>' . esc_html($a['date_fr']) . '</span> · <span>' . esc_html($a['source']) . '</span>', $a['titre'], $a['resume'], $a['image']);
    ?><main><section class="section"><div class="container article-body"><?php if (!empty($a['corps_en'])) : ?><div class="asroc-lang-fr"><?php echo wp_kses_post($a['corps']); ?></div><div class="asroc-lang-en"><?php echo wp_kses_post(wpautop($a['corps_en'])); ?></div><?php else : ?><?php echo wp_kses_post($a['corps']); ?><?php endif; ?><p><a class="button button-outline" href="<?php echo esc_url(asroc_link('communication')); ?>">← Toutes les actualités</a></p></div></section></main><?php
endwhile;
asroc_footer_markup($cms);
asroc_page_end();
