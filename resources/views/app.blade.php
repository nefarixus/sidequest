        <!DOCTYPE html>
        <html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
            <head>
                <meta charset="utf-8">
                <meta name="viewport" content="width=device-width, initial-scale=1">
                <meta name="csrf-token" content="{{ csrf_token() }}">

                <link rel="icon" type="image/x-icon" href="/logo.ico">
                <title>{{ config('app.name', 'Laravel') }}</title>

                <!-- Preconnect to external resources -->
                <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
                <link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
                <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

                <!-- Fonts -->
                <link rel="stylesheet" href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap">
                <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&family=Ubuntu:wght@400;500;700&display=swap" rel="stylesheet">

                <!-- Preload critical CSS -->
                <link rel="preload" href="/styles/style.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
                <noscript><link rel="stylesheet" href="/styles/style.css"></noscript>

                <!-- Scripts -->
                @vite(['resources/js/app.js'])

                <!-- Register service worker -->
                <script>
                  if ('serviceWorker' in navigator) {
                    window.addEventListener('load', () => {
                      navigator.serviceWorker.register('/service-worker.js')
                        .then(registration => {
                          console.log('ServiceWorker registered:', registration.scope);
                  
                          // Check for updates
                          if (!navigator.serviceWorker.controller) {
                            // No controlling SW, so this is the first visit
                            return;
                          }
                  
                          // Refresh page when new SW takes control
                          registration.addEventListener('updatefound', () => {
                            const newWorker = registration.installing;
                            newWorker.addEventListener('statechange', () => {
                              if (newWorker.state === 'installed') {
                                if (navigator.serviceWorker.controller) {
                                  // New update available
                                  console.log('New ServiceWorker update available');
                                  newWorker.postMessage({action: 'skipWaiting'});
                                }
                              }
                            });
                          });
                        })
                        .catch(err => console.error('ServiceWorker registration failed:', err));
                    });
                  }
                </script>
            </head>
            <body>
                <div id="app"></div>
            </body>
        </html>
