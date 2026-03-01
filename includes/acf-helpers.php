<?php
/**
 * ========================================
 * FUNZIONI HELPER PER ACF (Advanced Custom Fields)
 * ========================================
 * 
 * Questo file contiene tutte le funzioni helper per integrare
 * Advanced Custom Fields con i template Blade.
 * 
 * @package Sitename Theme
 * @version 1.0.0
 */

// Previeni l'accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Helper per ottenere il valore di un campo ACF basato sul post_id
 *
 * @param string $field_name Nome del campo
 * @param mixed $post_id ID del post
 * @return mixed Valore del campo
 */
function _get_acf_field_value($field_name, $post_id) {
        return get_field($field_name, $post_id);
}

/**
 * Determina l'ID corretto del post/oggetto corrente
 *
 * @return int|false ID del post corrente o false se non trovato
 */
function get_current_object_id() {
    global $post, $wp_query;
    
    // 1. Se siamo in un loop WordPress
    if (in_the_loop() && get_the_ID()) {
        return get_the_ID();
    }
    
    // 2. Se abbiamo un post globale
    if ($post && isset($post->ID)) {
        return $post->ID;
    }
    
    // 3. Se siamo su una pagina singola
    if (is_single() || is_page()) {
        return get_queried_object_id();
    }
    
    // 4. Se siamo su una pagina di archivio (categoria, tag, etc.)
    if (is_category() || is_tag() || is_tax()) {
        return get_queried_object_id();
    }
    
    // 5. Se siamo sulla home page
    if (is_home() || is_front_page()) {
        return get_option('page_for_posts') ?: get_option('page_on_front') ?: 0;
    }
    
    // 6. Fallback: cerca nell'URL
    if (isset($_GET['p'])) {
        return intval($_GET['p']);
    }
    
    // 7. Ultimo tentativo: post più recente
    $recent_posts = wp_get_recent_posts(['numberposts' => 1, 'post_status' => 'publish']);
    if (!empty($recent_posts)) {
        return $recent_posts[0]['ID'];
    }
    
    return false;
}

/**
 * Converte un array in un oggetto stdClass accessibile con ->
 *
 * @param array $array Array da convertire
 * @return object Oggetto stdClass
 */
function array_to_object($array) {
    if (!is_array($array)) {
        return $array;
    }
    
    $object = new stdClass();
    foreach ($array as $key => $value) {
        if (is_array($value)) {
            // Se è un array associativo (non numerico), convertilo in oggetto
            if (!isset($value[0])) {
                $object->$key = array_to_object($value);
            } else {
                // Se è un array numerico, mantienilo come array
                $object->$key = $value;
            }
        } else {
            $object->$key = $value;
        }
    }
    return $object;
}

/**
 * Ottiene tutti i campi ACF di un post come oggetto accessibile con ->
 *
 * @param mixed $post_id ID del post
 * @return object Oggetto stdClass con i campi ACF accessibili con ->
 */
function get_acf_post_data_object($post_id = null) {
    if (!$post_id) {
        $post_id = get_current_object_id();
    }
    
    // Ottieni tutti i campi ACF raw (già in formato array associativo)
    $all_fields = get_fields($post_id);
    
    if (empty($all_fields) || !is_array($all_fields)) {
        $all_fields = [];
    }
    
    // Aggiungi i campi dalle pagine private globali
    if (function_exists('get_acf_header_page_id')) {
        $header_id = get_acf_header_page_id();
        if ($header_id) {
            $header_fields = get_fields($header_id);
            if (!empty($header_fields) && is_array($header_fields)) {
                $all_fields['header'] = $header_fields;
            }
        }
    }
    
    if (function_exists('get_acf_footer_page_id')) {
        $footer_id = get_acf_footer_page_id();
        if ($footer_id) {
            $footer_fields = get_fields($footer_id);
            if (!empty($footer_fields) && is_array($footer_fields)) {
                $all_fields['footer'] = $footer_fields;
            }
        }
    }
    
    // Se non ci sono campi, restituisci un oggetto vuoto
    if (empty($all_fields)) {
        return new stdClass();
    }
    
    // Converti l'array in oggetto
    return array_to_object($all_fields);
}

/**
 * Ottiene tutti i campi ACF di un post e li formatta
 *
 * @param mixed $post_id ID del post
 * @return object Oggetto formattato dei campi ACF
 */
function get_acf_post_data($post_id = null) {
    if (!$post_id) {
        $post_id = get_current_object_id();
    }
    
    // Debug: verifica che il post_id sia valido
    if (!$post_id || !is_numeric($post_id)) {
        error_log("ACF Debug: Post ID non valido: " . var_export($post_id, true));
        return [];
    }
    
    // Debug: verifica che il post esista
    $post = get_post($post_id);
    if (!$post) {
        error_log("ACF Debug: Post non trovato per ID: " . $post_id);
        return [];
    }
    
    // Ottieni tutti i campi ACF
    $all_fields = get_fields($post_id);
    
    // Debug: verifica i campi ottenuti
    error_log("ACF Debug: Campi ottenuti per post ID " . $post_id . ": " . var_export($all_fields, true));
    
    if (empty($all_fields)) {
        error_log("ACF Debug: Nessun campo ACF trovato per post ID: " . $post_id);
        return [];
    }
    
    $formatted_data = format_acf_array($all_fields);
    
    // Debug: verifica i dati formattati
    error_log("ACF Debug: Dati formattati per post ID " . $post_id . ": " . var_export($formatted_data, true));
    
    return $formatted_data;
}

/**
 * Formatta l'array dei campi ACF in una struttura completamente piatta ma navigabile
 *
 * @param array $data Array dei campi ACF
 * @param string $parent_path Percorso del genitore (per nidificazione)
 * @return array Array formattato con tutti i campi visibili
 */
function format_acf_array($data, $parent_path = '') {
    $all_fields = [];

    foreach ($data as $key => $value) {
        // Rimuovi underscore iniziale dai metadati se necessario
        if (strpos($key, '_') === 0) {
            continue;
        }

        // GESTIONE IMMAGINI: Recupera URL se manca o converte ID in array immagine
        
        // Caso 1: Array immagine con ID ma senza URL
        if (is_array($value) && isset($value['ID']) && !isset($value['url'])) {
            $url = wp_get_attachment_url($value['ID']);
            if ($url) {
                $value['url'] = $url;
            }
        }
        
        // Caso 2: ID numerico che corrisponde a un'immagine
        // Verifica se è un numero positivo e se corrisponde a un attachment di tipo immagine
        if (is_numeric($value) && (int)$value > 0 && function_exists('wp_attachment_is_image') && wp_attachment_is_image($value)) {
            $url = wp_get_attachment_url($value);
            if ($url) {
                $value = [
                    'ID' => (int)$value,
                    'url' => $url,
                    'sizes' => [],
                    'type' => 'image',
                    'subtype' => 'converted_from_id'
                ];
            }
        }

        // Costruisci il percorso completo per il codice
        $full_path = $parent_path ? $parent_path . '->' . $key : '$acf_data->' . $key;
        
        // Crea un nodo per ogni campo
        $node = [
            'key' => $key,
            'value' => $value,
            'path' => $full_path,
            'type' => get_field_type($value),
            'display_value' => format_field_value_for_display($value),
            'parent_path' => $parent_path,
            'level' => $parent_path ? substr_count($parent_path, '->') : 0,
            'is_group' => false,
            'group_children' => []
        ];

        // Se è un gruppo/array nidificato, esplora tutti i campi figli
        if (is_array($value) && !isset($value[0]) && !is_acf_image($value) && !is_acf_link($value)) {
            $node['is_group'] = true;
            $node['group_children'] = format_acf_array($value, $full_path);
        }

        $all_fields[] = $node;
    }

    return $all_fields;
}

/**
 * Verifica se un array è un'immagine ACF
 *
 * @param array $value Valore da verificare
 * @return bool True se è un'immagine ACF
 */
function is_acf_image($value) {
    // Modificato per accettare array con ID anche senza URL (che verrà recuperato)
    return is_array($value) && isset($value['ID']) && (isset($value['url']) || isset($value['sizes']) || isset($value['mime_type']));
}

/**
 * Verifica se un array è un link ACF
 *
 * @param array $value Valore da verificare
 * @return bool True se è un link ACF
 */
function is_acf_link($value) {
    return is_array($value) && isset($value['title']) && isset($value['url']) && !isset($value['ID']);
}

/**
 * Determina il tipo di campo basato sul valore
 *
 * @param mixed $value Valore del campo
 * @return string Tipo del campo
 */
function get_field_type($value) {
    if (is_array($value)) {
        // Controlla se è un'immagine ACF
        if (is_acf_image($value)) {
            return 'image';
        }
        // Controlla se è un link ACF
        if (is_acf_link($value)) {
            return 'link';
        }
        // Controlla se è un gruppo nidificato
        if (is_array($value) && !isset($value[0])) {
            return 'group';
        }
        return 'array';
    } elseif (is_numeric($value)) {
        return 'number';
    } elseif (is_bool($value)) {
        return 'boolean';
    } elseif (is_string($value) && preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', $value)) {
        // Rileva color picker (valore esadecimale)
        return 'color';
    } else {
        return 'text';
    }
}

/**
 * Formatta il valore del campo per la visualizzazione
 *
 * @param mixed $value Valore del campo
 * @return string Valore formattato per la visualizzazione
 */
function format_field_value_for_display($value) {
    if (is_array($value)) {
        // Se è un'immagine ACF
        if (is_acf_image($value)) {
            return $value['url'];
        }
        // Se è un link ACF
        if (is_acf_link($value)) {
            return $value['title'] . ' → ' . $value['url'];
        }
        // Se è un gruppo nidificato
        if (is_array($value) && !isset($value[0])) {
            return 'Gruppo con ' . count($value) . ' campi';
        }
        return 'Array con ' . count($value) . ' elementi';
    } elseif (is_bool($value)) {
        return $value ? 'true' : 'false';
    } else {
        return (string) $value;
    }
}

/**
 * Processa i campi immagine per ottenere gli URL
 *
 * @param string $key Nome del campo
 * @param mixed $value Valore del campo
 * @return mixed URL dell'immagine o valore originale
 */
function process_image_field($key, $value) {
    // Verifica se il campo è un'immagine
    if (preg_match('/^.*_image_*/', $key)) {
        if (is_numeric($value)) {
            $image_data = wp_get_attachment_image_src($value, 'full');
            return $image_data ? $image_data[0] : null; // Restituisce l'URL o null
        }
    }
    return $value;
}

/**
 * Renderizza l'array formattato come HTML per debug
 *
 * @param array $data Array formattato dei campi ACF
 * @return string HTML di debug
 */
function render_formatted_array_as_html($data) {
    $html = '<div class="formatted-array bg-gray-800 p-4">';

    foreach ($data as $group => $content) {
        $html .= '<div class="group mb-8">';
        $html .= '<h1 class="text-red-400"><strong>' . strtolower($group) . '</strong></h1>';

        if (is_array($content)) {
            foreach ($content as $key => $fields) {
                if (is_array($fields)) {
                    $html .= '<div class="section mb-4">';
                    $html .= '<h2 class="text-white"><strong>section ' . strtolower($key) . '</strong></h2>'; // Chiavi in minuscolo
                    foreach ($fields as $field => $value) {
                        $html .= '<p class="text-white"><strong>' . strtolower($field) . ':</strong> ' . $value . '</p>'; // Chiavi in minuscolo
                    }
                    $html .= '</div>';
                } else {
                    $html .= '<p class="text-white"><strong>' . strtolower($key) . ':</strong> <span class="text-gray-500">' . $fields . '</span></p>'; // Chiavi in minuscolo
                }
            }
        } else {
            $html .= '<p class="text-gray-500">' . $content . '</p>';
        }

        $html .= '</div>';
    }

    $html .= '</div>';
    return $html;
}

/**
 * Ottiene un campo ACF con fallback
 *
 * @param string $field_name Nome del campo ACF (supporta sintassi 'gruppo.campo' per campi nei gruppi)
 * @param mixed $post_id ID del post (opzionale, default: post corrente)
 * @param mixed $default Valore di default se il campo è vuoto
 * @return mixed Valore del campo o valore di default
 */
function get_acf_field($field_name, $post_id = null, $default = '') {
    // Verifica che il nome del campo sia valido
    if (empty($field_name) || !is_string($field_name)) {
        return $default;
    }
    
    // Controlla se è un campo da pagina privata globale (sintassi: 'header:campo' o 'footer:campo')
    if (strpos($field_name, ':') !== false) {
        $parts = explode(':', $field_name, 2);
        $page_type = $parts[0];
        $field_path = $parts[1];
        
        // Mappa i tipi di pagina agli ID delle pagine private
        $page_id = null;
        if ($page_type === 'header' && function_exists('get_acf_header_page_id')) {
            $page_id = get_acf_header_page_id();
        } elseif ($page_type === 'footer' && function_exists('get_acf_footer_page_id')) {
            $page_id = get_acf_footer_page_id();
        }
        
        if ($page_id) {
            // Se il campo contiene un punto, potrebbe essere un campo dentro un gruppo
            if (strpos($field_path, '.') !== false) {
                $field_parts = explode('.', $field_path, 2);
                $group_name = $field_parts[0];
                $sub_field_name = $field_parts[1];
                
                // Prova prima con la sintassi nativa ACF
                $value = get_field($field_path, $page_id);
                
                // Se non funziona, recupera il gruppo e poi il campo
                if (empty($value)) {
                    $group = get_field($group_name, $page_id);
                    if (is_array($group) && isset($group[$sub_field_name])) {
                        $value = $group[$sub_field_name];
                    }
                }
            } else {
                // Campo normale dalla pagina privata
                $value = get_field($field_path, $page_id);
            }
            
            // Se è un campo immagine, restituisci l'URL
            if (!empty($value) && is_array($value) && isset($value['url'])) {
                return $value['url'];
            } elseif (!empty($value) && is_numeric($value)) {
                // Se è solo un ID, ottieni l'URL
                $image_url = wp_get_attachment_image_url($value, 'full');
                if ($image_url) {
                    return $image_url;
                }
            }
            
            return !empty($value) ? $value : $default;
        }
    }
    
    if (!$post_id) {
        $post_id = get_current_object_id();
        if (!$post_id) {
            $post_id = get_the_ID();
        }
    }
    
    // Se il campo contiene un punto, potrebbe essere un campo dentro un gruppo
    if (strpos($field_name, '.') !== false) {
        $parts = explode('.', $field_name, 2);
        $group_name = $parts[0];
        $sub_field_name = $parts[1];
        
        // Prova prima con la sintassi nativa ACF (se supportata)
        $value = get_field($field_name, $post_id);
        
        // Se non funziona, recupera il gruppo e poi il campo
        if (empty($value)) {
            $group = get_field($group_name, $post_id);
            if (is_array($group) && isset($group[$sub_field_name])) {
                $value = $group[$sub_field_name];
            }
        }
    } else {
        // Campo normale
        $value = _get_acf_field_value($field_name, $post_id);
    }
    
    // Se è un campo immagine, restituisci l'URL
    if (!empty($value) && is_array($value) && isset($value['url'])) {
        return $value['url'];
    } elseif (!empty($value) && is_numeric($value)) {
        // Se è solo un ID, ottieni l'URL
        $image_url = wp_get_attachment_image_url($value, 'full');
        if ($image_url) {
            return $image_url;
        }
    }
    
    return !empty($value) ? $value : $default;
}

/**
 * Ottiene un campo ACF e lo formatta per l'output
 *
 * @param string $field_name Nome del campo ACF
 * @param mixed $post_id ID del post (opzionale)
 * @param string $format Formato di output (raw, html, etc.)
 * @param mixed $default Valore di default
 * @return mixed Valore formattato del campo
 */
function get_acf_field_formatted($field_name, $post_id = null, $format = 'raw', $default = '') {
    if (!$post_id) {
        $post_id = get_the_ID();
    }
    
    $value = _get_acf_field_value($field_name, $post_id);
    
    if (empty($value)) {
        return $default;
    }
    
    // Gestione di diversi tipi di campo ACF
    if (is_array($value)) {
        switch ($format) {
            case 'html':
                return '<pre>' . print_r($value, true) . '</pre>';
            case 'json':
                return json_encode($value);
            case 'list':
                return '<ul><li>' . implode('</li><li>', $value) . '</li></ul>';
            default:
                return $value;
        }
    }
    
    return $value;
}

/**
 * Ottiene un'immagine ACF e restituisce l'URL
 *
 * @param string $field_name Nome del campo immagine ACF
 * @param mixed $post_id ID del post (opzionale)
 * @param string $size Dimensione dell'immagine (thumbnail, medium, large, full)
 * @return string URL dell'immagine o stringa vuota
 */
function get_acf_image_url($field_name, $post_id = null, $size = 'full') {
    if (!$post_id) {
        $post_id = get_the_ID();
    }
    
    // Gestisci campi annidati con notazione punto (es: 'hero.immagine')
    if (strpos($field_name, '.') !== false) {
        $field_parts = explode('.', $field_name, 2);
        $group_name = $field_parts[0];
        $sub_field_name = $field_parts[1];
        
        // Prova prima con la sintassi nativa ACF
        $image = get_field($field_name, $post_id);
        
        // Se non funziona, recupera il gruppo e poi il campo
        if (empty($image)) {
            $group = get_field($group_name, $post_id);
            if (is_array($group) && isset($group[$sub_field_name])) {
                $image = $group[$sub_field_name];
            }
        }
    } else {
        // Campo normale
        $image = get_field($field_name, $post_id);
    }
    
    // Gestisci diversi formati di immagine ACF
    if (is_array($image) && isset($image['sizes'][$size])) {
        return $image['sizes'][$size];
    } elseif (is_array($image) && isset($image['url'])) {
        return $image['url'];
    } elseif (is_numeric($image)) {
        return wp_get_attachment_image_url($image, $size);
    }
    
    return '';
}

/**
 * Ottiene un'immagine ACF e restituisce il tag HTML completo
 *
 * @param string $field_name Nome del campo immagine ACF
 * @param mixed $post_id ID del post (opzionale)
 * @param string $size Dimensione dell'immagine
 * @param array $attributes Attributi HTML aggiuntivi
 * @return string Tag HTML dell'immagine
 */
function get_acf_image($field_name, $post_id = null, $size = 'full', $attributes = []) {
    if (!$post_id) {
        $post_id = get_the_ID();
    }
    
    // Gestisci campi annidati con notazione punto (es: 'hero.immagine')
    if (strpos($field_name, '.') !== false) {
        $field_parts = explode('.', $field_name, 2);
        $group_name = $field_parts[0];
        $sub_field_name = $field_parts[1];
        
        // Prova prima con la sintassi nativa ACF
        $image = get_field($field_name, $post_id);
        
        // Se non funziona, recupera il gruppo e poi il campo
        if (empty($image)) {
            $group = get_field($group_name, $post_id);
            if (is_array($group) && isset($group[$sub_field_name])) {
                $image = $group[$sub_field_name];
            }
        }
    } else {
        // Campo normale
        $image = get_field($field_name, $post_id);
    }
    
    // Usa la funzione helper per renderizzare l'immagine
    return render_acf_image_from_object($image, $size, $attributes);
}

/**
 * Ottiene l'URL di un'immagine da una variabile (oggetto, array o ID)
 * 
 * @param mixed $image_data Può essere:
 *   - Oggetto con ->url (es: $acf_data->hero->immagine)
 *   - Array con ['url'] (formato ACF standard)
 *   - ID numerico (ID del post attachment)
 * @param string $size Dimensione dell'immagine (thumbnail, medium, large, full)
 * @return string URL dell'immagine o stringa vuota
 */
function get_image_url_from_variable($image_data, $size = 'full') {
    if (empty($image_data)) {
        return '';
    }
    
    // Se è un oggetto stdClass (da array_to_object)
    if (is_object($image_data)) {
        // Se ha la proprietà url, usa quella
        if (isset($image_data->url)) {
            return $image_data->url;
        }
        // Se ha solo ID, recupera l'URL
        if (isset($image_data->ID) && is_numeric($image_data->ID)) {
            return wp_get_attachment_image_url($image_data->ID, $size) ?: '';
        }
        // Se l'oggetto stesso è numerico (caso raro)
        if (is_numeric($image_data)) {
            return wp_get_attachment_image_url($image_data, $size) ?: '';
        }
    }
    // Se è un array (formato ACF standard)
    elseif (is_array($image_data)) {
        // Se ha la chiave url, usa quella
        if (isset($image_data['url'])) {
            return $image_data['url'];
        }
        // Se ha solo ID, recupera l'URL
        if (isset($image_data['ID']) && is_numeric($image_data['ID'])) {
            return wp_get_attachment_image_url($image_data['ID'], $size) ?: '';
        }
        // Se l'array stesso contiene solo un ID numerico (caso raro)
        if (isset($image_data[0]) && is_numeric($image_data[0])) {
            return wp_get_attachment_image_url($image_data[0], $size) ?: '';
        }
    }
    // Se è solo un ID numerico
    elseif (is_numeric($image_data)) {
        return wp_get_attachment_image_url($image_data, $size) ?: '';
    }
    
    return '';
}

/**
 * Ottiene l'attributo alt di un'immagine da una variabile (oggetto, array o ID)
 * 
 * @param mixed $image_data Può essere:
 *   - Oggetto con ->alt (es: $acf_data->hero->immagine)
 *   - Array con ['alt'] (formato ACF standard)
 *   - ID numerico (ID del post attachment)
 * @return string Attributo alt dell'immagine o stringa vuota
 */
function get_image_alt_from_variable($image_data) {
    if (empty($image_data)) {
        return '';
    }
    
    // Se è un oggetto stdClass (da array_to_object)
    if (is_object($image_data)) {
        // Se ha la proprietà alt, usa quella
        if (isset($image_data->alt) && !empty($image_data->alt)) {
            return $image_data->alt;
        }
        // Se ha la proprietà title, usa quella come fallback
        if (isset($image_data->title) && !empty($image_data->title)) {
            return $image_data->title;
        }
        // Se ha solo ID, recupera l'alt dal post meta
        if (isset($image_data->ID) && is_numeric($image_data->ID)) {
            $alt = get_post_meta($image_data->ID, '_wp_attachment_image_alt', true);
            if (!empty($alt)) {
                return $alt;
            }
            // Fallback: usa il titolo del post
            $title = get_the_title($image_data->ID);
            return !empty($title) ? $title : '';
        }
        // Se l'oggetto stesso è numerico (caso raro)
        if (is_numeric($image_data)) {
            $alt = get_post_meta($image_data, '_wp_attachment_image_alt', true);
            if (!empty($alt)) {
                return $alt;
            }
            $title = get_the_title($image_data);
            return !empty($title) ? $title : '';
        }
    }
    // Se è un array (formato ACF standard)
    elseif (is_array($image_data)) {
        // Se ha la chiave alt, usa quella
        if (isset($image_data['alt']) && !empty($image_data['alt'])) {
            return $image_data['alt'];
        }
        // Se ha la chiave title, usa quella come fallback
        if (isset($image_data['title']) && !empty($image_data['title'])) {
            return $image_data['title'];
        }
        // Se ha solo ID, recupera l'alt dal post meta
        if (isset($image_data['ID']) && is_numeric($image_data['ID'])) {
            $alt = get_post_meta($image_data['ID'], '_wp_attachment_image_alt', true);
            if (!empty($alt)) {
                return $alt;
            }
            $title = get_the_title($image_data['ID']);
            return !empty($title) ? $title : '';
        }
        // Se l'array stesso contiene solo un ID numerico (caso raro)
        if (isset($image_data[0]) && is_numeric($image_data[0])) {
            $alt = get_post_meta($image_data[0], '_wp_attachment_image_alt', true);
            if (!empty($alt)) {
                return $alt;
            }
            $title = get_the_title($image_data[0]);
            return !empty($title) ? $title : '';
        }
    }
    // Se è solo un ID numerico
    elseif (is_numeric($image_data)) {
        $alt = get_post_meta($image_data, '_wp_attachment_image_alt', true);
        if (!empty($alt)) {
            return $alt;
        }
        $title = get_the_title($image_data);
        return !empty($title) ? $title : '';
    }
    
    return '';
}

/**
 * Genera il tag HTML di un'immagine da un oggetto immagine ACF
 * Utile quando hai già l'oggetto immagine (es: da un repeater)
 *
 * @param mixed $image_object Oggetto o array immagine ACF
 * @param string $size Dimensione dell'immagine (thumbnail, medium, large, full)
 * @param array $attributes Attributi HTML aggiuntivi per il tag img
 * @return string Tag HTML img o stringa vuota
 */
function render_acf_image_from_object($image_object, $size = 'full', $attributes = []) {
    if (empty($image_object)) {
        return '';
    }
    
    // Se è un oggetto stdClass (da array_to_object)
    if (is_object($image_object)) {
        // Se ha la proprietà url (oggetto ACF completo)
        if (isset($image_object->url)) {
            $image_id = $image_object->ID ?? null;
            $alt = $image_object->alt ?? ($image_object->title ?? '');
            
            if ($image_id) {
                $default_attributes = ['alt' => $alt, 'class' => 'acf-image'];
                $attributes = array_merge($default_attributes, $attributes);
                return wp_get_attachment_image($image_id, $size, false, $attributes);
            } else {
                // Fallback: usa direttamente l'URL
                $alt_attr = !empty($alt) ? ' alt="' . esc_attr($alt) . '"' : '';
                $class_attr = isset($attributes['class']) ? ' class="' . esc_attr($attributes['class']) . '"' : '';
                return '<img src="' . esc_url($image_object->url) . '"' . $alt_attr . $class_attr . '>';
            }
        } 
        // Se è solo un ID numerico
        elseif (is_numeric($image_object)) {
            $default_attributes = ['class' => 'acf-image'];
            $attributes = array_merge($default_attributes, $attributes);
            return wp_get_attachment_image($image_object, $size, false, $attributes);
        }
    }
    // Se è un array (formato ACF standard)
    elseif (is_array($image_object)) {
        if (isset($image_object['ID'])) {
            $alt = $image_object['alt'] ?? '';
            $default_attributes = ['alt' => $alt, 'class' => 'acf-image'];
            $attributes = array_merge($default_attributes, $attributes);
            return wp_get_attachment_image($image_object['ID'], $size, false, $attributes);
        } elseif (isset($image_object['url'])) {
            $alt = $image_object['alt'] ?? '';
            $alt_attr = !empty($alt) ? ' alt="' . esc_attr($alt) . '"' : '';
            $class_attr = isset($attributes['class']) ? ' class="' . esc_attr($attributes['class']) . '"' : '';
            return '<img src="' . esc_url($image_object['url']) . '"' . $alt_attr . $class_attr . '>';
        } elseif (is_numeric($image_object)) {
            $default_attributes = ['class' => 'acf-image'];
            $attributes = array_merge($default_attributes, $attributes);
            return wp_get_attachment_image($image_object, $size, false, $attributes);
        }
    }
    // Se è solo un ID numerico
    elseif (is_numeric($image_object)) {
        $default_attributes = ['class' => 'acf-image'];
        $attributes = array_merge($default_attributes, $attributes);
        return wp_get_attachment_image($image_object, $size, false, $attributes);
    }
    
    return '';
}

/**
 * Estrae elementi da un repeater ACF in base al prefisso della chiave
 * Utile quando il repeater è strutturato come oggetto con chiavi numerate (es: collaborazione_1, collaborazione_2)
 *
 * @param mixed $repeater_data Oggetto o array del repeater ACF
 * @param string $key_prefix Prefisso della chiave da cercare (es: 'collaborazione_', 'item_')
 * @return array Array degli elementi estratti
 */
function extract_repeater_items($repeater_data, $key_prefix) {
    $items = [];

    if (empty($repeater_data) || empty($key_prefix)) {
        return $items;
    }
    
    // Se è un oggetto, convertilo in array per iterare
    if (is_object($repeater_data)) {
        $repeater_data = (array) $repeater_data;
    }
    
    // Se non è un array, restituisci array vuoto
    if (!is_array($repeater_data)) {
        return $items;
    }
    
    // Itera su tutti gli elementi
    foreach ($repeater_data as $key => $value) {
        // Controlla se la chiave inizia con il prefisso
        if (strpos($key, $key_prefix) === 0 && !empty($value)) {
            // Se il valore è un oggetto o array valido, aggiungilo
            if (is_object($value) || is_array($value)) {
                $items[] = $value;
            }
        }
    }
    
    return $items;
}

/**
 * Ottiene un campo ACF di tipo repeater
 *
 * @param string $field_name Nome del campo repeater ACF
 * @param mixed $post_id ID del post (opzionale)
 * @return array Array dei dati del repeater
 */
function get_acf_repeater($field_name, $post_id = null) {
    if (!$post_id) {
        $post_id = get_the_ID();
    }
    
    $repeater = _get_acf_field_value($field_name, $post_id);
    return is_array($repeater) ? $repeater : [];
}

/**
 * Ottiene un campo ACF di tipo gallery
 *
 * @param string $field_name Nome del campo gallery ACF
 * @param mixed $post_id ID del post (opzionale)
 * @param string $size Dimensione delle immagini
 * @return array Array delle immagini della gallery
 */
function get_acf_gallery($field_name, $post_id = null, $size = 'medium') {
    if (!$post_id) {
        $post_id = get_the_ID();
    }
    
    $gallery = _get_acf_field_value($field_name, $post_id);
    
    if (!is_array($gallery)) {
        return [];
    }
    
    $images = [];
    foreach ($gallery as $image) {
        if (is_array($image) && isset($image['ID'])) {
            $images[] = [
                'id' => $image['ID'],
                'url' => $image['sizes'][$size] ?? $image['url'],
                'alt' => $image['alt'] ?? '',
                'title' => $image['title'] ?? '',
                'caption' => $image['caption'] ?? ''
            ];
        } elseif (is_numeric($image)) {
            $attachment = wp_get_attachment_image_src($image, $size);
            $images[] = [
                'id' => $image,
                'url' => $attachment[0] ?? '',
                'alt' => get_post_meta($image, '_wp_attachment_image_alt', true),
                'title' => get_the_title($image),
                'caption' => wp_get_attachment_caption($image)
            ];
        }
    }
    
    return $images;
}

/**
 * Verifica se un campo ACF esiste e ha un valore
 *
 * @param string $field_name Nome del campo ACF
 * @param mixed $post_id ID del post (opzionale)
 * @return bool True se il campo esiste e ha un valore
 */
function has_acf_field($field_name, $post_id = null) {
    if (!$post_id) {
        $post_id = get_the_ID();
    }
    
    $value = _get_acf_field_value($field_name, $post_id);
    return !empty($value);
}

/**
 * Ottiene tutti i campi ACF di un post
 *
 * @param mixed $post_id ID del post (opzionale)
 * @return array Array di tutti i campi ACF
 */
function get_all_acf_fields($post_id = null) {
    if (!$post_id) {
        $post_id = get_the_ID();
    }
    
    return get_fields($post_id) ?: [];
}

/**
 * Ottiene un campo ACF di tipo select/radio con label
 *
 * @param string $field_name Nome del campo ACF
 * @param mixed $post_id ID del post (opzionale)
 * @param mixed $default Valore di default
 * @return string Label del valore selezionato
 */
function get_acf_field_label($field_name, $post_id = null, $default = '') {
    if (!$post_id) {
        $post_id = get_the_ID();
    }
    
    $value = get_field($field_name, $post_id);
    
    if (empty($value)) {
        return $default;
    }
    
    // Ottieni le scelte del campo
    $field_object = get_field_object($field_name, $post_id);
    
    if ($field_object && isset($field_object['choices'][$value])) {
        return $field_object['choices'][$value];
    }
    
    return $value;
}

/**
 * Ottiene un campo ACF di tipo relationship/post object
 *
 * @param string $field_name Nome del campo ACF
 * @param mixed $post_id ID del post (opzionale)
 * @return array Array dei post correlati
 */
function get_acf_relationship($field_name, $post_id = null) {
    if (!$post_id) {
        $post_id = get_the_ID();
    }
    
    $posts = get_field($field_name, $post_id);
    
    if (!is_array($posts)) {
        return [];
    }
    
    $formatted_posts = [];
    foreach ($posts as $post) {
        if (is_object($post)) {
            $formatted_posts[] = [
                'id' => $post->ID,
                'title' => $post->post_title,
                'excerpt' => wp_trim_words($post->post_content, 20),
                'permalink' => get_permalink($post->ID),
                'thumbnail' => get_the_post_thumbnail_url($post->ID, 'medium'),
                'date' => get_the_date('', $post->ID)
            ];
        } elseif (is_numeric($post)) {
            $formatted_posts[] = [
                'id' => $post,
                'title' => get_the_title($post),
                'excerpt' => wp_trim_words(get_the_content($post), 20),
                'permalink' => get_permalink($post),
                'thumbnail' => get_the_post_thumbnail_url($post, 'medium'),
                'date' => get_the_date('', $post)
            ];
        }
    }
    
    return $formatted_posts;
}

/**
 * Ottiene un campo ACF di tipo taxonomy
 *
 * @param string $field_name Nome del campo ACF
 * @param mixed $post_id ID del post (opzionale)
 * @return array Array dei termini della tassonomia
 */
function get_acf_taxonomy($field_name, $post_id = null) {
    if (!$post_id) {
        $post_id = get_the_ID();
    }
    
    $terms = get_field($field_name, $post_id);
    
    if (!is_array($terms)) {
        return [];
    }
    
    $formatted_terms = [];
    foreach ($terms as $term) {
        if (is_object($term)) {
            $formatted_terms[] = [
                'id' => $term->term_id,
                'name' => $term->name,
                'slug' => $term->slug,
                'description' => $term->description,
                'url' => get_term_link($term)
            ];
        } elseif (is_numeric($term)) {
            $term_obj = get_term($term);
            if ($term_obj && !is_wp_error($term_obj)) {
                $formatted_terms[] = [
                    'id' => $term_obj->term_id,
                    'name' => $term_obj->name,
                    'slug' => $term_obj->slug,
                    'description' => $term_obj->description,
                    'url' => get_term_link($term_obj)
                ];
            }
        }
    }
    
    return $formatted_terms;
}

/**
 * ========================================
 * FUNZIONI HELPER AGGIUNTIVE PER IL NUOVO SISTEMA
 * ========================================
 */

/**
 * Ottiene un campo specifico da una sezione formattata
 *
 * @param string $section_name Nome della sezione (es. 'header', 'footer')
 * @param string $field_name Nome del campo
 * @param mixed $post_id ID del post (opzionale)
 * @param mixed $default Valore di default
 * @return mixed Valore del campo o default
 */
function get_acf_section_field($section_name, $field_name, $post_id = null, $default = '') {
    $formatted_data = get_acf_post_data($post_id);
    
    if (isset($formatted_data[$section_name][$field_name])) {
        return $formatted_data[$section_name][$field_name];
    }
    
    return $default;
}

/**
 * Ottiene tutti i campi di una sezione specifica
 *
 * @param string $section_name Nome della sezione
 * @param mixed $post_id ID del post (opzionale)
 * @return array Array dei campi della sezione
 */
function get_acf_section($section_name, $post_id = null) {
    $formatted_data = get_acf_post_data($post_id);
    
    return isset($formatted_data[$section_name]) ? $formatted_data[$section_name] : [];
}

/**
 * Ottiene un campo da una sezione numerata (es. section_1_title)
 *
 * @param int $section_number Numero della sezione
 * @param string $field_name Nome del campo
 * @param mixed $post_id ID del post (opzionale)
 * @param mixed $default Valore di default
 * @return mixed Valore del campo o default
 */
function get_acf_numbered_section_field($section_number, $field_name, $post_id = null, $default = '') {
    $formatted_data = get_acf_post_data($post_id);
    
    if (isset($formatted_data['sections'][$section_number][$field_name])) {
        return $formatted_data['sections'][$section_number][$field_name];
    }
    
    return $default;
}

/**
 * Ottiene tutti i campi di una sezione numerata
 *
 * @param int $section_number Numero della sezione
 * @param mixed $post_id ID del post (opzionale)
 * @return array Array dei campi della sezione
 */
function get_acf_numbered_section($section_number, $post_id = null) {
    $formatted_data = get_acf_post_data($post_id);
    
    return isset($formatted_data['sections'][$section_number]) ? $formatted_data['sections'][$section_number] : [];
}

/**
 * Verifica se una sezione esiste e ha dati
 *
 * @param string $section_name Nome della sezione
 * @param mixed $post_id ID del post (opzionale)
 * @return bool True se la sezione esiste e ha dati
 */
function has_acf_section($section_name, $post_id = null) {
    $section_data = get_acf_section($section_name, $post_id);
    return !empty($section_data);
}

/**
 * Verifica se una sezione numerata esiste e ha dati
 *
 * @param int $section_number Numero della sezione
 * @param mixed $post_id ID del post (opzionale)
 * @return bool True se la sezione esiste e ha dati
 */
function has_acf_numbered_section($section_number, $post_id = null) {
    $section_data = get_acf_numbered_section($section_number, $post_id);
    return !empty($section_data);
}

/**
 * Funzione di debug per testare ACF
 *
 * @param mixed $post_id ID del post (opzionale)
 * @return array Informazioni di debug
 */
function debug_acf_data($post_id = null) {
    if (!$post_id) {
        $post_id = get_current_object_id();
    }
    
    $debug_info = [
        'post_id' => $post_id,
        'post_exists' => false,
        'post_type' => null,
        'post_title' => null,
        'acf_fields_raw' => null,
        'acf_fields_count' => 0,
        'acf_formatted' => null,
        'acf_formatted_count' => 0,
        'errors' => []
    ];
    
    // Verifica che il post esista
    $post = get_post($post_id);
    if ($post) {
        $debug_info['post_exists'] = true;
        $debug_info['post_type'] = $post->post_type;
        $debug_info['post_title'] = $post->post_title;
    } else {
        $debug_info['errors'][] = "Post non trovato per ID: " . $post_id;
        return $debug_info;
    }
    
    // Ottieni i campi ACF raw
    $raw_fields = get_fields($post_id);
    $debug_info['acf_fields_raw'] = $raw_fields;
    $debug_info['acf_fields_count'] = is_array($raw_fields) ? count($raw_fields) : 0;
    
    if (empty($raw_fields)) {
        $debug_info['errors'][] = "Nessun campo ACF trovato";
        return $debug_info;
    }
    
    // Ottieni i dati formattati
    $formatted_data = format_acf_array($raw_fields);
    $debug_info['acf_formatted'] = $formatted_data;
    $debug_info['acf_formatted_count'] = is_array($formatted_data) ? count($formatted_data) : 0;
    
    return $debug_info;
}

/**
 * Dump and die per campi ACF e variabili (stile Laravel)
 * Usa Symfony VarDumper se disponibile, altrimenti fallback a var_dump
 *
 * @param mixed $data Dati da visualizzare (può essere un nome campo ACF o una variabile)
 * @return void
 */
/**
 * Dump and Die - Funzione generica per debug (stile Laravel)
 * Usa quella di Symfony se disponibile, altrimenti ne crea una custom
 * 
 * @param mixed ...$vars Variabili da dumpare
 * @return void
 */
if (!function_exists('dd')) {
    function dd(...$vars) {
        if (!WP_DEBUG && !current_user_can('administrator')) {
            return;
        }
        
        foreach ($vars as $var) {
            // Usa Symfony VarDumper se disponibile (stile Laravel)
            if (class_exists('\Symfony\Component\VarDumper\VarDumper')) {
                \Symfony\Component\VarDumper\VarDumper::dump($var);
            } else {
                // Fallback: usa var_dump con formattazione
                echo '<div style="background: #1e1e1e; color: #d4d4d4; padding: 20px; margin: 20px; border-radius: 8px; font-family: monospace; font-size: 13px; z-index: 9999; position: relative;">';
                echo '<pre style="margin: 0; white-space: pre-wrap; word-wrap: break-word;">';
                var_dump($var);
                echo '</pre>';
                echo '</div>';
            }
        }
        
        die();
    }
}

function dd_acf($data) {
    if (!WP_DEBUG && !current_user_can('administrator')) {
        return;
    }
    
    // Se è una stringa, potrebbe essere un nome campo ACF
    if (is_string($data) && function_exists('get_field')) {
        $post_id = get_current_object_id();
        $field_name = $data;
        $field_value = get_acf_field($field_name, $post_id);
        
        // Usa Symfony VarDumper se disponibile (stile Laravel)
        if (class_exists('\Symfony\Component\VarDumper\VarDumper')) {
            \Symfony\Component\VarDumper\VarDumper::dump([
                'field_name' => $field_name,
                'post_id' => $post_id,
                'code' => "@acf('{$field_name}')",
                'value' => $field_value,
                'field_object' => function_exists('get_field_object') ? get_field_object($field_name, $post_id) : null,
            ]);
        } else {
            // Fallback: usa dump() se disponibile, altrimenti var_dump
            if (function_exists('dump')) {
                dump([
                    'field_name' => $field_name,
                    'post_id' => $post_id,
                    'code' => "@acf('{$field_name}')",
                    'value' => $field_value,
                    'field_object' => function_exists('get_field_object') ? get_field_object($field_name, $post_id) : null,
                ]);
            } else {
                echo '<div style="background: #1e1e1e; color: #d4d4d4; padding: 20px; margin: 20px; border-radius: 8px; font-family: monospace; font-size: 13px; z-index: 9999;">';
                echo '<div style="color: #4ec9b0; font-weight: bold; margin-bottom: 15px; font-size: 16px;">🔍 Dump Campo ACF: <span style="color: #ce9178;">' . htmlspecialchars($field_name) . '</span></div>';
                echo '<div style="margin-bottom: 15px; padding: 10px; background: #252526; border-radius: 4px;">';
                echo '<div style="color: #9cdcfe; margin-bottom: 5px;"><strong>Post ID:</strong> ' . $post_id . '</div>';
                echo '<div style="color: #9cdcfe;"><strong>Codice:</strong> <span style="color: #ce9178;">@acf(\'' . htmlspecialchars($field_name) . '\')</span></div>';
                echo '</div>';
                echo '<pre style="margin: 0; background: #252526; padding: 15px; border-radius: 4px; overflow-x: auto;">';
                var_dump($field_value);
                echo '</pre>';
                echo '</div>';
            }
        }
    } else {
        // Usa Symfony VarDumper se disponibile
        if (class_exists('\Symfony\Component\VarDumper\VarDumper')) {
            \Symfony\Component\VarDumper\VarDumper::dump($data);
        } else {
            // Fallback
            if (function_exists('dump')) {
                dump($data);
            } else {
                echo '<div style="background: #1e1e1e; color: #d4d4d4; padding: 20px; margin: 20px; border-radius: 8px; font-family: monospace; font-size: 13px; z-index: 9999;">';
                echo '<pre style="margin: 0; background: #252526; padding: 15px; border-radius: 4px; overflow-x: auto;">';
                var_dump($data);
                echo '</pre>';
                echo '</div>';
            }
        }
    }
    
    die();
}

/**
 * Dump senza fermare l'esecuzione (stile Laravel)
 *
 * @param mixed $data Dati da visualizzare
 * @return mixed I dati passati (per concatenazione)
 */
function dump_acf($data) {
    if (!WP_DEBUG && !current_user_can('administrator')) {
        return $data;
    }
    
    // Se è una stringa, potrebbe essere un nome campo ACF
    if (is_string($data) && function_exists('get_field')) {
        $post_id = get_current_object_id();
        $field_name = $data;
        $field_value = get_acf_field($field_name, $post_id);
        
        if (class_exists('\Symfony\Component\VarDumper\VarDumper')) {
            \Symfony\Component\VarDumper\VarDumper::dump([
                'field_name' => $field_name,
                'post_id' => $post_id,
                'code' => "@acf('{$field_name}')",
                'value' => $field_value,
            ]);
        } else {
            if (function_exists('dump')) {
                dump([
                    'field_name' => $field_name,
                    'post_id' => $post_id,
                    'code' => "@acf('{$field_name}')",
                    'value' => $field_value,
                ]);
            } else {
                echo '<div style="background: #1e1e1e; color: #d4d4d4; padding: 10px; margin: 10px; border-radius: 4px; font-family: monospace; font-size: 12px;">';
                echo '<div style="color: #4ec9b0;">@acf(\'' . htmlspecialchars($field_name) . '\')</div>';
                echo '<pre style="margin: 5px 0 0 0; background: #252526; padding: 10px; border-radius: 4px; overflow-x: auto;">';
                var_dump($field_value);
                echo '</pre>';
                echo '</div>';
            }
        }
    } else {
        if (class_exists('\Symfony\Component\VarDumper\VarDumper')) {
            \Symfony\Component\VarDumper\VarDumper::dump($data);
        } else {
            if (function_exists('dump')) {
                dump($data);
            } else {
                echo '<div style="background: #1e1e1e; color: #d4d4d4; padding: 10px; margin: 10px; border-radius: 4px; font-family: monospace; font-size: 12px;">';
                echo '<pre style="margin: 0; background: #252526; padding: 10px; border-radius: 4px; overflow-x: auto;">';
                var_dump($data);
                echo '</pre>';
                echo '</div>';
            }
        }
    }
    
    return $data;
}
