<?php
/**
 * KandoPanel reports loader.
 * Add ONE line to the theme's functions.php:   require_once get_template_directory() . '/includes/reports/loader.php';
 */
defined('ABSPATH') || exit;

require_once __DIR__ . '/Calendar.php';
require_once __DIR__ . '/Strings.php';
require_once __DIR__ . '/Engine.php';
require_once __DIR__ . '/Range.php';
require_once __DIR__ . '/Report.php';
require_once __DIR__ . '/Admin.php';

\kandopanel\reports\Admin::boot();
