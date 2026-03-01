@php
    // Gruppi di pagine → variante header
    $header_group = 'default';

    if (is_front_page() || is_page('contatti')) {
        // Home e Contatti
        $header_group = 'home_contatti';
    } elseif (is_page(['partner', 'servizi'])) {
        // Partner e Servizi
        $header_group = 'partner_servizi';
    } elseif (is_page('chi-siamo')) {
        // Chi siamo
        $header_group = 'chi_siamo';
    } elseif (is_page('strutture')) {
        // Strutture
        $header_group = 'strutture';
    }

    // Mappa varianti → colori + icona + bottone Contatti
    $header_variants = [
        'home_contatti' => [
            'bg'        => 'transparent',
            'textClass' => 'text-white',
            'icon'      => $acf_data->header->icone->icona_white ?? null,
            'buttonBg'  => '#FFFFFF',
            'buttonText'=> '#16243D',
        ],
        'partner_servizi' => [
            'bg'        => '#FFFFFF',
            'textClass' => 'text-darkblue',
            'icon'      => $acf_data->header->icone->icona_blue ?? null,
            'buttonBg'  => '#4693D0',
            'buttonText'=> '#FFFFFF',
        ],
        'chi_siamo' => [
            'bg'        => '#16243D',
            'textClass' => 'text-white',
            'icon'      => $acf_data->header->icone->icona_blue ?? null,
            'buttonBg'  => '#4693D0',
            'buttonText'=> '#16243D',
        ],
        'strutture' => [
            'bg'        => '#0C75BB',
            'textClass' => 'text-white',
            'icon'      => $acf_data->header->icone->icona_darkblue ?? null,
            'buttonBg'  => '#16243D',
            'buttonText'=> '#FFFFFF',
        ],
        'default' => [
            'bg'        => '#ffffff',
            'textClass' => 'text-darkblue',
            'icon'      => $acf_data->header->icone->icona_blue ?? null,
            'buttonBg'  => '#0C75BB',
            'buttonText'=> '#FFFFFF',
        ],
    ];

    $currentHeader = $header_variants[$header_group] ?? $header_variants['default'];
@endphp

<header id="main-header" class="fixed w-full top-0 left-0 shadow-sm z-50 {{ $currentHeader['textClass'] }}" 
        data-header-group="{{ $header_group }}"
        style="background-color: {{ $currentHeader['bg'] }}; transition: background-color 0.5s ease-in-out;">
    <div class="container mx-auto px-4 py-4">
        <div class="flex justify-between items-center">
            <div class="flex items-center">
                <a href="{{ home_url('/') }}">
                    <img src="{!! get_image_url_from_variable($currentHeader['icon'] ?? null) !!}" alt="{{ get_bloginfo('name') }}">
                </a>
            </div>
            
            <nav class="hidden md:flex space-x-6">
                <?php
                // Walker personalizzato per applicare stile custom alla voce "Contatti"
                class Custom_Menu_Walker extends Walker_Nav_Menu {
                    private $headerConfig;
                    
                    public function __construct($headerConfig = []) {
                        $this->headerConfig = $headerConfig;
                    }
                    
                    function start_el(&$output, $item, $depth = 0, $args = null, $id = 0) {
                        $indent = ($depth) ? str_repeat("\t", $depth) : '';
                        
                        $classes = empty($item->classes) ? array() : (array) $item->classes;
                        $classes[] = 'menu-item-' . $item->ID;
                        
                        // Se è la voce "Contatti", aggiungi stile custom per il bottone
                        $is_contatti = (trim($item->title) === 'Contatti');
                        $base_text_class = isset($this->headerConfig['textClass']) ? $this->headerConfig['textClass'] : 'text-darkblue';

                        // Verifica se la voce è attiva (WordPress aggiunge classi come current-menu-item, current_page_item, etc.)
                        $is_active = in_array('current-menu-item', $classes) || 
                                     in_array('current_page_item', $classes) || 
                                     in_array('current_page_parent', $classes) ||
                                     in_array('current-menu-ancestor', $classes);

                        // Colori bottone da varianti header
                        $button_bg   = $this->headerConfig['buttonBg']   ?? '#0C75BB';
                        $button_text = $this->headerConfig['buttonText'] ?? '#FFFFFF';

                        if ($is_contatti) {
                            // Bottone Contatti: padding/shape via classi, colori via style inline
                            $link_classes = 'px-8 py-3 rounded-full text-[16px] font-semibold';
                            $link_style   = ' style="background-color: ' . esc_attr($button_bg) . '; color: ' . esc_attr($button_text) . ';"';
                        } else {
                            // Per le altre voci: aggiungi font-leabo se attiva
                            $link_classes = 'text-[16px] ' . esc_attr($base_text_class);
                            if ($is_active && !$is_contatti) {
                                $link_classes .= ' font-leabo';
                            }
                            $link_style   = '';
                        }
                        
                        $output .= $indent . '<li class="' . implode(' ', $classes) . '">';
                        
                        $attributes = !empty($item->url) ? ' href="' . esc_attr($item->url) . '"' : '';
                        $attributes .= ' class="' . $link_classes . '"' . $link_style;
                        
                        $item_output = isset($args->before) ? $args->before : '';
                        $item_output .= '<a' . $attributes . '>';
                        $item_output .= (isset($args->link_before) ? $args->link_before : '') . apply_filters('the_title', $item->title, $item->ID) . (isset($args->link_after) ? $args->link_after : '');
                        $item_output .= '</a>';
                        $item_output .= isset($args->after) ? $args->after : '';
                        
                        $output .= apply_filters('walker_nav_menu_start_el', $item_output, $item, $depth, $args);
                    }
                    
                    function end_el(&$output, $item, $depth = 0, $args = null) {
                        $output .= "</li>\n";
                    }
                }
                
                // Usa il menu WP chiamato "menu" con il walker personalizzato
                wp_nav_menu([
                    'menu'        => 'menu', // nome del menu creato in WP
                    'container'   => false,
                    'menu_class'  => 'flex space-x-6',
                    'walker'      => new Custom_Menu_Walker($currentHeader),
                    'fallback_cb' => function() {
                        echo '<a href="' . home_url('/') . '" class="text-[16px] text-white px-3 py-2">Home</a>';
                    }
                ]);
                ?>
            </nav>
            
            <button class="md:hidden focus:outline-none focus:ring-2 focus:ring-blue-500 rounded-md p-2" 
                    style="color: {{ $currentHeader['buttonBg'] ?? '#0C75BB' }};"
                    onclick="toggleMobileMenu()">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                </svg>
            </button>
        </div>
        
        <!-- Mobile Menu -->
        <div
            id="mobile-menu"
            class="md:hidden fixed inset-0 z-50 flex items-center justify-center transform -translate-y-full pointer-events-none transition-transform duration-500 ease-in-out"
            style="background-color: #0C75BB;">
            <button class="absolute top-4 right-4 focus:outline-none p-2 text-white"
                    onclick="toggleMobileMenu()">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
            <div class="flex flex-col items-center space-y-6 [&_a]:text-white [&_a]:text-[2rem] [&_a]:font-medium">
                <?php
                // Stesso menu "menu" anche per il mobile con walker personalizzato
                wp_nav_menu([
                    'menu'        => 'menu',
                    'container'   => false,
                    'menu_class'  => 'flex flex-col items-center space-y-6',
                    'walker'      => new Custom_Menu_Walker($currentHeader),
                    'fallback_cb' => function() {
                        echo '<a href="' . home_url('/') . '" class="text-white px-3 py-2 rounded-md text-sm font-medium">Home</a>';
                    }
                ]);
                ?>
            </div>

            <div class="absolute bottom-8 left-1/2 -translate-x-1/2">
                <img class="h-8" src="{!! get_image_url_from_variable($acf_data->header->icone->icona_white ?? null) !!}" alt="{{ get_bloginfo('name') }}">
            </div>
        </div>
    </div>
</header>

<script>
function toggleMobileMenu() {
    const menu = document.getElementById('mobile-menu');
    const body = document.body;
    const isOpen = menu.classList.contains('translate-y-0');

    if (isOpen) {
        // Chiudi: spingi verso l'alto e nascondi
        menu.classList.remove('translate-y-0', 'pointer-events-auto');
        menu.classList.add('-translate-y-full', 'pointer-events-none');
        body.style.overflow = '';
    } else {
        // Apri: fai scorrere dall'alto verso il basso
        menu.classList.remove('-translate-y-full', 'pointer-events-none');
        menu.classList.add('translate-y-0', 'pointer-events-auto');
        body.style.overflow = 'hidden';
    }
}

// Gestione cambio background header su scroll per Home e Contatti
document.addEventListener('DOMContentLoaded', function() {
    const header = document.getElementById('main-header');
    const headerGroup = header ? header.getAttribute('data-header-group') : '';
    
    // Applica solo su Home e Contatti
    if (headerGroup === 'home_contatti') {
        const scrollColor = '#4693d0';
        const defaultColor = 'transparent';
        
        function handleScroll() {
            if (window.scrollY > 0) {
                header.style.backgroundColor = scrollColor;
            } else {
                header.style.backgroundColor = defaultColor;
            }
        }
        
        // Controlla lo stato iniziale
        handleScroll();
        
        // Ascolta lo scroll
        window.addEventListener('scroll', handleScroll);
    }
});
</script>
