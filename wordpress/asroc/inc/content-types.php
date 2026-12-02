<?php
/**
 * Types de contenus : actualités, agenda, publications, membres ; champs complémentaires des fiches et des pages.
 */
defined('ABSPATH') || exit;

add_action('init', function () {
    $types = array(
        'actualite' => array('Actualités et communiqués', 'Actualité', 'dashicons-megaphone', array('title', 'editor', 'revisions', 'author'), 'actualite', 5),
        'evenement' => array('Agenda', 'Événement', 'dashicons-calendar-alt', array('title', 'revisions'), false, 6),
        'publication' => array('Publications', 'Publication', 'dashicons-media-document', array('title', 'page-attributes', 'revisions'), false, 7),
        'membre' => array('Membres', 'Membre', 'dashicons-groups', array('title', 'page-attributes', 'revisions'), false, 8),
    );
    foreach ($types as $type => $t) {
        list($plural, $singular, $icon, $supports, $slug, $pos) = $t;
        register_post_type($type, array(
            'labels' => array(
                'name' => $plural, 'singular_name' => $singular, 'menu_name' => $plural,
                'add_new' => 'Ajouter', 'add_new_item' => 'Ajouter : ' . $singular, 'edit_item' => 'Modifier : ' . $singular,
                'new_item' => 'Nouveau', 'view_item' => 'Voir', 'search_items' => 'Rechercher', 'not_found' => 'Aucun élément', 'all_items' => 'Tous',
            ),
            'public' => (bool) $slug,
            'publicly_queryable' => (bool) $slug,
            'show_ui' => true,
            'show_in_rest' => true,
            'has_archive' => false,
            'rewrite' => $slug ? array('slug' => $slug, 'with_front' => false) : false,
            'menu_icon' => $icon,
            'menu_position' => $pos,
            'supports' => $supports,
        ));
    }
});

/** Éditeur classique : les champs ASROC s’affichent directement sous le texte, plus simple pour les rédacteurs. */
add_filter('use_block_editor_for_post_type', function ($use, $type) {
    return in_array($type, array('page', 'actualite', 'evenement', 'publication', 'membre'), true) ? false : $use;
}, 10, 2);

add_filter('enter_title_here', function ($text, $post) {
    $labels = array('actualite' => 'Titre de l’actualité (français)', 'evenement' => 'Titre de l’événement (français)', 'publication' => 'Titre du document (français)', 'membre' => 'Nom de l’entreprise');
    return isset($labels[$post->post_type]) ? $labels[$post->post_type] : $text;
}, 10, 2);

add_action('add_meta_boxes', function () {
    foreach (array('actualite' => 'Informations de l’actualité', 'evenement' => 'Informations de l’événement', 'publication' => 'Informations du document', 'membre' => 'Informations du membre', 'page' => 'En-tête de la page') as $type => $title) {
        add_meta_box('asroc_fields', $title, 'asroc_meta_box', $type, 'normal', 'high');
    }
});

function asroc_meta_box($post) {
    wp_nonce_field('asroc_save_fields', 'asroc_fields_nonce');
    if ($post->post_type === 'page' && get_post_meta($post->ID, '_elementor_edit_mode', true) === 'builder') {
        echo '<div class="notice notice-warning inline"><p><strong>Cette page est construite avec Elementor.</strong> Son en-tête et ses textes se modifient dans Elementor (bouton « Modifier avec Elementor ») ; les champs ci-dessous ne sont plus utilisés.</p></div>';
    }
    if ($post->post_type === 'page') {
        echo '<p class="description">Texte affiché en haut de la page. Les champs « (anglais) » alimentent la version anglaise du site.</p>';
    } elseif ($post->post_type === 'actualite') {
        echo '<p class="description">La date de l’actualité est la date de publication (encadré « Publier »). Les champs « (anglais) » alimentent la version anglaise du site.</p>';
    } elseif ($post->post_type === 'membre' || $post->post_type === 'publication') {
        echo '<p class="description">L’ordre d’affichage se règle dans l’encadré « Attributs » (champ « Ordre »).</p>';
    }
    echo '<div class="asroc-grid">';
    foreach (asroc_post_fields($post->post_type) as $field) {
        asroc_render_field($field, 'asroc[' . $field[0] . ']', get_post_meta($post->ID, '_asroc_' . $field[0], true));
    }
    echo '</div>';
}

add_action('save_post', function ($post_id, $post) {
    if (!isset($_POST['asroc_fields_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['asroc_fields_nonce'])), 'asroc_save_fields')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;
    $input = isset($_POST['asroc']) && is_array($_POST['asroc']) ? $_POST['asroc'] : array(); // phpcs:ignore -- nettoyé champ par champ
    foreach (asroc_post_fields($post->post_type) as $field) {
        $value = asroc_sanitize_value($field[2], isset($input[$field[0]]) ? $input[$field[0]] : '', $field);
        update_post_meta($post_id, '_asroc_' . $field[0], $value);
    }
}, 10, 2);

/** Colonnes utiles dans les listes de l’administration. */
add_filter('manage_evenement_posts_columns', function ($c) { $c['asroc_date'] = 'Date de l’événement'; return $c; });
add_action('manage_evenement_posts_custom_column', function ($col, $id) { if ($col === 'asroc_date') echo esc_html(get_post_meta($id, '_asroc_date', true)); }, 10, 2);
add_filter('manage_actualite_posts_columns', function ($c) { $c['asroc_cat'] = 'Catégorie'; return $c; });
add_action('manage_actualite_posts_custom_column', function ($col, $id) {
    if ($col !== 'asroc_cat') return;
    $labels = array('presse' => 'Presse', 'institution' => 'Institutions', 'communique' => 'Communiqué');
    $v = get_post_meta($id, '_asroc_categorie', true);
    echo esc_html(isset($labels[$v]) ? $labels[$v] : $v);
}, 10, 2);

/** Administration simplifiée : le site n’utilise ni les articles de blog ni les commentaires. */
add_action('admin_menu', function () {
    remove_menu_page('edit.php');
    remove_menu_page('edit-comments.php');
});
add_action('admin_bar_menu', function ($bar) { $bar->remove_node('comments'); $bar->remove_node('new-post'); }, 999);
add_filter('comments_open', '__return_false');
