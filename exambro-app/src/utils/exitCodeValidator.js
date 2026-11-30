import { APP_CONFIG } from '../config/constants';
import { verifyExitCodeOnline } from '../services/apiService';

export function getDailyProctorCode(date = new Date()) {
  const day = String(date.getDate()).padStart(2, '0');
  const month = String(date.getMonth() + 1).padStart(2, '0');
  return `${APP_CONFIG.OFFLINE_BACKUP_CODES.DAILY_CODE_PREFIX}${day}${month}`;
}

export function validateOfflineExitCode(inputCode) {
  const trimmed = (inputCode || '').trim();
  const upper = trimmed.toUpperCase();
  const {
    MASTER_EMERGENCY_CODE,
    QUICK_NUMERIC_PIN,
    SECONDARY_OFFLINE_CODE,
  } = APP_CONFIG.OFFLINE_BACKUP_CODES;

  if (!trimmed) {
    return {
      valid: false,
      source: 'OFFLINE',
      matchedType: null,
      message: 'Kode keluar tidak boleh kosong.',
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

  if (upper === getDailyProctorCode()) {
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

      // Izinkan fallback jika kode termasuk backup lokal (mis. PASSOFFLINE99)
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
      // Server tidak terjangkau / timeout -> fallback ke validasi offline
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
