<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="profile" href="https://gmpg.org/xfn/11">
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="<?php echo get_template_directory_uri(); ?>/media/icons/favicon.svg">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:ital,wght@0,300..800;1,300..800&display=swap" rel="stylesheet">
    
    <!-- Styles -->
    <link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/dist/css/app.css">
    
    <?php wp_head(); ?>
</head>
<body <?php body_class('bg-gray-50 font-sans'); ?>>
    <?php wp_body_open(); ?>

    

    <div id="app" class="min-h-screen flex flex-col">
        {{-- $acf_data è già disponibile (passato automaticamente da blade_view()) --}}
        
        {{-- @include('components.header') --}}

        <main class="flex-1">
            @yield('content')
        </main>

        {{-- @include('components.footer') --}}
    </div>

    {{-- Componente Debug ACF - Disponibile in tutte le pagine --}}
    @include('components.acf-debug')

    <?php wp_footer(); ?>
</body>
</html>
 