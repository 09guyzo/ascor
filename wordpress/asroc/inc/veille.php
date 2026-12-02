<?php
/**
 * Veille presse : recherche automatiquement les articles qui parlent de l’ASROC (Google Actualités, Bing Actualités,
 * flux RSS de médias) et les ajoute aux « Actualités et communiqués » en attente de validation.
 *
 * Pour respecter le droit d’auteur, seuls le titre, la source, la date, un court résumé et le lien vers l’article
 * d’origine sont importés, jamais le texte intégral.
 */
defined('ABSPATH') || exit;

define('ASROC_VEILLE_HOOK', 'asroc_veille_run');

function asroc_veille_defaults() {
    return array(
        'active' => '1',
        'frequence' => 'twicedaily',
        'mots_cles' => "ASROC\nAssociation des raffineurs des oléagineux du Cameroun\nraffineurs des oléagineux",
        'exclusions' => '',
        'sources' => implode("\n", array(
            'https://news.google.com/rss/search?q=%22ASROC%22+OR+%22raffineurs+des+ol%C3%A9agineux%22&hl=fr&gl=CM&ceid=CM:fr',
            'https://www.bing.com/news/search?q=ASROC+Cameroun&format=rss',
            'https://actucameroun.com/feed/',
            'https://ecofinances.net/feed/',
        )),
        'email' => get_option('admin_email'),
    );
}

function asroc_veille_settings() {
    return wp_parse_args(get_option('asroc_veille', array()), asroc_veille_defaults());
}

function asroc_veille_lines($text) {
    return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $text))));
}

/* ------------------------------------------------------------------ */
/* Planification                                                      */
/* ------------------------------------------------------------------ */

add_action('init', function () {
    $s = asroc_veille_settings();
    $next = wp_next_scheduled(ASROC_VEILLE_HOOK);
    if ($s['active'] !== '1') {
        if ($next) wp_clear_scheduled_hook(ASROC_VEILLE_HOOK);
        return;
    }
    $event = $next ? wp_get_scheduled_event(ASROC_VEILLE_HOOK) : null;
    if (!$next || ($event && $event->schedule !== $s['frequence'])) {
        wp_clear_scheduled_hook(ASROC_VEILLE_HOOK);
        wp_schedule_event(time() + 300, $s['frequence'], ASROC_VEILLE_HOOK);
    }
});

add_action('switch_theme', function () { wp_clear_scheduled_hook(ASROC_VEILLE_HOOK); });
add_action(ASROC_VEILLE_HOOK, 'asroc_veille_run');

/* ------------------------------------------------------------------ */
/* Recherche et import                                                */
/* ------------------------------------------------------------------ */

/** Adresse réelle de l’article (les liens Bing Actualités passent par une redirection). */
function asroc_veille_real_url($url) {
    $url = html_entity_decode((string) $url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $parts = wp_parse_url($url);
    if (!empty($parts['host']) && strpos($parts['host'], 'bing.com') !== false && !empty($parts['query'])) {
        parse_str($parts['query'], $q);
        if (!empty($q['url'])) $url = $q['url'];
    }
    // Retire les paramètres de suivi publicitaire (utm_…, fbclid…)
    $url = remove_query_arg(array('utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'fbclid', 'gclid'), $url);
    return esc_url_raw($url);
}

/** Clé de dédoublonnage d’une adresse (sans protocole, www, paramètres de suivi ni barre finale). */
function asroc_veille_key($url) {
    $p = wp_parse_url(strtolower($url));
    if (empty($p['host'])) return md5($url);
    $query = '';
    if (!empty($p['query']) && strpos($p['host'], 'news.google.') === false) {
        parse_str($p['query'], $q);
        foreach (array_keys($q) as $k) if (preg_match('/^(utm_|fbclid|gclid|ref$|c$|tid$|aid$)/', $k)) unset($q[$k]);
        ksort($q);
        $query = http_build_query($q);
    }
    return md5(preg_replace('/^www\./', '', $p['host']) . rtrim(isset($p['path']) ? $p['path'] : '', '/') . ($query ? '?' . $query : ''));
}

function asroc_veille_source_name($item, $url) {
    $tags = $item->get_item_tags('', 'source');
    if (!empty($tags[0]['data'])) return trim($tags[0]['data']);
    $known = array('actucameroun.com' => 'Actu Cameroun', 'ecofinances.net' => 'Ecofinances', 'cameroon-tribune.cm' => 'Cameroon Tribune', 'investiraucameroun.com' => 'Investir au Cameroun', 'journalducameroun.com' => 'Journal du Cameroun', 'minepat.gov.cm' => 'MINEPAT', 'businessincameroon.com' => 'Business in Cameroon', 'stopblablacam.com' => 'Stop Blabla Cam', 'agencecamerounpresse.com' => 'Agence Cameroun Presse');
    $host = preg_replace('/^www\./', '', (string) wp_parse_url($url, PHP_URL_HOST));
    return isset($known[$host]) ? $known[$host] : $host;
}

function asroc_veille_category($url, $source) {
    $host = (string) wp_parse_url($url, PHP_URL_HOST);
    if (preg_match('/(\.gov\.cm$|\.gouv\.|minepat|mincommerce|minader|minmidt|minfi|prc\.cm|spm\.gov)/i', $host . ' ' . $source)) return 'institution';
    return 'presse';
}

function asroc_veille_clean($html, $max = 280) {
    $text = html_entity_decode(wp_strip_all_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = trim(preg_replace('/\s+/u', ' ', $text));
    if (mb_strlen($text) > $max) $text = rtrim(mb_substr($text, 0, mb_strrpos(mb_substr($text, 0, $max), ' ') ?: $max), ' ,;:.') . '…';
    return $text;
}

/** Vrai si le texte mentionne un mot-clé (mot entier, sans tenir compte des majuscules) et aucune exclusion. */
function asroc_veille_matches($text, $keywords, $exclusions) {
    $hit = false;
    foreach ($keywords as $k) {
        if (preg_match('/(?<![\p{L}\p{N}])' . preg_quote($k, '/') . '(?![\p{L}\p{N}])/iu', $text)) { $hit = true; break; }
    }
    if (!$hit) return false;
    foreach ($exclusions as $x) if (stripos($text, $x) !== false) return false;
    return true;
}

/** Lance la veille : renvoie le compte rendu (articles trouvés, importés, erreurs par source). */
function asroc_veille_run() {
    if (!function_exists('fetch_feed')) require_once ABSPATH . WPINC . '/feed.php';
    $s = asroc_veille_settings();
    $keywords = asroc_veille_lines($s['mots_cles']);
    $exclusions = asroc_veille_lines($s['exclusions']);
    $seen = get_option('asroc_veille_seen', array());
    if (!is_array($seen)) $seen = array();

    // Articles déjà présents sur le site (y compris en attente ou à la corbeille) : jamais réimportés.
    foreach (get_posts(array('post_type' => 'actualite', 'post_status' => array('publish', 'pending', 'draft', 'future', 'private', 'trash'), 'numberposts' => -1, 'fields' => 'ids')) as $id) {
        $lien = get_post_meta($id, '_asroc_lien', true);
        if ($lien) $seen[asroc_veille_key($lien)] = 1;
        $seen['t:' . md5(sanitize_title(get_the_title($id)))] = 1;
    }

    $report = array('date' => current_time('mysql'), 'trouves' => 0, 'importes' => 0, 'sources' => array(), 'nouveaux' => array());
    add_filter('wp_feed_cache_transient_lifetime', 'asroc_veille_cache_lifetime');
    foreach (asroc_veille_lines($s['sources']) as $feed_url) {
        $feed = fetch_feed($feed_url);
        if (is_wp_error($feed)) {
            $report['sources'][$feed_url] = 'Erreur : ' . $feed->get_error_message();
            continue;
        }
        $count = 0;
        foreach ($feed->get_items(0, 50) as $item) {
            $url = asroc_veille_real_url($item->get_permalink());
            $source = asroc_veille_source_name($item, $url);
            $title = asroc_veille_clean($item->get_title(), 300);
            $title = preg_replace('/\s+[-–—|]\s+' . preg_quote($source, '/') . '$/u', '', $title); // « Titre - Source » (Google Actualités)
            $summary = asroc_veille_clean($item->get_description());
            // Google Actualités ne fournit que « titre + source » : ce n’est pas un résumé.
            $bare = trim(preg_replace('/\s*' . preg_quote($source, '/') . '\s*$/u', '', $summary));
            if ($bare === '' || stripos($title, mb_substr($bare, 0, 40)) === 0 || stripos($bare, $title) === 0) $summary = '';
            if (!$url || !$title || !asroc_veille_matches($title . ' ' . $summary, $keywords, $exclusions)) continue;
            $report['trouves']++;
            $key = asroc_veille_key($url);
            $tkey = 't:' . md5(sanitize_title($title));
            if (isset($seen[$key]) || isset($seen[$tkey])) continue;
            $seen[$key] = 1;
            $seen[$tkey] = 1;
            // Date de parution de l’article (conservée lors de la publication)
            $gmt = $item->get_gmdate('Y-m-d H:i:s') ?: current_time('mysql', true);
            $date = get_date_from_gmt($gmt);
            $id = wp_insert_post(array(
                'post_type' => 'actualite',
                'post_status' => 'pending', // en attente de validation par un responsable
                'post_title' => $title,
                'post_date' => $date,
                'post_date_gmt' => $gmt,
                'post_content' => '',
            ), true);
            if (is_wp_error($id)) continue;
            $meta = array('categorie' => asroc_veille_category($url, $source), 'source' => $source, 'resume' => $summary, 'lien' => $url);
            foreach ($meta as $k => $v) update_post_meta($id, '_asroc_' . $k, $v);
            update_post_meta($id, '_asroc_veille', $feed_url);
            $report['importes']++;
            $report['nouveaux'][] = $title;
            $count++;
        }
        $report['sources'][$feed_url] = sprintf('%d article(s) ajouté(s)', $count);
    }
    remove_filter('wp_feed_cache_transient_lifetime', 'asroc_veille_cache_lifetime');
    if (count($seen) > 3000) $seen = array_slice($seen, -3000, null, true);
    update_option('asroc_veille_seen', $seen, false);
    update_option('asroc_veille_log', $report, false);

    if ($report['importes'] && is_email($s['email'])) {
        $list = implode("\n", array_map(function ($t) { return '• ' . $t; }, $report['nouveaux']));
        wp_mail($s['email'], sprintf('[ASROC] %d article(s) trouvé(s) par la veille presse', $report['importes']),
            "La veille presse a trouvé de nouveaux articles qui parlent de l’ASROC :\n\n" . $list .
            "\n\nIls attendent votre validation avant publication :\n" . admin_url('edit.php?post_type=actualite&post_status=pending'));
    }
    return $report;
}

function asroc_veille_cache_lifetime() { return HOUR_IN_SECONDS; }

/* ------------------------------------------------------------------ */
/* Administration                                                     */
/* ------------------------------------------------------------------ */

add_action('admin_menu', function () {
    add_submenu_page('edit.php?post_type=actualite', 'Veille presse', 'Veille presse', 'edit_others_posts', 'asroc-veille', 'asroc_veille_page');
    // Nombre d’articles en attente de validation, à côté du menu
    global $menu;
    $pending = (int) wp_count_posts('actualite')->pending;
    if ($pending && is_array($menu)) {
        foreach ($menu as $i => $m) {
            if (isset($m[2]) && $m[2] === 'edit.php?post_type=actualite') $menu[$i][0] .= ' <span class="awaiting-mod">' . $pending . '</span>';
        }
    }
});

function asroc_veille_page() {
    if (!current_user_can('edit_others_posts')) return;
    $s = asroc_veille_settings();
    if (isset($_POST['asroc_veille_save']) && check_admin_referer('asroc_veille')) {
        $in = wp_unslash($_POST); // phpcs:ignore -- nettoyé ci-dessous
        $s = array(
            'active' => empty($in['active']) ? '0' : '1',
            'frequence' => in_array($in['frequence'] ?? '', array('hourly', 'twicedaily', 'daily'), true) ? $in['frequence'] : 'twicedaily',
            'mots_cles' => sanitize_textarea_field($in['mots_cles'] ?? ''),
            'exclusions' => sanitize_textarea_field($in['exclusions'] ?? ''),
            'sources' => implode("\n", array_filter(array_map('esc_url_raw', asroc_veille_lines($in['sources'] ?? '')))),
            'email' => sanitize_email($in['email'] ?? ''),
        );
        update_option('asroc_veille', $s);
        wp_clear_scheduled_hook(ASROC_VEILLE_HOOK);
        echo '<div class="notice notice-success"><p>Réglages enregistrés.</p></div>';
    }
    if (isset($_POST['asroc_veille_now']) && check_admin_referer('asroc_veille')) {
        $r = asroc_veille_run();
        echo '<div class="notice notice-success"><p>Veille effectuée : ' . (int) $r['trouves'] . ' article(s) mentionnant l’ASROC trouvé(s), dont <strong>' . (int) $r['importes'] . ' nouveau(x)</strong> ajouté(s) en attente de validation.</p></div>';
    }
    $log = get_option('asroc_veille_log');
    $pending = (int) wp_count_posts('actualite')->pending;
    ?>
    <div class="wrap"><h1>Veille presse</h1>
    <p>La veille recherche automatiquement les articles qui parlent de l’ASROC et les ajoute à <strong>Actualités et communiqués</strong>, rubrique « L’ASROC dans la presse » (ou « Institutions » pour les sites officiels), <strong>en attente de validation</strong>. Seuls le titre, la source, la date, un court résumé et le lien vers l’article d’origine sont repris, pour respecter le droit d’auteur.</p>
    <?php if ($pending) : ?><div class="notice notice-warning inline"><p><strong><?php echo (int) $pending; ?> article(s) attendent votre validation.</strong> <a href="<?php echo esc_url(admin_url('edit.php?post_type=actualite&post_status=pending')); ?>">Les voir</a> — ouvrir un article, vérifier la catégorie et le résumé, puis cliquer sur « Publier ». Un article non pertinent peut être mis à la corbeille : il ne sera pas réimporté.</p></div><?php endif; ?>
    <form method="post"><?php wp_nonce_field('asroc_veille'); ?>
    <table class="form-table" role="presentation">
    <tr><th>Veille automatique</th><td><label><input type="checkbox" name="active" value="1" <?php checked($s['active'], '1'); ?>> Activée</label>
      <select name="frequence"><?php foreach (array('hourly' => 'Toutes les heures', 'twicedaily' => 'Deux fois par jour', 'daily' => 'Une fois par jour') as $v => $l) echo '<option value="' . esc_attr($v) . '"' . selected($s['frequence'], $v, false) . '>' . esc_html($l) . '</option>'; ?></select>
      <p class="description">Prochaine recherche : <?php $n = wp_next_scheduled(ASROC_VEILLE_HOOK); echo $n ? esc_html(wp_date('j F Y à H:i', $n)) : '—'; ?></p></td></tr>
    <tr><th><label for="mots_cles">Mots-clés</label></th><td><textarea class="large-text" rows="4" id="mots_cles" name="mots_cles"><?php echo esc_textarea($s['mots_cles']); ?></textarea><p class="description">Un par ligne. Un article est retenu si son titre ou son résumé contient l’un d’eux.</p></td></tr>
    <tr><th><label for="exclusions">Exclusions</label></th><td><textarea class="large-text" rows="3" id="exclusions" name="exclusions"><?php echo esc_textarea($s['exclusions']); ?></textarea><p class="description">Un par ligne. Un article contenant l’un de ces termes est ignoré (utile si un autre organisme porte le sigle ASROC).</p></td></tr>
    <tr><th><label for="sources">Sources</label></th><td><textarea class="large-text code" rows="6" id="sources" name="sources"><?php echo esc_textarea($s['sources']); ?></textarea><p class="description">Adresses de flux RSS, une par ligne : recherches Google Actualités et Bing Actualités, et flux des médias (souvent <code>https://site/feed/</code>).</p></td></tr>
    <tr><th><label for="email">E-mail d’alerte</label></th><td><input class="regular-text" type="email" id="email" name="email" value="<?php echo esc_attr($s['email']); ?>"><p class="description">Reçoit un message quand de nouveaux articles attendent une validation. Laisser vide pour ne pas être prévenu.</p></td></tr>
    </table>
    <p><?php submit_button('Enregistrer les réglages', 'primary', 'asroc_veille_save', false); ?> <?php submit_button('Lancer la veille maintenant', 'secondary', 'asroc_veille_now', false); ?></p>
    </form>
    <?php if ($log) : ?>
    <h2>Dernière recherche : <?php echo esc_html(mysql2date('j F Y à H:i', $log['date'])); ?></h2>
    <p><?php echo (int) $log['trouves']; ?> article(s) mentionnant l’ASROC, <?php echo (int) $log['importes']; ?> nouveau(x).</p>
    <table class="widefat striped" style="max-width:1000px"><thead><tr><th>Source</th><th>Résultat</th></tr></thead><tbody>
    <?php foreach ($log['sources'] as $src => $res) echo '<tr><td style="word-break:break-all">' . esc_html($src) . '</td><td>' . esc_html($res) . '</td></tr>'; ?>
    </tbody></table>
    <?php endif; ?>
    </div>
    <?php
}

/** Repère les articles trouvés par la veille dans la liste des actualités. */
add_filter('display_post_states', function ($states, $post) {
    if ($post->post_type === 'actualite' && get_post_meta($post->ID, '_asroc_veille', true)) $states['asroc_veille'] = 'Veille presse';
    return $states;
}, 10, 2);

add_action('admin_notices', function () {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || $screen->id !== 'edit-actualite' || !current_user_can('edit_others_posts')) return;
    $pending = (int) wp_count_posts('actualite')->pending;
    if ($pending && (!isset($_GET['post_status']) || $_GET['post_status'] !== 'pending')) { // phpcs:ignore
        echo '<div class="notice notice-info"><p><strong>' . $pending . ' article(s) trouvé(s) par la veille presse attendent votre validation.</strong> <a href="' . esc_url(admin_url('edit.php?post_type=actualite&post_status=pending')) . '">Les voir</a></p></div>';
    }
});
