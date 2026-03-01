{{-- Componente Debug ACF - Riutilizzabile in tutte le pagine --}}
@if (WP_DEBUG || current_user_can('administrator'))
    <style>
        .group-children {
            transition: all 0.2s ease;
        }
    </style>
    @php
        // Ottieni l'ID corretto dell'oggetto corrente
        $current_post_id = get_current_object_id();

        // Ottieni informazioni di debug complete
        $debug_info = debug_acf_data($current_post_id);

        // Ottieni i dati ACF formattati
        $acf_data = get_acf_post_data($current_post_id);

        // Ottieni i dati ACF di Header e Footer (sempre disponibili)
        $header_data = [];
        $footer_data = [];
        if (function_exists('get_acf_header_page_id')) {
            $header_id = get_acf_header_page_id();
            if ($header_id) {
                $header_data = get_acf_post_data($header_id);
            }
        }
        if (function_exists('get_acf_footer_page_id')) {
            $footer_id = get_acf_footer_page_id();
            if ($footer_id) {
                $footer_data = get_acf_post_data($footer_id);
            }
        }

        // Informazioni aggiuntive per debug
        $context_info = [
            'is_home' => is_home(),
            'is_front_page' => is_front_page(),
            'is_single' => is_single(),
            'is_page' => is_page(),
            'is_category' => is_category(),
            'is_tag' => is_tag(),
            'is_tax' => is_tax(),
            'queried_object_id' => get_queried_object_id(),
            'in_the_loop' => in_the_loop(),
            'current_url' => $_SERVER['REQUEST_URI'] ?? '',
        ];
    @endphp

    {{-- MODALE ACF DEBUG --}}
    <div id="acf-debug-modal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-7xl w-full max-h-[90vh] overflow-hidden">
                {{-- Header della modale --}}
                <div class="border-b border-gray-200 bg-gray-50">
                    <div class="flex items-center justify-between p-6 pb-4">
                        <div>
                            <h2 class="text-2xl font-bold text-gray-900">🔍 Debug ACF Fields</h2>
                            <div class="text-sm text-gray-600 mt-1">
                                <p><strong>Post ID:</strong> {{ $debug_info['post_id'] ?? 'N/A' }} |
                                    <strong>Tipo:</strong> {{ $debug_info['post_type'] ?? 'N/A' }} |
                                    <strong>Campi:</strong> {{ $debug_info['acf_fields_count'] ?? 0 }}
                                </p>
                                <p><strong>Contesto:</strong>
                                    @if ($context_info['is_home'])
                                        Home
                                    @elseif($context_info['is_front_page'])
                                        Front Page
                                    @elseif($context_info['is_single'])
                                        Single Post
                                    @elseif($context_info['is_page'])
                                        Page
                                    @elseif($context_info['is_category'])
                                        Category
                                    @elseif($context_info['is_tag'])
                                        Tag
                                    @elseif($context_info['is_tax'])
                                        Taxonomy
                                    @else
                                        Other
                                    @endif
                                    | <strong>URL:</strong> {{ $context_info['current_url'] }}
                                </p>
                            </div>
                        </div>
                        <button id="close-modal" class="text-gray-400 hover:text-gray-600 transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                    
                    {{-- Tab Navigation --}}
                    <div class="flex border-t border-gray-200 px-6">
                        <button id="tab-fields" class="tab-button active px-4 py-3 text-sm font-medium text-gray-700 border-b-2 border-blue-500 -mb-px">
                            📋 Campi ACF
                        </button>
                        <button id="tab-global" class="tab-button px-4 py-3 text-sm font-medium text-gray-500 hover:text-gray-700 border-b-2 border-transparent -mb-px">
                            🌐 Header & Footer
                        </button>
                        <button id="tab-helpers" class="tab-button px-4 py-3 text-sm font-medium text-gray-500 hover:text-gray-700 border-b-2 border-transparent -mb-px">
                            🔧 Helper Functions
                        </button>
                    </div>
                </div>

                {{-- Contenuto della modale --}}
                {{-- Tab: Campi ACF --}}
                <div id="tab-fields-content" class="tab-content">
                    <div class="flex h-[calc(90vh-180px)]">
                        {{-- Sidebar Tree Navigation --}}
                        <div class="w-1/3 border-r border-gray-200 overflow-y-auto">
                            <div id="tree-container" class="p-4">
                            @if (!empty($debug_info['errors']))
                                <div class="bg-red-50 border border-red-200 rounded-lg p-3 mb-4">
                                    <h3 class="font-semibold text-red-800 mb-2 text-sm">❌ Errori:</h3>
                                    <ul class="text-red-700 text-xs list-disc list-inside">
                                        @foreach ($debug_info['errors'] as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            @if (!empty($acf_data) && is_array($acf_data))
                                <div id="tree-root" class="space-y-1">
                                    @php
                                        /**
                                         * Render ricorsivo dell'albero dei campi ACF.
                                         * Usa un ID basato sul path per evitare conflitti tra tab (Header/Footer vs campi normali).
                                         */
                                        function renderAllFields($fields, $level = 0)
                                        {
                                            foreach ($fields as $field) {
                                                $isGroup = $field['is_group'] && !empty($field['group_children']);
                                                // ID univoco basato sul path del campo (niente counter condiviso)
                                                $groupId = $isGroup ? 'group-' . md5($field['path']) : '';
                                                
                                                echo '<div class="field-node" data-path="' .
                                                    htmlspecialchars($field['path'], ENT_QUOTES) .
                                                    '" data-level="' .
                                                    $level .
                                                    '">';
                                                
                                                // Header del campo/gruppo
                                                if ($isGroup) {
                                                    // Per i gruppi: clic sul nome apre/chiude l'accordion
                                                    echo '<div class="flex items-center py-1 px-2 rounded hover:bg-gray-100 transition-colors cursor-pointer" style="margin-left: ' . ($level * 16) . 'px;" onclick="toggleGroup(\'' . $groupId . '\')">';
                                                    
                                                    // Icona cartella per i gruppi
                                                    echo '<span class="mr-2 text-gray-400 text-xs">📁</span>';
                                                    
                                                    // Nome gruppo (cliccabile per aprire/chiudere)
                                                    echo '<span class="font-medium text-gray-900 flex-1">' .
                                                        htmlspecialchars($field['key']) .
                                                        '</span>';
                                                } else {
                                                    // Per i campi normali: clic sul nome seleziona il campo
                                                    echo '<div class="flex items-center py-1 px-2 rounded hover:bg-gray-100 transition-colors" style="margin-left: ' . ($level * 16) . 'px;">';
                                                    
                                                    // Icona punto per i campi normali
                                                    echo '<span class="mr-2 text-gray-300 text-xs">•</span>';
                                                    
                                                    // Nome campo (cliccabile per selezionare)
                                                    echo '<span class="font-medium text-gray-900 flex-1 cursor-pointer" onclick="selectField(\'' . htmlspecialchars($field['path'], ENT_QUOTES) . '\', \'' . htmlspecialchars($field['key'], ENT_QUOTES) . '\', \'' . htmlspecialchars($field['type'], ENT_QUOTES) . '\')">' .
                                                        htmlspecialchars($field['key']) .
                                                        '</span>';
                                                }

                                                // Badge tipo
                                                $badgeClass = '';
                                                switch ($field['type']) {
                                                    case 'image':
                                                        $badgeClass = 'bg-blue-100 text-blue-800';
                                                        break;
                                                    case 'link':
                                                        $badgeClass = 'bg-green-100 text-green-800';
                                                        break;
                                                    case 'group':
                                                        $badgeClass = 'bg-purple-100 text-purple-800';
                                                        break;
                                                    case 'text':
                                                        $badgeClass = 'bg-gray-100 text-gray-800';
                                                        break;
                                                    case 'number':
                                                        $badgeClass = 'bg-orange-100 text-orange-800';
                                                        break;
                                                    case 'color':
                                                        $badgeClass = 'bg-pink-100 text-pink-800';
                                                        break;
                                                    default:
                                                        $badgeClass = 'bg-yellow-100 text-yellow-800';
                                                }
                                                echo '<span class="px-2 py-1 text-xs rounded-full ml-2 ' .
                                                    $badgeClass .
                                                    '">' .
                                                    htmlspecialchars($field['type']) .
                                                    '</span>';

                                                echo '</div>';

                                                // Renderizza i campi figli se è un gruppo (nascosti di default)
                                                if ($isGroup) {
                                                    echo '<div id="' . $groupId . '" class="group-children hidden" style="margin-left: ' . (($level + 1) * 16) . 'px;">';
                                                    renderAllFields($field['group_children'], $level + 1);
                                                    echo '</div>';
                                                }
                                                
                                                echo '</div>';
                                            }
                                        }
                                    @endphp

                                    {!! renderAllFields($acf_data) !!}
                                </div>
                            @else
                                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                                    <p class="text-yellow-700 text-sm"><strong>⚠️ Nessun campo ACF trovato!</strong></p>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Main Content Area --}}
                    <div class="flex-1 overflow-y-auto">
                        <div id="content-area" class="p-6">
                            <div class="text-center text-gray-500 py-12">
                                <div class="text-6xl mb-4">🔍</div>
                                <h3 class="text-xl font-semibold mb-2">Seleziona un campo</h3>
                                <p class="text-sm">Clicca su un campo nell'albero per vedere i dettagli</p>
                            </div>
                        </div>
                    </div>
                    </div>
                </div>
                
                {{-- Tab: Header & Footer --}}
                <div id="tab-global-content" class="tab-content hidden">
                    <div class="flex h-[calc(90vh-180px)]">
                        {{-- Sidebar Tree Navigation --}}
                        <div class="w-1/3 border-r border-gray-200 overflow-y-auto">
                            <div id="tree-global-container" class="p-4">
                                @if (!empty($header_data) || !empty($footer_data))
                                    @if (!empty($header_data))
                                        <div class="mb-6">
                                            <h3 class="text-lg font-semibold text-gray-900 mb-3 pb-2 border-b">📄 Header</h3>
                                            {!! renderAllFields($header_data) !!}
                                        </div>
                                    @endif
                                    @if (!empty($footer_data))
                                        <div class="mb-6">
                                            <h3 class="text-lg font-semibold text-gray-900 mb-3 pb-2 border-b">📄 Footer</h3>
                                            {!! renderAllFields($footer_data) !!}
                                        </div>
                                    @endif
                                @else
                                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                                        <p class="text-yellow-800 text-sm">
                                            <strong>Nessun campo trovato</strong><br>
                                            Crea i gruppi di campi ACF e assegnali alle pagine "Impostazioni Header (ACF)" e "Impostazioni Footer (ACF)".
                                        </p>
                                    </div>
                                @endif
                            </div>
                        </div>
                        
                        {{-- Main Content Area --}}
                        <div class="flex-1 overflow-y-auto">
                            <div id="field-details-global" class="p-6">
                                <div class="text-center text-gray-500 py-12">
                                    <div class="text-6xl mb-4">🔍</div>
                                    <h3 class="text-xl font-semibold mb-2">Seleziona un campo</h3>
                                    <p class="text-sm">Clicca su un campo nell'albero per vedere i dettagli</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                {{-- Tab: Helper Functions --}}
                <div id="tab-helpers-content" class="tab-content hidden">
                    <div class="h-[calc(90vh-180px)] overflow-y-auto p-6">
                        <div class="max-w-5xl mx-auto">
                            <h3 class="text-xl font-bold text-gray-900 mb-6">📚 Funzioni Helper Disponibili</h3>
                            
                            @php
                                $helper_functions = get_acf_helper_functions_docs();
                            @endphp
                            
                            <div class="space-y-4">
                                @foreach ($helper_functions as $func)
                                    <div class="bg-white border border-gray-200 rounded-lg p-5 hover:shadow-md transition-shadow">
                                        <div class="flex items-start justify-between mb-3">
                                            <div class="flex-1">
                                                <h4 class="text-lg font-bold text-gray-900 mb-1">
                                                    <code class="text-blue-600">{{ $func['name'] }}</code>
                                                </h4>
                                                <p class="text-gray-600 text-sm mb-3">{{ $func['description'] }}</p>
                                                
                                                <div class="space-y-2">
                                                    <div>
                                                        <span class="text-xs font-semibold text-gray-500 uppercase">Parametri:</span>
                                                        <code class="ml-2 text-sm text-gray-700">({{ implode(', ', $func['params']) }})</code>
                                                    </div>
                                                    
                                                    <div>
                                                        <span class="text-xs font-semibold text-gray-500 uppercase">Ritorna:</span>
                                                        <code class="ml-2 text-sm text-gray-700">{{ $func['return'] }}</code>
                                                    </div>
                                                    
                                                    @if($func['example'])
                                                        <div>
                                                            <span class="text-xs font-semibold text-gray-500 uppercase">Esempio PHP:</span>
                                                            <div class="mt-1 bg-gray-900 text-green-400 p-2 rounded text-xs font-mono">
                                                                {{ $func['example'] }}
                                                            </div>
                                                        </div>
                                                    @endif
                                                    
                                                    @if($func['blade'])
                                                        <div>
                                                            <span class="text-xs font-semibold text-gray-500 uppercase">Direttiva Blade:</span>
                                                            <div class="mt-1 bg-gray-900 text-green-400 p-2 rounded text-xs font-mono">
                                                                {{ $func['blade'] }}
                                                            </div>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- BOTTONE FISSO PER APRIRE LA MODALE --}}
    <button id="acf-debug-btn"
        class="fixed bottom-4 left-4 bg-blue-600 hover:bg-blue-700 text-white p-3 rounded-full shadow-lg transition-all duration-200 hover:scale-105 z-40">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z">
            </path>
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z">
            </path>
        </svg>
    </button>

    <script>
        // Dati ACF per la navigazione
        const acfData = @json($acf_data ?? []);
        const headerData = @json($header_data ?? []);
        const footerData = @json($footer_data ?? []);
        let currentPath = '';

        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('acf-debug-modal');
            const openBtn = document.getElementById('acf-debug-btn');
            const closeBtn = document.getElementById('close-modal');
            
            // Gestione Tab
            const tabFields = document.getElementById('tab-fields');
            const tabGlobal = document.getElementById('tab-global');
            const tabHelpers = document.getElementById('tab-helpers');
            const contentFields = document.getElementById('tab-fields-content');
            const contentGlobal = document.getElementById('tab-global-content');
            const contentHelpers = document.getElementById('tab-helpers-content');
            
            function switchTab(activeTab, inactiveTabs, activeContent, inactiveContents) {
                // Aggiorna tab attivo
                activeTab.classList.add('active', 'text-gray-700', 'border-blue-500');
                activeTab.classList.remove('text-gray-500', 'border-transparent');
                
                // Aggiorna tab inattivi
                inactiveTabs.forEach(tab => {
                    tab.classList.remove('active', 'text-gray-700', 'border-blue-500');
                    tab.classList.add('text-gray-500', 'border-transparent');
                });
                
                // Aggiorna contenuto attivo
                activeContent.classList.remove('hidden');
                
                // Aggiorna contenuti inattivi
                inactiveContents.forEach(content => {
                    content.classList.add('hidden');
                });
            }
            
            tabFields.addEventListener('click', function() {
                switchTab(tabFields, [tabGlobal, tabHelpers], contentFields, [contentGlobal, contentHelpers]);
            });
            
            tabGlobal.addEventListener('click', function() {
                switchTab(tabGlobal, [tabFields, tabHelpers], contentGlobal, [contentFields, contentHelpers]);
            });
            
            tabHelpers.addEventListener('click', function() {
                switchTab(tabHelpers, [tabFields, tabGlobal], contentHelpers, [contentFields, contentGlobal]);
            });

            // Apri modale
            openBtn.addEventListener('click', function() {
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            });

            // Chiudi modale
            function closeModal() {
                modal.classList.add('hidden');
                document.body.style.overflow = 'auto';
            }

            closeBtn.addEventListener('click', closeModal);

            // Chiudi cliccando fuori dalla modale
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    closeModal();
                }
            });

            // Chiudi con ESC
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                    closeModal();
                }
            });
        });

        // Funzione per verificare se una stringa è un colore esadecimale valido
        function isValidHexColor(str) {
            if (!str || typeof str !== 'string') return false;
            return /^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/.test(str.trim());
        }

        // Funzione per aprire/chiudere un gruppo (accordion)
        function toggleGroup(groupId) {
            const groupElement = document.getElementById(groupId);
            
            if (!groupElement) return;
            
            // Toggle visibilità
            groupElement.classList.toggle('hidden');
        }

        // Funzione per selezionare un campo
        function selectField(path, key, type) {
            currentPath = path;
            // Determina quale tab è attivo
            const isGlobalTab = !document.getElementById('tab-global-content').classList.contains('hidden');
            
            if (isGlobalTab) {
                showFieldDetailsGlobal(path, key, type);
            } else {
                showFieldDetails(path, key, type);
            }
        }

        // Funzione per convertire il path in nome campo per l'helper
        function pathToFieldName(path) {
            // Rimuovi $acf_data-> dall'inizio
            let fieldName = path.replace(/^\$acf_data->/, '');
            // Converti -> in .
            fieldName = fieldName.replace(/->/g, '.');
            return fieldName;
        }

        // Funzione per mostrare i dettagli del campo
        function showFieldDetails(path, key, type) {
            const contentArea = document.getElementById('content-area');
            const fieldData = findFieldByPath(acfData, path);

            if (!fieldData) {
                contentArea.innerHTML =
                    '<div class="text-center text-red-500 py-12"><h3 class="text-xl">Campo non trovato</h3></div>';
                return;
            }

            // Converti il path in nome campo per l'helper
            const fieldName = pathToFieldName(path);
            const helperCode = '@' + 'acf(\'' + fieldName + '\')';

            let html = `
        <div class="bg-white border border-gray-200 rounded-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-2xl font-bold text-gray-900">${key}</h2>
                <span class="px-3 py-1 text-sm rounded-full
                    ${type === 'image' ? 'bg-blue-100 text-blue-800' : ''}
                    ${type === 'link' ? 'bg-green-100 text-green-800' : ''}
                    ${type === 'group' ? 'bg-purple-100 text-purple-800' : ''}
                    ${type === 'text' ? 'bg-gray-100 text-gray-800' : ''}
                    ${type === 'number' ? 'bg-orange-100 text-orange-800' : ''}
                    ${type === 'color' ? 'bg-pink-100 text-pink-800' : ''}
                    ${!['image', 'link', 'group', 'text', 'number', 'color'].includes(type) ? 'bg-yellow-100 text-yellow-800' : ''}">
                    ${type}
                </span>
            </div>
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Codice:</label>
    `;
            
            // Se è un link, mostra campi separati per titolo, url e target
            if (type === 'link' && fieldData.value) {
                const basePath = path;
                const baseFieldName = pathToFieldName(basePath);
                
                // Costruisci le stringhe helper usando template literals
                const helperTitle = `@${'acf'}('${baseFieldName}.title')`;
                const helperUrl = `@${'acf'}('${baseFieldName}.url')`;
                const helperTarget = `@${'acf'}('${baseFieldName}.target')`;
                
                const objPathTitle = `${basePath}->title`;
                const objPathUrl = `${basePath}->url`;
                const objPathTarget = `${basePath}->target`;
                
                html += `
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1 uppercase">Titolo:</label>
                        <div class="space-y-2">
                            <div class="flex items-center space-x-2">
                                <div class="bg-gray-900 text-green-400 p-3 rounded text-sm font-mono flex-1">
                                    ${objPathTitle}
                                </div>
                                <button class="copy-btn-field bg-blue-500 hover:bg-blue-600 text-white px-3 py-2 rounded text-sm transition-colors" data-copy="${objPathTitle.replace(/"/g, '&quot;').replace(/'/g, '&#39;')}">
                                    📋 Copia
                                </button>
                            </div>
                            <div class="flex items-center space-x-2">
                                <div class="bg-gray-900 text-blue-400 p-3 rounded text-sm font-mono flex-1">
                                    ${helperTitle}
                                </div>
                                <button class="copy-btn-field bg-blue-500 hover:bg-blue-600 text-white px-3 py-2 rounded text-sm transition-colors" data-copy="${helperTitle.replace(/"/g, '&quot;').replace(/'/g, '&#39;')}">
                                    📋 Copia
                                </button>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1 uppercase">URL:</label>
                        <div class="space-y-2">
                            <div class="flex items-center space-x-2">
                                <div class="bg-gray-900 text-green-400 p-3 rounded text-sm font-mono flex-1">
                                    ${objPathUrl}
                                </div>
                                <button class="copy-btn-field bg-blue-500 hover:bg-blue-600 text-white px-3 py-2 rounded text-sm transition-colors" data-copy="${objPathUrl.replace(/"/g, '&quot;').replace(/'/g, '&#39;')}">
                                    📋 Copia
                                </button>
                            </div>
                            <div class="flex items-center space-x-2">
                                <div class="bg-gray-900 text-blue-400 p-3 rounded text-sm font-mono flex-1">
                                    ${helperUrl}
                                </div>
                                <button class="copy-btn-field bg-blue-500 hover:bg-blue-600 text-white px-3 py-2 rounded text-sm transition-colors" data-copy="${helperUrl.replace(/"/g, '&quot;').replace(/'/g, '&#39;')}">
                                    📋 Copia
                                </button>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1 uppercase">Target:</label>
                        <div class="space-y-2">
                            <div class="flex items-center space-x-2">
                                <div class="bg-gray-900 text-green-400 p-3 rounded text-sm font-mono flex-1">
                                    ${objPathTarget}
                                </div>
                                <button class="copy-btn-field bg-blue-500 hover:bg-blue-600 text-white px-3 py-2 rounded text-sm transition-colors" data-copy="${objPathTarget.replace(/"/g, '&quot;').replace(/'/g, '&#39;')}">
                                    📋 Copia
                                </button>
                            </div>
                            <div class="flex items-center space-x-2">
                                <div class="bg-gray-900 text-blue-400 p-3 rounded text-sm font-mono flex-1">
                                    ${helperTarget}
                                </div>
                                <button class="copy-btn-field bg-blue-500 hover:bg-blue-600 text-white px-3 py-2 rounded text-sm transition-colors" data-copy="${helperTarget.replace(/"/g, '&quot;').replace(/'/g, '&#39;')}">
                                    📋 Copia
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            } else {
                // Per gli altri tipi, mostra entrambe le versioni
                html += `
                <div class="space-y-2">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1 uppercase">Con oggetto $acf_data:</label>
                        <div class="flex items-center space-x-2">
                            <div class="bg-gray-900 text-green-400 p-3 rounded text-sm font-mono flex-1">
                                ${path}
                            </div>
                            <button class="copy-btn-field bg-blue-500 hover:bg-blue-600 text-white px-3 py-2 rounded text-sm transition-colors" data-copy="${path.replace(/"/g, '&quot;').replace(/'/g, '&#39;')}">
                                📋 Copia
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1 uppercase">Con helper @{{ '@acf' }}:</label>
                        <div class="flex items-center space-x-2">
                            <div class="bg-gray-900 text-blue-400 p-3 rounded text-sm font-mono flex-1">
                                ${helperCode}
                            </div>
                            <button class="copy-btn-field bg-blue-500 hover:bg-blue-600 text-white px-3 py-2 rounded text-sm transition-colors" data-copy="${helperCode.replace(/"/g, '&quot;').replace(/'/g, '&#39;')}">
                                📋 Copia
                            </button>
                        </div>
                    </div>
                </div>
            `;
            }
            
            html += `
            </div>
    `;

            // Mostra valore solo se non è un gruppo
            if (type !== 'group') {
                html += `
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Valore:</label>
                <div class="bg-gray-50 p-3 rounded">
        `;

                if (type === 'image' && fieldData.value && fieldData.value.url) {
                    html += `
                <div class="space-y-2">
                    <img src="${fieldData.value.url}" alt="" class="max-w-full h-32 object-contain rounded border border-gray-200">
                    ${fieldData.value.ID ? `<div class="text-xs text-gray-500 font-mono">ID: ${fieldData.value.ID}</div>` : ''}
                </div>
            `;
                } else if (type === 'link' && fieldData.value) {
                    html += `
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1 uppercase">Titolo:</label>
                        <p class="text-gray-900 font-medium">${fieldData.value.title || '<span class="text-gray-400 italic">Nessun titolo</span>'}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1 uppercase">URL:</label>
                        <p class="text-gray-900 break-words">
                            ${fieldData.value.url ? `<a href="${fieldData.value.url}" target="_blank" class="text-blue-600 hover:text-blue-800 underline">${fieldData.value.url}</a>` : '<span class="text-gray-400 italic">Nessun URL</span>'}
                        </p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1 uppercase">Target:</label>
                        <p class="text-gray-900">
                            <span class="px-2 py-1 text-xs rounded-full ${fieldData.value.target === '_blank' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'}">
                                ${fieldData.value.target || '_self'}
                            </span>
                        </p>
                    </div>
                </div>
            `;
                } else if (type === 'color' || isValidHexColor(fieldData.display_value)) {
                    const colorValue = fieldData.display_value || fieldData.value || '';
                    html += `
                <div class="flex items-center space-x-3">
                    <div class="w-12 h-12 rounded border-2 border-gray-300 shadow-sm" style="background-color: ${colorValue};"></div>
                    <div>
                        <p class="text-gray-700 font-mono text-lg">${colorValue}</p>
                        <p class="text-xs text-gray-500">Color Picker</p>
                    </div>
                </div>
            `;
                } else {
                    html += `<p class="text-gray-700 break-words">${fieldData.display_value || 'Nessun valore'}</p>`;
                }

                html += `
                </div>
            </div>
        `;
            }

            // Mostra campi figli se è un gruppo
            if (type === 'group' && fieldData.group_children && fieldData.group_children.length > 0) {
                html += `
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Campi contenuti:</label>
                <div class="space-y-2">
        `;

                fieldData.group_children.forEach(child => {
                    html += `
                <div class="flex items-center justify-between bg-gray-50 p-2 rounded">
                    <span class="font-medium">${child.key}</span>
                    <span class="px-2 py-1 text-xs rounded-full bg-gray-200 text-gray-700">${child.type}</span>
                </div>
            `;
                });

                html += `
                </div>
            </div>
        `;
            }

            html += '</div>';
            contentArea.innerHTML = html;
            
            // Aggiungi event listener ai pulsanti di copia
            const copyButtons = contentArea.querySelectorAll('.copy-btn-field');
            copyButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const textToCopy = this.getAttribute('data-copy');
                    copyToClipboard(textToCopy, this);
                });
            });
        }

        // Funzione per trovare un campo per percorso
        function findFieldByPath(data, path) {
            // Cerca ricorsivamente in tutti i campi e sottocampi
            function searchInFields(fields) {
                for (let field of fields) {
                    if (field.path === path) {
                        return field;
                    }
                    if (field.group_children && field.group_children.length > 0) {
                        const found = searchInFields(field.group_children);
                        if (found) return found;
                    }
                }
                return null;
            }

            return searchInFields(data);
        }

        // Funzione per mostrare i dettagli del campo nella scheda Header & Footer
        function showFieldDetailsGlobal(path, key, type) {
            const contentArea = document.getElementById('field-details-global');
            
            // Cerca il campo nei dati di header o footer
            let fieldData = findFieldByPath(headerData, path);
            let pageType = 'header';
            
            if (!fieldData) {
                fieldData = findFieldByPath(footerData, path);
                pageType = 'footer';
            }

            if (!fieldData) {
                contentArea.innerHTML =
                    '<div class="text-center text-red-500 py-12"><h3 class="text-xl">Campo non trovato</h3></div>';
                return;
            }

            // Converti il path in nome campo per l'helper (aggiungi header: o footer:)
            let fieldName = path.replace(/^\$acf_data->/, '');
            fieldName = fieldName.replace(/->/g, '.');
            const helperCode = `@${'acf'}('${pageType}:${fieldName}')`;

            // Usa la stessa logica di showFieldDetails ma con il path corretto per header/footer
            let html = `
        <div class="bg-white border border-gray-200 rounded-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-2xl font-bold text-gray-900">${key}</h2>
                <div class="flex items-center space-x-2">
                    <span class="px-2 py-1 text-xs rounded-full bg-indigo-100 text-indigo-800">${pageType}</span>
                    <span class="px-3 py-1 text-sm rounded-full
                        ${type === 'image' ? 'bg-blue-100 text-blue-800' : ''}
                        ${type === 'link' ? 'bg-green-100 text-green-800' : ''}
                        ${type === 'group' ? 'bg-purple-100 text-purple-800' : ''}
                        ${type === 'text' ? 'bg-gray-100 text-gray-800' : ''}
                        ${type === 'number' ? 'bg-orange-100 text-orange-800' : ''}
                        ${type === 'color' ? 'bg-pink-100 text-pink-800' : ''}
                        ${!['image', 'link', 'group', 'text', 'number', 'color'].includes(type) ? 'bg-yellow-100 text-yellow-800' : ''}">
                        ${type}
                    </span>
                </div>
            </div>
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Codice:</label>
    `;
            
            // Se è un link, mostra campi separati
            if (type === 'link' && fieldData.value) {
                const baseFieldName = fieldName;
                
                const helperTitle = `@${'acf'}('${pageType}:${baseFieldName}.title')`;
                const helperUrl = `@${'acf'}('${pageType}:${baseFieldName}.url')`;
                const helperTarget = `@${'acf'}('${pageType}:${baseFieldName}.target')`;
                
                const objPathTitle = `$acf_data->${pageType}->${baseFieldName.replace(/\./g, '->')}->title`;
                const objPathUrl = `$acf_data->${pageType}->${baseFieldName.replace(/\./g, '->')}->url`;
                const objPathTarget = `$acf_data->${pageType}->${baseFieldName.replace(/\./g, '->')}->target`;
                
                html += `
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1 uppercase">Titolo:</label>
                        <div class="space-y-2">
                            <div class="flex items-center space-x-2">
                                <div class="bg-gray-900 text-green-400 p-3 rounded text-sm font-mono flex-1">
                                    ${objPathTitle}
                                </div>
                                <button class="copy-btn-global bg-blue-500 hover:bg-blue-600 text-white px-3 py-2 rounded text-sm transition-colors" data-copy="${objPathTitle.replace(/"/g, '&quot;').replace(/'/g, '&#39;')}">
                                    📋 Copia
                                </button>
                            </div>
                            <div class="flex items-center space-x-2">
                                <div class="bg-gray-900 text-blue-400 p-3 rounded text-sm font-mono flex-1">
                                    ${helperTitle}
                                </div>
                                <button class="copy-btn-global bg-blue-500 hover:bg-blue-600 text-white px-3 py-2 rounded text-sm transition-colors" data-copy="${helperTitle.replace(/"/g, '&quot;').replace(/'/g, '&#39;')}">
                                    📋 Copia
                                </button>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1 uppercase">URL:</label>
                        <div class="space-y-2">
                            <div class="flex items-center space-x-2">
                                <div class="bg-gray-900 text-green-400 p-3 rounded text-sm font-mono flex-1">
                                    ${objPathUrl}
                                </div>
                                <button class="copy-btn-global bg-blue-500 hover:bg-blue-600 text-white px-3 py-2 rounded text-sm transition-colors" data-copy="${objPathUrl.replace(/"/g, '&quot;').replace(/'/g, '&#39;')}">
                                    📋 Copia
                                </button>
                            </div>
                            <div class="flex items-center space-x-2">
                                <div class="bg-gray-900 text-blue-400 p-3 rounded text-sm font-mono flex-1">
                                    ${helperUrl}
                                </div>
                                <button class="copy-btn-global bg-blue-500 hover:bg-blue-600 text-white px-3 py-2 rounded text-sm transition-colors" data-copy="${helperUrl.replace(/"/g, '&quot;').replace(/'/g, '&#39;')}">
                                    📋 Copia
                                </button>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1 uppercase">Target:</label>
                        <div class="space-y-2">
                            <div class="flex items-center space-x-2">
                                <div class="bg-gray-900 text-green-400 p-3 rounded text-sm font-mono flex-1">
                                    ${objPathTarget}
                                </div>
                                <button class="copy-btn-global bg-blue-500 hover:bg-blue-600 text-white px-3 py-2 rounded text-sm transition-colors" data-copy="${objPathTarget.replace(/"/g, '&quot;').replace(/'/g, '&#39;')}">
                                    📋 Copia
                                </button>
                            </div>
                            <div class="flex items-center space-x-2">
                                <div class="bg-gray-900 text-blue-400 p-3 rounded text-sm font-mono flex-1">
                                    ${helperTarget}
                                </div>
                                <button class="copy-btn-global bg-blue-500 hover:bg-blue-600 text-white px-3 py-2 rounded text-sm transition-colors" data-copy="${helperTarget.replace(/"/g, '&quot;').replace(/'/g, '&#39;')}">
                                    📋 Copia
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>`;
            } else {
                // Campo normale
                const objPath = `$acf_data->${pageType}->${fieldName.replace(/\./g, '->')}`;
                
                html += `
                <div class="space-y-2">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1 uppercase">Con oggetto $acf_data:</label>
                        <div class="flex items-center space-x-2">
                            <div class="bg-gray-900 text-green-400 p-3 rounded text-sm font-mono flex-1">
                                ${objPath}
                            </div>
                            <button class="copy-btn-global bg-blue-500 hover:bg-blue-600 text-white px-3 py-2 rounded text-sm transition-colors" data-copy="${objPath.replace(/"/g, '&quot;').replace(/'/g, '&#39;')}">
                                📋 Copia
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1 uppercase">Con helper @{{ '@acf' }}:</label>
                        <div class="flex items-center space-x-2">
                            <div class="bg-gray-900 text-blue-400 p-3 rounded text-sm font-mono flex-1">
                                ${helperCode}
                            </div>
                            <button class="copy-btn-global bg-blue-500 hover:bg-blue-600 text-white px-3 py-2 rounded text-sm transition-colors" data-copy="${helperCode.replace(/"/g, '&quot;').replace(/'/g, '&#39;')}">
                                📋 Copia
                            </button>
                        </div>
                    </div>
                </div>
            </div>`;
            }

            // Aggiungi sezione Valore (stessa logica di showFieldDetails)
            html += `
            <div class="mt-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">Valore:</label>`;

            if (type === 'image' && fieldData.value) {
                const imageUrl = fieldData.value.url || fieldData.value;
                html += `
                <div class="space-y-3">
                    <img src="${imageUrl}" alt="${key}" class="max-w-full h-auto rounded-lg border border-gray-200" style="max-height: 300px;">
                    <div class="bg-gray-50 p-3 rounded text-sm text-gray-700 break-all">${imageUrl}</div>
                </div>`;
            } else if (type === 'color' && fieldData.value) {
                const colorValue = typeof fieldData.value === 'string' ? fieldData.value : fieldData.value;
                html += `
                <div class="flex items-center space-x-3">
                    <div class="w-16 h-16 rounded border-2 border-gray-300" style="background-color: ${colorValue};"></div>
                    <div class="bg-gray-50 p-3 rounded text-sm font-mono text-gray-700">${colorValue}</div>
                </div>`;
            } else if (type === 'link' && fieldData.value) {
                const linkData = fieldData.value;
                html += `
                <div class="space-y-3 bg-gray-50 p-4 rounded">
                    <div><strong>Titolo:</strong> ${linkData.title || 'N/A'}</div>
                    <div><strong>URL:</strong> <a href="${linkData.url || '#'}" target="_blank" class="text-blue-600 hover:underline">${linkData.url || 'N/A'}</a></div>
                    <div><strong>Target:</strong> ${linkData.target || 'N/A'}</div>
                </div>`;
            } else {
                const displayValue = fieldData.display_value || JSON.stringify(fieldData.value, null, 2);
                html += `
                <div class="bg-gray-50 p-4 rounded">
                    <pre class="text-sm text-gray-700 whitespace-pre-wrap">${displayValue}</pre>
                </div>`;
            }

            html += `
            </div>
        </div>`;

            contentArea.innerHTML = html;
            
            // Aggiungi event listener ai pulsanti di copia
            const copyButtons = contentArea.querySelectorAll('.copy-btn-global');
            copyButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const textToCopy = this.getAttribute('data-copy');
                    copyToClipboard(textToCopy, this);
                });
            });
        }

        // Funzione per resettare l'area contenuto
        function resetContentArea() {
            document.getElementById('content-area').innerHTML = `
        <div class="text-center text-gray-500 py-12">
            <div class="text-6xl mb-4">🔍</div>
            <h3 class="text-xl font-semibold mb-2">Seleziona un campo</h3>
            <p class="text-sm">Clicca su un campo nell'albero per vedere i dettagli</p>
        </div>
    `;
        }

        // Funzione per mostrare il feedback visivo
        function showCopyFeedback(buttonElement) {
            if (buttonElement) {
                const originalText = buttonElement.innerHTML;
                buttonElement.innerHTML = '✓ Copiato!';
                buttonElement.classList.add('bg-green-500');
                buttonElement.classList.remove('bg-blue-500');
                setTimeout(() => {
                    buttonElement.innerHTML = originalText;
                    buttonElement.classList.remove('bg-green-500');
                    buttonElement.classList.add('bg-blue-500');
                }, 2000);
            }
        }

        // Funzione per copiare negli appunti
        function copyToClipboard(text, buttonElement) {
            // Se il testo è una stringa con entità HTML, decodificalo
            if (typeof text === 'string') {
                const tempDiv = document.createElement('div');
                tempDiv.innerHTML = text;
                text = tempDiv.textContent || tempDiv.innerText || text;
            }
            
            // Controlla se l'API Clipboard è disponibile
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function() {
                    showCopyFeedback(buttonElement);
                }).catch(function(err) {
                    console.error('Errore durante la copia con Clipboard API:', err);
                    // Fallback al metodo legacy
                    copyToClipboardFallback(text, buttonElement);
                });
            } else {
                // Usa direttamente il metodo fallback se l'API non è disponibile
                copyToClipboardFallback(text, buttonElement);
            }
        }

        // Metodo fallback per la copia
        function copyToClipboardFallback(text, buttonElement) {
            const textArea = document.createElement('textarea');
            textArea.value = text;
            textArea.style.position = 'fixed';
            textArea.style.top = '0';
            textArea.style.left = '0';
            textArea.style.width = '2em';
            textArea.style.height = '2em';
            textArea.style.padding = '0';
            textArea.style.border = 'none';
            textArea.style.outline = 'none';
            textArea.style.boxShadow = 'none';
            textArea.style.background = 'transparent';
            textArea.style.opacity = '0';
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();
            
            try {
                const successful = document.execCommand('copy');
                if (successful) {
                    showCopyFeedback(buttonElement);
                } else {
                    throw new Error('execCommand fallito');
                }
            } catch (err) {
                console.error('Errore fallback durante la copia:', err);
                alert('Impossibile copiare. Testo: ' + text);
            } finally {
                document.body.removeChild(textArea);
            }
        }
    </script>
@endif
