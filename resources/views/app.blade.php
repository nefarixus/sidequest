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

                <!-- Preconnect to Beget backend -->
                @php
                    $begetOrigin = config('app.beget_origin', 'http://jssksj8a.beget.tech');
                @endphp
                <link rel="preconnect" href="{{ $begetOrigin }}" crossorigin>
                <link rel="dns-prefetch" href="{{ $begetOrigin }}">

                <!-- Fonts (preloaded) -->
                <link rel="preload" href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" as="style" onload="this.onload=null;this.rel='stylesheet'">
                <noscript><link rel="stylesheet" href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap"></noscript>
        
                <link rel="preload" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&family=Ubuntu:wght@400;500;700&display=swap" as="style" onload="this.onload=null;this.rel='stylesheet'">
                <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&family=Ubuntu:wght@400;500;700&display=swap"></noscript>

                <!-- Critical CSS -->
                <link rel="stylesheet" href="/styles/style.css">

                @php
                    $manifestPath = public_path('build/manifest.json');
                    $manifest = (is_file($manifestPath))
                        ? json_decode((string) file_get_contents($manifestPath), true)
                        : null;

                    $appJs = $manifest['resources/js/app.js']['file'] ?? '';
                    $appCss = $manifest['resources/js/app.js']['css'][0] ?? '';
                    $vendorJs = '';
                    if (is_array($manifest)) {
                        foreach ($manifest as $key => $entry) {
                            if (is_string($key) && str_starts_with($key, '_vendor.') && ! empty($entry['file'])) {
                                $vendorJs = $entry['file'];
                                break;
                            }
                        }
                    }
                    $cacheBuster = is_file($manifestPath) ? filemtime($manifestPath) : time();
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

                <!-- Initial data — встраиваем критические данные в HTML, чтобы не делать API запрос при первом запуске -->
                @php
                    // Кэшируем данные на 2 минуты чтобы не нагружать БД
                    $cacheKey = 'initial_data';
                    $initialData = Cache::get($cacheKey);
                    if (!$initialData) {
                        $initialData = [
                            'categories' => \App\Models\Category::whereBool('is_active', true)
                                ->orderBy('sort_order')
                                ->get(['id', 'name', 'slug', 'icon', 'sort_order'])
                                ->values(),
                            'tags' => \App\Models\Tag::whereBool('is_active', true)
                                ->orderBy('name')
                                ->get(['id', 'name', 'slug'])
                                ->values(),
                            'products_count' => \App\Models\Product::whereBool('is_active', true)->count(),
                            'news_latest' => \App\Models\News::where('published_at', '<=', now())
                                ->whereBool('is_active', true)
                                ->orderBy('published_at', 'desc')
                                ->first(['id', 'title', 'body', 'image', 'published_at'])
                                ->map(function($n) {
                                    return [
                                        'id' => $n->id,
                                        'title' => $n->title,
                                        'body' => $n->body,
                                        'img' => $n->image,
                                        'published_at' => $n->published_at?->toIso8601String(),
                                    ];
                                }),
                            'accessories' => \App\Models\Accessory::whereBool('is_active', true)
                                ->orderBy('sort_order')
                                ->get(['id', 'name', 'type', 'price', 'image_url', 'is_rare', 'is_featured'])
                                ->values(),
                            'gamification_all' => \App\Models\Gamification\Quest::whereBool('is_active', true)
                                ->get(['id', 'name', 'description', 'points_reward', 'type'])
                                ->values(),
                        ];
                        Cache::put($cacheKey, $initialData, 120);
                    }
                @endphp
                <script id="initial-data" type="application/json">
                    {!! json_encode($initialData, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) !!}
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