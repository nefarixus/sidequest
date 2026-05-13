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

                @php
                    // Read manifest.json manually to inject correct hashed asset paths
                    $manifestPath = public_path('build/manifest.json');
                    $manifest = file_exists($manifestPath) ? json_decode(file_get_contents($manifestPath), true) : null;
                    
                    $appJs = $manifest ? ($manifest['resources/js/app.js']['file'] ?? '') : '';
                    $vendorJs = '';
                    if ($manifest && isset($manifest['_vendor.BvnCeHY0.js'])) {
                        $vendorJs = $manifest['_vendor.BvnCeHY0.js']['file'] ?? '';
                    }
                    $appCss = $manifest ? ($manifest['resources/js/app.js']['css'][0] ?? '') : '';
                    $cacheBuster = filemtime($manifestPath ?: __FILE__);
                @endphp

                <!-- Preload hashed assets -->
                @if($appJs)
                <link rel="preload" href="/build/{{ $appJs }}?v={{ $cacheBuster }}" as="script" crossorigin>
                <link rel="modulepreload" href="/build/{{ $appJs }}?v={{ $cacheBuster }}" crossorigin>
                @endif
                @if($vendorJs)
                <link rel="preload" href="/build/{{ $vendorJs }}?v={{ $cacheBuster }}" as="script" crossorigin>
                <link rel="modulepreload" href="/build/{{ $vendorJs }}?v={{ $cacheBuster }}" crossorigin>
                @endif
                @if($appCss)
                <link rel="preload" href="/build/{{ $appCss }}?v={{ $cacheBuster }}" as="style" onload="this.onload=null;this.rel='stylesheet'">
                <noscript><link rel="stylesheet" href="/build/{{ $appCss }}?v={{ $cacheBuster }}"></noscript>
                @endif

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

                @if($appJs)
                <script type="module" src="/build/{{ $appJs }}?v={{ $cacheBuster }}"></script>
                @endif
                @if($vendorJs)
                <script type="module" src="/build/{{ $vendorJs }}?v={{ $cacheBuster }}"></script>
                @endif
            </body>
        </html>