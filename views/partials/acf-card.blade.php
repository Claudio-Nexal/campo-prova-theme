@php
    $marginLeft = ($level - 1) * 20; // Margine sinistro per la nidificazione
@endphp

<div class="bg-white border border-gray-200 rounded-lg p-4 shadow-sm hover:shadow-md transition-shadow w-full" 
     style="margin-left: {{ $marginLeft }}px;">
    
    {{-- Header della card --}}
    <div class="flex items-center justify-between mb-3">
        <h3 class="font-semibold text-gray-900 text-lg">{{ $card['field_name'] }}</h3>
        <span class="px-2 py-1 text-xs rounded-full 
            @if($card['type'] === 'image') bg-blue-100 text-blue-800
            @elseif($card['type'] === 'link') bg-green-100 text-green-800
            @elseif($card['type'] === 'group') bg-purple-100 text-purple-800
            @elseif($card['type'] === 'text') bg-gray-100 text-gray-800
            @elseif($card['type'] === 'number') bg-orange-100 text-orange-800
            @else bg-yellow-100 text-yellow-800
            @endif">
            {{ $card['type'] }}
        </span>
    </div>
    
    {{-- Valore del campo - Nascondi per i gruppi --}}
    @if($card['type'] !== 'group')
    <div class="mb-3">
        <p class="text-sm text-gray-600 mb-1">Valore:</p>
        <div class="bg-gray-50 p-2 rounded text-sm">
            @if($card['type'] === 'image')
                <img src="{{ $card['display_value'] }}" alt="" class="w-full h-20 object-contain rounded">
            @elseif($card['type'] === 'link')
                <p class="text-gray-700 break-words">{{ $card['display_value'] }}</p>
            @else
                <p class="text-gray-700 break-words">{{ $card['display_value'] }}</p>
            @endif
        </div>
    </div>
    @endif
    
    {{-- Codice per utilizzare il campo --}}
    <div class="mb-3">
        <div class="flex items-center justify-between mb-1">
            <p class="text-sm text-gray-600">Codice:</p>
            <button class="copy-btn bg-blue-500 hover:bg-blue-600 text-white text-xs px-2 py-1 rounded transition-colors">
                📋 Copia
            </button>
        </div>
        <div class="bg-gray-900 text-green-400 p-2 rounded text-xs font-mono">
            {{ $card['code_string'] }}
        </div>
    </div>
    
    {{-- Card figlie (nidificate) --}}
    @if(!empty($card['children']) && is_array($card['children']))
        <div class="mt-6">
            <p class="text-sm text-gray-600 mb-3 font-medium">Campi nidificati:</p>
            <div class="space-y-4">
                @foreach($card['children'] as $childCard)
                    @include('partials.acf-card', ['card' => $childCard, 'level' => $level + 1])
                @endforeach
            </div>
        </div>
    @endif
</div>
