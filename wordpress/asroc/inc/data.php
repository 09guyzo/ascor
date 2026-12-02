<?php
/**
 * Rassemble tous les contenus modifiables dans un tableau unique ($cms) utilisé par les gabarits.
 */
defined('ABSPATH') || exit;

function asroc_row_empty($row) {
    foreach ((array) $row as $k => $v) if ($k !== 'niveau' && $v !== '' && $v !== null) return false;
    return true;
}

function asroc_option_rows($option, $key) {
    $o = get_option($option, array());
    $rows = isset($o[$key]) && is_array($o[$key]) ? $o[$key] : array();
    return array_values(array_filter($rows, function ($r) { return !asroc_row_empty($r); }));
}

function asroc_meta($id, $names) {
    $out = array();
    foreach ($names as $n) $out[$n] = (string) get_post_meta($id, '_asroc_' . $n, true);
    return $out;
}

function asroc_query($type, $args = array()) {
    return get_posts(array_merge(array('post_type' => $type, 'post_status' => 'publish', 'numberposts' => -1, 'suppress_filters' => false), $args));
}

function asroc_actualite_data($p) {
    $m = asroc_meta($p->ID, array('titre_en', 'categorie', 'source', 'resume', 'resume_en', 'lien', 'image', 'image_alt', 'image_alt_en', 'date_affichee', 'date_affichee_en', 'corps_en'));
    $iso = get_the_date('Y-m-d', $p);
    list($fr, $en) = asroc_dates($iso, $m['date_affichee'], $m['date_affichee_en']);
    return array_merge($m, array(
        'titre' => get_the_title($p), 'date' => $iso, 'date_fr' => $fr, 'date_en' => $en, 'slug' => $p->post_name,
        'categorie' => $m['categorie'] ?: 'presse',
        'url' => $m['lien'] ?: get_permalink($p),
        'corps' => apply_filters('the_content', $p->post_content),
    ));
}

function asroc_cms($current_key = '') {
    static $cms = null;
    if ($cms !== null) return $cms;

    $site = wp_parse_args(get_option('asroc_site', array()), array('nom_complet' => 'Association des raffineurs des oléagineux du Cameroun', 'devise' => '', 'ville' => '', 'adresse' => '', 'telephone' => '', 'email' => '', 'banniere' => '/assets/asroc-banner-magnific.png', 'reseaux' => array()));
    if ($site['banniere'] === '') $site['banniere'] = '/assets/asroc-banner-magnific.png';
    $accueil = get_option('asroc_accueil', array());

    $pages = array();
    foreach (asroc_page_map() as $key => $def) {
        $id = asroc_page_id($key);
        $h = $id ? asroc_meta($id, array('hero_surtitre', 'hero_surtitre_en', 'hero_titre', 'hero_titre_en', 'hero_texte', 'hero_texte_en', 'hero_image')) : array();
        $page = array();
        foreach ($h as $k => $v) $page[substr($k, 5)] = $v;
        if ($id && empty($page['titre'])) $page['titre'] = get_the_title($id);
        $pages[$key] = $page;
    }

    $actualites = array_map('asroc_actualite_data', asroc_query('actualite', array('orderby' => 'date', 'order' => 'DESC')));
    $today = current_time('Y-m-d');
    $agenda = array();
    foreach (asroc_query('evenement') as $p) {
        $m = asroc_meta($p->ID, array('titre_en', 'date', 'lieu', 'description', 'description_en', 'lien'));
        if ($m['date'] && $m['date'] < $today) continue;
        list($fr, $en) = asroc_dates($m['date']);
        $agenda[] = array_merge($m, array('titre' => get_the_title($p), 'date_fr' => $fr, 'date_en' => $en));
    }
    usort($agenda, function ($a, $b) { return strcmp($a['date'], $b['date']); });

    $publications = array();
    foreach (asroc_query('publication', array('orderby' => array('menu_order' => 'ASC', 'title' => 'ASC'))) as $p) {
        $publications[] = array_merge(asroc_meta($p->ID, array('titre_en', 'categorie', 'source', 'source_en', 'description', 'description_en', 'fichier', 'lien', 'format')), array('titre' => get_the_title($p)));
    }
    $membres = array();
    foreach (asroc_query('membre', array('orderby' => array('menu_order' => 'ASC', 'title' => 'ASC'))) as $p) {
        $membres[] = array_merge(asroc_meta($p->ID, array('nom_court', 'logo', 'activite', 'activite_en', 'description', 'description_en', 'site')), array('nom' => get_the_title($p)));
    }

    $cms = array(
        'site' => $site,
        'accueil' => array(
            'slides' => array_map(function ($sl) { $sl['lien'] = asroc_url($sl['lien']); return $sl; }, asroc_option_rows('asroc_accueil', 'slides')),
            'apropos' => isset($accueil['apropos']) ? $accueil['apropos'] : array(),
            'apropos_images' => asroc_option_rows('asroc_accueil', 'apropos_images'),
            'engager' => isset($accueil['engager']) ? $accueil['engager'] : array(),
        ),
        'pages' => $pages,
        'gouvernance' => array('instances' => asroc_option_rows('asroc_gouvernance', 'instances'), 'responsables' => asroc_option_rows('asroc_gouvernance', 'responsables')),
        'filiere' => array('chiffres' => asroc_option_rows('asroc_filiere', 'chiffres')),
        'mediatheque' => array('images' => asroc_option_rows('asroc_mediatheque', 'images')),
        'actualites' => $actualites,
        'actualites_presse' => array_values(array_filter($actualites, function ($a) { return $a['categorie'] !== 'communique'; })),
        'communiques' => array_values(array_filter($actualites, function ($a) { return $a['categorie'] === 'communique'; })),
        'agenda_a_venir' => $agenda,
        'publications' => $publications,
        'membres' => $membres,
    );
    $pairs = asroc_collect_pairs($cms, array());
    foreach (array_merge($actualites, $agenda) as $i) if ($i['date_fr'] && $i['date_en'] && $i['date_fr'] !== $i['date_en']) $pairs[$i['date_fr']] = $i['date_en'];
    $cms['i18n'] = $pairs;
    return $cms;
}

/** Paires français → anglais tirées des champs « _en », pour le sélecteur de langue (js/i18n.js). */
function asroc_collect_pairs($node, $pairs) {
    if (!is_array($node)) return $pairs;
    foreach ($node as $key => $value) {
        if (is_string($key) && substr($key, -3) === '_en' && strpos($key, 'date') !== 0 && is_string($value) && trim($value) !== '') {
            $base = substr($key, 0, -3);
            if (isset($node[$base]) && is_string($node[$base]) && trim($node[$base]) !== '' && trim($node[$base]) !== trim($value)) $pairs[trim($node[$base])] = trim($value);
        } elseif (is_array($value)) {
            $pairs = asroc_collect_pairs($value, $pairs);
        }
    }
    return $pairs;
}
