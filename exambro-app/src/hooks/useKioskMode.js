import { useEffect, useRef, useState, useCallback } from 'react';
import { AppState, BackHandler, Platform, Vibration } from 'react-native';
import { activateKeepAwakeAsync, deactivateKeepAwake } from 'expo-keep-awake';
import * as ScreenCapture from 'expo-screen-capture';
import { NavigationBar } from 'expo-navigation-bar';

import {
  startScreenPinning,
  stopScreenPinning,
  checkScreenPinningStatus,
  playViolationAlarm,
} from '../services/kioskLockService';

const KIOSK_TAG = 'saduci-exambro-kiosk';

function applyAndroidNavBar(hidden) {
  if (Platform.OS !== 'android') return;
  try {
    NavigationBar.setHidden(Boolean(hidden));
    NavigationBar.setStyle('light');
  } catch {
    // Ignore on unsupported Android versions/devices
  }
}

export function useKioskMode({
  isLocked = true,
  isMonitoringEnabled = true,
  isSystemPromptActive = false,
  alarmEnabled = true,
  onViolationDetected,
  onRequestExitModal,
}) {
  const [isScreenPinned, setIsScreenPinned] = useState(false);

  const appStateRef = useRef(AppState.currentState);
  const lastViolationAtRef = useRef(0);
  const suppressUntilRef = useRef(0);
  const onViolationRef = useRef(onViolationDetected);
  const onRequestExitRef = useRef(onRequestExitModal);

  useEffect(() => {
    onViolationRef.current = onViolationDetected;
  }, [onViolationDetected]);

  useEffect(() => {
    onRequestExitRef.current = onRequestExitModal;
  }, [onRequestExitModal]);

  // Saat dialog sistem (Izin Kamera / Konfirmasi Sematkan Layar) aktif, tunda deteksi pelanggaran
  useEffect(() => {
    if (isSystemPromptActive) {
      suppressUntilRef.current = Date.now() + 15000;
    } else {
      // Beri jeda 2 detik setelah dialog sistem ditutup agar transisi fokus tidak terbaca pelanggaran
      suppressUntilRef.current = Date.now() + 2000;
    }
  }, [isSystemPromptActive]);

  const refreshPinStatus = useCallback(async () => {
    const pinned = await checkScreenPinningStatus();
    setIsScreenPinned(pinned);
    return pinned;
  }, []);

  const requestScreenPinning = useCallback(async () => {
    // Tahan deteksi pelanggaran selama dialog "Sematkan aplikasi ini?" tampil
    suppressUntilRef.current = Date.now() + 12000;
    const started = await startScreenPinning();
    setTimeout(() => {
      refreshPinStatus();
    }, 800);
    return started;
  }, [refreshPinStatus]);

  const releaseScreenPinning = useCallback(async () => {
    suppressUntilRef.current = Date.now() + 5000;
    await stopScreenPinning();
    setIsScreenPinned(false);
  }, []);

  // 1. Keep Awake, Screen Shield (FLAG_SECURE), & Android Immersive Navigation Bar
  useEffect(() => {
    let active = true;

    async function syncLockProtection() {
      if (isLocked) {
        try {
          await activateKeepAwakeAsync(KIOSK_TAG);
        } catch {
          // Ignore keep-awake errors
        }
        try {
          await ScreenCapture.preventScreenCaptureAsync(KIOSK_TAG);
        } catch {
          // Ignore screen capture errors on unsupported devices
        }
        if (active) {
          applyAndroidNavBar(true);
          refreshPinStatus();
        }
      } else {
        try {
          await ScreenCapture.allowScreenCaptureAsync(KIOSK_TAG);
        } catch {
          // Ignore
        }
        try {
          await deactivateKeepAwake(KIOSK_TAG);
        } catch {
          // Ignore
        }
        if (active) {
          applyAndroidNavBar(false);
          await stopScreenPinning();
          setIsScreenPinned(false);
        }
      }
    }

    syncLockProtection();

    return () => {
      active = false;
      ScreenCapture.allowScreenCaptureAsync(KIOSK_TAG).catch(() => {});
      deactivateKeepAwake(KIOSK_TAG).catch(() => {});
      applyAndroidNavBar(false);
    };
  }, [isLocked, refreshPinStatus]);

  // 2. Intercept Hardware Back Button Android
  useEffect(() => {
    const backSub = BackHandler.addEventListener('hardwareBackPress', () => {
      if (isLocked) {
        onRequestExitRef.current?.();
        return true; // Cegah aplikasi keluar
      }
      return false;
    });

    return () => {
      backSub.remove();
    };
  }, [isLocked]);

  // 3. AppState Guardian (Deteksi Pindah Aplikasi / Home / Split Screen / Minimize)
  useEffect(() => {
    const appStateSub = AppState.addEventListener('change', (nextState) => {
      const prevState = appStateRef.current;
      appStateRef.current = nextState;

      if (nextState === 'active') {
        refreshPinStatus();
        if (isLocked) {
          applyAndroidNavBar(true);
        }
        return;
      }

      if (!isLocked || !isMonitoringEnabled) return;

      // Abaikan jika sedang ada dialog izin kamera / dialog sematkan layar
      if (isSystemPromptActive || Date.now() < suppressUntilRef.current) {
        return;
      }

      // Hanya anggap pelanggaran jika benar-benar keluar ke background (Home / Recent Apps)
      if (prevState === 'active' && nextState === 'background') {
        const now = Date.now();
        if (now - lastViolationAtRef.current > 1500) {
          lastViolationAtRef.current = now;
          try {
            Vibration.vibrate([0, 250, 120, 250]);
          } catch {
            // Ignore vibration errors
          }
          if (alarmEnabled) {
            playViolationAlarm();
          }
          onViolationRef.current?.('APP_BACKGROUNDED');
        }
      }
    });

    return () => {
      appStateSub.remove();
    };
  }, [isLocked, isMonitoringEnabled, isSystemPromptActive, alarmEnabled, refreshPinStatus]);

  return {
    isScreenPinned,
    requestScreenPinning,
    releaseScreenPinning,
    refreshPinStatus,
  };
}
