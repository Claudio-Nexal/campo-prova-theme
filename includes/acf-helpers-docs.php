<?php
/**
 * ========================================
 * DOCUMENTAZIONE FUNZIONI HELPER ACF
 * ========================================
 * 
 * Questo file contiene la documentazione delle funzioni helper ACF
 * utilizzata nel componente di debug.
 * 
 * @package Sitename Theme
 * @version 1.0.0
 */

// Previeni l'accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Restituisce l'array con tutte le informazioni sulle funzioni helper ACF
 *
 * @return array Array di funzioni helper con le loro informazioni
 */
function get_acf_helper_functions_docs() {
    return [
        [
            'name' => 'get_acf_field',
            'description' => 'Ottiene un campo ACF con fallback. Supporta sintassi \'gruppo.campo\' per campi nei gruppi.',
            'params' => ['$field_name', '$post_id = null', '$default = \'\''],
            'return' => 'mixed',
            'example' => "get_acf_field('testo') o get_acf_field('gruppo.test')",
            'blade' => "@acf('testo')"
        ],
        [
            'name' => 'get_acf_field_formatted',
            'description' => 'Ottiene un campo ACF e lo formatta per l\'output (raw, html, json, list).',
            'params' => ['$field_name', '$post_id = null', '$format = \'raw\'', '$default = \'\''],
            'return' => 'mixed',
            'example' => "get_acf_field_formatted('testo', null, 'html')",
            'blade' => "@acfformatted('testo')"
        ],
        [
            'name' => 'get_acf_image_url',
            'description' => 'Ottiene l\'URL di un\'immagine ACF in una dimensione specifica.',
            'params' => ['$field_name', '$post_id = null', '$size = \'full\''],
            'return' => 'string',
            'example' => "get_acf_image_url('immagine', null, 'medium')",
            'blade' => "@acfimageurl('immagine')"
        ],
        [
            'name' => 'get_acf_image',
            'description' => 'Ottiene il tag HTML completo di un\'immagine ACF.',
            'params' => ['$field_name', '$post_id = null', '$size = \'full\'', '$attributes = []'],
            'return' => 'string',
            'example' => "get_acf_image('immagine', null, 'medium', ['class' => 'img-fluid'])",
            'blade' => "@acfimage('immagine')"
        ],
        [
            'name' => 'get_acf_repeater',
            'description' => 'Ottiene un campo ACF di tipo repeater come array.',
            'params' => ['$field_name', '$post_id = null'],
            'return' => 'array',
            'example' => "get_acf_repeater('slider')",
            'blade' => "@acfrepeater('slider') ... @endacfrepeater"
        ],
        [
            'name' => 'get_acf_gallery',
            'description' => 'Ottiene un campo ACF di tipo gallery come array formattato di immagini.',
            'params' => ['$field_name', '$post_id = null', '$size = \'medium\''],
            'return' => 'array',
            'example' => "get_acf_gallery('gallery')",
            'blade' => "@acfgallery('gallery') ... @endacfgallery"
        ],
        [
            'name' => 'has_acf_field',
            'description' => 'Verifica se un campo ACF esiste e ha un valore.',
            'params' => ['$field_name', '$post_id = null'],
            'return' => 'bool',
            'example' => "has_acf_field('testo')",
            'blade' => "@hasacf('testo') ... @endhasacf"
        ],
        [
            'name' => 'get_all_acf_fields',
            'description' => 'Ottiene tutti i campi ACF di un post come array.',
            'params' => ['$post_id = null'],
            'return' => 'array',
            'example' => "get_all_acf_fields()",
            'blade' => null
        ],
        [
            'name' => 'get_acf_field_label',
            'description' => 'Ottiene il label di un campo select/radio ACF invece del valore.',
            'params' => ['$field_name', '$post_id = null', '$default = \'\''],
            'return' => 'string',
            'example' => "get_acf_field_label('stato')",
            'blade' => "@acflabel('stato')"
        ],
        [
            'name' => 'get_acf_relationship',
            'description' => 'Ottiene un campo ACF di tipo relationship/post object come array formattato.',
            'params' => ['$field_name', '$post_id = null'],
            'return' => 'array',
            'example' => "get_acf_relationship('post_correlati')",
            'blade' => "@acfrelationship('post_correlati') ... @endacfrelationship"
        ],
        [
            'name' => 'get_acf_taxonomy',
            'description' => 'Ottiene un campo ACF di tipo taxonomy come array formattato.',
            'params' => ['$field_name', '$post_id = null'],
            'return' => 'array',
            'example' => "get_acf_taxonomy('categorie')",
            'blade' => "@acftaxonomy('categorie') ... @endacftaxonomy"
        ],
        [
            'name' => 'get_acf_section_field',
            'description' => 'Ottiene un campo specifico da una sezione formattata.',
            'params' => ['$section_name', '$field_name', '$post_id = null', '$default = \'\''],
            'return' => 'mixed',
            'example' => "get_acf_section_field('header', 'title')",
            'blade' => "@acfsectionfield('header', 'title')"
        ],
        [
            'name' => 'get_acf_section',
            'description' => 'Ottiene tutti i campi di una sezione specifica.',
            'params' => ['$section_name', '$post_id = null'],
            'return' => 'array',
            'example' => "get_acf_section('header')",
            'blade' => "@acfsection('header')"
        ],
        [
            'name' => 'get_acf_numbered_section_field',
            'description' => 'Ottiene un campo da una sezione numerata (es. section_1_title).',
            'params' => ['$section_number', '$field_name', '$post_id = null', '$default = \'\''],
            'return' => 'mixed',
            'example' => "get_acf_numbered_section_field(1, 'title')",
            'blade' => "@acfnumberedsectionfield(1, 'title')"
        ],
        [
            'name' => 'get_acf_numbered_section',
            'description' => 'Ottiene tutti i campi di una sezione numerata.',
            'params' => ['$section_number', '$post_id = null'],
            'return' => 'array',
            'example' => "get_acf_numbered_section(1)",
            'blade' => "@acfnumberedsection(1)"
        ],
        [
            'name' => 'has_acf_section',
            'description' => 'Verifica se una sezione esiste e ha dati.',
            'params' => ['$section_name', '$post_id = null'],
            'return' => 'bool',
            'example' => "has_acf_section('header')",
            'blade' => "@hasacfsection('header') ... @endhasacfsection"
        ],
        [
            'name' => 'has_acf_numbered_section',
            'description' => 'Verifica se una sezione numerata esiste e ha dati.',
            'params' => ['$section_number', '$post_id = null'],
            'return' => 'bool',
            'example' => "has_acf_numbered_section(1)",
            'blade' => "@hasacfnumberedsection(1) ... @endhasacfnumberedsection"
        ],
        [
            'name' => 'get_acf_post_data',
            'description' => 'Ottiene tutti i campi ACF di un post e li formatta in una struttura navigabile.',
            'params' => ['$post_id = null'],
            'return' => 'array',
            'example' => "get_acf_post_data()",
            'blade' => "@acfdata()"
        ],
        [
            'name' => 'get_current_object_id',
            'description' => 'Determina l\'ID corretto del post/oggetto corrente in base al contesto.',
            'params' => [],
            'return' => 'int|false',
            'example' => "get_current_object_id()",
            'blade' => null
        ],
        [
            'name' => 'debug_acf_data',
            'description' => 'Funzione di debug per testare ACF e ottenere informazioni dettagliate.',
            'params' => ['$post_id = null'],
            'return' => 'array',
            'example' => "debug_acf_data()",
            'blade' => null
        ],
        [
            'name' => 'dd_acf',
            'description' => 'Dump and die (stile Laravel) per visualizzare la struttura di un campo ACF e fermare l\'esecuzione. Mostra informazioni dettagliate sul campo incluso post ID, percorso del codice, valore e configurazione.',
            'params' => ['$field_name o $variable'],
            'return' => 'void (ferma l\'esecuzione)',
            'example' => "dd_acf('gruppo.test') o dd_acf(\$acf_data->gruppo->test)",
            'blade' => "@dd('gruppo.test') o @dd(\$acf_data->gruppo->test)"
        ],
        [
            'name' => 'dump_acf',
            'description' => 'Dump senza fermare l\'esecuzione. Visualizza la struttura di un campo ACF senza interrompere il rendering della pagina. Utile per debug multipli.',
            'params' => ['$field_name o $variable'],
            'return' => 'void (non ferma l\'esecuzione)',
            'example' => "dump_acf('gruppo.test') o dump_acf(\$acf_data->gruppo->test)",
            'blade' => "@dump('gruppo.test') o @dump(\$acf_data->gruppo->test)"
        ],
        [
            'name' => '$acf_data',
            'description' => 'Oggetto globale sempre disponibile in tutte le viste Blade. Contiene tutti i campi ACF del post corrente, inclusi header e footer. Accessibile come oggetto con la sintassi ->.',
            'params' => [],
            'return' => 'object',
            'example' => "\$acf_data->gruppo->test o \$acf_data->header->campo o \$acf_data->footer->campo",
            'blade' => "{{ \$acf_data->gruppo->test ?? 'Valore non trovato' }}"
        ],
    ];
}

