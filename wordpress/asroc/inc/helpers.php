<?php
/**
 * Fonctions utilitaires utilisées par les gabarits.
 */
defined('ABSPATH') || exit;

/** Adresse d’une ressource : « /assets/… » désigne les images fournies avec le thème. */
function asroc_url($value) {
    $value = is_string($value) ? trim($value) : '';
    if ($value === '') return '';
    if (strpos($value, '/assets/') === 0) return get_template_directory_uri() . $value;
    // Anciennes adresses du site statique (ex. /contact.html#formulaire) -> pages WordPress
    if (preg_match('#^/(index|association|membres|filiere|actions|communication|publications|contact|adherer)\.html(\#.*)?$#', $value, $m)) return asroc_link($m[1]) . (isset($m[2]) ? $m[2] : '');
    return $value;
}

function asroc_default($value, $fallback) {
    return ($value === null || $value === '' || $value === array()) ? $fallback : $value;
}

function asroc_where($items, $key, $value) {
    return array_values(array_filter((array) $items, function ($item) use ($key, $value) {
        return isset($item[$key]) && $item[$key] === $value;
    }));
}

/** Transforme un tableau associatif en liste de paires [clé, valeur] (réseaux sociaux). */
function asroc_pairs($assoc) {
    $out = array();
    foreach ((array) $assoc as $k => $v) $out[] = array($k, $v);
    return $out;
}

function asroc_rs_label($key) {
    $labels = array('facebook' => 'Facebook', 'linkedin' => 'LinkedIn', 'x' => 'X (Twitter)', 'youtube' => 'YouTube', 'instagram' => 'Instagram', 'whatsapp' => 'WhatsApp');
    return isset($labels[$key]) ? $labels[$key] : $key;
}

/** Pages du site : clé => [fichier de modèle, adresse par défaut]. */
function asroc_page_map() {
    return array(
        'association'   => array('templates/a-propos.php', 'a-propos'),
        'membres'       => array('templates/membres.php', 'membres'),
        'filiere'       => array('templates/filiere.php', 'filiere'),
        'actions'       => array('templates/actions.php', 'actions-et-plaidoyer'),
        'communication' => array('templates/actualites.php', 'actualites'),
        'publications'  => array('templates/publications.php', 'publications'),
        'contact'       => array('templates/contact.php', 'contact'),
        'adherer'       => array('templates/adhesion.php', 'adhesion'),
    );
}

/** Identifiant de la page WordPress qui utilise le modèle correspondant à la clé. */
function asroc_page_id($key) {
    static $cache = array();
    if (array_key_exists($key, $cache)) return $cache[$key];
    $map = asroc_page_map();
    if (!isset($map[$key])) return $cache[$key] = 0;
    $pages = get_posts(array('post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 1, 'meta_key' => '_wp_page_template', 'meta_value' => $map[$key][0], 'fields' => 'ids'));
    return $cache[$key] = $pages ? (int) $pages[0] : 0;
}

/** Lien vers une page du site à partir de sa clé (« index » = accueil). */
function asroc_link($key) {
    if ($key === 'index') return home_url('/');
    $id = asroc_page_id($key);
    if ($id) return get_permalink($id);
    $map = asroc_page_map();
    return home_url('/' . (isset($map[$key]) ? $map[$key][1] : $key) . '/');
}

/** Formate une date AAAA-MM-JJ en français et en anglais. */
function asroc_dates($iso, $label = '', $label_en = '') {
    $fr = array('janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.');
    $en = array('Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec');
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) $iso, $m)) return array($label, $label_en ?: $label);
    $d = (int) $m[3]; $mo = (int) $m[2] - 1; $y = $m[1];
    return array($label ?: "$d {$fr[$mo]} $y", $label_en ?: ($label ?: "$d {$en[$mo]} $y"));
}
