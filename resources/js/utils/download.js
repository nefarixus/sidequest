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
    
    // Если у нас есть URL для скачивания (будь то прямой или прокси)
    if (data.url) {
      const filename = data.filename || fallbackName;
      
      // Создаем новый запрос к URL (это будет наш прокси-маршрут)
      const downloadRes = await apiDownload(data.url);
      
      if (!downloadRes.ok) {
        let message = 'Не удалось скачать файл.';
        try {
          const errorData = await downloadRes.json();
          if (errorData?.message) message = errorData.message;
        } catch {
          // not JSON
        }
        throw new Error(message);
      }
      
      // Получаем blob и создаем ссылку для скачивания
      const blob = await downloadRes.blob();
      const url = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = url;
      link.download = filename;
      document.body.appendChild(link);
      link.click();
      link.remove();
      URL.revokeObjectURL(url);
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