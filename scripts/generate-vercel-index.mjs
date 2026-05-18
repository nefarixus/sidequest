/**
 * После npm run build — создаёт public/index.html для деплоя фронта на Vercel (без PHP).
 */
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';

const root = path.join(path.dirname(fileURLToPath(import.meta.url)), '..');
const manifestPath = path.join(root, 'public/build/manifest.json');

if (!fs.existsSync(manifestPath)) {
  console.error('Нет public/build/manifest.json — сначала npm run build');
  process.exit(1);
}

const manifest = JSON.parse(fs.readFileSync(manifestPath, 'utf8'));
const appJs = manifest['resources/js/app.js']?.file ?? '';
const appCss = manifest['resources/js/app.js']?.css?.[0] ?? '';
let vendorJs = '';
for (const key of Object.keys(manifest)) {
  if (key.startsWith('_vendor.') && manifest[key]?.file) {
    vendorJs = manifest[key].file;
    break;
  }
}

const v = fs.statSync(manifestPath).mtimeMs;
const cssTag = appCss ? `  <link rel="stylesheet" href="/build/${appCss}?v=${v}">\n` : '';
const vendorTag = vendorJs ? `  <script type="module" src="/build/${vendorJs}?v=${v}"></script>\n` : '';
const appTag = appJs ? `  <script type="module" src="/build/${appJs}?v=${v}"></script>\n` : '';

const html = `<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" type="image/x-icon" href="/logo.ico">
  <title>SideQuest</title>
  <link rel="stylesheet" href="/styles/style.css">
  <link rel="preconnect" href="https://rxeltyi.beget.tech">
  <link rel="dns-prefetch" href="https://rxeltyi.beget.tech">
${cssTag}</head>
<body>
  <div id="app"></div>
${vendorTag}${appTag}</body>
</html>
`;

fs.writeFileSync(path.join(root, 'public/index.html'), html);
console.log('OK: public/index.html');
