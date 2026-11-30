<?php
/**
 * Mise en page commune : en-tête HTML, menu principal, pied de page, styles et scripts.
 */
defined('ABSPATH') || exit;

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('html5', array('script', 'style', 'gallery', 'caption'));
    register_nav_menus(array('principal' => 'Menu principal'));
});

add_filter('document_title_separator', function () { return '—'; });

function asroc_page_start($key, $uses_pages_css = true) {
    $dir = get_template_directory_uri();
    // Styles du site chargés après ceux d’Elementor (priorité 20), pour que la mise en page du site reste prioritaire.
    add_action('wp_enqueue_scripts', function () use ($dir, $key, $uses_pages_css) {
        if ($uses_pages_css) wp_enqueue_style('asroc-pages', $dir . '/css/pages.css', array(), ASROC_VERSION);
        $page_css = get_template_directory() . '/css/page-' . $key . '.css';
        if ($key && file_exists($page_css) && filesize($page_css) > 0) wp_enqueue_style('asroc-page-' . $key, $dir . '/css/page-' . $key . '.css', array(), ASROC_VERSION);
        wp_enqueue_style('asroc-navigation', $dir . '/css/navigation.css', array(), ASROC_VERSION);
        }, 20);
    if ($key) {
        // Pages du thème : pas de styles des blocs WordPress (ils modifieraient la mise en page validée).
        add_action('wp_enqueue_scripts', function () {
            foreach (array('wp-block-library', 'classic-theme-styles', 'global-styles') as $h) wp_dequeue_style($h);
        }, 100);
    }
    $cms = asroc_cms();
    $description = isset($cms['pages'][$key]['texte']) ? $cms['pages'][$key]['texte'] : get_bloginfo('description');
    ?><!doctype html>
<html <?php language_attributes(); ?>><head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><meta name="theme-color" content="#d8aa16"><?php if ($description) : ?><meta name="description" content="<?php echo esc_attr($description); ?>"><?php endif; ?>
<link rel="icon" type="image/png" href="<?php echo esc_url($dir . '/assets/favicon-asroc.png'); ?>"><link rel="apple-touch-icon" href="<?php echo esc_url($dir . '/assets/favicon-asroc.png'); ?>">
<?php wp_head(); ?></head><body <?php body_class(); ?>><?php wp_body_open(); ?>
<?php
}

function asroc_page_end() {
    wp_footer();
    echo "</body></html>\n";
}

add_action('wp_enqueue_scripts', function () {
    $dir = get_template_directory_uri();
    wp_enqueue_script('asroc-navigation', $dir . '/js/navigation.js', array(), ASROC_VERSION, array('in_footer' => true, 'strategy' => 'defer'));
    wp_enqueue_script('asroc-i18n', $dir . '/js/i18n.js', array(), ASROC_VERSION, array('in_footer' => true, 'strategy' => 'defer'));
    wp_add_inline_style('asroc-navigation', 'html:not([lang^="en"]) .asroc-lang-en,html[lang^="en"] .asroc-lang-fr{display:none}');
    wp_add_inline_script('asroc-i18n', 'window.ASROC_I18N=Object.assign(window.ASROC_I18N||{},' . wp_json_encode(asroc_cms()['i18n']) . ');', 'before');
});

/** Liens du menu principal (Apparence > Menus), suivis du bouton Adhésion. */
function asroc_nav_links($cta_class = 'nav-cta') {
    $current = (int) get_queried_object_id();
    if (is_singular('actualite')) $current = asroc_page_id('communication');
    $items = array();
    $locations = get_nav_menu_locations();
    if (!empty($locations['principal'])) {
        foreach ((array) wp_get_nav_menu_items($locations['principal']) as $item) {
            if ((int) $item->menu_item_parent !== 0) continue;
            $items[] = array($item->url, $item->title, (int) $item->object_id === $current && $item->object === 'page' && !is_front_page());
        }
    }
    if (!$items) {
        $items[] = array(home_url('/'), 'Accueil', false);
        foreach (array('association' => 'À propos de l’ASROC', 'membres' => 'Nos membres', 'filiere' => 'La filière', 'communication' => 'Actualités', 'publications' => 'Publications', 'actions' => 'Actions et plaidoyer', 'contact' => 'Contact') as $k => $label) {
            $items[] = array(asroc_link($k), $label, asroc_page_id($k) === $current && $current);
        }
    }
    foreach ($items as $i) {
        echo '<a href="' . esc_url($i[0]) . '"' . ($i[2] ? ' class="current" aria-current="page"' : '') . '>' . esc_html($i[1]) . '</a>';
    }
    echo '<a class="' . esc_attr($cta_class) . '" href="' . esc_url(asroc_link('adherer')) . '">Adhésion</a>';
}

/** En-tête standard (pages hors accueil). */
function asroc_site_header() {
    echo '<header class="site-header"><a class="brand" href="' . esc_url(home_url('/')) . '" aria-label="Accueil ASROC"><img src="' . esc_url(asroc_url('/assets/logo-asroc-transparent.png')) . '" alt="ASROC"></a><nav class="main-nav" aria-label="Navigation principale">';
    asroc_nav_links('nav-cta');
    echo '</nav></header>';
}

function asroc_reseaux($reseaux) {
    $links = '';
    foreach ((array) $reseaux as $k => $url) {
        if ($url) $links .= '<a href="' . esc_url($url) . '" target="_blank" rel="noopener">' . esc_html(asroc_rs_label($k)) . '</a>';
    }
    if ($links) echo '<p class="asroc-social" aria-label="Réseaux sociaux">' . $links . '</p>'; // phpcs:ignore -- déjà échappé
}

function asroc_footer_markup($cms) {
    $s = $cms['site'];
    ?><footer class="ar-footer" id="asroc-contact"><div class="ar-shell"><div class="ar-footer-grid"><div><h3>ASROC</h3><p class="ar-footer-brand"><?php echo esc_html($s['nom_complet']); ?></p><p><?php echo esc_html($s['devise']); ?></p><?php asroc_reseaux($s['reseaux']); ?></div><div><h3>Découvrir</h3><p><a href="<?php echo esc_url(asroc_link('association')); ?>">À propos de l’ASROC</a><br><a href="<?php echo esc_url(asroc_link('membres')); ?>">Nos membres</a><br><a href="<?php echo esc_url(asroc_link('filiere')); ?>">La filière</a><br><a href="<?php echo esc_url(asroc_link('actions')); ?>">Actions et plaidoyer</a><br><a href="<?php echo esc_url(asroc_link('communication')); ?>">Actualités et communiqués</a><br><a href="<?php echo esc_url(asroc_link('publications')); ?>">Publications et documents</a></p></div><div><h3>Contact & adhésion</h3><p><?php if ($s['adresse']) : ?><?php echo esc_html($s['adresse']); ?><br><?php endif; ?><?php echo esc_html($s['ville']); ?><br><?php if ($s['telephone']) : ?><a href="tel:<?php echo esc_attr(str_replace(' ', '', $s['telephone'])); ?>"><?php echo esc_html($s['telephone']); ?></a><br><?php endif; ?><a href="<?php echo esc_url(asroc_link('contact')); ?>">Contactez l’ASROC</a><br><a href="mailto:<?php echo esc_attr($s['email']); ?>"><?php echo esc_html($s['email']); ?></a><br><a href="<?php echo esc_url(asroc_link('adherer')); ?>">Adhérer à l’ASROC</a></p></div></div><div class="ar-footer-bottom">© ASROC · <?php echo esc_html($s['nom_complet']); ?></div></div></footer><?php
}

/** En-tête de page (hero) générique : titre, surtitre, texte et image de fond. */
function asroc_hero($surtitre, $titre, $texte, $image, $class = 'hero hero-compact') {
    $cms = asroc_cms();
    $bg = asroc_url($image ?: $cms['site']['banniere']);
    echo '<section class="' . esc_attr($class) . '" style="background-image:linear-gradient(90deg,rgba(18,28,20,.82),rgba(26,31,22,.48) 62%,rgba(37,34,20,.25)),url(\'' . esc_url($bg) . '\')!important"><div class="hero-inner">';
    if ($surtitre) echo '<div class="eyebrow">' . wp_kses($surtitre, array('span' => array())) . '</div>';
    echo '<h1>' . esc_html($titre) . '</h1>';
    if ($texte) echo '<p>' . esc_html($texte) . '</p>';
    echo '</div></section>';
}
