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
