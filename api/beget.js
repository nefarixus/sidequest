/**
 * Serverless-прокси Vercel → Beget по HTTP (или HTTPS, если задали).
 * BEGET_ORIGIN в Environment Vercel (часто http://хост.beget.tech без SSL).
 *
 * Тело запроса не разбирается через bodyParser: крупные multipart стримятся
 * на upstream (обход лимита sizeLimit ~12mb и лишней памяти).
 *
 * @see deploy/VERCEL-ФРОНТ-BEGET-API.md — таймауты и тариф Vercel для очень больших файлов.
 */
import { Readable } from 'node:stream';
import { pipeline } from 'node:stream/promises';

const ORIGIN = (process.env.BEGET_ORIGIN || 'http://rxeltyi.beget.tech').replace(/\/$/, '');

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

function hasStreamableRequestBody(method) {
  return method !== 'GET' && method !== 'HEAD' && method !== 'OPTIONS';
}

export default async function handler(req, res) {
  const target = req.query.target === 'sanctum' ? 'sanctum' : 'api';
  const path = req.query.path || '';
  const url = upstreamUrl(target, path, req.query);

  const headers = forwardRequestHeaders(req);
  const isReadOnly =
    req.method === 'GET' || req.method === 'HEAD' || req.method === 'OPTIONS';
  const maxAttempts = isReadOnly ? 2 : 0;
  const uploadTimeoutMs = Number(
    process.env.BEGET_PROXY_UPLOAD_TIMEOUT_MS || 600000
  );
  const readTimeoutMs = Number(process.env.BEGET_PROXY_READ_TIMEOUT_MS || 60000);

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
    if (hasStreamableRequestBody(req.method)) {
      init.body = Readable.toWeb(req);
      init.duplex = 'half';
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
    forwardResponseHeaders(upstream, res);

    if (upstream.body) {
      await pipeline(Readable.fromWeb(upstream.body), res);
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

export const config = {
  api: {
    bodyParser: false,
  },
};
