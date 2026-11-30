import { APP_CONFIG } from '../config/constants';

export function normalizeBaseUrl(serverUrl) {
  const raw = (serverUrl || APP_CONFIG.DEFAULT_URL).trim();
  try {
    const parsed = new URL(raw);
    return parsed.origin;
  } catch {
    return raw.replace(/\/+$/, '');
  }
}

async function fetchWithTimeout(url, options = {}, timeoutMs = 6000) {
  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), timeoutMs);
  try {
    const response = await fetch(url, {
      ...options,
      signal: controller.signal,
    });
    const text = await response.text();
    let json = null;
    try {
      json = JSON.parse(text);
    } catch {
      json = null;
    }
    return { ok: response.ok, status: response.status, data: json };
  } finally {
    clearTimeout(timer);
  }
}

export async function fetchServerInfo(serverUrl) {
  const baseUrl = normalizeBaseUrl(serverUrl);
  const res = await fetchWithTimeout(`${baseUrl}${APP_CONFIG.ENDPOINTS.INFO}`, {
    method: 'GET',
    headers: {
      Accept: 'application/json',
    },
  });
  return res.data;
}

export async function verifyExitCodeOnline(serverUrl, { code, idJadwal, idSiswa }) {
  const baseUrl = normalizeBaseUrl(serverUrl);
  const res = await fetchWithTimeout(
    `${baseUrl}${APP_CONFIG.ENDPOINTS.VERIFY_EXIT}`,
    {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
      },
      body: JSON.stringify({
        code,
        id_jadwal: idJadwal || null,
        id_siswa: idSiswa || null,
      }),
    },
    6000
  );

  if (!res.ok || !res.data) {
    throw new Error('Server verifikasi tidak merespons dengan benar.');
  }

  return res.data;
}

export async function sendDeviceHeartbeat(serverUrl, payload) {
  const baseUrl = normalizeBaseUrl(serverUrl);
  const res = await fetchWithTimeout(
    `${baseUrl}${APP_CONFIG.ENDPOINTS.HEARTBEAT}`,
    {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
      },
      body: JSON.stringify(payload),
    },
    6000
  );
  return res.data;
}

export async function uploadExamSnapshot(serverUrl, { idSiswa, idJadwal, imageBase64, reason }) {
  const baseUrl = normalizeBaseUrl(serverUrl);
  const res = await fetchWithTimeout(
    `${baseUrl}/exambro/upload_snapshot`,
    {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
      },
      body: JSON.stringify({
        id_siswa: idSiswa,
        id_jadwal: idJadwal,
        image_base64: imageBase64,
        reason: reason || 'periodic',
      }),
    },
    8000
  );
  return res.data;
}
