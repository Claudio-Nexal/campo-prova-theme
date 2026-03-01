<?php

// Carica l'autoloader di Composer
require_once __DIR__ . '/vendor/autoload.php';

use duncan3dc\Laravel\BladeInstance;

// Carica i file helper per ACF
require_once __DIR__ . '/includes/acf-helpers.php';
require_once __DIR__ . '/includes/acf-blade-directives.php';
require_once __DIR__ . '/includes/acf-helpers-docs.php';
require_once __DIR__ . '/includes/acf-options-pages.php';

// Imposta i percorsi per le viste e per i file cache
$views = get_template_directory() . '/views';
$cache = get_template_directory() . '/cache';

// Istanzia Blade
$blade = new BladeInstance($views, $cache);

/**
 * Helper per rendere le viste Blade
 *
 * @param string $view Il nome della vista (senza estensione)
 * @param array  $data Dati da passare alla vista
 */
function blade_view($view, $data = [])
{
    global $blade;
    
    // Aggiungi automaticamente $acf_data a tutte le view
    if (!isset($data['acf_data'])) {
        $data['acf_data'] = get_acf_post_data_object();
    }
    
    echo $blade->render($view, $data);
}

// Enqueue degli script e stili
function my_theme_assets() {
    // Enqueue di Tailwind
    wp_enqueue_style('tailwind', get_template_directory_uri() . '/dist/css/app.css', [], '1.0');

}
add_action('wp_enqueue_scripts', 'my_theme_assets');

// Supporto per le funzionalità di base
add_action('after_setup_theme', function() {
    add_theme_support('post-thumbnails');
    add_theme_support('title-tag');
    add_theme_support('html5', ['comment-list', 'comment-form', 'search-form', 'gallery', 'caption']);
    
    // Registra i menu
    register_nav_menus([
        'primary' => 'Menu principale',
        'footer' => 'Menu footer'
    ]);
});

// Disabilita la barra di amministrazione sul frontend
add_filter('show_admin_bar', '__return_false');

// Gestione del template di ricerca
add_action('template_redirect', function() {
    if (is_search() && !is_admin()) {
        include get_template_directory() . '/search.php';
        exit();
    }
});

// Salva i gruppi di campi come JSON
add_filter('acf/settings/save_json', function($path) {
    return get_stylesheet_directory() . '/acf-json'; // per tema
    // oppure
    // return plugin_dir_path(__FILE__) . 'acf-json'; // per plugin
});