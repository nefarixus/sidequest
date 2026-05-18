const CB_KEY = 'api_circuit_open_until';
/** После 502/503 — короткая пауза, но сервер быстро восстанавливается */
const COOLDOWN_MS = 6000;
const PROBE_INTERVAL_MS = 3000;
let probeTimer = null;
let probeInFlight = false;

export function isCircuitOpen() {
  try {
    const until = Number(sessionStorage.getItem(CB_KEY) || 0);
    return Date.now() < until;
  } catch {
    return false;
  }
}

export function recordUpstreamFailure() {
  try {
    const until = Date.now() + COOLDOWN_MS;
    const prev = Number(sessionStorage.getItem(CB_KEY) || 0);
    sessionStorage.setItem(CB_KEY, String(Math.max(until, prev)));
  } catch {
    // ignore
  }
}

export function recordUpstreamSuccess() {
  try {
    sessionStorage.removeItem(CB_KEY);
    if (probeTimer) {
      clearTimeout(probeTimer);
      probeTimer = null;
    }
  } catch {
    // ignore
  }
}

export function circuitCooldownRemainingMs() {
  try {
    const until = Number(sessionStorage.getItem(CB_KEY) || 0);
    return Math.max(0, until - Date.now());
  } catch {
    return 0;
  }
}

/** Перед логином / ручной повтор — сброс паузы */
export function resetCircuit() {
  try {
    sessionStorage.removeItem(CB_KEY);
    if (probeTimer) {
      clearTimeout(probeTimer);
      probeTimer = null;
    }
  } catch {
    // ignore
  }
}

/**
 * Пробует lightweight health-check.
 * При успехе — сбрасывает circuit breaker.
 */
export async function probeCircuit(apiUrlFn) {
  if (!isCircuitOpen() || probeInFlight) return;
  probeInFlight = true;
  try {
    const res = await fetch(apiUrlFn('/api/products/count'), {
      method: 'GET',
      credentials: 'same-origin',
      headers: { Accept: 'application/json' },
    });
    if (res.ok) {
      recordUpstreamSuccess();
    }
  } catch {
    // still down
  } finally {
    probeInFlight = false;
  }
}

/** Запускает периодический probe пока circuit открыт */
export function startCircuitProbe(apiUrlFn) {
  if (probeTimer) clearTimeout(probeTimer);
  if (!isCircuitOpen()) return;
  probeTimer = setTimeout(() => {
    probeTimer = null;
    probeCircuit(apiUrlFn).then(() => {
      if (isCircuitOpen()) startCircuitProbe(apiUrlFn);
    });
  }, PROBE_INTERVAL_MS);
}
