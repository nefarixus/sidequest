        <!-- Register service worker -->
        <script>
          if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
              // Skip registration on non-HTTPS environments except localhost
              if (window.location.protocol !== 'https:' && window.location.hostname !== 'localhost') {
                console.log('ServiceWorker skipped: not HTTPS and not localhost');
                return;
              }

              // First check if the service worker file exists and has correct MIME type
              fetch('/service-worker.js', {
                method: 'HEAD'
              })
              .then(response => {
                console.log('Service Worker HEAD request:', {
                  status: response.status,
                  statusText: response.statusText,
                  contentType: response.headers.get('content-type'),
                  url: response.url
                });
                
                const contentType = response.headers.get('content-type');
                if (!response.ok) {
                  throw new Error(`Service worker file not found: ${response.status} ${response.statusText}`);
                }
                
                if (!contentType || !contentType.includes('javascript')) {
                  throw new Error(`Invalid MIME type: ${contentType}`);
                }
                
                console.log('Proceeding with ServiceWorker registration...');
                return navigator.serviceWorker.register('/service-worker.js', {
                  scope: '/'
                });
              })
              .then(registration => {
                console.log('ServiceWorker registration successful:', registration.scope);
                
                // Check for updates
                registration.onupdatefound = () => {
                  const installingWorker = registration.installing;
                  installingWorker.onstatechange = () => {
                    if (installingWorker.state === 'installed') {
                      if (navigator.serviceWorker.controller) {
                        // New update available
                        console.log('New ServiceWorker update available');
                        // Reload page to use the updated worker
                        window.location.reload();
                      } else {
                        // First time installation
                        console.log('ServiceWorker installed for first time');
                      }
                    }
                  };
                };
              })
              .catch(err => {
                console.error('ServiceWorker registration failed:', err);
                
                // Try to fetch the actual content to see what's being returned
                fetch('/service-worker.js')
                  .then(res => res.text())
                  .then(text => {
                    console.error('Service Worker file content (first 500 chars):', text.substring(0, 500));
                  })
                  .catch(fetchErr => {
                    console.error('Failed to fetch service worker content:', fetchErr);
                  });
              });
            });
          }
        </script>
