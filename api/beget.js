/**
 * Serverless-прокси Vercel → Beget по HTTP (или HTTPS, если задали).
 * BEGET_ORIGIN в Environment Vercel (часто http://хост.beget.tech без SSL).
 *
 * Тело запроса не разбирается через bodyParser: крупные multipart стримятся
 * на upstream (обход лимита sizeLimit ~12mb и лишней памяти).
 *
 * Поддерживает проксирование запросов к следующим целям:
 * - api (по умолчанию)
 * - sanctum (CSRF-маршруты)
 * - accessories (вспомогательные сервисы)
 * - storage (файловое хранилище)
 *
 * @see deploy/VERCEL-ФРОНТ-BEGET-API.md — таймауты и тариф Vercel для очень больших файлов.
 */
import { Readable } from 'node:stream';
import { pipeline } from 'node:stream/promises';
import { Buffer } from 'buffer';

const ORIGIN = (process.env.BEGET_ORIGIN || 'http://jssksj8a.beget.tech').replace(/\/$/, '');

/** Тела меньше лимита читаем в Buffer: undici/streaming duplex к HTTP часто даёт fetch failed только на POST (GET /health при этом жив). */
const BUFFER_BODY_MAX_BYTES = Number(
  process.env.BEGET_PROXY_BUFFER_BODY_MAX_BYTES || 5 * 1024 * 1024,
);

const HOP_BY_HOP = new Set([
  'connection',
  'keep-alive',
  'transfer-encoding',
  'te',
  'trailer',
  'upgrade',
  'host',
  'content-length',
]);

function upstreamUrl(target, path, query) {
  const segment = path ? `/${path}` : '';
  const base =
    target === 'sanctum'
      ? `${ORIGIN}/sanctum${segment}`
      : target === 'storage'
        ? `${ORIGIN}/storage${segment}`
        : target === 'accessories'
          ? `${ORIGIN}/accessories${segment}`
          : `${ORIGIN}/api${segment}`;
  const url = new URL(base);
  for (const [key, value] of Object.entries(query || {})) {
    if (key === 'target' || key === 'path') continue;
    if (value == null) continue;
    if (Array.isArray(value)) {
      value.forEach((v) => url.searchParams.append(key, String(v)));
    } else {
      url.searchParams.set(key, String(value));
    }
  }
  return url.toString();
}

function filterCookieHeader(cookieHeader) {
  if (!cookieHeader || typeof cookieHeader !== 'string') return '';
  const parts = cookieHeader.split(';').map((p) => p.trim()).filter(Boolean);
  const kept = parts.filter((part) => {
    const name = part.split('=')[0]?.trim() || '';
    return !name.startsWith('remember_web_');
  });
  return kept.join('; ');
}

function forwardRequestHeaders(req) {
  const out = {
    'x-forwarded-proto': 'https',
    accept: req.headers.accept || 'application/json',
  };
  const host = req.headers['x-forwarded-host'] || req.headers.host;
  if (host) {
    out['x-forwarded-host'] = host;
    out['x-forwarded-server'] = host;
  }

  for (const [key, value] of Object.entries(req.headers)) {
    const lower = key.toLowerCase();
    if (HOP_BY_HOP.has(lower)) continue;
    if (lower.startsWith('x-vercel')) continue;
    if (lower === 'x-forwarded-host') continue;
    if (lower === 'authorization') {
      if (typeof value === 'string') out.authorization = value;
      continue;
    }
    if (lower === 'cookie') {
      const filtered = filterCookieHeader(
        Array.isArray(value) ? value.join('; ') : value
      );
      if (filtered) out.cookie = filtered;
      continue;
    }
    if (typeof value === 'string') out[key] = value;
    else if (Array.isArray(value) && value.length) out[key] = value.join(', ');
  }
  return out;
}

function forwardResponseHeaders(upstream, res) {
  upstream.headers.forEach((value, key) => {
    if (HOP_BY_HOP.has(key.toLowerCase())) return;
    if (key.toLowerCase() === 'set-cookie') return;
    res.setHeader(key, value);
  });
  const cookies =
    typeof upstream.headers.getSetCookie === 'function'
      ? upstream.headers.getSetCookie()
      : [];
  if (cookies.length > 0) {
    res.setHeader('set-cookie', cookies);
    return;
  }
  const single = upstream.headers.get('set-cookie');
  if (single) res.setHeader('set-cookie', single);
}

function hasWritableRequestBody(method) {
  return method !== 'GET' && method !== 'HEAD' && method !== 'OPTIONS' && method !== 'DELETE';
}

async function readBodyLimit(req, maxBytes) {
  const chunks = [];
  let received = 0;
  for await (const chunk of req) {
    received += chunk.length;
    if (received > maxBytes) {
      const err = new Error('body exceeds proxy buffer limit');
      err.code = 'BODY_TOO_LARGE';
      throw err;
    }
    chunks.push(chunk);
  }
  return Buffer.concat(chunks);
}

function isValidJson(str) {
  try {
    JSON.parse(str);
    return true;
  } catch (e) {
    return false;
  }
}

export default async function handler(req, res) {
  const target = req.query.target === 'sanctum' 
    ? 'sanctum' 
    : req.query.target === 'storage'
      ? 'storage'
      : req.query.target === 'accessories' 
        ? 'accessories'
        : 'api';
  const path = req.query.path || '';
  const url = upstreamUrl(target, path, req.query);

  // Hot-start: при каждом запросе обновляем заголовок для предотвращения cold start
  res.setHeader('x-vercel-protection-bypass', process.env.VERCEL_PROTECTION_BYPASS || '');
  
  const headers = forwardRequestHeaders(req);
  const isReadOnly =
    req.method === 'GET' || req.method === 'HEAD' || req.method === 'OPTIONS';
  const maxAttempts = isReadOnly ? 2 : 0;
  const uploadTimeoutMs = Number(
    process.env.BEGET_PROXY_UPLOAD_TIMEOUT_MS || 600000
  );
  const readTimeoutMs = Number(process.env.BEGET_PROXY_READ_TIMEOUT_MS || 60000);

  const wantsBody = hasWritableRequestBody(req.method);
  let bufferedBody = null;
  let useDuplexStream = false;

  if (wantsBody) {
    const rawCl = req.headers['content-length'];
    const clStr =
      typeof rawCl === 'string' ? rawCl : Array.isArray(rawCl) ? rawCl[0] : '';
    const contentLength =
      clStr !== '' ? parseInt(String(clStr).trim(), 10) : Number.NaN;

    if (
      Number.isFinite(contentLength) &&
      contentLength >= 0 &&
      contentLength <= BUFFER_BODY_MAX_BYTES
    ) {
      try {
        bufferedBody =
          contentLength === 0
            ? Buffer.alloc(0)
            : await readBodyLimit(req, BUFFER_BODY_MAX_BYTES);
      } catch (e) {
        if (!res.headersSent) {
          const payload =
            e?.code === 'BODY_TOO_LARGE'
              ? {
                  message: 'Request body exceeds proxy buffer (use direct HTTPS API or multipart via stream)',
                  detail: e.message,
                }
              : {
                  message: 'Failed to read request body',
                  detail: e?.message || String(e),
                };
          res.status(e?.code === 'BODY_TOO_LARGE' ? 413 : 502).json(payload);
        }
        return;
      }
    } else {
      useDuplexStream = true;
    }
  }

  const fetchUpstream = async (attempt = 0) => {
    const controller = new AbortController();
    const timeoutMs = isReadOnly ? readTimeoutMs : uploadTimeoutMs;
    const timer = setTimeout(() => controller.abort(), timeoutMs);
    const init = {
      method: req.method,
      headers,
      redirect: 'manual',
      signal: controller.signal,
    };
    if (wantsBody) {
      if (useDuplexStream) {
        init.body = Readable.toWeb(req);
        init.duplex = 'half';
      } else if (bufferedBody && bufferedBody.length > 0) {
        init.body = bufferedBody;
      }
    }
    try {
      return await fetch(url, init);
    } catch (err) {
      if (isReadOnly && attempt < maxAttempts) {
        await new Promise((r) => setTimeout(r, 600 * (attempt + 1)));
        return fetchUpstream(attempt + 1);
      }
      throw err;
    } finally {
      clearTimeout(timer);
    }
  };

  try {
    const upstream = await fetchUpstream();
    res.status(upstream.status);
    
    // Process headers
    const contentType = upstream.headers.get('content-type') || 'application/json';
    const contentEncoding = upstream.headers.get('content-encoding');
    
    // Copy headers, skipping hop-by-hop headers
    upstream.headers.forEach((value, key) => {
      if (HOP_BY_HOP.has(key.toLowerCase())) return;
      if (key.toLowerCase() === 'set-cookie') return;
      res.setHeader(key, value);
    });
    
    // Handle response body
    if (upstream.body) {
      let responseBody;
      
      // Handle gzip encoded responses
      if (contentEncoding === 'gzip') {
        const buffer = await upstream.arrayBuffer();
        responseBody = Buffer.from(buffer).toString('utf8');
        res.setHeader('content-type', contentType.includes('application/json') 
          ? 'application/json; charset=utf-8' 
          : contentType);
        res.setHeader('content-length', Buffer.byteLength(responseBody, 'utf8'));
        res.end(responseBody);
      } 
      // Handle JSON responses
      else if (contentType.includes('application/json')) {
        responseBody = await upstream.text();
        
        // Validate JSON before sending
        if (isValidJson(responseBody)) {
          res.setHeader('content-type', 'application/json; charset=utf-8');
          res.setHeader('content-length', Buffer.byteLength(responseBody, 'utf8'));
          res.end(responseBody);
        } else {
          // Fallback to plain text if invalid JSON
          res.setHeader('content-type', 'text/plain; charset=utf-8');
          res.setHeader('content-length', Buffer.byteLength(responseBody, 'utf8'));
          res.end(responseBody);
        }
      }
      // Handle other content types
      else {
        await pipeline(Readable.fromWeb(upstream.body), res);
      }
    } else {
      res.end();
    }
  } catch (err) {
    if (!res.headersSent) {
      console.error('[beget-proxy]', req.method, url, err);
      res.status(502).json({
        message: 'Beget upstream unreachable',
        detail: err?.message || String(err),
      });
    } else {
      try {
        res.end();
      } catch (_) {
        /* ignore */
      }
    }
  }
}