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

/** Pages du site manquantes (clés), y compris la page d’accueil. */
function asroc_missing_pages() {
    $missing = array();
    foreach (array_keys(asroc_page_map()) as $key) if (!asroc_page_id($key)) $missing[] = $key;
    $front = (int) get_option('page_on_front');
    if (get_option('show_on_front') !== 'page' || !$front || get_post_status($front) !== 'publish') $missing[] = 'accueil';
    return $missing;
}

/**
 * Filet de sécurité : si le thème a été activé ou mis à jour sans que WordPress ne déclenche l’import
 * (mise à jour par remplacement, activation par l’hébergeur…), l’import se fait à la première visite de l’administration.
 * Seuls les éléments manquants sont créés ; rien n’est écrasé.
 */
add_action('admin_init', function () {
    if (!current_user_can('edit_pages') || wp_doing_ajax()) return;
    if (get_transient('asroc_pages_ok')) return;
    $missing = asroc_missing_pages();
    if (!get_option('asroc_seeded') || $missing) {
        asroc_seed();
        set_transient('asroc_seed_notice', $missing ? $missing : array('tout'), 300);
    }
    set_transient('asroc_pages_ok', 1, HOUR_IN_SECONDS);
});

add_action('admin_notices', function () {
    $done = get_transient('asroc_seed_notice');
    if (!$done) return;
    delete_transient('asroc_seed_notice');
    echo '<div class="notice notice-success is-dismissible"><p><strong>Site ASROC :</strong> les pages, le menu et les contenus manquants ont été créés automatiquement. Le site est prêt.</p></div>';
});

/** Une page modifiée, supprimée ou ajoutée relance la vérification à la prochaine visite de l’administration. */
foreach (array('save_post_page', 'deleted_post', 'trashed_post', 'switch_theme') as $hook) {
    add_action($hook, function () { delete_transient('asroc_pages_ok'); });
}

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
    $home = (int) get_option('page_on_front');
    if (get_option('show_on_front') !== 'page' || !$home || get_post_status($home) !== 'publish') {
        $home = asroc_seed_find('page', 'Accueil');
        if (!$home) $home = wp_insert_post(array('post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Accueil', 'post_name' => 'accueil', 'post_content' => ''));
        update_option('show_on_front', 'page');
        update_option('page_on_front', $home);
    }
    $order = 1;
    foreach ($titles as $key => $title) {
        $id = asroc_page_id($key);
        if (!$id) {
            // Page existante avec la même adresse (créée à la main, autre thème…) : on lui attribue le bon modèle.
            $existing = get_page_by_path($map[$key][1], OBJECT, 'page');
            if ($existing && $existing->post_status === 'publish') {
                update_post_meta($existing->ID, '_wp_page_template', $map[$key][0]);
                $page_ids[$key] = (int) $existing->ID;
                $order++;
                continue;
            }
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

    $first_run = !get_option('asroc_seeded');
    // Réglages généraux (première installation seulement)
    if ($first_run) {
        update_option('blogname', 'ASROC');
        update_option('blogdescription', 'Association des raffineurs des oléagineux du Cameroun');
        update_option('timezone_string', 'Africa/Douala');
        update_option('date_format', 'j F Y');
    }
    if (!get_option('permalink_structure')) update_option('permalink_structure', '/%postname%/');

    // Contenus de la page « Contenus ASROC »
    if (!get_option('asroc_site')) update_option('asroc_site', asroc_sanitize_options('site', array_merge($seed['site'], array('reseaux' => isset($seed['site']['reseaux']) ? $seed['site']['reseaux'] : array()))));
    // Pages d’abord, pour pouvoir convertir les liens de l’ancien site (/contact.html -> /contact/).
    asroc_seed_pages($seed);
    foreach ($seed['accueil']['slides'] as $i => $sl) {
        if (!empty($sl['lien'])) $seed['accueil']['slides'][$i]['lien'] = wp_make_link_relative(asroc_url($sl['lien']));
    }
    if (!get_option('asroc_accueil')) update_option('asroc_accueil', asroc_sanitize_options('accueil', $seed['accueil']));
    if (!get_option('asroc_gouvernance')) update_option('asroc_gouvernance', asroc_sanitize_options('gouvernance', $seed['gouvernance']));
    if (!get_option('asroc_filiere')) update_option('asroc_filiere', asroc_sanitize_options('filiere', $seed['filiere']));
    if (!get_option('asroc_mediatheque')) update_option('asroc_mediatheque', asroc_sanitize_options('mediatheque', $seed['mediatheque']));

    $page_ids = asroc_seed_pages($seed);
    $home = (int) get_option('page_on_front');

    // Actualités (importées seulement si aucune n’existe encore)
    $import = function ($type) use ($first_run) { return $first_run || !wp_count_posts($type)->publish; };
    if ($import('actualite')) foreach ($seed['actualites'] as $a) {
        if (asroc_seed_find('actualite', $a['titre'])) continue;
        $id = wp_insert_post(array('post_type' => 'actualite', 'post_status' => 'publish', 'post_title' => $a['titre'], 'post_name' => preg_replace('/^\d{4}(-\d{2}){0,2}-/', '', $a['slug']), 'post_date' => substr($a['date'], 0, 10) . ' 09:00:00', 'post_content' => isset($a['corps']) ? $a['corps'] : ''));
        if ($id && !is_wp_error($id)) asroc_seed_set_meta($id, $a, asroc_post_fields('actualite'));
    }
    // Agenda
    if ($import('evenement')) foreach ($seed['agenda'] as $e) {
        if (asroc_seed_find('evenement', $e['titre'])) continue;
        $id = wp_insert_post(array('post_type' => 'evenement', 'post_status' => 'publish', 'post_title' => $e['titre']));
        if ($id && !is_wp_error($id)) asroc_seed_set_meta($id, $e, asroc_post_fields('evenement'));
    }
    // Publications et membres
    foreach (array('publication' => 'publications', 'membre' => 'membres') as $type => $key) {
        if (!$import($type)) continue;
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

/** Vide les caches de page courants (hébergeurs et extensions), pour ne pas resservir d’anciennes pages « introuvables ». */
function asroc_purge_caches() {
    if (function_exists('wp_cache_flush')) wp_cache_flush();
    do_action('litespeed_purge_all');                       // LiteSpeed Cache (o2switch, Hostinger…)
    if (function_exists('rocket_clean_domain')) rocket_clean_domain();      // WP Rocket
    if (function_exists('w3tc_flush_all')) w3tc_flush_all();                // W3 Total Cache
    if (function_exists('wp_cache_clear_cache')) wp_cache_clear_cache();    // WP Super Cache
    do_action('sg_cachepress_purge_cache');                 // SiteGround
    if (class_exists('autoptimizeCache')) autoptimizeCache::clearall();
    do_action('breeze_clear_all_cache');                    // Cloudways
}

/** Réparation complète : pages, menu, contenus manquants, règles d’adresses et caches. */
function asroc_repair() {
    delete_transient('asroc_pages_ok');
    asroc_seed();
    flush_rewrite_rules(true);
    asroc_purge_caches();
}

/**
 * Réparation côté site : si un visiteur ouvre l’adresse d’une page du site qui n’existe pas encore
 * (ex. /a-propos/), les pages manquantes sont créées puis la page est rechargée.
 */
add_action('template_redirect', function () {
    if (!is_404() || get_transient('asroc_front_repair')) return;
    $path = trim((string) wp_parse_url(isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '', PHP_URL_PATH), '/'); // phpcs:ignore
    $slugs = array_map(function ($d) { return $d[1]; }, asroc_page_map());
    if (!in_array($path, $slugs, true) || !asroc_missing_pages()) return;
    set_transient('asroc_front_repair', 1, 5 * MINUTE_IN_SECONDS); // une seule tentative toutes les 5 minutes
    asroc_repair();
    nocache_headers();
    wp_safe_redirect(home_url('/' . $path . '/'), 302);
    exit;
});
