let mix = require('laravel-mix');

mix.setPublicPath('dist')
   .postCss('css/app.css', 'css', [
        require('tailwindcss'),
        require('autoprefixer'),
    ])
   .options({
       processCssUrls: false,
   })
   .webpackConfig({
        watchOptions: {
            poll: 2000, // Controlla i file ogni 2 secondi
            ignored: ["**/dist/**", "**/node_modules/**"]
        }
    });

mix.disableNotifications();
