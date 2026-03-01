<?php
/**
 * ========================================
 * ESEMPI DI UTILIZZO DEL NUOVO SISTEMA ACF
 * ========================================
 * 
 * Questo file contiene esempi pratici di come utilizzare
 * il nuovo sistema ACF basato sui post_id.
 * 
 * @package Sitename Theme
 * @version 1.0.0
 */

// Previeni l'accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

/**
 * ESEMPIO 1: Utilizzo base con post_id
 */
function example_basic_usage() {
    $post_id = 123; // ID di una pagina specifica
    
    // Ottieni tutti i dati ACF formattati
    $acf_data = get_acf_post_data($post_id);
    
    // Accedi ai campi direttamente
    echo $acf_data['header']['title'] ?? 'Titolo non trovato';
    echo $acf_data['header']['background_image'] ?? '';
    
    // Oppure usa le funzioni helper
    echo get_acf_section_field('header', 'title', $post_id, 'Titolo di default');
}

/**
 * ESEMPIO 2: Utilizzo nei template Blade
 */
function example_blade_usage() {
    // Nel template Blade puoi usare:
    
    /*
    {{-- Ottieni tutti i dati ACF del post corrente --}}
    @acfdata()
    
    {{-- Accedi ai dati --}}
    <h1>{{ $acf_data['header']['title'] ?? 'Titolo di default' }}</h1>
    <img src="{{ $acf_data['header']['background_image'] ?? '' }}" alt="">
    
    {{-- Oppure usa le direttive specifiche --}}
    @acfsectionfield('header', 'title', 'Titolo di default')
    
    {{-- Sezioni numerate --}}
    @hasacfnumberedsection(1)
        <div class="section-1">
            @acfnumberedsectionfield(1, 'title')
            @acfnumberedsectionfield(1, 'content')
        </div>
    @endhasacfnumberedsection
    
    {{-- Debug (solo per sviluppo) --}}
    @acfdebug()
    */
}

/**
 * ESEMPIO 3: Gestione delle immagini
 */
function example_image_handling() {
    $post_id = 123;
    
    // Le immagini vengono automaticamente processate
    $acf_data = get_acf_post_data($post_id);
    
    // Se hai un campo 'header_background_image', otterrai automaticamente l'URL
    $background_url = $acf_data['header']['background_image'] ?? '';
    
    // Oppure usa le funzioni specifiche per le immagini
    $image_url = get_acf_image_url('header_background_image', $post_id, 'large');
    $image_html = get_acf_image('header_background_image', $post_id, 'large', [
        'class' => 'hero-image',
        'alt' => 'Immagine di sfondo'
    ]);
}

/**
 * ESEMPIO 4: Gestione delle sezioni numerate
 */
function example_numbered_sections() {
    $post_id = 123;
    
    // Ottieni una sezione numerata specifica
    $section_1 = get_acf_numbered_section(1, $post_id);
    
    if (!empty($section_1)) {
        echo '<div class="section-1">';
        echo '<h2>' . ($section_1['title'] ?? '') . '</h2>';
        echo '<p>' . ($section_1['content'] ?? '') . '</p>';
        echo '</div>';
    }
    
    // Oppure ottieni un campo specifico
    $section_title = get_acf_numbered_section_field(1, 'title', $post_id, 'Titolo di default');
}

/**
 * ESEMPIO 5: Gestione dei campi di testo con HTML
 */
function example_text_fields() {
    $post_id = 123;
    
    $acf_data = get_acf_post_data($post_id);
    
    // I campi che terminano con '_text' mantengono i tag HTML e convertono \n in <br>
    $formatted_content = $acf_data['content']['description_text'] ?? '';
    
    // Questo sarà già formattato con <br> per i ritorni a capo
    echo $formatted_content;
}

/**
 * ESEMPIO 6: Debug e sviluppo
 */
function example_debug_usage() {
    $post_id = 123;
    
    // Visualizza tutti i dati ACF formattati per debug
    echo render_formatted_array_as_html(get_acf_post_data($post_id));
    
    // Oppure nel template Blade:
    // @acfdebug($post_id)
}

/**
 * ESEMPIO 7: Utilizzo con loop di post
 */
function example_post_loop() {
    $posts = get_posts(['numberposts' => 5]);
    
    foreach ($posts as $post) {
        $acf_data = get_acf_post_data($post->ID);
        
        echo '<article>';
        echo '<h2>' . ($acf_data['header']['title'] ?? $post->post_title) . '</h2>';
        echo '<div class="content">' . ($acf_data['content']['description_text'] ?? '') . '</div>';
        echo '</article>';
    }
}

/**
 * ESEMPIO 8: Verifica esistenza sezioni
 */
function example_section_checking() {
    $post_id = 123;
    
    // Verifica se una sezione esiste
    if (has_acf_section('header', $post_id)) {
        echo 'La sezione header esiste';
    }
    
    // Verifica se una sezione numerata esiste
    if (has_acf_numbered_section(1, $post_id)) {
        echo 'La sezione 1 esiste';
    }
    
    // Nel template Blade:
    /*
    @hasacfsection('header')
        <div class="header-section">
            @acfsectionfield('header', 'title')
        </div>
    @endhasacfsection
    */
}
