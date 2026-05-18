import https from 'https';

const B2_APP_KEY_ID = 'f2b229962d2e';
const B2_APP_KEY = '003a690b515f4bc3d17cef578fd7cce62e53f4ff08';
const BUCKET_ID = '8f423bf282a929e692ed021e';

function request(method, url, headers = {}, body = null) {
  return new Promise((resolve, reject) => {
    const u = new URL(url);
    const opts = {
      hostname: u.hostname,
      path: u.pathname + u.search,
      method,
      headers,
    };
    const req = https.request(opts, res => {
      let data = '';
      res.on('data', c => data += c);
      res.on('end', () => {
        try { resolve({ status: res.statusCode, data: JSON.parse(data) }); }
        catch { resolve({ status: res.statusCode, data }); }
      });
    });
    req.on('error', reject);
    if (body) req.write(body);
    req.end();
  });
}

async function main() {
  // 1. Authorize
  const auth = Buffer.from(`${B2_APP_KEY_ID}:${B2_APP_KEY}`).toString('base64');
  const authRes = await request(
    'GET',
    'https://api003.backblazeb2.com/b2api/v2/b2_authorize_account',
    { Authorization: `Basic ${auth}` }
  );
  if (authRes.status !== 200) {
    console.error('Auth failed:', authRes.data);
    process.exit(1);
  }
  console.log('✅ Authorized as:', authRes.data.accountId);

  const apiUrl = authRes.data.apiUrl;
  const token = authRes.data.authorizationToken;

  // 2. Update bucket CORS
  const body = JSON.stringify({
    bucketId: BUCKET_ID,
    corsRules: [{
      corsRuleName: 'uploadFromVercel',
      allowedOrigins: ['https://sidequest-xi-seven.vercel.app'],
      allowedOperations: [
        'b2_upload_file',
        'b2_upload_part',
        'b2_get_file_url',
        'b2_download_file_by_name'
      ],
      allowedHeaders: ['*'],
      exposeHeaders: ['Content-Length', 'Content-Type'],
      maxAgeSeconds: 3600,
    }]
  });

  const updateRes = await request(
    'POST',
    `${apiUrl}/b2api/v2/b2_update_bucket`,
    {
      Authorization: token,
      'Content-Type': 'application/json',
    },
    body
  );

  if (updateRes.status === 200) {
    console.log('✅ CORS rules updated!');
    console.log('Bucket:', updateRes.data.bucketId);
    console.log('CORS:', JSON.stringify(updateRes.data.corsRules, null, 2));
  } else {
    console.error('❌ Update failed:', updateRes.data);
    process.exit(1);
  }
}

main().catch(err => {
  console.error('❌ Error:', err.message);
  process.exit(1);
});