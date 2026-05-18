/**
 * Настройка CORS на Backblaze B2 бакете
 * Запуск: node scripts/set-b2-cors.js
 */
const https = require('https');

const B2_APP_KEY_ID = 'f2b229962d2e';
const B2_APP_KEY = '003a690b515f4bc3d17cef578fd7cce62e53f4ff08';
const BUCKET_ID = '8f423bf282a929e692ed021e';
const ALLOWED_ORIGIN = 'https://sidequest-xi-seven.vercel.app';

// Шаг 1: Авторизация
function authorize() {
  return new Promise((resolve, reject) => {
    const auth = Buffer.from(`${B2_APP_KEY_ID}:${B2_APP_KEY}`).toString('base64');
    const req = https.request({
      hostname: 'api003.backblazeb2.com',
      path: '/b2api/v2/b2_authorize_account',
      method: 'GET',
      headers: { Authorization: `Basic ${auth}` },
    }, (res) => {
      let data = '';
      res.on('data', c => data += c);
      res.on('end', () => {
        if (res.statusCode === 200) resolve(JSON.parse(data));
        else reject(new Error(`Auth failed: ${res.statusCode} ${data}`));
      });
    });
    req.on('error', reject);
    req.end();
  });
}

// Шаг 2: Обновление CORS бакета
function updateBucketCors(authToken, apiUrl) {
  return new Promise((resolve, reject) => {
    const body = JSON.stringify({
      bucketId: BUCKET_ID,
      corsRules: [
        {
          corsRuleName: 'uploadFromVercel',
          allowedOrigins: [ALLOWED_ORIGIN],
          allowedOperations: [
            'b2_upload_file',
            'b2_upload_part',
            'b2_get_file_url',
            'b2_download_file_by_name',
          ],
          allowedHeaders: ['*'],
          exposeHeaders: ['Content-Length', 'Content-Type'],
          maxAgeSeconds: 3600,
        },
      ],
    });

    const url = new URL(apiUrl);
    const req = https.request({
      hostname: url.hostname,
      path: url.pathname + '/b2api/v2/b2_update_bucket',
      method: 'POST',
      headers: {
        Authorization: authToken,
        'Content-Type': 'application/json',
        'Content-Length': Buffer.byteLength(body),
      },
    }, (res) => {
      let data = '';
      res.on('data', c => data += c);
      res.on('end', () => {
        if (res.statusCode === 200) resolve(JSON.parse(data));
        else reject(new Error(`Update failed: ${res.statusCode} ${data}`));
      });
    });
    req.on('error', reject);
    req.write(body);
    req.end();
  });
}

async function main() {
  console.log('🔑 Authorizing with Backblaze B2...');
  const auth = await authorize();
  console.log('✅ Authorized as:', auth.accountId);
  
  console.log('📝 Setting CORS rules on bucket...');
  const result = await updateBucketCors(auth.authorizationToken, auth.apiUrl);
  console.log('✅ CORS rules updated!');
  console.log('Bucket:', result.bucketId);
  console.log('CORS rules:', JSON.stringify(result.corsRules, null, 2));
}

main().catch(err => {
  console.error('❌ Error:', err.message);
  process.exit(1);
});