<footer class="bg-lightblue text-white px-[60px] py-[80px] hidden md:block">

    <div class="flex">
        
        <div class="w-full">
            <a href="{{ home_url('/') }}">
                <img src="{!! get_image_url_from_variable($acf_data->footer->logo) !!}" alt="{{ get_bloginfo('name') }}" class="max-w-full h-auto">
            </a>
        </div>

        @php
            $strutture = extract_repeater_items(
                $acf_data->footer->strutture ?? null,
                'link_'
            );
        @endphp

        @if(!empty($strutture))
            <div class="flex flex-col w-full space-y-2">
                <div class="text-[25px] text-white font-bold">
                    {!! $acf_data->footer->strutture->titolo !!}
                </div>
                @foreach($strutture[0] as $struttura)
                    @if(!empty($struttura->title))
                        <a href="{!! $struttura->url !!}" class="text-[16px] text-white">
                            {!! $struttura->title !!}
                        </a>
                    @endif
                @endforeach
            </div>
        @endif

        <div class="w-full">
            <div class="text-[25px] text-white font-bold mb-2">
                Pagine
            </div>
            <?php
                // Stesso menu "menu" anche per il mobile con walker personalizzato
                wp_nav_menu([
                    'menu'        => 'menu',
                    'container'   => false,
                    'menu_class'  => 'flex flex-col space-y-2 text-[16px]',
                ]);
            ?>
        </div>

        <div class="w-full">
            <div class="mb-6">
                <div class="text-[25px] text-white font-bold mb-2">
                    Email
                </div>
                <div>
                    <a class="text-[16px]" href="mailto:{!! $acf_data->footer->email !!}">{!! $acf_data->footer->email !!}</a>
                </div>
            </div>

            <div>
                <div class="text-[25px] text-white font-bold mb-2">
                    Numero di telefono
                </div>
                <div>
                    <a class="text-[16px]" href="tel:{!! $acf_data->footer->telefono !!}">{!! $acf_data->footer->telefono !!}</a>
                </div>
            </div>
        </div>
    
    </div>



    <div class="flex mt-[5rem]">

        @php
            $link_legali = extract_repeater_items(
                $acf_data->footer->link_legali ?? null,
                'link_'
            );
        @endphp

        @if(!empty($link_legali))
            <div class="flex w-full space-x-2">
                @foreach($link_legali as $link_legale)
                    <a href="{!! $link_legale->url !!}" class="text-[16px] text-white">
                        {!! $link_legale->title !!}
                    </a>
                @endforeach
            </div>
        @endif

        <div class="w-full text-end">
            <div class="text-[16px] text-white">
                © <?php echo date('Y'); ?> <?php bloginfo('name'); ?>. Tutti i diritti riservati.
            </div>
        </div>

    </div>
        
    

</footer>

{{-- Footer Mobile --}}
<footer class="bg-lightblue text-white px-6 py-12 block md:hidden">

    <div class="flex flex-col gap-8">
        
        <div>
            <a href="{{ home_url('/') }}">
                <img src="{!! get_image_url_from_variable($acf_data->footer->logo) !!}" alt="{{ get_bloginfo('name') }}" class="max-w-[180px] h-auto">
            </a>
        </div>

        @php
            $strutture = extract_repeater_items(
                $acf_data->footer->strutture ?? null,
                'link_'
            );
        @endphp

        @if(!empty($strutture))
            <div class="flex flex-col space-y-3">
                <div class="text-[20px] text-white font-bold">
                    {!! $acf_data->footer->strutture->titolo !!}
                </div>
                @foreach($strutture[0] as $struttura)
                    @if(!empty($struttura->title))
                        <a href="{!! $struttura->url !!}" class="text-[15px] text-white">
                            {!! $struttura->title !!}
                        </a>
                    @endif
                @endforeach
            </div>
        @endif

        <div>
            <div class="text-[20px] text-white font-bold mb-3">
                Pagine
            </div>
            <?php
                wp_nav_menu([
                    'menu'        => 'menu',
                    'container'   => false,
                    'menu_class'  => 'flex flex-col space-y-3 text-[15px]',
                ]);
            ?>
        </div>

        <div class="flex flex-col gap-6">
            <div>
                <div class="text-[20px] text-white font-bold mb-2">
                    Email
                </div>
                <div>
                    <a class="text-[15px]" href="mailto:{!! $acf_data->footer->email !!}">{!! $acf_data->footer->email !!}</a>
                </div>
            </div>

            <div>
                <div class="text-[20px] text-white font-bold mb-2">
                    Numero di telefono
                </div>
                <div>
                    <a class="text-[15px]" href="tel:{!! $acf_data->footer->telefono !!}">{!! $acf_data->footer->telefono !!}</a>
                </div>
            </div>
        </div>

    </div>

    <div class="flex flex-col gap-4 mt-10">

        @php
            $link_legali = extract_repeater_items(
                $acf_data->footer->link_legali ?? null,
                'link_'
            );
        @endphp

        @if(!empty($link_legali))
            <div class="flex flex-col space-y-2">
                @foreach($link_legali as $link_legale)
                    <a href="{!! $link_legale->url !!}" class="text-[15px] text-white">
                        {!! $link_legale->title !!}
                    </a>
                @endforeach
            </div>
        @endif

        <div>
            <div class="text-[14px] text-white">
                © <?php echo date('Y'); ?> <?php bloginfo('name'); ?>. Tutti i diritti riservati.
            </div>
        </div>

    </div>

</footer>
