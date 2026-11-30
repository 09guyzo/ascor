<?php
/**
 * Page libre : en-tête modifiable puis contenu saisi dans l’éditeur de blocs.
 */
$cms = asroc_cms();
asroc_page_start('', true);
asroc_site_header();
while (have_posts()) : the_post();
    $id = get_the_ID();
    $m = asroc_meta($id, array('hero_surtitre', 'hero_titre', 'hero_texte', 'hero_image'));
    asroc_hero(esc_html($m['hero_surtitre']), $m['hero_titre'] ?: get_the_title(), $m['hero_texte'], $m['hero_image']);
    ?><main><section class="section"><div class="container article-body"><?php the_content(); ?></div></section></main><?php
endwhile;
asroc_footer_markup($cms);
asroc_page_end();
