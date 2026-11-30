<?php
/**
 * Import initial : à la première activation du thème, crée les pages, le menu, les actualités, les membres,
 * les publications et les réglages à partir de inc/seed.json (contenus du site actuel).
 * Rien n’est écrasé si le thème a déjà été initialisé.
 */
defined('ABSPATH') || exit;

add_action('after_switch_theme', function () {
    if (!get_option('asroc_seeded')) asroc_seed();
});

function asroc_seed_set_meta($post_id, $data, $fields) {
    foreach ($fields as $f) {
        $v = isset($data[$f[0]]) ? $data[$f[0]] : '';
        update_post_meta($post_id, '_asroc_' . $f[0], asroc_sanitize_value($f[2], is_scalar($v) ? (string) $v : '', $f));
    }
}

function asroc_seed_find($type, $title) {
    $q = new WP_Query(array('post_type' => $type, 'title' => $title, 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids'));
    return $q->posts ? (int) $q->posts[0] : 0;
}

function asroc_seed_pages($seed) {
    static $done = null;
    if ($done !== null) return $done;
    $titles = array('association' => 'À propos de l’ASROC', 'membres' => 'Nos membres', 'filiere' => 'La filière', 'communication' => 'Actualités et communiqués', 'publications' => 'Publications et documents', 'actions' => 'Actions et plaidoyer', 'contact' => 'Contact', 'adherer' => 'Adhésion');
    $map = asroc_page_map();
    $page_ids = array();
    $home = asroc_seed_find('page', 'Accueil');
    if (!$home) $home = wp_insert_post(array('post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Accueil', 'post_name' => 'accueil', 'post_content' => ''));
    update_option('show_on_front', 'page');
    update_option('page_on_front', $home);
    $order = 1;
    foreach ($titles as $key => $title) {
        $id = asroc_page_id($key);
        if (!$id) {
            $id = wp_insert_post(array('post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $map[$key][1], 'menu_order' => $order, 'post_content' => ''));
            update_post_meta($id, '_wp_page_template', $map[$key][0]);
            $hero = isset($seed['pages'][$key]) ? $seed['pages'][$key] : array();
            $data = array();
            foreach ($hero as $k => $v) $data['hero_' . $k] = $v;
            asroc_seed_set_meta($id, $data, asroc_post_fields('page'));
        }
        $page_ids[$key] = $id;
        $order++;
    }

    return $done = $page_ids;
}

function asroc_seed() {
    $file = get_template_directory() . '/inc/seed.json';
    if (!file_exists($file)) return;
    $seed = json_decode(file_get_contents($file), true); // phpcs:ignore -- fichier local du thème
    if (!is_array($seed)) return;

    // Réglages généraux
    update_option('blogname', 'ASROC');
    update_option('blogdescription', 'Association des raffineurs des oléagineux du Cameroun');
    update_option('timezone_string', 'Africa/Douala');
    update_option('date_format', 'j F Y');
    update_option('permalink_structure', '/%postname%/');

    // Contenus de la page « Contenus ASROC »
    update_option('asroc_site', asroc_sanitize_options('site', array_merge($seed['site'], array('reseaux' => isset($seed['site']['reseaux']) ? $seed['site']['reseaux'] : array()))));
    // Pages d’abord, pour pouvoir convertir les liens de l’ancien site (/contact.html -> /contact/).
    asroc_seed_pages($seed);
    foreach ($seed['accueil']['slides'] as $i => $sl) {
        if (!empty($sl['lien'])) $seed['accueil']['slides'][$i]['lien'] = wp_make_link_relative(asroc_url($sl['lien']));
    }
    update_option('asroc_accueil', asroc_sanitize_options('accueil', $seed['accueil']));
    update_option('asroc_gouvernance', asroc_sanitize_options('gouvernance', $seed['gouvernance']));
    update_option('asroc_filiere', asroc_sanitize_options('filiere', $seed['filiere']));
    update_option('asroc_mediatheque', asroc_sanitize_options('mediatheque', $seed['mediatheque']));

    $page_ids = asroc_seed_pages($seed);
    $home = (int) get_option('page_on_front');

    // Actualités
    foreach ($seed['actualites'] as $a) {
        if (asroc_seed_find('actualite', $a['titre'])) continue;
        $id = wp_insert_post(array('post_type' => 'actualite', 'post_status' => 'publish', 'post_title' => $a['titre'], 'post_name' => preg_replace('/^\d{4}(-\d{2}){0,2}-/', '', $a['slug']), 'post_date' => substr($a['date'], 0, 10) . ' 09:00:00', 'post_content' => isset($a['corps']) ? $a['corps'] : ''));
        if ($id && !is_wp_error($id)) asroc_seed_set_meta($id, $a, asroc_post_fields('actualite'));
    }
    // Agenda
    foreach ($seed['agenda'] as $e) {
        if (asroc_seed_find('evenement', $e['titre'])) continue;
        $id = wp_insert_post(array('post_type' => 'evenement', 'post_status' => 'publish', 'post_title' => $e['titre']));
        if ($id && !is_wp_error($id)) asroc_seed_set_meta($id, $e, asroc_post_fields('evenement'));
    }
    // Publications et membres
    foreach (array('publication' => 'publications', 'membre' => 'membres') as $type => $key) {
        foreach ($seed[$key] as $item) {
            $title = $type === 'membre' ? $item['nom'] : $item['titre'];
            if (asroc_seed_find($type, $title)) continue;
            $id = wp_insert_post(array('post_type' => $type, 'post_status' => 'publish', 'post_title' => $title, 'menu_order' => isset($item['ordre']) ? (int) $item['ordre'] : 0));
            if ($id && !is_wp_error($id)) asroc_seed_set_meta($id, $item, asroc_post_fields($type));
        }
    }

    // Menu principal
    $menu = wp_get_nav_menu_object('Menu principal');
    $menu_id = $menu ? $menu->term_id : wp_create_nav_menu('Menu principal');
    if (!is_wp_error($menu_id) && !wp_get_nav_menu_items($menu_id)) {
        wp_update_nav_menu_item($menu_id, 0, array('menu-item-title' => 'Accueil', 'menu-item-object' => 'page', 'menu-item-object-id' => $home, 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish'));
        $labels = array('association' => 'À propos de l’ASROC', 'membres' => 'Nos membres', 'filiere' => 'La filière', 'communication' => 'Actualités', 'publications' => 'Publications', 'actions' => 'Actions et plaidoyer', 'contact' => 'Contact');
        foreach ($labels as $key => $label) {
            wp_update_nav_menu_item($menu_id, 0, array('menu-item-title' => $label, 'menu-item-object' => 'page', 'menu-item-object-id' => $page_ids[$key], 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish'));
        }
    }
    if (!is_wp_error($menu_id)) {
        $locations = get_theme_mod('nav_menu_locations', array());
        $locations['principal'] = $menu_id;
        set_theme_mod('nav_menu_locations', $locations);
    }

    flush_rewrite_rules();
    update_option('asroc_seeded', ASROC_VERSION);
}
