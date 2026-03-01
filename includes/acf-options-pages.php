<?php
/**
 * ========================================
 * PAGINE PRIVATE PER CAMPI GLOBALI ACF
 * ========================================
 * 
 * Questo file crea pagine WordPress private che fungono da contenitori
 * per i campi ACF globali (Header e Footer).
 * 
 * @package Sitename Theme
 * @version 1.0.0
 */

// Previeni l'accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Ottiene o crea una pagina privata per i campi ACF globali
 *
 * @param string $slug Slug della pagina
 * @param string $title Titolo della pagina
 * @return int|false ID della pagina o false in caso di errore
 */
function get_or_create_acf_settings_page($slug, $title) {
    // Cerca se la pagina esiste già
    $page = get_page_by_path($slug, OBJECT, 'page');
    
    if ($page) {
        return $page->ID;
    }
    
    // Crea la pagina se non esiste
    $page_data = [
        'post_title'    => $title,
        'post_name'     => $slug,
        'post_status'   => 'private', // Privata, non visibile nel frontend
        'post_type'     => 'page',
        'post_author'   => 1,
        'post_content'  => 'Questa pagina è utilizzata per gestire i campi ACF globali. Non modificare lo slug o eliminare questa pagina.',
    ];
    
    $page_id = wp_insert_post($page_data);
    
    if (is_wp_error($page_id)) {
        return false;
    }
    
    return $page_id;
}

/**
 * Inizializza le pagine private per i campi ACF globali
 */
function init_acf_settings_pages() {
    // Crea la pagina per Header
    get_or_create_acf_settings_page('acf-header-settings', 'Impostazioni Header (ACF)');
    
    // Crea la pagina per Footer
    get_or_create_acf_settings_page('acf-footer-settings', 'Impostazioni Footer (ACF)');
}

/**
 * Ottiene l'ID della pagina Header
 *
 * @return int|false ID della pagina o false
 */
function get_acf_header_page_id() {
    $page = get_page_by_path('acf-header-settings', OBJECT, 'page');
    return $page ? $page->ID : false;
}

/**
 * Ottiene l'ID della pagina Footer
 *
 * @return int|false ID della pagina o false
 */
function get_acf_footer_page_id() {
    $page = get_page_by_path('acf-footer-settings', OBJECT, 'page');
    return $page ? $page->ID : false;
}

/**
 * Nasconde le pagine di impostazioni dai menu pubblici e dal frontend
 */
function hide_acf_settings_pages($query) {
    if (!is_admin() && $query->is_main_query()) {
        $exclude_ids = [];
        $header_id = get_acf_header_page_id();
        $footer_id = get_acf_footer_page_id();
        
        if ($header_id) {
            $exclude_ids[] = $header_id;
        }
        if ($footer_id) {
            $exclude_ids[] = $footer_id;
        }
        
        if (!empty($exclude_ids)) {
            $query->set('post__not_in', $exclude_ids);
        }
    }
}

/**
 * Previene l'accesso diretto alle pagine di impostazioni dal frontend
 */
function prevent_acf_settings_pages_frontend_access() {
    if (!is_admin()) {
        $header_id = get_acf_header_page_id();
        $footer_id = get_acf_footer_page_id();
        
        if (is_page($header_id) || is_page($footer_id)) {
            wp_redirect(home_url());
            exit;
        }
    }
}

// Inizializza le pagine quando WordPress è pronto
add_action('init', 'init_acf_settings_pages');

// Nascondi le pagine dai menu pubblici
add_action('pre_get_posts', 'hide_acf_settings_pages');

// Previeni l'accesso dal frontend
add_action('template_redirect', 'prevent_acf_settings_pages_frontend_access');

