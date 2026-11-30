import { useState, useEffect, useRef } from 'react';
import * as Battery from 'expo-battery';
import * as Network from 'expo-network';
import * as Device from 'expo-device';
import { Platform } from 'react-native';

import { APP_CONFIG } from '../config/constants';
import { sendDeviceHeartbeat } from '../services/apiService';

function capitalizeBrand(str) {
  if (!str) return '';
  const trimmed = str.trim();
  if (!trimmed) return '';
  return trimmed.charAt(0).toUpperCase() + trimmed.slice(1);
}

function formatDeviceModel() {
  const brand = capitalizeBrand(Device.brand || Device.manufacturer || '');
  const model = Device.modelName ? Device.modelName.trim() : '';
  if (brand && model) {
    if (model.toLowerCase().startsWith(brand.toLowerCase())) {
      return model;
    }
    return `${brand} ${model}`;
  }
  return model || brand || 'Android Device';
}

function formatDeviceName() {
  const rawName = Device.deviceName ? Device.deviceName.trim() : '';
  return rawName || formatDeviceModel();
}

function formatDeviceDisplayName() {
  const model = formatDeviceModel();
  const customName = Device.deviceName ? Device.deviceName.trim() : '';
  if (
    customName &&
    customName.toLowerCase() !== model.toLowerCase() &&
    customName.toLowerCase() !== (Device.modelName || '').trim().toLowerCase()
  ) {
    return `${model} (${customName})`;
  }
  return model;
}

function formatOsVersion() {
  const osName = Platform.OS === 'android' ? 'Android' : Device.osName || Platform.OS;
  const ver = Device.osVersion ? ` ${Device.osVersion}` : '';
  return `${osName}${ver}`;
}

export function useDeviceMonitor(
  examContext,
  violationCount,
  { isScreenPinned = false, onRemoteCommand, onServerConfigSync } = {}
) {
  const [deviceInfo, setDeviceInfo] = useState({
    batteryLevel: 1,
    isCharging: false,
    isOnline: true,
    networkType: 'CHECKING',
    deviceBrand: capitalizeBrand(Device.brand || Device.manufacturer || 'Android'),
    deviceModel: formatDeviceModel(),
    deviceName: formatDeviceName(),
    deviceDisplayName: formatDeviceDisplayName(),
    osVersion: formatOsVersion(),
    osVersionNum: Device.osVersion || '14',
    appVersion: APP_CONFIG.APP_VERSION,
    lastHeartbeatAt: null,
  });

  const latestInfoRef = useRef(deviceInfo);
  const latestContextRef = useRef(examContext);
  const latestViolationRef = useRef(violationCount);
  const latestPinnedRef = useRef(isScreenPinned);
  const onRemoteCommandRef = useRef(onRemoteCommand);
  const onServerConfigSyncRef = useRef(onServerConfigSync);

  useEffect(() => {
    latestInfoRef.current = deviceInfo;
  }, [deviceInfo]);

  useEffect(() => {
    latestContextRef.current = examContext;
  }, [examContext]);

  useEffect(() => {
    latestViolationRef.current = violationCount;
  }, [violationCount]);

  useEffect(() => {
    latestPinnedRef.current = isScreenPinned;
  }, [isScreenPinned]);

  useEffect(() => {
    onRemoteCommandRef.current = onRemoteCommand;
  }, [onRemoteCommand]);

  useEffect(() => {
    onServerConfigSyncRef.current = onServerConfigSync;
  }, [onServerConfigSync]);

  // Pantau status baterai dan jaringan secara real-time
  useEffect(() => {
    let mounted = true;
    let batteryLevelSub = null;
    let batteryStateSub = null;
    let networkSub = null;

    const updateNetworkState = (netState) => {
      if (!mounted || !netState) return;
      const connected = Boolean(netState.isConnected) && netState.isInternetReachable !== false;
      const type = connected ? String(netState.type || 'UNKNOWN').toUpperCase() : 'OFFLINE';
      setDeviceInfo((prev) => ({
        ...prev,
        isOnline: connected,
        networkType: type,
      }));
    };

    const isChargingState = (state) =>
      state === Battery.BatteryState.CHARGING || state === Battery.BatteryState.FULL;

    async function initMonitoring() {
      try {
        const [level, state, netState] = await Promise.all([
          Battery.getBatteryLevelAsync().catch(() => 1),
          Battery.getBatteryStateAsync().catch(() => Battery.BatteryState.UNKNOWN),
          Network.getNetworkStateAsync().catch(() => ({
            isConnected: true,
            isInternetReachable: true,
            type: 'UNKNOWN',
          })),
        ]);

        if (!mounted) return;

        setDeviceInfo((prev) => ({
          ...prev,
          batteryLevel: typeof level === 'number' && level >= 0 ? level : 1,
          isCharging: isChargingState(state),
        }));
        updateNetworkState(netState);
      } catch {
        // Fallback ke default state
      }

      try {
        batteryLevelSub = Battery.addBatteryLevelListener(({ batteryLevel }) => {
          if (!mounted) return;
          if (typeof batteryLevel === 'number' && batteryLevel >= 0) {
            setDeviceInfo((prev) => ({ ...prev, batteryLevel }));
          }
        });

        batteryStateSub = Battery.addBatteryStateListener(({ batteryState }) => {
          if (!mounted) return;
          setDeviceInfo((prev) => ({
            ...prev,
            isCharging: isChargingState(batteryState),
          }));
        });
      } catch {
        // Battery listeners optional
      }

      try {
        networkSub = Network.addNetworkStateListener((netState) => {
          updateNetworkState(netState);
        });
      } catch {
        // Network listener optional
      }
    }

    initMonitoring();

    return () => {
      mounted = false;
      batteryLevelSub?.remove?.();
      batteryStateSub?.remove?.();
      networkSub?.remove?.();
    };
  }, []);

  // Kirim Telemetry Heartbeat berkala ke server CBT + terima perintah pengawas & kebijakan live
  useEffect(() => {
    let mounted = true;

    async function dispatchHeartbeat() {
      const info = latestInfoRef.current;
      const ctx = latestContextRef.current;

      if (!info.isOnline) return;
      if (!ctx?.idSiswa || !ctx?.idJadwal) return;

      try {
        const res = await sendDeviceHeartbeat(ctx.serverUrl || APP_CONFIG.DEFAULT_URL, {
          id_siswa: ctx.idSiswa,
          id_jadwal: ctx.idJadwal,
          battery_level: info.batteryLevel,
          is_charging: info.isCharging,
          network_type: info.networkType,
          device_brand: info.deviceBrand,
          device_model: info.deviceModel,
          device_name: info.deviceName,
          device_display: info.deviceDisplayName,
          os_version: info.osVersion,
          is_screen_pinned: Boolean(latestPinnedRef.current),
          violation_count: latestViolationRef.current || 0,
          app_version: APP_CONFIG.APP_VERSION,
        });

        if (mounted && res) {
          setDeviceInfo((prev) => ({
            ...prev,
            lastHeartbeatAt: new Date().toLocaleTimeString(),
          }));

          onServerConfigSyncRef.current?.({
            alarmEnabled: res.alarm_enabled !== false,
            snapshotEnabled: Boolean(res.snapshot_enabled),
            snapshotIntervalMin: Number(res.snapshot_interval_min) || 3,
            minVersion: res.min_version || '1.0.0',
            apkDownloadUrl: res.apk_download_url || '',
            offlineCodes: res.offline_codes || null,
          });

          if (Array.isArray(res.pending_commands) && res.pending_commands.length > 0) {
            for (const cmd of res.pending_commands) {
              onRemoteCommandRef.current?.(cmd);
            }
          }
        }
      } catch {
        // Abaikan jika server sedang sibuk atau sinyal tidak stabil
      }
    }

    dispatchHeartbeat();
    const intervalId = setInterval(dispatchHeartbeat, APP_CONFIG.HEARTBEAT_INTERVAL_MS);

    return () => {
      mounted = false;
      clearInterval(intervalId);
    };
  }, [examContext?.idSiswa, examContext?.idJadwal, examContext?.serverUrl, isScreenPinned]);

  return deviceInfo;
}
