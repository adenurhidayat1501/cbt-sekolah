import React, { useRef } from 'react';
import {
  View,
  Text,
  TouchableOpacity,
  StyleSheet,
  ActivityIndicator,
  Vibration,
} from 'react-native';
import { Image } from 'expo-image';
import { APP_CONFIG } from '../config/constants';
import { COLORS } from '../theme/figmaTheme';

const ICON_LOCK_BAR = require('../../assets/figma/icon-lock-bar.svg');

/**
 * Top Bar Monitoring Perangkat (Figma DeviceStatusBar • 48dp, muat penuh di 360dp)
 * - Kiri: Ikon Gembok + SADUCI + status (PIN AKTIF / KIOSK / TERBUKA) — tap 5x untuk modal pengawas
 * - Kanan: Tombol Refresh (44dp touch target), Pin, Badge Pelanggaran, Jaringan, Baterai
 */
export default function DeviceStatusBar({
  batteryLevel = 1,
  isCharging = false,
  isOnline = true,
  networkType = 'WIFI',
  isLocked = true,
  isScreenPinned = false,
  violationCount = 0,
  showRefresh = false,
  isLoadingWeb = false,
  onReloadWeb,
  onOpenExitModal,
  onRequestPinScreen,
}) {
  const tapCountRef = useRef(0);
  const lastTapRef = useRef(0);

  const handleSecretLockTap = () => {
    const now = Date.now();
    if (now - lastTapRef.current > 2500) {
      tapCountRef.current = 0;
    }
    lastTapRef.current = now;
    tapCountRef.current += 1;

    if (tapCountRef.current >= APP_CONFIG.PROCTOR_TAP_COUNT) {
      tapCountRef.current = 0;
      if (typeof onOpenExitModal === 'function') {
        onOpenExitModal();
      }
    }
  };

  const handleRefreshTap = () => {
    try {
      Vibration.vibrate(25);
    } catch {}
    if (typeof onReloadWeb === 'function') {
      onReloadWeb();
    }
  };

  const pct = Math.max(0, Math.min(100, Math.round((batteryLevel ?? 1) * 100)));
  const isLowBattery = pct <= 20 && !isCharging;
  const statusLabel = !showRefresh
    ? isScreenPinned
      ? 'PIN AKTIF'
      : 'TERBUKA'
    : isLocked
    ? isScreenPinned
      ? 'PIN AKTIF'
      : 'KIOSK'
    : 'TERBUKA';

  return (
    <View style={styles.container}>
      {/* Kiri: Secret Trigger Pengawas (tap 5x) */}
      <TouchableOpacity
        style={styles.brandSection}
        activeOpacity={0.7}
        onPress={handleSecretLockTap}
        accessibilityLabel="Status Kunci Saduci Exambro"
      >
        <Image
          source={ICON_LOCK_BAR}
          style={showRefresh ? styles.lockIconCompact : styles.lockIcon}
          contentFit="contain"
        />
        <View>
          <Text style={showRefresh ? styles.brandTitleCompact : styles.brandTitle}>SADUCI</Text>
          <Text
            style={[
              showRefresh ? styles.lockSubtitleCompact : styles.lockSubtitle,
              !isLocked && styles.unlockedText,
            ]}
          >
            {statusLabel}
          </Text>
        </View>
      </TouchableOpacity>

      {/* Kanan: Kontrol & Indikator */}
      <View style={styles.statusSection}>
        {showRefresh && typeof onReloadWeb === 'function' && (
          <TouchableOpacity
            style={styles.touchTarget44}
            activeOpacity={0.75}
            onPress={handleRefreshTap}
            accessibilityLabel="Muat Ulang Halaman Ujian"
          >
            <View style={styles.refreshPill}>
              {isLoadingWeb ? (
                <ActivityIndicator size={10} color={COLORS.barText} />
              ) : (
                <Text style={styles.refreshGlyph}>↻</Text>
              )}
              <Text style={styles.refreshText}>
                {isLoadingWeb ? 'Muat...' : 'Refresh'}
              </Text>
            </View>
          </TouchableOpacity>
        )}

        {showRefresh &&
          isLocked &&
          !isScreenPinned &&
          typeof onRequestPinScreen === 'function' && (
            <TouchableOpacity
              style={styles.touchTarget44}
              activeOpacity={0.75}
              onPress={onRequestPinScreen}
              accessibilityLabel="Aktifkan Sematkan Layar"
            >
              <View style={styles.pinPill}>
                <Text style={styles.pinText}>Pin</Text>
              </View>
            </TouchableOpacity>
          )}

        {showRefresh && violationCount > 0 && (
          <View style={styles.violationPill}>
            <Text style={styles.violationText}>! {violationCount}</Text>
          </View>
        )}

        <View style={[styles.statusPill, isOnline ? styles.onlinePill : styles.offlinePill]}>
          <Text style={[styles.statusPillText, isOnline ? styles.onlineText : styles.offlineText]}>
            ● {isOnline ? (networkType === 'CELLULAR' ? 'DATA' : networkType) : 'OFF'}
          </Text>
        </View>

        <View style={[styles.batteryPill, isLowBattery && styles.lowBatteryPill]}>
          <Text style={[styles.batteryText, isLowBattery && styles.lowBatteryText]}>
            {isCharging ? '⚡' : '▰'} {pct}%
          </Text>
        </View>
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    height: 48,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    backgroundColor: COLORS.barBg,
    paddingHorizontal: 10,
  },
  brandSection: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    height: 44,
    paddingRight: 4,
  },
  lockIcon: {
    width: 22,
    height: 22,
  },
  lockIconCompact: {
    width: 18,
    height: 18,
  },
  brandTitle: {
    color: '#ffffff',
    fontSize: 12,
    fontWeight: '700',
    lineHeight: 15,
  },
  brandTitleCompact: {
    color: '#ffffff',
    fontSize: 10.5,
    fontWeight: '700',
    lineHeight: 13,
  },
  lockSubtitle: {
    color: COLORS.barSub,
    fontSize: 8,
    fontWeight: '600',
    lineHeight: 11,
  },
  lockSubtitleCompact: {
    color: COLORS.barSub,
    fontSize: 7.5,
    fontWeight: '600',
    lineHeight: 10,
  },
  unlockedText: {
    color: '#fde68a',
  },
  statusSection: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
  },
  touchTarget44: {
    height: 44,
    justifyContent: 'center',
    alignItems: 'center',
  },
  refreshPill: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: COLORS.barPill,
    height: 25,
    paddingHorizontal: 8,
    borderRadius: 6,
    gap: 4,
  },
  refreshGlyph: {
    color: COLORS.barText,
    fontSize: 11,
    fontWeight: '700',
  },
  refreshText: {
    color: COLORS.barText,
    fontSize: 9.5,
    fontWeight: '700',
  },
  pinPill: {
    backgroundColor: COLORS.barPinBg,
    height: 25,
    paddingHorizontal: 8,
    borderRadius: 6,
    justifyContent: 'center',
    alignItems: 'center',
  },
  pinText: {
    color: COLORS.barPinText,
    fontSize: 9.5,
    fontWeight: '700',
  },
  violationPill: {
    backgroundColor: COLORS.barDangerBg,
    height: 25,
    paddingHorizontal: 6,
    borderRadius: 6,
    justifyContent: 'center',
    alignItems: 'center',
  },
  violationText: {
    color: COLORS.barDangerText,
    fontSize: 9.5,
    fontWeight: '700',
  },
  statusPill: {
    height: 25,
    paddingHorizontal: 7,
    borderRadius: 6,
    justifyContent: 'center',
    alignItems: 'center',
  },
  onlinePill: {
    backgroundColor: COLORS.barOnlineBg,
  },
  offlinePill: {
    backgroundColor: COLORS.barDangerBg,
  },
  statusPillText: {
    fontSize: 9.5,
    fontWeight: '700',
  },
  onlineText: {
    color: COLORS.barOnlineText,
  },
  offlineText: {
    color: COLORS.barDangerText,
  },
  batteryPill: {
    backgroundColor: COLORS.barPill,
    height: 25,
    paddingHorizontal: 7,
    borderRadius: 6,
    justifyContent: 'center',
    alignItems: 'center',
  },
  lowBatteryPill: {
    backgroundColor: COLORS.barPinBg,
  },
  batteryText: {
    color: COLORS.barText,
    fontSize: 9.5,
    fontWeight: '700',
  },
  lowBatteryText: {
    color: COLORS.barPinText,
  },
});
