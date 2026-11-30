<?php
/**
 * Page d’administration « Contenus ASROC » : coordonnées, accueil, gouvernance, chiffres clés, médiathèque.
 * Accessible aux rôles Éditeur et Administrateur.
 */
defined('ABSPATH') || exit;

define('ASROC_OPTIONS_CAP', 'edit_others_posts');

add_action('admin_menu', function () {
    add_menu_page('Contenus ASROC', 'Contenus ASROC', ASROC_OPTIONS_CAP, 'asroc-contenus', 'asroc_options_page', 'dashicons-admin-site-alt3', 4);
});

add_action('admin_init', function () {
    foreach (array_keys(asroc_option_groups()) as $tab) {
        register_setting('asroc_' . $tab, 'asroc_' . $tab, array('sanitize_callback' => function ($input) use ($tab) { return asroc_sanitize_options($tab, $input); }));
        add_filter('option_page_capability_asroc_' . $tab, function () { return ASROC_OPTIONS_CAP; });
    }
});

function asroc_sanitize_options($tab, $input) {
    $tabs = asroc_option_groups();
    $input = is_array($input) ? $input : array();
    $out = array();
    foreach ($tabs[$tab]['groups'] as $group) {
        list($key, , $count, $fields) = $group;
        if ($count) {
            $rows = isset($input[$key]) && is_array($input[$key]) ? $input[$key] : array();
            $out[$key] = array();
            for ($i = 0; $i < $count; $i++) {
                $row = array();
                foreach ($fields as $f) $row[$f[0]] = asroc_sanitize_value($f[2], isset($rows[$i][$f[0]]) ? $rows[$i][$f[0]] : '', $f);
                $out[$key][] = $row;
            }
        } else {
            $src = $key === '' ? $input : (isset($input[$key]) && is_array($input[$key]) ? $input[$key] : array());
            $vals = array();
            foreach ($fields as $f) $vals[$f[0]] = asroc_sanitize_value($f[2], isset($src[$f[0]]) ? $src[$f[0]] : '', $f);
            if ($key === '') $out = array_merge($out, $vals); else $out[$key] = $vals;
        }
    }
    return $out;
}

function asroc_options_page() {
    if (!current_user_can(ASROC_OPTIONS_CAP)) return;
    $tabs = asroc_option_groups();
    if (isset($_GET['tab']) && $_GET['tab'] === 'diagnostic') { asroc_diagnostic_page($tabs); return; } // phpcs:ignore
    $current = isset($_GET['tab']) && isset($tabs[$_GET['tab']]) ? sanitize_key($_GET['tab']) : 'site'; // phpcs:ignore
    $option = 'asroc_' . $current;
    $values = get_option($option, array());
    echo '<div class="wrap"><h1>Contenus ASROC</h1><p>Les champs « (anglais) » alimentent la version anglaise du site. Les emplacements laissés vides ne sont pas affichés.</p><nav class="nav-tab-wrapper">';
    foreach ($tabs as $k => $t) echo '<a class="nav-tab' . ($k === $current ? ' nav-tab-active' : '') . '" href="' . esc_url(admin_url('admin.php?page=asroc-contenus&tab=' . $k)) . '">' . esc_html($t['label']) . '</a>';
    echo '<a class="nav-tab" href="' . esc_url(admin_url('admin.php?page=asroc-contenus&tab=diagnostic')) . '">Diagnostic</a>';
    echo '</nav>';
    if ($current === 'accueil' && get_post_meta((int) get_option('page_on_front'), '_elementor_edit_mode', true) === 'builder') {
        echo '<div class="notice notice-warning inline"><p><strong>La page d’accueil est construite avec Elementor.</strong> Ses textes (sections « À propos » et « S’impliquer ») se modifient dans Elementor. Le diaporama et les photos « À propos » restent gérés ici.</p></div>';
    }
    echo '<form method="post" action="options.php">';
    settings_fields($option);
    foreach ($tabs[$current]['groups'] as $group) {
        list($key, $label, $count, $fields) = $group;
        echo '<h2>' . esc_html($label) . '</h2>';
        if ($count) {
            $rows = isset($values[$key]) && is_array($values[$key]) ? $values[$key] : array();
            for ($i = 0; $i < $count; $i++) {
                $row = isset($rows[$i]) ? $rows[$i] : array();
                $first = '';
                foreach ($fields as $f) { if ($f[2] !== 'select' && $f[2] !== 'media' && !empty($row[$f[0]])) { $first = $row[$f[0]]; break; } }
                echo '<details class="asroc-slot"' . ($i === 0 ? ' open' : '') . '><summary>' . esc_html($label) . ' — n° ' . ($i + 1) . ($first ? ' : ' . esc_html(wp_trim_words($first, 8)) : ' (vide)') . '</summary><div class="asroc-grid">';
                foreach ($fields as $f) asroc_render_field($f, $option . '[' . $key . '][' . $i . '][' . $f[0] . ']', isset($row[$f[0]]) ? $row[$f[0]] : '');
                echo '</div></details>';
            }
        } else {
            $src = $key === '' ? $values : (isset($values[$key]) ? $values[$key] : array());
            echo '<div class="asroc-slot"><div class="asroc-grid">';
            foreach ($fields as $f) asroc_render_field($f, $option . ($key === '' ? '' : '[' . $key . ']') . '[' . $f[0] . ']', isset($src[$f[0]]) ? $src[$f[0]] : '');
            echo '</div></div>';
        }
    }
    submit_button('Enregistrer');
    echo '</form></div>';
}

/** Onglet « Diagnostic » : état des pages du site et réparation en un clic. */
function asroc_diagnostic_page($tabs) {
    if (isset($_POST['asroc_repair']) && check_admin_referer('asroc_repair')) {
        asroc_repair();
        echo '<div class="notice notice-success"><p>Réparation effectuée : pages, menu, règles d’adresses et caches mis à jour.</p></div>';
    }
    echo '<div class="wrap"><h1>Contenus ASROC</h1><nav class="nav-tab-wrapper">';
    foreach ($tabs as $k => $t) echo '<a class="nav-tab" href="' . esc_url(admin_url('admin.php?page=asroc-contenus&tab=' . $k)) . '">' . esc_html($t['label']) . '</a>';
    echo '<a class="nav-tab nav-tab-active" href="#">Diagnostic</a></nav>';
    echo '<p>Version du thème ASROC : <strong>' . esc_html(ASROC_VERSION) . '</strong> · Structure des adresses : <code>' . esc_html(get_option('permalink_structure') ?: 'simple (?page_id=…)') . '</code> · Page d’accueil : ' . (get_option('show_on_front') === 'page' && get_option('page_on_front') ? 'OK' : '<strong>non définie</strong>') . '</p>';
    echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>Page</th><th>État</th><th>Adresse</th></tr></thead><tbody>';
    $labels = array('association' => 'À propos de l’ASROC', 'membres' => 'Nos membres', 'filiere' => 'La filière', 'actions' => 'Actions et plaidoyer', 'communication' => 'Actualités et communiqués', 'publications' => 'Publications et documents', 'contact' => 'Contact', 'adherer' => 'Adhésion');
    foreach ($labels as $key => $label) {
        $id = asroc_page_id($key);
        echo '<tr><td>' . esc_html($label) . '</td><td>' . ($id ? '<span style="color:#008a20;font-weight:600">● OK</span>' : '<span style="color:#d63638;font-weight:600">● Manquante</span>') . '</td><td>' . ($id ? '<a href="' . esc_url(get_permalink($id)) . '" target="_blank">' . esc_html(get_permalink($id)) . '</a>' : '—') . '</td></tr>';
    }
    echo '</tbody></table><form method="post" style="margin-top:16px">';
    wp_nonce_field('asroc_repair');
    echo '<p>Le bouton ci-dessous crée les pages et le menu manquants (sans dupliquer ni écraser les contenus), régénère les règles d’adresses et vide les caches.</p>';
    submit_button('Réparer maintenant', 'primary', 'asroc_repair');
    echo '</form></div>';
}
