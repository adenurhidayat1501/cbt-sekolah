import { NativeModules, NativeEventEmitter, Platform } from 'react-native';

const { KioskLockModule } = NativeModules;

export async function startScreenPinning() {
  if (Platform.OS !== 'android' || !KioskLockModule?.startLockTask) {
    return false;
  }
  try {
    return Boolean(await KioskLockModule.startLockTask());
  } catch {
    return false;
  }
}

export async function stopScreenPinning() {
  if (Platform.OS !== 'android' || !KioskLockModule?.stopLockTask) {
    return false;
  }
  try {
    return Boolean(await KioskLockModule.stopLockTask());
  } catch {
    return false;
  }
}

export async function checkScreenPinningStatus() {
  if (Platform.OS !== 'android' || !KioskLockModule?.isInLockTaskMode) {
    return false;
  }
  try {
    return Boolean(await KioskLockModule.isInLockTaskMode());
  } catch {
    return false;
  }
}

export async function playViolationAlarm() {
  if (Platform.OS !== 'android' || !KioskLockModule?.playViolationAlarm) {
    return false;
  }
  try {
    return Boolean(await KioskLockModule.playViolationAlarm());
  } catch {
    return false;
  }
}

export async function openAndroidSecuritySettings() {
  if (Platform.OS !== 'android' || !KioskLockModule?.openSecuritySettings) {
    return false;
  }
  try {
    return Boolean(await KioskLockModule.openSecuritySettings());
  } catch {
    return false;
  }
}

export async function enableNativeOverlayShield() {
  if (Platform.OS !== 'android' || !KioskLockModule?.enableOverlayShield) {
    return false;
  }
  try {
    return Boolean(await KioskLockModule.enableOverlayShield());
  } catch {
    return false;
  }
}

export async function checkFloatingWindowState() {
  const fallback = {
    hasWindowFocus: true,
    inMultiWindow: false,
    inPip: false,
    hideOverlaySupported: false,
    nativeOverlayShield: false,
  };
  if (Platform.OS !== 'android' || !KioskLockModule?.checkFloatingWindowState) {
    return fallback;
  }
  try {
    const res = await KioskLockModule.checkFloatingWindowState();
    return {
      ...fallback,
      ...(res || {}),
    };
  } catch {
    return fallback;
  }
}

export function subscribeWindowFocusChange(callback) {
  if (Platform.OS !== 'android' || !KioskLockModule?.enableOverlayShield) {
    return () => {};
  }
  try {
    const emitter = new NativeEventEmitter(KioskLockModule);
    const sub = emitter.addListener('KioskWindowFocusChanged', (payload) => {
      if (typeof callback === 'function') {
        callback(payload);
      }
    });
    return () => sub.remove();
  } catch {
    return () => {};
  }
}
