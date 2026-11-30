import AsyncStorage from '@react-native-async-storage/async-storage';
import { APP_CONFIG } from '../config/constants';
import { verifyExitCodeOnline } from '../services/apiService';

const STORAGE_KEY_OFFLINE_CODES = '@saduci_exambro_offline_codes';

// Cache in-memory agar validasi offline cepat & langsung terbaca tanpa delay I/O
let cachedOfflineCodes = null;

function normalizeServerCodes(serverCodes) {
  if (!serverCodes || typeof serverCodes !== 'object') return null;
  const fallback = APP_CONFIG.OFFLINE_BACKUP_CODES;
  return {
    CUSTOM_EXIT_CODE: String(serverCodes.custom_exit_code || '').trim().toUpperCase(),
    MASTER_EMERGENCY_CODE:
      String(serverCodes.master_emergency_code || fallback.MASTER_EMERGENCY_CODE)
        .trim()
        .toUpperCase() || fallback.MASTER_EMERGENCY_CODE,
    QUICK_NUMERIC_PIN:
      String(serverCodes.quick_numeric_pin || fallback.QUICK_NUMERIC_PIN).trim() ||
      fallback.QUICK_NUMERIC_PIN,
    SECONDARY_OFFLINE_CODE:
      String(serverCodes.secondary_offline_code || fallback.SECONDARY_OFFLINE_CODE)
        .trim()
        .toUpperCase() || fallback.SECONDARY_OFFLINE_CODE,
    DAILY_CODE_PREFIX:
      String(serverCodes.daily_code_prefix || fallback.DAILY_CODE_PREFIX)
        .trim()
        .toUpperCase() || fallback.DAILY_CODE_PREFIX,
  };
}

/**
 * Muat kode keluar offline yang pernah tersinkron dari server (AsyncStorage) saat app dibuka.
 */
export async function loadCachedOfflineBackupCodes() {
  try {
    const raw = await AsyncStorage.getItem(STORAGE_KEY_OFFLINE_CODES);
    if (raw) {
      const parsed = JSON.parse(raw);
      if (parsed && typeof parsed === 'object') {
        cachedOfflineCodes = {
          ...APP_CONFIG.OFFLINE_BACKUP_CODES,
          CUSTOM_EXIT_CODE: '',
          ...parsed,
        };
      }
    }
  } catch {
    // Abaikan error baca cache; gunakan default constants
  }
  return getEffectiveOfflineCodes();
}

/**
 * Simpan pembaruan kode dari server CBT (/exambro/info & /exambro/heartbeat) ke cache HP siswa
 * supaya saat HP siswa offline pun kode terbaru yang diset di web tetap langsung berfungsi.
 */
export async function syncOfflineBackupCodes(serverCodes) {
  const normalized = normalizeServerCodes(serverCodes);
  if (!normalized) return;
  cachedOfflineCodes = normalized;
  try {
    await AsyncStorage.setItem(STORAGE_KEY_OFFLINE_CODES, JSON.stringify(normalized));
  } catch {
    // Abaikan jika gagal menulis storage
  }
}

export function getEffectiveOfflineCodes() {
  return (
    cachedOfflineCodes || {
      CUSTOM_EXIT_CODE: '',
      ...APP_CONFIG.OFFLINE_BACKUP_CODES,
    }
  );
}

export function getDailyProctorCode(date = new Date()) {
  const day = String(date.getDate()).padStart(2, '0');
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const { DAILY_CODE_PREFIX } = getEffectiveOfflineCodes();
  return `${DAILY_CODE_PREFIX || 'SDC'}${day}${month}`;
}

export function validateOfflineExitCode(inputCode) {
  const trimmed = (inputCode || '').trim();
  const upper = trimmed.toUpperCase();
  const {
    CUSTOM_EXIT_CODE,
    MASTER_EMERGENCY_CODE,
    QUICK_NUMERIC_PIN,
    SECONDARY_OFFLINE_CODE,
  } = getEffectiveOfflineCodes();

  if (!trimmed) {
    return {
      valid: false,
      source: 'OFFLINE',
      matchedType: null,
      message: 'Kode keluar tidak boleh kosong.',
    };
  }

  if (CUSTOM_EXIT_CODE && upper === CUSTOM_EXIT_CODE) {
    return {
      valid: true,
      source: 'OFFLINE',
      matchedType: 'CUSTOM_ADMIN_CODE',
      message: 'Kode Keluar Pengawas valid (Cache Offline).',
    };
  }

  if (upper === MASTER_EMERGENCY_CODE) {
    return {
      valid: true,
      source: 'OFFLINE',
      matchedType: 'MASTER_EMERGENCY_CODE',
      message: 'Kode Master Darurat valid (Mode Offline).',
    };
  }

  if (trimmed === QUICK_NUMERIC_PIN) {
    return {
      valid: true,
      source: 'OFFLINE',
      matchedType: 'QUICK_NUMERIC_PIN',
      message: 'PIN Cepat Pengawas valid (Mode Offline).',
    };
  }

  if (upper === SECONDARY_OFFLINE_CODE) {
    return {
      valid: true,
      source: 'OFFLINE',
      matchedType: 'SECONDARY_OFFLINE_CODE',
      message: 'Kode Cadangan Offline valid.',
    };
  }

  if (!CUSTOM_EXIT_CODE && upper === getDailyProctorCode()) {
    return {
      valid: true,
      source: 'OFFLINE',
      matchedType: 'DAILY_ADMIN_CODE',
      message: 'Kode Harian Pengawas valid (Mode Offline).',
    };
  }

  return {
    valid: false,
    source: 'OFFLINE',
    matchedType: null,
    message: 'Kode keluar salah atau tidak valid.',
  };
}

export async function validateExitCode({ code, isOnline, examContext }) {
  const trimmed = (code || '').trim();
  if (!trimmed) {
    return {
      valid: false,
      source: 'LOCAL',
      matchedType: null,
      message: 'Kode keluar tidak boleh kosong.',
    };
  }

  const offlineCheck = validateOfflineExitCode(trimmed);

  // Jika online, coba verifikasi ke server dulu agar tercatat di log_ujian
  if (isOnline) {
    try {
      const serverRes = await verifyExitCodeOnline(
        examContext?.serverUrl || APP_CONFIG.DEFAULT_URL,
        {
          code: trimmed,
          idJadwal: examContext?.idJadwal || null,
          idSiswa: examContext?.idSiswa || null,
        }
      );

      if (serverRes && serverRes.status === true) {
        return {
          valid: true,
          source: 'ONLINE',
          matchedType: serverRes.matched_type || 'SERVER_VERIFIED',
          message: serverRes.message || 'Kode keluar valid (Terverifikasi Server).',
        };
      }

      // Izinkan fallback ke cache lokal jika kode cocok
      if (offlineCheck.valid) {
        return offlineCheck;
      }

      return {
        valid: false,
        source: 'ONLINE',
        matchedType: null,
        message: serverRes?.message || 'Kode keluar salah atau tidak diizinkan.',
      };
    } catch {
      // Server tidak terjangkau / timeout -> fallback ke validasi cache offline
      if (offlineCheck.valid) {
        return offlineCheck;
      }
      return {
        valid: false,
        source: 'OFFLINE_FALLBACK',
        matchedType: null,
        message:
          'Server tidak dapat dijangkau. Gunakan Kode Harian atau Kode Master Darurat Offline.',
      };
    }
  }

  return offlineCheck;
}
