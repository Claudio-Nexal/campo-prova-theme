<?php
/**
 * ========================================
 * DIRETTIVE BLADE PERSONALIZZATE PER ACF
 * ========================================
 * 
 * Questo file contiene le direttive Blade personalizzate
 * per semplificare l'utilizzo di ACF nei template.
 * 
 * @package Sitename Theme
 * @version 1.0.0
 */

// Previeni l'accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Registra le direttive Blade personalizzate per ACF
 */
function register_acf_blade_directives() {
    global $blade;
    
    if (!$blade) {
        return;
    }
    
    // Direttiva @acf per ottenere un campo ACF
    $blade->directive('acf', function($expression) {
        // Se l'espressione è vuota, restituisci stringa vuota
        $expression = trim($expression);
        if (empty($expression)) {
            return "<?php echo ''; ?>";
        }
        return "<?php echo get_acf_field($expression); ?>";
    });
    
    // Direttiva @acfdata per ottenere tutti i dati ACF come oggetto accessibile con ->
    $blade->directive('acfdata', function($expression) {
        // Se l'espressione è vuota, usa null (post corrente)
        $expression = trim($expression);
        if (empty($expression)) {
            $expression = 'null';
        }
        return "<?php \$acf_data = get_acf_post_data_object($expression); ?>";
    });
    
    // Direttiva @acfimage per ottenere un'immagine ACF
    $blade->directive('acfimage', function($expression) {
        return "<?php echo get_acf_image($expression); ?>";
    });
    
    // Direttiva @acfimageurl per ottenere l'URL di un'immagine ACF
    $blade->directive('acfimageurl', function($expression) {
        // Se l'espressione è vuota, restituisci stringa vuota
        $expression = trim($expression);
        if (empty($expression)) {
            return "<?php echo ''; ?>";
        }
        // Rimuovi le virgolette esterne se presenti (singole o doppie)
        $expression = trim($expression, "'\"");
        // Aggiungi di nuovo le virgolette singole per il codice PHP
        $expression = "'" . str_replace("'", "\\'", $expression) . "'";
        return "<?php echo get_acf_image_url($expression); ?>";
    });
    
    // Direttiva @acfrepeater per iterare su un campo repeater
    $blade->directive('acfrepeater', function($expression) {
        return "<?php foreach(get_acf_repeater($expression) as \$item): ?>";
    });
    
    // Direttiva @endacfrepeater per chiudere il loop del repeater
    $blade->directive('endacfrepeater', function() {
        return "<?php endforeach; ?>";
    });
    
    // Direttiva @acfgallery per iterare su una gallery ACF
    $blade->directive('acfgallery', function($expression) {
        return "<?php foreach(get_acf_gallery($expression) as \$image): ?>";
    });
    
    // Direttiva @endacfgallery per chiudere il loop della gallery
    $blade->directive('endacfgallery', function() {
        return "<?php endforeach; ?>";
    });
    
    // Direttiva @hasacf per verificare se un campo esiste
    $blade->directive('hasacf', function($expression) {
        return "<?php if(has_acf_field($expression)): ?>";
    });
    
    // Direttiva @endhasacf per chiudere la condizione
    $blade->directive('endhasacf', function() {
        return "<?php endif; ?>";
    });
    
    // Direttiva @acfrelationship per iterare su un campo relationship
    $blade->directive('acfrelationship', function($expression) {
        return "<?php foreach(get_acf_relationship($expression) as \$post): ?>";
    });
    
    // Direttiva @endacfrelationship per chiudere il loop del relationship
    $blade->directive('endacfrelationship', function() {
        return "<?php endforeach; ?>";
    });
    
    // Direttiva @acftaxonomy per iterare su un campo taxonomy
    $blade->directive('acftaxonomy', function($expression) {
        return "<?php foreach(get_acf_taxonomy($expression) as \$term): ?>";
    });
    
    // Direttiva @endacftaxonomy per chiudere il loop della taxonomy
    $blade->directive('endacftaxonomy', function() {
        return "<?php endforeach; ?>";
    });
    
    // Direttiva @acflabel per ottenere il label di un campo select/radio
    $blade->directive('acflabel', function($expression) {
        return "<?php echo get_acf_field_label($expression); ?>";
    });
    
    // Direttiva @acfformatted per ottenere un campo formattato
    $blade->directive('acfformatted', function($expression) {
        return "<?php echo get_acf_field_formatted($expression); ?>";
    });
    
    // ========================================
    // DIRETTIVE PER SEZIONI E CAMPI STRUTTURATI
    // ========================================
    
    // Direttiva @acfsection per ottenere tutti i campi di una sezione
    $blade->directive('acfsection', function($expression) {
        return "<?php \$acf_section = get_acf_section($expression); ?>";
    });
    
    // Direttiva @acfsectionfield per ottenere un campo da una sezione
    $blade->directive('acfsectionfield', function($expression) {
        return "<?php echo get_acf_section_field($expression); ?>";
    });
    
    // Direttiva @acfnumberedsection per ottenere una sezione numerata
    $blade->directive('acfnumberedsection', function($expression) {
        return "<?php \$acf_numbered_section = get_acf_numbered_section($expression); ?>";
    });
    
    // Direttiva @acfnumberedsectionfield per ottenere un campo da una sezione numerata
    $blade->directive('acfnumberedsectionfield', function($expression) {
        return "<?php echo get_acf_numbered_section_field($expression); ?>";
    });
    
    // Direttiva @hasacfsection per verificare se una sezione esiste
    $blade->directive('hasacfsection', function($expression) {
        return "<?php if(has_acf_section($expression)): ?>";
    });
    
    // Direttiva @endhasacfsection per chiudere la condizione della sezione
    $blade->directive('endhasacfsection', function() {
        return "<?php endif; ?>";
    });
    
    // Direttiva @hasacfnumberedsection per verificare se una sezione numerata esiste
    $blade->directive('hasacfnumberedsection', function($expression) {
        return "<?php if(has_acf_numbered_section($expression)): ?>";
    });
    
    // Direttiva @endhasacfnumberedsection per chiudere la condizione della sezione numerata
    $blade->directive('endhasacfnumberedsection', function() {
        return "<?php endif; ?>";
    });
    
    // Direttiva @acfdebug per visualizzare i dati ACF formattati (solo per debug)
    $blade->directive('acfdebug', function($expression) {
        return "<?php echo render_formatted_array_as_html(get_acf_post_data($expression)); ?>";
    });
    
    // Direttiva @dd per dump and die (solo per debug) - stile Laravel
    $blade->directive('dd', function($expression) {
        return "<?php dd_acf($expression); ?>";
    });
    
    // Direttiva @dump per dump senza fermare l'esecuzione (solo per debug) - stile Laravel
    $blade->directive('dump', function($expression) {
        return "<?php dump_acf($expression); ?>";
    });
}

// Registra le direttive quando WordPress è inizializzato
add_action('init', 'register_acf_blade_directives');
