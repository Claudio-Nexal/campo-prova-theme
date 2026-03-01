# Struttura ACF Helper - Documentazione

## 📁 Organizzazione dei File

La gestione di ACF è ora organizzata in file separati per una migliore manutenibilità:

```
wp-content/themes/sitename-theme/
├── includes/
│   ├── acf-helpers.php          # Funzioni helper per ACF
│   └── acf-blade-directives.php # Direttive Blade personalizzate
├── functions.php                # File principale (ora più pulito)
└── views/
    └── pages/
        └── home.blade.php       # Template con esempi ACF
```

## 🔧 File Creati

### 1. `includes/acf-helpers.php`
Contiene tutte le funzioni helper per ACF:

- `get_acf_field()` - Campo semplice con fallback
- `get_acf_field_formatted()` - Campo formattato
- `get_acf_image_url()` - URL immagine
- `get_acf_image()` - Tag HTML immagine
- `get_acf_repeater()` - Campo repeater
- `get_acf_gallery()` - Gallery immagini
- `has_acf_field()` - Verifica esistenza campo
- `get_all_acf_fields()` - Tutti i campi
- `get_acf_field_label()` - Label per select/radio
- `get_acf_relationship()` - Campo relationship
- `get_acf_taxonomy()` - Campo taxonomy

### 2. `includes/acf-blade-directives.php`
Contiene le direttive Blade personalizzate:

- `@acf()` - Campo semplice
- `@acfimage()` - Immagine completa
- `@acfimageurl()` - URL immagine
- `@acfrepeater()` / `@endacfrepeater` - Loop repeater
- `@acfgallery()` / `@endacfgallery` - Loop gallery
- `@hasacf()` / `@endhasacf` - Condizioni
- `@acfrelationship()` / `@endacfrelationship` - Loop relationship
- `@acftaxonomy()` / `@endacftaxonomy` - Loop taxonomy
- `@acflabel()` - Label per select/radio
- `@acfformatted()` - Campo formattato

## 🚀 Vantaggi della Nuova Struttura

### ✅ Organizzazione Migliore
- Codice separato per responsabilità specifiche
- `functions.php` più pulito e leggibile
- Facile manutenzione e debugging

### ✅ Modularità
- Ogni file ha una responsabilità specifica
- Facile aggiungere nuove funzioni senza modificare il core
- Possibilità di disabilitare funzionalità specifiche

### ✅ Riusabilità
- Le funzioni possono essere facilmente riutilizzate
- Struttura scalabile per progetti più grandi
- Codice più professionale e organizzato

### ✅ Debugging
- Errori più facili da tracciare
- Logica separata per ogni tipo di campo ACF
- Testing più semplice

## 📝 Come Utilizzare

### Field Group ACF
```blade
{{-- Definisci il gruppo di campi per il template --}}
@acfgroup('home')

{{-- Ora tutti i campi useranno il gruppo 'home' --}}
@acf('titolo_home', null, 'Titolo di default')
@acfimage('immagine_hero', null, 'large', ['class' => 'w-full'])

{{-- Oppure specifica il gruppo direttamente --}}
@acf('titolo_home', null, 'Default', 'home')
@acf('campo_altro', null, 'Default', 'altro_gruppo')
```

### Campi Base
```blade
{{-- Campo semplice --}}
@acf('titolo_pagina', null, 'Titolo di default')

{{-- Immagine --}}
@acfimage('immagine_hero', null, 'large', ['class' => 'w-full'])

{{-- Repeater --}}
@acfrepeater('servizi')
    <div>{{ $item['titolo'] }}</div>
@endacfrepeater

{{-- Gallery --}}
@acfgallery('gallery_immagini')
    <img src="{{ $image['url'] }}" alt="{{ $image['alt'] }}">
@endacfgallery

{{-- Condizioni --}}
@hasacf('mostra_sezione')
    <div>Contenuto condizionale</div>
@endhasacf
```

### Con Funzioni PHP Dirette
```php
// Con gruppo specifico
$titolo = get_acf_field('titolo_home', null, 'Default', 'home');
$immagine = get_acf_image_url('immagine_hero', null, 'large', 'home');
$servizi = get_acf_repeater('servizi', null, 'home');

// Con costante definita
define('ACF_FIELD_GROUP', 'home');
$titolo = get_acf_field('titolo_home', null, 'Default');
```

## 🔄 Estensibilità

### Aggiungere Nuove Funzioni
Per aggiungere nuove funzioni ACF:

1. Apri `includes/acf-helpers.php`
2. Aggiungi la tua funzione
3. Se serve una direttiva Blade, aggiungila in `includes/acf-blade-directives.php`

### Esempio di Estensione
```php
// In acf-helpers.php
function get_acf_map($field_name, $post_id = null) {
    // Logica per campo mappa
}

// In acf-blade-directives.php
$blade->directive('acfmap', function($expression) {
    return "<?php echo get_acf_map($expression); ?>";
});
```

## 🛠️ Manutenzione

### Aggiornare le Funzioni
- Modifica solo il file specifico
- Non toccare `functions.php` per modifiche ACF
- Testa sempre le modifiche

### Debugging
- Controlla i log di WordPress per errori
- Usa `var_dump()` o `print_r()` per debug
- Verifica che ACF sia attivo

### Performance
- Le funzioni sono caricate solo quando necessario
- Cache automatica di Blade per i template
- Ottimizzazioni per query multiple

## 📋 Checklist di Verifica

Prima di utilizzare in produzione:

- [ ] ACF plugin installato e attivo
- [ ] Campi ACF configurati correttamente
- [ ] Template Blade testati
- [ ] Funzioni helper testate
- [ ] Direttive Blade funzionanti
- [ ] Fallback per campi vuoti
- [ ] Gestione errori implementata

## 🎯 Prossimi Passi

1. **Configura ACF** - Crea i campi necessari nel backend
2. **Testa i Template** - Verifica che tutto funzioni
3. **Personalizza** - Aggiungi le tue funzioni specifiche
4. **Ottimizza** - Implementa cache se necessario
5. **Documenta** - Crea documentazione per il tuo team

Questa struttura ti permette di avere un codice più pulito, organizzato e facilmente manutenibile per la gestione di ACF con Blade! 🎉
