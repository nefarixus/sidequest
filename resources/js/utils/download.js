import { apiDownload, parseFilenameFromDisposition } from './api';

export async function downloadProductInstaller(productId, fallbackName = 'game-installer.exe') {
  const res = await apiDownload(`/api/products/${productId}/download`);

  if (!res.ok) {
    let message = 'Не удалось скачать установщик.';
    try {
      const data = await res.json();
      if (data?.message) message = data.message;
    } catch {
      // not JSON
    }
    throw new Error(message);
  }

  const ct = res.headers.get('Content-Type') || '';
  if (ct.includes('application/json')) {
    const data = await res.json();
    if (data?.b2_redirect && data.url) {
      const filename = data.filename || fallbackName;
      const a = document.createElement('a');
      a.href = data.url;
      a.download = filename;
      a.rel = 'noopener';
      a.target = '_blank';
      document.body.appendChild(a);
      a.click();
      a.remove();
      return;
    }
    throw new Error(data?.message || 'Неожиданный ответ при скачивании.');
  }

  const blob = await res.blob();
  const filename =
    parseFilenameFromDisposition(res.headers.get('Content-Disposition')) ||
    fallbackName;

  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = filename;
  document.body.appendChild(link);
  link.click();
  link.remove();
  URL.revokeObjectURL(url);
}
