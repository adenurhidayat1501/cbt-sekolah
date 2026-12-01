import { useEffect, useRef, useState, useCallback } from 'react';
import { AppState, BackHandler, Dimensions, Keyboard, Platform, Vibration } from 'react-native';
import { activateKeepAwakeAsync, deactivateKeepAwake } from 'expo-keep-awake';
import * as ScreenCapture from 'expo-screen-capture';
import { NavigationBar } from 'expo-navigation-bar';

import {
  startScreenPinning,
  stopScreenPinning,
  checkScreenPinningStatus,
  playViolationAlarm,
  enableNativeOverlayShield,
  checkFloatingWindowState,
  subscribeWindowFocusChange,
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
  isInternalModalOpen = false,
  alarmEnabled = true,
  onViolationDetected,
  onRequestExitModal,
}) {
  const [isScreenPinned, setIsScreenPinned] = useState(false);
  const [floatingBlockReason, setFloatingBlockReason] = useState(null);

  const appStateRef = useRef(AppState.currentState);
  const lastViolationAtRef = useRef(0);
  const suppressUntilRef = useRef(0);
  const isSystemPromptRef = useRef(isSystemPromptActive);
  const isInternalModalRef = useRef(isInternalModalOpen);
  const isKeyboardVisibleRef = useRef(false);
  const focusDebounceRef = useRef(null);
  const onViolationRef = useRef(onViolationDetected);
  const onRequestExitRef = useRef(onRequestExitModal);

  useEffect(() => {
    onViolationRef.current = onViolationDetected;
  }, [onViolationDetected]);

  useEffect(() => {
    onRequestExitRef.current = onRequestExitModal;
  }, [onRequestExitModal]);

  useEffect(() => {
    isInternalModalRef.current = isInternalModalOpen;
  }, [isInternalModalOpen]);

  // Saat dialog sistem (Izin Kamera / Konfirmasi Sematkan Layar) aktif, tunda deteksi pelanggaran
  useEffect(() => {
    isSystemPromptRef.current = isSystemPromptActive;
    if (isSystemPromptActive) {
      suppressUntilRef.current = Date.now() + 15000;
    } else {
      // Beri jeda 2 detik setelah dialog sistem ditutup agar transisi fokus tidak terbaca pelanggaran
      suppressUntilRef.current = Date.now() + 2000;
    }
  }, [isSystemPromptActive]);

  // Lacak keyboard aktif agar mengecilnya tinggi layar saat mengetik tidak dianggap split-screen
  useEffect(() => {
    const showSub = Keyboard.addListener('keyboardDidShow', () => {
      isKeyboardVisibleRef.current = true;
    });
    const hideSub = Keyboard.addListener('keyboardDidHide', () => {
      isKeyboardVisibleRef.current = false;
    });
    return () => {
      showSub.remove();
      hideSub.remove();
    };
  }, []);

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

  const evaluateFloatingState = useCallback(async (nativeState = null) => {
    if (Platform.OS !== 'android') {
      return null;
    }

    const win = Dimensions.get('window');
    const scr = Dimensions.get('screen');
    if (scr.width > 0 && scr.height > 0) {
      const widthShrunk = win.width < scr.width * 0.88;
      const heightShrunk = !isKeyboardVisibleRef.current && win.height < scr.height * 0.72;
      if (widthShrunk || heightShrunk) {
        return 'Mode Split-Screen atau Jendela Mengambang terdeteksi. Tutup aplikasi lain dan buka Saduci Exambro dalam layar penuh.';
      }
    }

    const state = nativeState || (await checkFloatingWindowState());
    if (state.inMultiWindow || state.inPip) {
      return 'Mode Multi-Window / Picture-in-Picture tidak diizinkan saat ujian. Tutup jendela mengambang terlebih dahulu.';
    }

    const suppressed =
      isSystemPromptRef.current ||
      isInternalModalRef.current ||
      Date.now() < suppressUntilRef.current;

    if (state.nativeOverlayShield && state.hasWindowFocus === false && !suppressed) {
      return 'Terdeteksi aplikasi mengambang / pop-up menutupi layar ujian. Tutup aplikasi mengambang untuk melanjutkan.';
    }

    return null;
  }, []);

  const recheckFloatingWindow = useCallback(async () => {
    await enableNativeOverlayShield();
    const reason = await evaluateFloatingState(null);
    setFloatingBlockReason(reason);
    return reason;
  }, [evaluateFloatingState]);

  const triggerFloatingViolation = useCallback(() => {
    if (!isLocked || !isMonitoringEnabled) return;
    if (isSystemPromptRef.current || Date.now() < suppressUntilRef.current) return;

    const now = Date.now();
    if (now - lastViolationAtRef.current > 2000) {
      lastViolationAtRef.current = now;
      try {
        Vibration.vibrate([0, 250, 120, 250]);
      } catch {
        // Ignore vibration errors
      }
      if (alarmEnabled) {
        playViolationAlarm();
      }
      onViolationRef.current?.('FLOATING_WINDOW_DETECTED');
    }
  }, [isLocked, isMonitoringEnabled, alarmEnabled]);

  // 1. Keep Awake, Screen Shield (FLAG_SECURE), Overlay Shield & Android Immersive Navigation Bar
  useEffect(() => {
    let active = true;

    async function syncLockProtection() {
      if (Platform.OS === 'android') {
        await enableNativeOverlayShield();
      }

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
          recheckFloatingWindow();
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
          recheckFloatingWindow();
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
  }, [isLocked, refreshPinStatus, recheckFloatingWindow]);

  // 2. Pantau Perubahan Dimensi Layar (Split-Screen / Freeform) & Native Window Focus (Floating App / Bubble)
  useEffect(() => {
    recheckFloatingWindow();

    const dimSub = Dimensions.addEventListener('change', async () => {
      const reason = await evaluateFloatingState(null);
      setFloatingBlockReason(reason);
      if (reason) {
        triggerFloatingViolation();
      }
    });

    const unsubFocus = subscribeWindowFocusChange((payload) => {
      if (focusDebounceRef.current) {
        clearTimeout(focusDebounceRef.current);
        focusDebounceRef.current = null;
      }

      if (payload?.inMultiWindow || payload?.inPip) {
        setFloatingBlockReason(
          'Mode Multi-Window / Picture-in-Picture tidak diizinkan saat ujian. Tutup jendela mengambang terlebih dahulu.'
        );
        triggerFloatingViolation();
        return;
      }

      if (payload?.hasFocus) {
        evaluateFloatingState({
          nativeOverlayShield: true,
          hasWindowFocus: true,
          inMultiWindow: false,
          inPip: false,
        }).then((reason) => setFloatingBlockReason(reason));
        return;
      }

      // Saat kehilangan fokus jendela (bisa karena aplikasi mengambang / popup), tunggu 650ms untuk memastikan bukan toast singkat
      focusDebounceRef.current = setTimeout(async () => {
        focusDebounceRef.current = null;
        if (appStateRef.current !== 'active') return;
        if (isSystemPromptRef.current || isInternalModalRef.current || Date.now() < suppressUntilRef.current) {
          return;
        }
        const reason = await evaluateFloatingState(null);
        if (reason) {
          setFloatingBlockReason(reason);
          triggerFloatingViolation();
        }
      }, 650);
    });

    return () => {
      dimSub?.remove?.();
      unsubFocus?.();
      if (focusDebounceRef.current) {
        clearTimeout(focusDebounceRef.current);
        focusDebounceRef.current = null;
      }
    };
  }, [evaluateFloatingState, recheckFloatingWindow, triggerFloatingViolation]);

  // 3. Intercept Hardware Back Button Android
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

  // 4. AppState Guardian (Deteksi Pindah Aplikasi / Home / Split Screen / Minimize)
  useEffect(() => {
    const appStateSub = AppState.addEventListener('change', (nextState) => {
      const prevState = appStateRef.current;
      appStateRef.current = nextState;

      if (nextState === 'active') {
        refreshPinStatus();
        recheckFloatingWindow();
        if (isLocked) {
          applyAndroidNavBar(true);
        }
        return;
      }

      if (!isLocked || !isMonitoringEnabled) return;

      // Abaikan jika sedang ada dialog izin kamera / dialog sematkan layar
      if (isSystemPromptRef.current || Date.now() < suppressUntilRef.current) {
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
  }, [isLocked, isMonitoringEnabled, alarmEnabled, refreshPinStatus, recheckFloatingWindow]);

  return {
    isScreenPinned,
    requestScreenPinning,
    releaseScreenPinning,
    refreshPinStatus,
    floatingBlockReason,
    recheckFloatingWindow,
  };
}
