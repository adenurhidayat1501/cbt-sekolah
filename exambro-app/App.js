import React, { useState, useEffect, useRef, useCallback } from 'react';
import {
  StyleSheet,
  View,
  SafeAreaView,
  StatusBar,
  ActivityIndicator,
  Text,
  TouchableOpacity,
  Alert,
  Platform,
  PermissionsAndroid,
  Linking,
  AppState,
  BackHandler,
} from 'react-native';
import { WebView } from 'react-native-webview';
import { Image } from 'expo-image';
import * as Updates from 'expo-updates';
import AsyncStorage from '@react-native-async-storage/async-storage';

import { APP_CONFIG } from './src/config/constants';
import { COLORS } from './src/theme/figmaTheme';
import { useDeviceMonitor } from './src/hooks/useDeviceMonitor';
import { useKioskMode } from './src/hooks/useKioskMode';
import { generateInjectedJavaScript } from './src/services/cbtBridge';
import { fetchServerInfo, uploadExamSnapshot } from './src/services/apiService';
import { openAndroidSecuritySettings, playViolationAlarm } from './src/services/kioskLockService';
import {
  loadCachedOfflineBackupCodes,
  syncOfflineBackupCodes,
} from './src/utils/exitCodeValidator';
import SplashOverlay from './src/components/SplashOverlay';
import DeviceStatusBar from './src/components/DeviceStatusBar';
import SetupWizard from './src/components/SetupWizard';
import ExitModal from './src/components/ExitModal';
import ViolationModal from './src/components/ViolationModal';
import SettingsModal from './src/components/SettingsModal';

const ICON_ARROW_UPDATE = require('./assets/figma/icon-arrow-update.svg');
const ICON_WIFI_OFFLINE = require('./assets/figma/icon-wifi-offline.svg');
const ICON_SHIELD_GREEN = require('./assets/figma/icon-shield-green.svg');
const ICON_LOCK_DANGER = require('./assets/figma/icon-lock-danger.svg');

const STORAGE_KEY_URL = '@saduci_exambro_server_url';
const STORAGE_KEY_VIOLATIONS = '@saduci_exambro_violations';

function compareVersions(current, minimum) {
  const a = String(current || '0.0.0').split('.').map((n) => parseInt(n, 10) || 0);
  const b = String(minimum || '0.0.0').split('.').map((n) => parseInt(n, 10) || 0);
  const len = Math.max(a.length, b.length);
  for (let i = 0; i < len; i++) {
    const x = a[i] || 0;
    const y = b[i] || 0;
    if (x < y) return -1;
    if (x > y) return 1;
  }
  return 0;
}

export default function App() {
  const [isInitializing, setIsInitializing] = useState(true);
  const [splashStatusText, setSplashStatusText] = useState('Menyiapkan ruang ujian aman...');

  const [serverUrl, setServerUrl] = useState(APP_CONFIG.DEFAULT_URL);
  const [isExamLocked, setIsExamLocked] = useState(true);
  const [violationCount, setViolationCount] = useState(0);
  const [showExitModal, setShowExitModal] = useState(false);
  const [showViolationModal, setShowViolationModal] = useState(false);
  const [showSettingsModal, setShowSettingsModal] = useState(false);
  const [isLoadingWeb, setIsLoadingWeb] = useState(true);
  const [webError, setWebError] = useState(null);

  // Kebijakan live dari server CBT (/exambro/info & /exambro/heartbeat)
  const [serverPolicy, setServerPolicy] = useState({
    alarmEnabled: true,
    snapshotEnabled: false,
    snapshotIntervalMin: 5,
    minVersion: '1.0.0',
    apkDownloadUrl: '',
  });
  const [isOutdatedVersion, setIsOutdatedVersion] = useState(false);

  // State Persiapan Awal (Izin Kamera + Sematkan Layar / Kunci Tombol Home)
  const [cameraGranted, setCameraGranted] = useState(Platform.OS !== 'android');
  const [cameraStatusText, setCameraStatusText] = useState('Memeriksa izin kamera...');
  const [isSetupComplete, setIsSetupComplete] = useState(false);
  const [isSystemPromptActive, setIsSystemPromptActive] = useState(false);

  const [examContext, setExamContext] = useState({
    idJadwal: null,
    idSiswa: null,
    nama: null,
    nis: null,
    serverUrl: APP_CONFIG.DEFAULT_URL,
  });

  const webViewRef = useRef(null);
  const examContextRef = useRef(examContext);
  const serverPolicyRef = useRef(serverPolicy);

  useEffect(() => {
    examContextRef.current = examContext;
  }, [examContext]);

  const examFinishedRef = useRef(false);

  useEffect(() => {
    serverPolicyRef.current = serverPolicy;
  }, [serverPolicy]);

  // Helper: picu snapshot kamera depan 1 frame ringan via WebView
  const triggerFrontCameraSnapshot = useCallback((reason = 'periodic') => {
    if (!webViewRef.current) return;
    const safeReason = String(reason || 'periodic').replace(/[^a-zA-Z0-9_-]/g, '');
    webViewRef.current.injectJavaScript(`
      if (typeof window.__saduciCaptureSnapshot === 'function') {
        window.__saduciCaptureSnapshot('${safeReason}');
      }
      true;
    `);
  }, []);

  // Sinkronisasi kebijakan server (min_version, alarm, snapshot)
  const handleServerConfigSync = useCallback((cfg) => {
    if (!cfg) return;
    setServerPolicy((prev) => ({
      alarmEnabled: cfg.alarmEnabled !== undefined ? Boolean(cfg.alarmEnabled) : prev.alarmEnabled,
      snapshotEnabled:
        cfg.snapshotEnabled !== undefined ? Boolean(cfg.snapshotEnabled) : prev.snapshotEnabled,
      snapshotIntervalMin:
        cfg.snapshotIntervalMin && cfg.snapshotIntervalMin >= 1
          ? Number(cfg.snapshotIntervalMin)
          : prev.snapshotIntervalMin,
      minVersion: cfg.minVersion || prev.minVersion,
      apkDownloadUrl:
        cfg.apkDownloadUrl !== undefined ? cfg.apkDownloadUrl : prev.apkDownloadUrl,
    }));

    if (cfg.minVersion && compareVersions(APP_CONFIG.APP_VERSION, cfg.minVersion) < 0) {
      setIsOutdatedVersion(true);
    } else {
      setIsOutdatedVersion(false);
    }

    if (cfg.offlineCodes) {
      syncOfflineBackupCodes(cfg.offlineCodes);
    }
  }, []);

  // Manual cek OTA Update dari menu Pengaturan Pengawas
  const handleManualOtaCheck = useCallback(async () => {
    if (__DEV__ || !Updates.isEnabled) {
      Alert.alert(
        'Mode Pengembangan',
        'Pembaruan otomatis OTA (expo-updates) hanya aktif pada build APK produksi/preview.'
      );
      return;
    }
    try {
      const check = await Updates.checkForUpdateAsync();
      if (check.isAvailable) {
        Alert.alert(
          'Pembaruan Tersedia',
          'Versi tampilan/fitur terbaru ditemukan. Mengunduh pembaruan sekarang...'
        );
        await Updates.fetchUpdateAsync();
        await Updates.reloadAsync();
      } else {
        Alert.alert(
          'Sudah Versi Terbaru',
          `Saduci Exambro v${APP_CONFIG.APP_VERSION} sudah menggunakan pembaruan terbaru.`
        );
      }
    } catch {
      Alert.alert(
        'Gagal Memeriksa',
        'Tidak dapat terhubung ke server pembaruan. Pastikan internet aktif.'
      );
    }
  }, []);

  // 0a. Cek status izin kamera secara senyap (tanpa popup)
  const checkCameraPermissionSilent = useCallback(async () => {
    if (Platform.OS !== 'android') {
      setCameraGranted(true);
      setCameraStatusText('Kamera sudah diizinkan');
      return true;
    }
    try {
      const granted = await PermissionsAndroid.check(PermissionsAndroid.PERMISSIONS.CAMERA);
      setCameraGranted(granted);
      setCameraStatusText(granted ? 'Kamera sudah diizinkan' : 'Kamera belum diizinkan');
      return granted;
    } catch {
      return false;
    }
  }, []);

  // 0b. Minta Izin Kamera saat siswa menekan tombol di Langkah 1
  const requestCameraPermissionUpfront = useCallback(async () => {
    if (Platform.OS !== 'android') {
      setCameraGranted(true);
      setCameraStatusText('Kamera sudah diizinkan');
      setIsSystemPromptActive(false);
      return true;
    }

    setIsSystemPromptActive(true);
    try {
      const alreadyGranted = await PermissionsAndroid.check(PermissionsAndroid.PERMISSIONS.CAMERA);
      if (alreadyGranted) {
        setCameraGranted(true);
        setCameraStatusText('Kamera sudah diizinkan');
        return true;
      }

      const result = await PermissionsAndroid.request(PermissionsAndroid.PERMISSIONS.CAMERA, {
        title: 'Izin Kamera Saduci Exambro',
        message:
          'Saduci Exambro memerlukan akses kamera sejak awal agar fitur Scan Kartu QR login dan pengawasan ujian dapat berjalan lancar tanpa memicu peringatan pelanggaran.',
        buttonPositive: 'Izinkan Kamera',
        buttonNegative: 'Tolak',
      });

      if (result === PermissionsAndroid.RESULTS.GRANTED) {
        setCameraGranted(true);
        setCameraStatusText('Kamera sudah diizinkan');
        return true;
      }

      if (result === PermissionsAndroid.RESULTS.NEVER_ASK_AGAIN) {
        setCameraGranted(false);
        setCameraStatusText('Ditolak permanen — buka Pengaturan Aplikasi');
      } else {
        setCameraGranted(false);
        setCameraStatusText('Kamera belum diizinkan');
      }
      return false;
    } catch {
      setCameraGranted(false);
      setCameraStatusText('Gagal meminta izin kamera');
      return false;
    } finally {
      setTimeout(() => setIsSystemPromptActive(false), 600);
    }
  }, []);

  useEffect(() => {
    checkCameraPermissionSilent();
    const sub = AppState.addEventListener('change', (nextState) => {
      if (nextState === 'active') {
        checkCameraPermissionSilent();
      }
    });
    return () => sub.remove();
  }, [checkCameraPermissionSilent]);

  // 1. Inisialisasi Splash: cek OTA Update (expo-updates) + URL tersimpan + info kebijakan server
  useEffect(() => {
    let mounted = true;

    async function bootstrapApp() {
      const startedAt = Date.now();

      // 1a. Cek pembaruan OTA (expo-updates) dengan batas waktu aman 4 detik agar tidak menghambat saat offline
      if (!__DEV__ && Updates.isEnabled) {
        try {
          if (mounted) setSplashStatusText('Memeriksa pembaruan aplikasi...');
          const checkPromise = Updates.checkForUpdateAsync();
          const timeoutPromise = new Promise((resolve) =>
            setTimeout(() => resolve({ isAvailable: false, timedOut: true }), 4000)
          );
          const update = await Promise.race([checkPromise, timeoutPromise]);
          if (update && update.isAvailable) {
            if (mounted) setSplashStatusText('Mengunduh pembaruan terbaru...');
            await Updates.fetchUpdateAsync();
            if (mounted) setSplashStatusText('Menerapkan pembaruan...');
            await Updates.reloadAsync();
            return;
          }
        } catch {
          // Abaikan error OTA jika offline / jaringan terbatas
        }
      }

      if (mounted) setSplashStatusText('Menyiapkan ruang ujian aman...');

      // 1b. Muat URL tersimpan & cache kode keluar offline terakhir
      await loadCachedOfflineBackupCodes();
      let activeUrl = APP_CONFIG.DEFAULT_URL;
      try {
        const savedUrl = await AsyncStorage.getItem(STORAGE_KEY_URL);
        if (savedUrl && mounted) {
          activeUrl = savedUrl;
          setServerUrl(savedUrl);
          setExamContext((prev) => ({ ...prev, serverUrl: savedUrl }));
        }
      } catch (e) {
        console.warn('Load storage error:', e);
      }

      // 1c. Cek kebijakan, kode keluar, & versi minimum dari server CBT
      try {
        const info = await fetchServerInfo(activeUrl);
        if (info && info.status && mounted) {
          handleServerConfigSync({
            alarmEnabled: info.alarm_enabled !== false,
            snapshotEnabled: Boolean(info.snapshot_enabled),
            snapshotIntervalMin: Number(info.snapshot_interval_min) || 5,
            minVersion: info.min_version || '1.0.0',
            apkDownloadUrl: info.apk_download_url || '',
            offlineCodes: info.offline_codes || null,
          });
        }
      } catch {
        // Offline / server tidak merespons — lanjutkan dengan kebijakan default
      }

      // Tahan splash minimal 900ms agar transisi halus dan tidak berkedip
      const elapsed = Date.now() - startedAt;
      const waitMs = Math.max(0, 900 - elapsed);
      setTimeout(() => {
        if (mounted) setIsInitializing(false);
      }, waitMs);
    }

    bootstrapApp();
    return () => {
      mounted = false;
    };
  }, [handleServerConfigSync]);

  // 2. Deteksi Pelanggaran (Minimalkan Aplikasi / Pindah Tab / Home)
  const handleViolationDetected = useCallback(
    () => {
      if (examFinishedRef.current) return;
      setViolationCount((prev) => {
        const nextCount = prev + 1;
        AsyncStorage.setItem(STORAGE_KEY_VIOLATIONS, String(nextCount)).catch(() => {});

        if (webViewRef.current) {
          webViewRef.current.injectJavaScript(`
            if (typeof handleTabViolation === 'function') {
              handleTabViolation();
            } else if (typeof reportViolationToNative === 'function') {
              reportViolationToNative(${nextCount});
            }
            true;
          `);
        }

        if (serverPolicyRef.current.snapshotEnabled) {
          setTimeout(() => triggerFrontCameraSnapshot('violation'), 600);
        }

        setShowViolationModal(true);
        return nextCount;
      });
    },
    [triggerFrontCameraSnapshot]
  );

  // 3. Kiosk Mode Engine
  const {
    isScreenPinned,
    requestScreenPinning,
    releaseScreenPinning,
    floatingBlockReason,
    recheckFloatingWindow,
  } = useKioskMode({
    isLocked: isExamLocked,
    isMonitoringEnabled: isSetupComplete,
    isSystemPromptActive,
    isInternalModalOpen: showExitModal || showSettingsModal || showViolationModal,
    alarmEnabled: serverPolicy.alarmEnabled,
    onViolationDetected: handleViolationDetected,
    onRequestExitModal: () => setShowExitModal(true),
  });

  // 4. Reload Halaman Web CBT
  const handleReloadWeb = useCallback(() => {
    setWebError(null);
    setIsLoadingWeb(true);
    if (webViewRef.current) {
      webViewRef.current.reload();
    }
  }, []);

  // 5. Handler Perintah Jarak Jauh dari Pengawas (/cbtlive)
  const handleRemoteCommand = useCallback(
    async (cmd) => {
      if (!cmd || !cmd.command) return;
      const action = String(cmd.command).toUpperCase();

      if (action === 'WARN') {
        if (serverPolicyRef.current.alarmEnabled) {
          playViolationAlarm();
        }
        Alert.alert(
          '📢 Peringatan Pengawas',
          cmd.message || 'Mohon tetap fokus pada layar ujian Anda!',
          [{ text: 'Saya Mengerti' }]
        );
      } else if (action === 'UNLOCK') {
        await releaseScreenPinning();
        setIsExamLocked(false);
        setShowViolationModal(false);
        Alert.alert(
          '🔓 Kunci Dibuka Pengawas',
          cmd.message || 'Pengawas telah membuka kunci Saduci Exambro dari jarak jauh.',
          [{ text: 'OK' }]
        );
      } else if (action === 'RELOAD') {
        handleReloadWeb();
      } else if (action === 'SNAPSHOT') {
        triggerFrontCameraSnapshot('proctor_request');
      }
    },
    [releaseScreenPinning, handleReloadWeb, triggerFrontCameraSnapshot]
  );

  // 6. Monitoring Perangkat + Heartbeat + Remote Command Receiver
  const deviceInfo = useDeviceMonitor(examContext, violationCount, {
    isScreenPinned,
    onRemoteCommand: handleRemoteCommand,
    onServerConfigSync: handleServerConfigSync,
  });

  // 7. Jadwal Auto-Snapshot Kamera Depan Berkala
  useEffect(() => {
    if (!isSetupComplete || !serverPolicy.snapshotEnabled) return;
    if (!examContext.idSiswa || !examContext.idJadwal) return;

    const initialTimer = setTimeout(() => {
      triggerFrontCameraSnapshot('exam_start');
    }, 5000);

    const intervalMs = Math.max(1, serverPolicy.snapshotIntervalMin || 5) * 60 * 1000;
    const periodicTimer = setInterval(() => {
      triggerFrontCameraSnapshot('periodic');
    }, intervalMs);

    return () => {
      clearTimeout(initialTimer);
      clearInterval(periodicTimer);
    };
  }, [
    isSetupComplete,
    serverPolicy.snapshotEnabled,
    serverPolicy.snapshotIntervalMin,
    examContext.idSiswa,
    examContext.idJadwal,
    triggerFrontCameraSnapshot,
  ]);

  const handleActivatePinScreen = async () => {
    setIsSystemPromptActive(true);
    try {
      const ok = await requestScreenPinning();
      if (!ok) {
        Alert.alert(
          'Sematkan Layar Belum Aktif',
          'Aktifkan fitur "Sematkan Aplikasi / App Pinning" di Pengaturan Keamanan HP agar tombol Home & Recent Apps terkunci penuh.',
          [
            { text: 'Nanti', style: 'cancel' },
            {
              text: 'Buka Pengaturan Keamanan',
              onPress: () => openAndroidSecuritySettings(),
            },
          ]
        );
      }
    } finally {
      setTimeout(() => setIsSystemPromptActive(false), 1500);
    }
  };

  const clearWebSessionBeforeExit = useCallback(async () => {
    try {
      if (webViewRef.current) {
        let originBase = '';
        try {
          originBase = new URL(serverUrl).origin;
        } catch {
          originBase = APP_CONFIG.DEFAULT_URL;
        }
        webViewRef.current.injectJavaScript(`
          try {
            if (window.sessionStorage) sessionStorage.clear();
            var cookies = document.cookie ? document.cookie.split(';') : [];
            for (var i = 0; i < cookies.length; i++) {
              var eq = cookies[i].indexOf('=');
              var name = eq > -1 ? cookies[i].substr(0, eq).trim() : cookies[i].trim();
              if (name) {
                document.cookie = name + '=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/';
              }
            }
            fetch('${originBase}/auth/logout', { method: 'GET', credentials: 'include' }).catch(function(){});
          } catch (e) {}
          true;
        `);
        webViewRef.current.clearCache?.(true);
        webViewRef.current.clearHistory?.();
        webViewRef.current.clearFormData?.();
      }
    } catch {}
    await releaseScreenPinning();
  }, [serverUrl, releaseScreenPinning]);

  const handleStartExamPortal = async () => {
    if (!cameraGranted && Platform.OS === 'android') {
      const granted = await requestCameraPermissionUpfront();
      if (!granted) {
        Alert.alert(
          'Izin Kamera Diperlukan',
          'Mohon izinkan akses kamera terlebih dahulu agar Scan Kartu QR berjalan lancar tanpa memicu peringatan keluar layar.',
          [
            { text: 'Buka Pengaturan App', onPress: () => Linking.openSettings() },
            { text: 'Coba Lagi', onPress: () => requestCameraPermissionUpfront() },
          ]
        );
        return;
      }
    }

    if (Platform.OS === 'android' && !isScreenPinned) {
      Alert.alert(
        'Sematkan Layar Wajib',
        'Setiap membuka aplikasi, Anda wajib menyematkan layar (Pin Layar) terlebih dahulu sebelum masuk ke portal ujian.',
        [
          {
            text: 'Sematkan Sekarang',
            onPress: () => handleActivatePinScreen(),
          },
          {
            text: 'Keamanan HP',
            onPress: () => openAndroidSecuritySettings(),
          },
        ]
      );
      return;
    }

    if (Platform.OS === 'android') {
      const floatErr = await recheckFloatingWindow();
      if (floatErr) {
        Alert.alert('Aplikasi Mengambang Terdeteksi', floatErr);
        return;
      }
    }

    setIsSetupComplete(true);
  };

  // 8. Handler Pesan Bridge dari Web CBT (postMessage)
  const handleWebViewMessage = (event) => {
    try {
      const data = JSON.parse(event.nativeEvent.data);

      if (data.type === 'EXAM_STARTED') {
        examFinishedRef.current = false;
        setIsExamLocked(true);
        setExamContext((prev) => ({
          ...prev,
          idJadwal: data.id_jadwal || prev.idJadwal,
          idSiswa: data.id_siswa || prev.idSiswa,
          nama: data.nama || prev.nama,
          nis: data.nis || prev.nis,
        }));
      } else if (data.type === 'EXAM_FINISHED') {
        examFinishedRef.current = true;
        setShowViolationModal(false);
        setIsExamLocked(false);
        releaseScreenPinning().catch(() => {});
        Alert.alert(
          '🎉 Ujian Selesai',
          'Ujian Anda telah selesai dan kunci layar telah dibuka otomatis. Anda boleh tetap di portal atau keluar dari aplikasi.',
          [
            { text: 'Tetap di Portal', style: 'cancel' },
            {
              text: 'Keluar dari Aplikasi',
              onPress: async () => {
                await clearWebSessionBeforeExit();
                if (Platform.OS === 'android') {
                  BackHandler.exitApp();
                }
              },
            },
          ]
        );
      } else if (data.type === 'VIOLATION_OCCURRED') {
        if (examFinishedRef.current) return;
        const count = data.count || data.tabViolations || violationCount + 1;
        setViolationCount(count);
        setShowViolationModal(true);
      } else if (data.type === 'PAGE_LOADED') {
        if (data.isExamPage) {
          examFinishedRef.current = false;
          setIsExamLocked(true);
        }
      } else if (data.type === 'SNAPSHOT_CAPTURED' && data.image_base64) {
        const ctx = examContextRef.current;
        if (ctx?.idSiswa && ctx?.idJadwal) {
          uploadExamSnapshot(ctx.serverUrl || APP_CONFIG.DEFAULT_URL, {
            idSiswa: ctx.idSiswa,
            idJadwal: ctx.idJadwal,
            imageBase64: data.image_base64,
            reason: data.reason || 'periodic',
          }).catch(() => {});
        }
      }
    } catch (e) {
      console.warn('WebView message parse error:', e);
    }
  };

  // 9. Whitelist URL & Filter Keamanan
  const handleShouldStartLoad = (request) => {
    const url = request.url.toLowerCase();

    if (url.startsWith('about:blank') || url.startsWith('data:') || url.startsWith('blob:')) {
      return true;
    }

    let configuredHost = '';
    try {
      configuredHost = new URL(serverUrl).hostname.toLowerCase();
    } catch {
      configuredHost = '';
    }

    const isAllowed =
      APP_CONFIG.ALLOWED_DOMAINS.some((allowed) => url.includes(allowed.toLowerCase())) ||
      (configuredHost && url.includes(configuredHost));

    if (!isAllowed) {
      Alert.alert(
        'Akses Dibatasi',
        'Aplikasi Saduci Exambro hanya mengizinkan navigasi ke portal ujian resmi asas.saduci.sch.id demi keamanan ujian.',
        [{ text: 'Kembali' }]
      );
      return false;
    }

    return true;
  };

  // 10. Simpan URL Server Baru
  const handleSaveServerUrl = async (newUrl) => {
    try {
      await AsyncStorage.setItem(STORAGE_KEY_URL, newUrl);
      setServerUrl(newUrl);
      setExamContext((prev) => ({ ...prev, serverUrl: newUrl }));
      setWebError(null);
      if (webViewRef.current) {
        webViewRef.current.reload();
      }
    } catch (e) {
      console.warn('Save URL error:', e);
    }
  };

  // 11. Reset Pelanggaran
  const handleResetViolations = () => {
    setViolationCount(0);
    AsyncStorage.removeItem(STORAGE_KEY_VIOLATIONS).catch(() => {});
    setShowViolationModal(false);
  };

  // Custom User Agent Resmi Saduci Exambro
  const sanitizedModel = (deviceInfo.deviceModel || 'Android Device')
    .replace(/[();]/g, '')
    .trim();
  const customUserAgent = `Mozilla/5.0 (Linux; Android ${deviceInfo.osVersionNum || '14'}; ${sanitizedModel}; SaduciExambro/${APP_CONFIG.APP_VERSION}; KioskLocked) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36`;

  // Layar Splash (00 • Splash) selama cek OTA & inisialisasi
  if (isInitializing) {
    return (
      <SafeAreaView style={styles.splashSafeArea}>
        <StatusBar backgroundColor="#ffffff" barStyle="dark-content" />
        <SplashOverlay statusText={splashStatusText} />
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={styles.safeArea}>
      <StatusBar
        hidden={isExamLocked && isSetupComplete}
        backgroundColor={COLORS.barBg}
        barStyle="light-content"
      />

      {/* Bar Status Monitoring Atas + Tombol Refresh Web CBT */}
      <DeviceStatusBar
        batteryLevel={deviceInfo.batteryLevel}
        isCharging={deviceInfo.isCharging}
        isOnline={deviceInfo.isOnline}
        networkType={deviceInfo.networkType}
        isLocked={isExamLocked}
        isScreenPinned={isScreenPinned}
        violationCount={violationCount}
        showRefresh={isSetupComplete && !isOutdatedVersion}
        isLoadingWeb={isLoadingWeb}
        onReloadWeb={handleReloadWeb}
        onOpenExitModal={() => setShowExitModal(true)}
        onRequestPinScreen={handleActivatePinScreen}
      />

      {/* Layar Wajib Update (Figma 01 • Wajib update) */}
      {isOutdatedVersion ? (
        <View style={styles.updateContainer}>
          <View style={styles.updateInner}>
            <View style={styles.updateCard}>
              <Image source={ICON_ARROW_UPDATE} style={styles.updateIcon} contentFit="contain" />
              <View style={styles.updateBadgePill}>
                <Text style={styles.updateBadgeText}>PEMBARUAN WAJIB</Text>
              </View>
              <Text style={styles.updateTitle}>{'Aplikasi Perlu\nDiperbarui'}</Text>
              <Text style={styles.updateDesc}>
                Gunakan versi terbaru agar ujian berjalan aman dan lancar.
              </Text>

              <View style={styles.versionCompareBox}>
                <View style={styles.versionCol}>
                  <Text style={styles.versionLabel}>TERPASANG</Text>
                  <Text style={styles.versionValCurrent}>v{APP_CONFIG.APP_VERSION}</Text>
                </View>
                <View style={styles.versionCol}>
                  <Text style={styles.versionLabel}>MINIMUM SERVER</Text>
                  <Text style={styles.versionValMin}>v{serverPolicy.minVersion}</Text>
                </View>
              </View>
            </View>

            {serverPolicy.apkDownloadUrl ? (
              <TouchableOpacity
                style={styles.updateBtn}
                activeOpacity={0.82}
                onPress={() => Linking.openURL(serverPolicy.apkDownloadUrl)}
              >
                <Text style={styles.updateBtnText}>
                  Unduh Versi Terbaru (v{serverPolicy.minVersion})
                </Text>
              </TouchableOpacity>
            ) : (
              <TouchableOpacity
                style={styles.updateBtn}
                activeOpacity={0.82}
                onPress={handleManualOtaCheck}
              >
                <Text style={styles.updateBtnText}>Periksa Pembaruan Otomatis</Text>
              </TouchableOpacity>
            )}

            <Text style={styles.updateHelpText}>
              {'Tidak bisa mengunduh?\nMinta file APK terbaru kepada pengawas.'}
            </Text>
          </View>
          <Text style={styles.updateFooterText}>Pembaruan diperlukan untuk melanjutkan.</Text>
        </View>
      ) : !isSetupComplete ? (
        /* Wizard Step-by-Step Persiapan Awal (Figma 02, 03, 04) */
        <SetupWizard
          cameraGranted={cameraGranted}
          cameraStatusText={cameraStatusText}
          isScreenPinned={isScreenPinned}
          deviceInfo={deviceInfo}
          serverPolicy={serverPolicy}
          onRequestCamera={requestCameraPermissionUpfront}
          onRequestPinScreen={handleActivatePinScreen}
          onOpenSecuritySettings={() => openAndroidSecuritySettings()}
          onCompleteSetup={handleStartExamPortal}
        />
      ) : (
        /* Kontainer Utama WebView (Figma 05a, 05b, 05c) */
        <View style={styles.webViewContainer}>
          <WebView
            ref={webViewRef}
            source={{ uri: serverUrl }}
            userAgent={customUserAgent}
            injectedJavaScript={generateInjectedJavaScript(deviceInfo)}
            onMessage={handleWebViewMessage}
            onShouldStartLoadWithRequest={handleShouldStartLoad}
            onLoadStart={() => {
              setIsLoadingWeb(true);
              setWebError(null);
            }}
            onLoadEnd={() => setIsLoadingWeb(false)}
            onError={(syntheticEvent) => {
              const { nativeEvent } = syntheticEvent;
              setIsLoadingWeb(false);
              setWebError(nativeEvent.description || 'Gagal memuat portal ujian.');
            }}
            javaScriptEnabled={true}
            domStorageEnabled={true}
            mediaPlaybackRequiresUserAction={false}
            allowsInlineMediaPlayback={true}
            mediaCapturePermissionGrantType="grant"
            allowFileAccess={false}
            allowFileAccessFromFileURLs={false}
            allowUniversalAccessFromFileURLs={false}
            mixedContentMode="never"
            incognito={true}
            sharedCookiesEnabled={false}
            thirdPartyCookiesEnabled={false}
            cacheEnabled={false}
            setSupportMultipleWindows={false}
            showsHorizontalScrollIndicator={false}
            showsVerticalScrollIndicator={false}
            style={styles.webView}
          />

          {/* State 05b: Loading Overlay (Figma white light theme) */}
          {isLoadingWeb && !webError && (
            <View style={styles.loadingOverlay}>
              <View style={styles.loadingCenter}>
                <ActivityIndicator size="large" color={COLORS.primary} />
                <Text style={styles.loadingTitle}>{'Memuat Portal\nUjian SADUCI...'}</Text>
                <Text style={styles.loadingUrl}>{serverUrl}</Text>
                <Text style={styles.loadingSub}>Tunggu sebentar, jangan tutup aplikasi.</Text>
              </View>
              <Text style={styles.loadingFooter}>Koneksi aman  •  Mode ujian aktif</Text>
            </View>
          )}

          {/* State 05c: Error Koneksi / Offline (Figma white light theme) */}
          {webError && (
            <View style={styles.errorOverlay}>
              <View style={styles.errorInner}>
                <View style={styles.offlineIconBox}>
                  <Image source={ICON_WIFI_OFFLINE} style={styles.offlineIcon} contentFit="contain" />
                </View>

                <Text style={styles.errorTitle}>{'Koneksi Server\nTerputus'}</Text>
                <Text style={styles.errorDesc}>
                  Sinyal internet hilang atau server belum dapat dijangkau. Tetap di aplikasi ini.
                </Text>

                <View style={styles.safetyCard}>
                  <Image source={ICON_SHIELD_GREEN} style={styles.safetyIcon} contentFit="contain" />
                  <View style={styles.safetyTextCol}>
                    <Text style={styles.safetyTitle}>Jawaban tetap aman</Text>
                    <Text style={styles.safetyDesc}>
                      Tersimpan di LocalStorage perangkat. Hubungkan ulang untuk melanjutkan.
                    </Text>
                  </View>
                </View>

                <TouchableOpacity
                  style={styles.retryBtn}
                  activeOpacity={0.82}
                  onPress={handleReloadWeb}
                >
                  <Text style={styles.retryBtnText}>Coba Hubungkan Ulang</Text>
                </TouchableOpacity>

                <TouchableOpacity
                  style={styles.proctorOfflineBtn}
                  activeOpacity={0.75}
                  onPress={() => setShowExitModal(true)}
                >
                  <Text style={styles.proctorOfflineBtnText}>
                    Kode Master Darurat (Offline)
                  </Text>
                </TouchableOpacity>

                <Text style={styles.errorFooterHint}>
                  Panggil pengawas jika koneksi belum pulih.
                </Text>
              </View>
            </View>
          )}
        </View>
      )}

      {/* Overlay Blokir Penuh jika terdeteksi Aplikasi Mengambang / Split-Screen / Freeform */}
      {!isOutdatedVersion && Boolean(floatingBlockReason) && (
        <View style={styles.floatingBlockOverlay}>
          <View style={styles.floatingBlockCard}>
            <View style={styles.floatingIconBox}>
              <Image source={ICON_LOCK_DANGER} style={styles.floatingIcon} contentFit="contain" />
            </View>
            <View style={styles.floatingBadge}>
              <Text style={styles.floatingBadgeText}>KEAMANAN EXAMBRO</Text>
            </View>
            <Text style={styles.floatingTitle}>{'Aplikasi Mengambang\nTerdeteksi!'}</Text>
            <Text style={styles.floatingDesc}>{floatingBlockReason}</Text>

            <View style={styles.floatingTipsBox}>
              <Text style={styles.floatingTipsText}>
                • Tutup semua aplikasi mengambang / bubble chat (WA, Telegram, Kalkulator, AI, dll.){'\n'}
                • Matikan mode Split-Screen atau Jendela Mengambang di HP{'\n'}
                • Pastikan Saduci Exambro tampil layar penuh
              </Text>
            </View>

            <TouchableOpacity
              style={styles.floatingRetryBtn}
              activeOpacity={0.85}
              onPress={() => recheckFloatingWindow()}
            >
              <Text style={styles.floatingRetryBtnText}>Periksa Ulang &amp; Lanjutkan</Text>
            </TouchableOpacity>

            <TouchableOpacity
              style={styles.floatingExitLink}
              activeOpacity={0.75}
              onPress={() => setShowExitModal(true)}
            >
              <Text style={styles.floatingExitLinkText}>Masukkan Kode Keluar Pengawas</Text>
            </TouchableOpacity>
          </View>
        </View>
      )}

      {/* Modal Dialog Verifikasi Kode Keluar Pengawas (07a / 07b) */}
      <ExitModal
        visible={showExitModal}
        isOnline={deviceInfo.isOnline}
        examContext={examContext}
        onClose={() => setShowExitModal(false)}
        onUnlockSuccess={() => {
          setIsExamLocked(false);
          setShowViolationModal(false);
        }}
        onBeforeExitApp={clearWebSessionBeforeExit}
        onOpenSettings={() => setShowSettingsModal(true)}
      />

      {/* Modal Peringatan Pelanggaran Layar (06a / 06b) */}
      <ViolationModal
        visible={showViolationModal}
        violationCount={violationCount}
        maxViolations={APP_CONFIG.MAX_TAB_VIOLATIONS}
        onAcknowledge={() => setShowViolationModal(false)}
        onOpenExitModal={() => {
          setShowViolationModal(false);
          setShowExitModal(true);
        }}
      />

      {/* Modal Pengaturan Pengawas (08) */}
      <SettingsModal
        visible={showSettingsModal}
        currentUrl={serverUrl}
        violationCount={violationCount}
        deviceInfo={deviceInfo}
        onClose={() => setShowSettingsModal(false)}
        onSaveUrl={handleSaveServerUrl}
        onResetViolations={handleResetViolations}
        onReloadWeb={handleReloadWeb}
        onCheckOtaUpdate={handleManualOtaCheck}
      />
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  splashSafeArea: {
    flex: 1,
    backgroundColor: COLORS.surface,
  },
  safeArea: {
    flex: 1,
    backgroundColor: COLORS.barBg,
  },
  // Screen 01 • Wajib Update
  updateContainer: {
    flex: 1,
    backgroundColor: COLORS.canvas,
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: 20,
    paddingTop: 40,
    paddingBottom: 24,
  },
  updateInner: {
    width: '100%',
    maxWidth: 360,
    alignItems: 'center',
  },
  updateCard: {
    width: '100%',
    backgroundColor: COLORS.surface,
    borderRadius: 20,
    borderWidth: 1,
    borderColor: COLORS.border,
    paddingHorizontal: 20,
    paddingVertical: 28,
    alignItems: 'center',
    marginBottom: 20,
  },
  updateIcon: {
    width: 58,
    height: 58,
    marginBottom: 20,
  },
  updateBadgePill: {
    backgroundColor: COLORS.warningSoft,
    paddingHorizontal: 14,
    paddingVertical: 5,
    borderRadius: 7,
    marginBottom: 16,
  },
  updateBadgeText: {
    color: COLORS.warning,
    fontSize: 10.5,
    fontWeight: '700',
    letterSpacing: 0.6,
  },
  updateTitle: {
    color: COLORS.ink,
    fontSize: 26,
    fontWeight: '800',
    lineHeight: 34,
    textAlign: 'center',
    marginBottom: 10,
  },
  updateDesc: {
    color: COLORS.muted,
    fontSize: 13,
    lineHeight: 19,
    textAlign: 'center',
    marginBottom: 24,
  },
  versionCompareBox: {
    width: '100%',
    flexDirection: 'row',
    backgroundColor: COLORS.canvas,
    borderRadius: 12,
    paddingVertical: 12,
    paddingHorizontal: 14,
    gap: 12,
  },
  versionCol: {
    flex: 1,
  },
  versionLabel: {
    color: COLORS.muted,
    fontSize: 9.5,
    fontWeight: '700',
    letterSpacing: 0.4,
    marginBottom: 4,
  },
  versionValCurrent: {
    color: COLORS.ink,
    fontSize: 18,
    fontWeight: '800',
  },
  versionValMin: {
    color: COLORS.primary,
    fontSize: 18,
    fontWeight: '800',
  },
  updateBtn: {
    width: '100%',
    height: 48,
    backgroundColor: COLORS.primary,
    borderRadius: 12,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 18,
  },
  updateBtnText: {
    color: '#ffffff',
    fontSize: 14,
    fontWeight: '600',
  },
  updateHelpText: {
    color: COLORS.muted,
    fontSize: 12,
    lineHeight: 18,
    textAlign: 'center',
  },
  updateFooterText: {
    color: COLORS.muted,
    fontSize: 10.5,
    textAlign: 'center',
  },
  // WebView & Overlays (05a, 05b, 05c)
  webViewContainer: {
    flex: 1,
    backgroundColor: COLORS.surface,
    position: 'relative',
  },
  webView: {
    flex: 1,
  },
  loadingOverlay: {
    ...StyleSheet.absoluteFillObject,
    backgroundColor: COLORS.surface,
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: 24,
    paddingTop: 120,
    paddingBottom: 32,
    zIndex: 10,
  },
  loadingCenter: {
    alignItems: 'center',
    marginTop: 60,
  },
  loadingTitle: {
    color: COLORS.ink,
    fontSize: 23,
    fontWeight: '800',
    lineHeight: 31,
    textAlign: 'center',
    marginTop: 22,
    marginBottom: 10,
  },
  loadingUrl: {
    color: COLORS.primary,
    fontSize: 12.5,
    fontWeight: '500',
    textAlign: 'center',
    marginBottom: 14,
  },
  loadingSub: {
    color: COLORS.muted,
    fontSize: 12.5,
    textAlign: 'center',
  },
  loadingFooter: {
    color: COLORS.muted,
    fontSize: 10.5,
    fontWeight: '500',
    textAlign: 'center',
  },
  errorOverlay: {
    ...StyleSheet.absoluteFillObject,
    backgroundColor: COLORS.surface,
    justifyContent: 'center',
    alignItems: 'center',
    paddingHorizontal: 20,
    zIndex: 20,
  },
  errorInner: {
    width: '100%',
    maxWidth: 360,
    alignItems: 'center',
  },
  offlineIconBox: {
    width: 88,
    height: 88,
    borderRadius: 24,
    backgroundColor: COLORS.dangerLight,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 24,
  },
  offlineIcon: {
    width: 44,
    height: 44,
  },
  errorTitle: {
    color: COLORS.danger,
    fontSize: 26,
    fontWeight: '800',
    lineHeight: 34,
    textAlign: 'center',
    marginBottom: 12,
  },
  errorDesc: {
    color: COLORS.muted,
    fontSize: 13,
    lineHeight: 19,
    textAlign: 'center',
    marginBottom: 26,
    paddingHorizontal: 8,
  },
  safetyCard: {
    width: '100%',
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: COLORS.successSoft,
    borderRadius: 12,
    padding: 14,
    gap: 12,
    marginBottom: 24,
  },
  safetyIcon: {
    width: 26,
    height: 26,
  },
  safetyTextCol: {
    flex: 1,
  },
  safetyTitle: {
    color: COLORS.success,
    fontSize: 13,
    fontWeight: '700',
    marginBottom: 2,
  },
  safetyDesc: {
    color: COLORS.success,
    fontSize: 11,
    lineHeight: 16,
  },
  retryBtn: {
    width: '100%',
    height: 48,
    backgroundColor: COLORS.primary,
    borderRadius: 12,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 12,
  },
  retryBtnText: {
    color: '#ffffff',
    fontWeight: '600',
    fontSize: 14,
  },
  proctorOfflineBtn: {
    width: '100%',
    height: 48,
    backgroundColor: COLORS.surface,
    borderColor: COLORS.border,
    borderWidth: 1,
    borderRadius: 12,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 20,
  },
  proctorOfflineBtnText: {
    color: COLORS.ink,
    fontWeight: '600',
    fontSize: 14,
  },
  errorFooterHint: {
    color: COLORS.muted,
    fontSize: 11.5,
    textAlign: 'center',
  },
  floatingBlockOverlay: {
    ...StyleSheet.absoluteFillObject,
    zIndex: 9998,
    backgroundColor: 'rgba(127, 29, 29, 0.96)',
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 22,
  },
  floatingBlockCard: {
    width: '100%',
    maxWidth: 360,
    backgroundColor: COLORS.surface,
    borderRadius: 20,
    borderWidth: 2,
    borderColor: COLORS.dangerBorder,
    paddingHorizontal: 20,
    paddingVertical: 24,
    alignItems: 'center',
  },
  floatingIconBox: {
    width: 68,
    height: 68,
    borderRadius: 18,
    backgroundColor: COLORS.dangerSoft,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 14,
  },
  floatingIcon: {
    width: 36,
    height: 36,
  },
  floatingBadge: {
    backgroundColor: COLORS.dangerSoft,
    paddingHorizontal: 12,
    paddingVertical: 4,
    borderRadius: 6,
    marginBottom: 10,
  },
  floatingBadgeText: {
    color: COLORS.danger,
    fontSize: 10.5,
    fontWeight: '800',
    letterSpacing: 0.6,
  },
  floatingTitle: {
    color: COLORS.danger,
    fontSize: 22,
    fontWeight: '800',
    lineHeight: 28,
    textAlign: 'center',
    marginBottom: 10,
  },
  floatingDesc: {
    color: COLORS.ink,
    fontSize: 13,
    lineHeight: 19,
    textAlign: 'center',
    marginBottom: 14,
  },
  floatingTipsBox: {
    width: '100%',
    backgroundColor: COLORS.dangerLight,
    borderRadius: 12,
    padding: 12,
    marginBottom: 18,
  },
  floatingTipsText: {
    color: COLORS.ink,
    fontSize: 11.5,
    lineHeight: 18,
  },
  floatingRetryBtn: {
    width: '100%',
    height: 46,
    backgroundColor: COLORS.danger,
    borderRadius: 12,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 12,
  },
  floatingRetryBtnText: {
    color: '#ffffff',
    fontSize: 14,
    fontWeight: '700',
  },
  floatingExitLink: {
    paddingVertical: 6,
  },
  floatingExitLinkText: {
    color: COLORS.muted,
    fontSize: 12.5,
    fontWeight: '600',
  },
});
