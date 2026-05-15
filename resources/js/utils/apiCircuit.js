const CB_KEY = 'api_circuit_open_until';
/** После 502 — пауза, чтобы не спамить Beget и консоль */
const COOLDOWN_MS = 120000;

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
  } catch {
    // ignore
  }
}
