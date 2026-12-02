<?php
/**
 * Intégration Elementor.
 *
 * Chaque section du site est un widget Elementor « ASROC » (catégories « ASROC · nom de la page »), dont les textes,
 * liens et images sont modifiables en français et en anglais. Quand une page est ouverte avec « Modifier avec Elementor »
 * pour la première fois, elle est automatiquement composée de ses sections actuelles : rien ne disparaît.
 * Les contenus dynamiques (actualités, membres, publications…) restent gérés dans l’administration WordPress.
 */
defined('ABSPATH') || exit;

function asroc_elementor_registry() {
    static $registry = null;
    if ($registry === null) {
        $file = __DIR__ . '/sections.json';
        $registry = file_exists($file) ? json_decode(file_get_contents($file), true) : array('pages' => array(), 'widgets' => array()); // phpcs:ignore
    }
    return $registry;
}

/** Clé de page ASROC (accueil, association…) d’une page WordPress. */
function asroc_page_key_for($post_id) {
    if ((int) $post_id === (int) get_option('page_on_front')) return 'accueil';
    $template = get_post_meta($post_id, '_wp_page_template', true);
    foreach (asroc_page_map() as $key => $def) if ($def[0] === $template) return $key;
    return '';
}

/** Vrai si la page affichée est construite avec Elementor. */
function asroc_is_elementor_page() {
    if (!did_action('elementor/loaded') || !class_exists('\Elementor\Plugin')) return false;
    $id = is_front_page() ? (int) get_option('page_on_front') : (int) get_queried_object_id();
    if (!$id) return false;
    $document = \Elementor\Plugin::$instance->documents->get($id);
    return $document && $document->is_built_with_elementor();
}

function asroc_elementor_content() {
    while (have_posts()) {
        the_post();
        the_content();
    }
}

/** Composition par défaut d’une page : ses sections actuelles, dans l’ordre, dans un conteneur pleine largeur. */
function asroc_elementor_default_data($key) {
    $registry = asroc_elementor_registry();
    if (empty($registry['pages'][$key])) return array();
    $widgets = array();
    foreach ($registry['pages'][$key] as $name) {
        $widgets[] = array('id' => substr(md5($name), 0, 7), 'elType' => 'widget', 'widgetType' => $name, 'settings' => new stdClass(), 'elements' => array());
    }
    return array(array(
        'id' => substr(md5('asroc-' . $key), 0, 7),
        'elType' => 'container',
        'isInner' => false,
        'settings' => array(
            'content_width' => 'full',
            'flex_direction' => 'column',
            'padding' => array('unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true),
            'flex_gap' => array('unit' => 'px', 'size' => 0, 'column' => '0', 'row' => '0', 'isLinked' => true),
            'css_classes' => 'asroc-stack',
        ),
        'elements' => $widgets,
    ));
}

/** Première ouverture dans Elementor : la page est pré-remplie avec ses sections actuelles. */
add_filter('get_post_metadata', function ($value, $post_id, $meta_key, $single) {
    if ($meta_key !== '_elementor_data' || get_post_type($post_id) !== 'page') return $value;
    static $guard = false;
    if ($guard) return $value;
    $guard = true;
    $existing = get_post_meta($post_id, '_elementor_data', true);
    $guard = false;
    if (!empty($existing) && $existing !== '[]') return $value;
    $key = asroc_page_key_for($post_id);
    if (!$key) return $value;
    $json = wp_json_encode(asroc_elementor_default_data($key));
    return $single ? $json : array($json);
}, 10, 4);

/** Traductions anglaises des textes saisis dans les widgets. */
function asroc_t_pair($fr, $en) {
    global $asroc_i18n_extra;
    if (!is_array($asroc_i18n_extra)) $asroc_i18n_extra = array();
    $fr = trim((string) $fr);
    $en = trim((string) $en);
    if ($fr !== '' && $en !== '' && $fr !== $en) $asroc_i18n_extra[$fr] = $en;
}

function asroc_t($fr, $en = '') {
    asroc_t_pair($fr, $en);
    echo esc_html($fr);
}

add_action('wp_footer', function () {
    global $asroc_i18n_extra;
    if (!empty($asroc_i18n_extra)) {
        echo '<script>window.ASROC_I18N=Object.assign(window.ASROC_I18N||{},' . wp_json_encode($asroc_i18n_extra) . ');</script>';
    }
}, 1);

add_action('elementor/elements/categories_registered', function ($manager) {
    foreach (asroc_elementor_registry()['pages'] as $key => $names) {
        $labels = array('accueil' => 'Accueil', 'association' => 'À propos', 'membres' => 'Nos membres', 'filiere' => 'La filière', 'actions' => 'Actions et plaidoyer', 'communication' => 'Actualités', 'publications' => 'Publications', 'contact' => 'Contact', 'adherer' => 'Adhésion');
        $manager->add_category('asroc-' . $key, array('title' => 'ASROC · ' . (isset($labels[$key]) ? $labels[$key] : $key), 'icon' => 'fa fa-plug'));
    }
});

add_action('elementor/widgets/register', function ($widgets_manager) {
    require_once __DIR__ . '/class-section-widget.php';
    require_once __DIR__ . '/widgets.php';
    foreach (asroc_elementor_registry()['widgets'] as $w) {
        $class = 'Asroc_W_' . str_replace('-', '_', substr($w['name'], 6));
        if (class_exists($class)) $widgets_manager->register(new $class());
    }
});

/** Styles : neutralise les marges des conteneurs Elementor autour des sections ASROC. */
add_action('wp_enqueue_scripts', function () {
    if (!did_action('elementor/loaded')) return;
    wp_enqueue_style('asroc-elementor', get_template_directory_uri() . '/css/elementor.css', array(), ASROC_VERSION);
}, 30);
