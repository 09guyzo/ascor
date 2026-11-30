<?php
/**
 * Définition des champs de saisie (fiches de contenu et réglages) et fonctions communes d’affichage et de nettoyage.
 * Format d’un champ : array(nom, libellé, type, options). Types : text, textarea, url, media, date, select.
 */
defined('ABSPATH') || exit;

function asroc_bi($name, $label, $type = 'text') {
    return array(array($name, $label, $type), array($name . '_en', $label . ' (anglais)', $type));
}

function asroc_flatten($fields) {
    $out = array();
    foreach ($fields as $f) {
        if (isset($f[0]) && is_array($f[0])) $out = array_merge($out, $f); else $out[] = $f;
    }
    return $out;
}

/** Champs des fiches (types de contenus et pages). */
function asroc_post_fields($post_type) {
    $hero = asroc_flatten(array(
        asroc_bi('hero_surtitre', 'Surtitre'),
        asroc_bi('hero_titre', 'Titre'),
        asroc_bi('hero_texte', 'Texte', 'textarea'),
        array('hero_image', 'Image de fond (facultatif)', 'media'),
    ));
    $all = array(
        'page' => $hero,
        'actualite' => asroc_flatten(array(
            array('titre_en', 'Titre (anglais)', 'text'),
            array('categorie', 'Catégorie', 'select', array('presse' => 'L’ASROC dans la presse', 'institution' => 'Institutions', 'communique' => 'Communiqué officiel de l’ASROC')),
            array('source', 'Source (ex. : Ecofinances, ASROC)', 'text'),
            asroc_bi('resume', 'Résumé (2 lignes)', 'textarea'),
            array('lien', 'Lien vers l’article externe — laisser vide pour publier le texte complet saisi ci-dessus', 'url'),
            array('image', 'Image', 'media'),
            asroc_bi('image_alt', 'Description de l’image'),
            asroc_bi('date_affichee', 'Date affichée (facultatif, ex. « Fév. 2024 »)'),
            array('corps_en', 'Texte complet (anglais) — version anglaise du texte saisi ci-dessus', 'textarea'),
        )),
        'evenement' => asroc_flatten(array(
            array('titre_en', 'Titre (anglais)', 'text'),
            array('date', 'Date de l’événement', 'date'),
            array('lieu', 'Lieu', 'text'),
            asroc_bi('description', 'Description', 'textarea'),
            array('lien', 'Lien (facultatif)', 'url'),
        )),
        'publication' => asroc_flatten(array(
            array('titre_en', 'Titre (anglais)', 'text'),
            array('categorie', 'Catégorie', 'select', array('asroc' => 'Document de l’ASROC', 'officiel' => 'Document officiel', 'rapport' => 'Rapport ou étude')),
            asroc_bi('source', 'Source (ex. : ASROC · 2025)'),
            asroc_bi('description', 'Description', 'textarea'),
            array('fichier', 'Fichier à télécharger (PDF…)', 'media'),
            array('lien', 'Ou lien vers un document en ligne', 'url'),
            array('format', 'Format affiché (ex. : PDF)', 'text'),
        )),
        'membre' => asroc_flatten(array(
            array('nom_court', 'Nom court (carrousel de l’accueil)', 'text'),
            array('logo', 'Logo', 'media'),
            asroc_bi('activite', 'Activité'),
            asroc_bi('description', 'Présentation', 'textarea'),
            array('site', 'Site internet', 'url'),
        )),
    );
    return isset($all[$post_type]) ? $all[$post_type] : array();
}

/** Groupes de la page « Contenus ASROC » : onglet => liste de groupes (clé, libellé, nombre d’emplacements ou null, champs). */
function asroc_option_groups() {
    $slide = asroc_flatten(array(asroc_bi('titre', 'Titre'), asroc_bi('texte', 'Texte', 'textarea'), asroc_bi('bouton', 'Texte du bouton'), array('lien', 'Lien du bouton (ex. : /contact/)', 'url'), array('image', 'Image de fond', 'media'), asroc_bi('image_alt', 'Description de l’image'), asroc_bi('carte_titre', 'Carte – titre'), asroc_bi('carte_texte', 'Carte – texte'), asroc_bi('carte_lien', 'Carte – texte du lien')));
    return array(
        'site' => array('label' => 'Coordonnées et réseaux sociaux', 'groups' => array(
            array('', 'Coordonnées', null, asroc_flatten(array(asroc_bi('nom_complet', 'Nom complet de l’association'), asroc_bi('devise', 'Devise'), array('adresse', 'Adresse postale', 'text'), asroc_bi('ville', 'Ville et pays'), array('telephone', 'Téléphone', 'text'), array('email', 'E-mail de contact', 'text'), array('banniere', 'Image de fond par défaut des en-têtes', 'media')))),
            array('reseaux', 'Réseaux sociaux (laisser vide pour masquer)', null, array(array('facebook', 'Facebook', 'url'), array('linkedin', 'LinkedIn', 'url'), array('x', 'X (Twitter)', 'url'), array('youtube', 'YouTube', 'url'), array('instagram', 'Instagram', 'url'), array('whatsapp', 'WhatsApp (lien wa.me)', 'url'))),
        )),
        'accueil' => array('label' => 'Page d’accueil', 'groups' => array(
            array('slides', 'Diaporama', 3, $slide),
            array('apropos', 'Section « À propos »', null, asroc_flatten(array(asroc_bi('surtitre', 'Surtitre'), asroc_bi('titre', 'Titre'), asroc_bi('paragraphe_1', 'Paragraphe 1', 'textarea'), asroc_bi('paragraphe_2', 'Paragraphe 2', 'textarea'), asroc_bi('citation', 'Citation')))),
            array('apropos_images', 'Section « À propos » – photos', 3, asroc_flatten(array(array('image', 'Photo', 'media'), asroc_bi('alt', 'Description')))),
            array('engager', 'Section « S’impliquer »', null, asroc_flatten(array(asroc_bi('surtitre', 'Surtitre'), asroc_bi('titre', 'Titre'), asroc_bi('texte', 'Texte', 'textarea'), array('image', 'Photo', 'media'), asroc_bi('image_alt', 'Description de la photo')))),
        )),
        'gouvernance' => array('label' => 'Gouvernance', 'groups' => array(
            array('instances', 'Instances de l’organigramme', 6, asroc_flatten(array(array('niveau', 'Position dans l’organigramme', 'select', array('haut' => 'En haut', 'milieu' => 'Au milieu', 'bas' => 'En bas')), asroc_bi('type', 'Type (ex. : Organe de direction)'), asroc_bi('nom', 'Nom de l’instance'), asroc_bi('description', 'Rôle', 'textarea')))),
            array('responsables', 'Responsables', 12, asroc_flatten(array(array('nom', 'Nom', 'text'), asroc_bi('fonction', 'Fonction'), array('photo', 'Photo (facultatif)', 'media')))),
        )),
        'filiere' => array('label' => 'Chiffres clés de la filière', 'groups' => array(
            array('chiffres', 'Chiffres clés', 6, asroc_flatten(array(array('valeur', 'Valeur (ex. : 120 000 t)', 'text'), asroc_bi('libelle', 'Libellé'), array('source', 'Source', 'text')))),
        )),
        'mediatheque' => array('label' => 'Médiathèque', 'groups' => array(
            array('images', 'Photos', 12, asroc_flatten(array(array('image', 'Photo', 'media'), asroc_bi('legende', 'Légende')))),
        )),
    );
}

function asroc_render_field($field, $name, $value) {
    list($key, $label, $type) = $field;
    $id = 'asroc_' . md5($name);
    echo '<p class="asroc-field asroc-field-' . esc_attr($type) . '"><label for="' . esc_attr($id) . '"><strong>' . esc_html($label) . '</strong></label><br>';
    switch ($type) {
        case 'textarea':
            echo '<textarea class="widefat" rows="3" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '">' . esc_textarea($value) . '</textarea>';
            break;
        case 'select':
            echo '<select id="' . esc_attr($id) . '" name="' . esc_attr($name) . '">';
            foreach ($field[3] as $v => $l) echo '<option value="' . esc_attr($v) . '"' . selected($value, $v, false) . '>' . esc_html($l) . '</option>';
            echo '</select>';
            break;
        case 'media':
            echo '<span class="asroc-media-row"><input class="widefat" type="text" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '"> <button type="button" class="button asroc-media" data-target="' . esc_attr($id) . '">Choisir un fichier</button></span>';
            if ($value && preg_match('/\.(jpe?g|png|gif|webp|svg)$/i', $value)) echo '<img class="asroc-thumb" src="' . esc_url(asroc_url($value)) . '" alt="">';
            break;
        case 'date':
            echo '<input type="date" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '">';
            break;
        default:
            echo '<input class="widefat" type="' . ($type === 'url' ? 'text' : 'text') . '" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '">';
    }
    echo '</p>';
}

function asroc_sanitize_value($type, $value, $field = null) {
    $value = is_string($value) ? wp_unslash($value) : '';
    switch ($type) {
        case 'textarea': return sanitize_textarea_field($value);
        case 'url':
        case 'media':
            $value = trim($value);
            return strpos($value, '/') === 0 ? sanitize_text_field($value) : esc_url_raw($value);
        case 'date': return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : '';
        case 'select': return ($field && isset($field[3][$value])) ? $value : '';
        default: return sanitize_text_field($value);
    }
}

/** Scripts de l’administration : sélecteur de médias. */
add_action('admin_enqueue_scripts', function () {
    wp_enqueue_media();
    wp_enqueue_script('asroc-admin', get_template_directory_uri() . '/js/admin.js', array('jquery'), ASROC_VERSION, true);
    wp_add_inline_style('wp-admin', '.asroc-field textarea{min-height:64px}.asroc-media-row{display:flex;gap:6px}.asroc-thumb{display:block;max-width:160px;max-height:90px;margin-top:6px;border-radius:4px}.asroc-slot{border:1px solid #dcdcde;background:#fff;padding:4px 16px 8px;margin:0 0 12px;border-radius:4px}.asroc-slot>summary{cursor:pointer;font-weight:600;padding:8px 0}.asroc-grid{display:grid;grid-template-columns:1fr 1fr;gap:0 24px}@media(max-width:900px){.asroc-grid{grid-template-columns:1fr}}');
});
