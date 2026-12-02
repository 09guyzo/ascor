<?php
/**
 * Widget Elementor générique d’une section du site ASROC (définition dans sections.json).
 */
defined('ABSPATH') || exit;

abstract class Asroc_Section_Widget extends \Elementor\Widget_Base {
    /** Nom du widget dans sections.json, défini par chaque classe générée. */
    protected static $asroc_name = '';

    protected function asroc_def() {
        foreach (asroc_elementor_registry()['widgets'] as $w) if ($w['name'] === static::$asroc_name) return $w;
        return array('name' => static::$asroc_name, 'title' => static::$asroc_name, 'page' => '', 'file' => '', 'fields' => array(), 'notes' => array());
    }

    public function get_name() { return static::$asroc_name; }
    public function get_title() { return $this->asroc_def()['title']; }
    public function get_icon() { return 'eicon-section'; }
    public function get_categories() { return array('asroc-' . $this->asroc_def()['page']); }
    public function get_keywords() { return array('asroc', 'section'); }
    public function show_in_panel() { return true; }

    protected function asroc_default($field) {
        $d = isset($field['default']) ? $field['default'] : '';
        if ($field['type'] === 'url' && strpos($d, '/') === 0) return wp_make_link_relative(asroc_url($d));
        return $d;
    }

    protected function register_controls() {
        $def = $this->asroc_def();
        $this->start_controls_section('asroc_contenu', array('label' => 'Contenu', 'tab' => \Elementor\Controls_Manager::TAB_CONTENT));
        if (!empty($def['notes'])) {
            $this->add_control('asroc_note', array('type' => \Elementor\Controls_Manager::RAW_HTML, 'raw' => esc_html(implode(' ', $def['notes'])), 'content_classes' => 'elementor-panel-alert elementor-panel-alert-info'));
        }
        foreach ($def['fields'] as $f) {
            $args = array('label' => $f['label'], 'label_block' => true);
            switch ($f['type']) {
                case 'media':
                    $args['type'] = \Elementor\Controls_Manager::MEDIA;
                    $args['default'] = array('url' => $f['default'] !== '' ? asroc_url($f['default']) : '');
                    break;
                case 'textarea':
                    $args['type'] = \Elementor\Controls_Manager::TEXTAREA;
                    $args['rows'] = 4;
                    $args['default'] = $f['default'];
                    break;
                case 'url':
                    $args['type'] = \Elementor\Controls_Manager::TEXT;
                    $args['default'] = $this->asroc_default($f);
                    break;
                default:
                    $args['type'] = \Elementor\Controls_Manager::TEXT;
                    $args['default'] = $f['default'];
            }
            $this->add_control($f['key'], $args);
        }
        $this->end_controls_section();

        $translatable = array_filter($def['fields'], function ($f) { return array_key_exists('en', $f); });
        if ($translatable) {
            $this->start_controls_section('asroc_anglais', array('label' => 'Version anglaise', 'tab' => \Elementor\Controls_Manager::TAB_CONTENT));
            $this->add_control('asroc_note_en', array('type' => \Elementor\Controls_Manager::RAW_HTML, 'raw' => 'Textes affichés quand le visiteur choisit l’anglais (bouton EN). Laisser vide pour afficher le texte français.', 'content_classes' => 'elementor-panel-alert elementor-panel-alert-info'));
            foreach ($translatable as $f) {
                $this->add_control($f['key'] . '_en', array('label' => str_replace(array('Texte', 'Titre', 'Paragraphe'), array('Texte', 'Titre', 'Paragraphe'), $f['label']) . ' (anglais)', 'label_block' => true, 'type' => $f['type'] === 'textarea' ? \Elementor\Controls_Manager::TEXTAREA : \Elementor\Controls_Manager::TEXT, 'default' => $f['en']));
            }
            $this->end_controls_section();
        }
    }

    protected function render() {
        $def = $this->asroc_def();
        $raw = $this->get_settings_for_display();
        $w = array();
        foreach ($def['fields'] as $f) {
            $k = $f['key'];
            if ($f['type'] === 'media') {
                $w[$k] = isset($raw[$k]['url']) ? $raw[$k]['url'] : ($f['default'] !== '' ? asroc_url($f['default']) : '');
            } else {
                $w[$k] = isset($raw[$k]) ? (string) $raw[$k] : $this->asroc_default($f);
            }
            if (array_key_exists('en', $f)) $w[$k . '_en'] = isset($raw[$k . '_en']) ? (string) $raw[$k . '_en'] : $f['en'];
        }
        $cms = asroc_cms();
        $file = __DIR__ . '/sections/' . basename($def['file']);
        if (file_exists($file)) include $file;
    }
}
