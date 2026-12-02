<?php
$cms = asroc_cms();
asroc_page_start('', true);
asroc_site_header();
asroc_hero('Erreur 404', 'Page introuvable', 'La page demandée n’existe pas ou a été déplacée.', '');
?><main><section class="section"><div class="container"><p><a class="button" href="<?php echo esc_url(home_url('/')); ?>">Retour à l’accueil</a></p></div></section></main><?php
asroc_footer_markup($cms);
asroc_page_end();
