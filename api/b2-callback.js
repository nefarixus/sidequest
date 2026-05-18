/**
 * Callback-страница для iframe загрузки файлов в B2.
 * Beget редиректит сюда после загрузки файла.
 * Эта страница отправляет postMessage родительскому окну (Admin.vue).
 */
export default function handler(req, res) {
  const b2Key = req.query.b2_key || '';
  const b2Name = req.query.b2_name || '';

  const html = `<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>B2 Upload Callback</title>
  <style>
    body { background: #111; color: #4ade80; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; font-family: sans-serif; text-align: center; }
    .msg { font-size: 18px; }
  </style>
</head>
<body>
  <div class="msg">
    ✅ Файл загружен в Backblaze B2!
    <br>
    <small>Закрой это окно и вернись к форме</small>
  </div>
  <script>
    try {
      window.parent.postMessage({
        type: 'b2_upload_result',
        success: true,
        key: ${JSON.stringify(b2Key)},
        name: ${JSON.stringify(b2Name || 'installer.exe')}
      }, '*');
    } catch(e) {
      console.error('postMessage failed:', e);
    }
  <\/script>
</body>
</html>`;

  res.setHeader('Content-Type', 'text/html; charset=utf-8');
  res.status(200).send(html);
}