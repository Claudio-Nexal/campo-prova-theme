@php
    $marginLeft = $level * 16; // Indentazione per livello
@endphp

<div class="tree-node" data-path="{{ $node['path'] }}" data-has-children="{{ $node['has_children'] ? 'true' : 'false' }}" 
     style="margin-left: {{ $marginLeft }}px;">
    
    <div class="flex items-center py-1 px-2 rounded hover:bg-gray-100 cursor-pointer transition-colors" 
         onclick="selectNode('{{ $node['path'] }}', '{{ $node['key'] }}', '{{ $node['type'] }}')">
        
        {{-- Icona espansione per gruppi --}}
        @if($node['has_children'])
            <span class="expand-icon mr-2 text-gray-400 text-xs">▶</span>
        @else
            <span class="mr-2 text-gray-300 text-xs">•</span>
        @endif
        
        {{-- Nome del campo --}}
        <span class="font-medium text-gray-900 flex-1">{{ $node['key'] }}</span>
        
        {{-- Badge tipo --}}
        <span class="px-2 py-1 text-xs rounded-full ml-2
            @if($node['type'] === 'image') bg-blue-100 text-blue-800
            @elseif($node['type'] === 'link') bg-green-100 text-green-800
            @elseif($node['type'] === 'group') bg-purple-100 text-purple-800
            @elseif($node['type'] === 'text') bg-gray-100 text-gray-800
            @elseif($node['type'] === 'number') bg-orange-100 text-orange-800
            @else bg-yellow-100 text-yellow-800
            @endif">
            {{ $node['type'] }}
        </span>
    </div>
    
    {{-- Nodi figli (nascosti di default) --}}
    @if($node['has_children'])
        <div class="children-container hidden">
            @foreach($node['children'] as $childNode)
                @include('partials.tree-node', ['node' => $childNode, 'level' => $level + 1])
            @endforeach
        </div>
    @endif
</div>
