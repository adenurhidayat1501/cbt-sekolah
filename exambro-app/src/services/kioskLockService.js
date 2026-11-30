import { NativeModules, Platform } from 'react-native';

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
