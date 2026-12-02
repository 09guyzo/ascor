<?php
/**
 * Thème ASROC : chargement des modules.
 */
defined('ABSPATH') || exit;

define('ASROC_VERSION', '1.2.0');

require_once __DIR__ . '/inc/helpers.php';
require_once __DIR__ . '/inc/fields.php';
require_once __DIR__ . '/inc/content-types.php';
require_once __DIR__ . '/inc/options.php';
require_once __DIR__ . '/inc/data.php';
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/seed.php';
require_once __DIR__ . '/inc/elementor/loader.php';
require_once __DIR__ . '/inc/veille.php';
