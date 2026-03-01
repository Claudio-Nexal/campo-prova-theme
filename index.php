<?php
/**
 * The main template file
 * Fallback per quando non ci sono template specifici
 */

// Se siamo sulla homepage, usa il template home
if (is_front_page() || is_home()) {
    blade_view('pages.home');
    return;
}

// Per altre pagine, usa un template generico
blade_view('pages.index');
