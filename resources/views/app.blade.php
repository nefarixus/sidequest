        <!DOCTYPE html>
        <html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
            <head>
                <meta charset="utf-8">
                <meta name="viewport" content="width=device-width, initial-scale=1">
                <meta name="csrf-token" content="{{ csrf_token() }}">

                <link rel="icon" type="image/x-icon" href="/logo.ico">
        <!-- Preload critical images -->
        <link rel="preload" href="/images/logo.svg" as="image">
        <link rel="preload" href="/images/khronos.png" as="image">
                <title>{{ config('app.name', 'Laravel') }}</title>

                <!-- Preconnect to external resources -->
                <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
                <link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
                <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

                <!-- Fonts (preloaded) -->
                <link rel="preload" href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" as="style" onload="this.onload=null;this.rel='stylesheet'">
                <noscript><link rel="stylesheet" href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap"></noscript>
        
                <link rel="preload" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&family=Ubuntu:wght@400;500;700&display=swap" as="style" onload="this.onload=null;this.rel='stylesheet'">
                <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&family=Ubuntu:wght@400;500;700&display=swap"></noscript>

                <!-- Critical CSS -->
                <link rel="stylesheet" href="/styles/style.css">

                <!-- Scripts (with preload) -->
                @vite(['resources/js/app.js'])
                <script>
                  // Preload critical JavaScript
                  if ('fontfaceset' in document) {
                    document.fonts.ready.then(() => {
                      document.documentElement.classList.add('fonts-loaded');
                    });
                  }
                </script>

                <!-- Service worker temporarily disabled -->
                <script>
                  // Service worker disabled for debugging
                  if ('serviceWorker' in navigator) {
                    navigator.serviceWorker.getRegistrations().then(function(registrations) {
                      for(let registration of registrations) {
                        registration.unregister();
                      }
                    });
                  }
                </script>
            </head>
            <body>
                <div id="app"></div>
            </body>
        </html>
