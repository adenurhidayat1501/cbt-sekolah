import React, { useState, useEffect } from 'react';
import {
  View,
  Text,
  TouchableOpacity,
  StyleSheet,
  ScrollView,
  Platform,
  Linking,
  Vibration,
} from 'react-native';
import { Image } from 'expo-image';
import { COLORS } from '../theme/figmaTheme';

const ICON_CAMERA_PRIMARY = require('../../assets/figma/icon-camera-primary.svg');
const ICON_PIN_PRIMARY = require('../../assets/figma/icon-pin-primary.svg');
const ICON_SHIELD_SUCCESS = require('../../assets/figma/icon-shield-success.svg');
const ICON_CAMERA_CHECK = require('../../assets/figma/icon-camera-check.svg');
const ICON_PIN_CHECK = require('../../assets/figma/icon-pin-check.svg');
const ICON_WIFI_CHECK = require('../../assets/figma/icon-wifi-check.svg');
const ICON_BATTERY_CHECK = require('../../assets/figma/icon-battery-check.svg');
const ICON_CAMERA_INDIGO = require('../../assets/figma/icon-camera-indigo.svg');

/**
 * Wizard Step-by-Step Persiapan Awal (Figma 02 • Izin kamera, 03 • Sematkan layar, 04 • Cek kesiapan)
 * Tampil setiap kali aplikasi Saduci Exambro dibuka.
 */
export default function SetupWizard({
  cameraGranted = false,
  cameraStatusText = '',
  isScreenPinned = false,
  deviceInfo = {},
  serverPolicy = {},
  onRequestCamera,
  onRequestPinScreen,
  onOpenSecuritySettings,
  onCompleteSetup,
}) {
  const [step, setStep] = useState(1);

  useEffect(() => {
    if (step === 2 && isScreenPinned) {
      try {
        Vibration.vibrate(50);
      } catch {}
    }
  }, [step, isScreenPinned]);

  const pct = Math.max(0, Math.min(100, Math.round((deviceInfo.batteryLevel ?? 1) * 100)));
  const networkLabel = deviceInfo.networkType === 'CELLULAR' ? 'DATA' : deviceInfo.networkType || 'WIFI';

  const handleCameraAction = async () => {
    if (cameraGranted) {
      setStep(2);
      return;
    }
    const ok = await onRequestCamera?.();
    if (ok) {
      setStep(2);
    }
  };

  const handlePinAction = async () => {
    if (isScreenPinned) {
      setStep(3);
      return;
    }
    await onRequestPinScreen?.();
  };

  const stepsMeta = [
    { num: 1, name: 'Kamera', done: step > 1 || cameraGranted },
    { num: 2, name: 'Sematkan', done: step > 2 || isScreenPinned },
    { num: 3, name: 'Masuk', done: false },
  ];

  return (
    <ScrollView
      style={styles.scroll}
      contentContainerStyle={styles.scrollContent}
      showsVerticalScrollIndicator={false}
    >
      <View style={styles.inner}>
        {/* Header Wizard */}
        <Text style={styles.eyebrow}>PERSIAPAN UJIAN SADUCI CBT</Text>
        <Text style={styles.heroTitle}>{'Panduan Awal\nSebelum Ujian'}</Text>
        <Text style={styles.heroSubtitle}>
          Ikuti 3 langkah singkat berikut setiap kali membuka aplikasi. Mudah, aman, dan siap.
        </Text>

        {/* 3-Bar Progress Indicator (Figma style) */}
        <View style={styles.progressRow}>
          {stepsMeta.map((item) => {
            const isActive = step === item.num;
            const isCompleted = step > item.num || (item.num < step && item.done);
            const barFilled = isActive || isCompleted;
            const labelActive = isActive || isCompleted;
            const prefix = isCompleted ? '✓  ' : `${item.num}  `;

            return (
              <TouchableOpacity
                key={item.num}
                style={styles.progressCol}
                activeOpacity={0.75}
                onPress={() => {
                  if (item.num === 1 || cameraGranted) {
                    setStep(item.num);
                  }
                }}
              >
                <View style={[styles.progressBar, barFilled && styles.progressBarActive]} />
                <Text style={[styles.progressLabel, labelActive && styles.progressLabelActive]}>
                  {prefix}
                  {item.name}
                </Text>
              </TouchableOpacity>
            );
          })}
        </View>

        {/* ================= LANGKAH 1: IZIN KAMERA ================= */}
        {step === 1 && (
          <>
            <View style={styles.card}>
              <View style={styles.cardHeaderRow}>
                <Image source={ICON_CAMERA_PRIMARY} style={styles.cardIcon} contentFit="contain" />
                <View style={styles.cardHeaderText}>
                  <Text style={styles.stepEyebrow}>LANGKAH 1 DARI 3</Text>
                  <Text style={styles.cardTitle}>Izinkan Akses Kamera</Text>
                </View>
              </View>

              <View style={[styles.badgePill, cameraGranted ? styles.badgeSuccess : styles.badgeWarning]}>
                <Text style={[styles.badgeText, cameraGranted ? styles.badgeSuccessText : styles.badgeWarningText]}>
                  {cameraGranted ? 'AKTIF ✓' : 'WAJIB'}
                </Text>
              </View>

              <Text style={styles.cardDesc}>
                Untuk scan kartu QR login dan pengawasan selama ujian berlangsung.
              </Text>

              <View style={styles.instructionBox}>
                <View style={styles.instructionRow}>
                  <View style={styles.numBadge}>
                    <Text style={styles.numBadgeText}>1</Text>
                  </View>
                  <Text style={styles.instructionText}>Tekan tombol Izinkan Kamera di bawah.</Text>
                </View>
                <View style={styles.instructionRow}>
                  <View style={styles.numBadge}>
                    <Text style={styles.numBadgeText}>2</Text>
                  </View>
                  <Text style={styles.instructionText}>Pilih “Izinkan / Saat aplikasi digunakan”.</Text>
                </View>
                <View style={styles.instructionRow}>
                  <View style={styles.numBadge}>
                    <Text style={styles.numBadgeText}>3</Text>
                  </View>
                  <Text style={styles.instructionText}>Setelah aktif, lanjut ke langkah kedua.</Text>
                </View>
              </View>

              <Text style={[styles.statusDotText, cameraGranted && styles.statusDotOk]}>
                ●  {cameraGranted ? 'Kamera sudah diizinkan' : cameraStatusText || 'Kamera belum diizinkan'}
              </Text>
            </View>

            <TouchableOpacity
              style={[styles.primaryBtn, cameraGranted && styles.successBtn]}
              activeOpacity={0.82}
              onPress={handleCameraAction}
            >
              <Text style={styles.primaryBtnText}>
                {cameraGranted ? 'Lanjut ke Langkah 2 →' : 'Izinkan Kamera Sekarang'}
              </Text>
            </TouchableOpacity>

            {!cameraGranted && Platform.OS === 'android' && (
              <TouchableOpacity
                style={styles.textLinkBtn}
                activeOpacity={0.7}
                onPress={() => Linking.openSettings()}
              >
                <Text style={styles.textLink}>Jika ditolak: Buka Pengaturan Aplikasi</Text>
              </TouchableOpacity>
            )}
          </>
        )}

        {/* ================= LANGKAH 2: SEMATKAN LAYAR ================= */}
        {step === 2 && (
          <>
            <View style={styles.card}>
              <View style={styles.cardHeaderRow}>
                <Image source={ICON_PIN_PRIMARY} style={styles.cardIcon} contentFit="contain" />
                <View style={styles.cardHeaderText}>
                  <Text style={styles.stepEyebrow}>LANGKAH 2 DARI 3</Text>
                  <Text style={styles.cardTitle}>Sematkan Layar</Text>
                </View>
              </View>

              <View style={[styles.badgePill, isScreenPinned ? styles.badgeSuccess : styles.badgeWarning]}>
                <Text style={[styles.badgeText, isScreenPinned ? styles.badgeSuccessText : styles.badgeWarningText]}>
                  {isScreenPinned ? 'TERKUNCI ✓' : 'DISARANKAN'}
                </Text>
              </View>

              <Text style={styles.cardDesc}>
                Kunci Home, Recent Apps, dan notifikasi agar tidak terpencet saat ujian.
              </Text>

              <View style={styles.instructionBox}>
                <View style={styles.instructionRow}>
                  <View style={styles.numBadge}>
                    <Text style={styles.numBadgeText}>1</Text>
                  </View>
                  <Text style={styles.instructionText}>Tekan Sematkan Layar Sekarang.</Text>
                </View>
                <View style={styles.instructionRow}>
                  <View style={styles.numBadge}>
                    <Text style={styles.numBadgeText}>2</Text>
                  </View>
                  <Text style={styles.instructionText}>Pilih “Oke / Mengerti” di popup Android.</Text>
                </View>
                <View style={styles.instructionRow}>
                  <View style={styles.numBadge}>
                    <Text style={styles.numBadgeText}>3</Text>
                  </View>
                  <Text style={styles.instructionText}>
                    Belum muncul? Aktifkan Sematkan Aplikasi di Pengaturan Keamanan HP.
                  </Text>
                </View>
              </View>

              <Text style={[styles.statusDotText, isScreenPinned && styles.statusDotOk]}>
                ●  {isScreenPinned ? 'Layar sudah disematkan penuh' : 'Layar belum disematkan'}
              </Text>
            </View>

            <TouchableOpacity
              style={[styles.primaryBtn, isScreenPinned && styles.successBtn]}
              activeOpacity={0.82}
              onPress={handlePinAction}
            >
              <Text style={styles.primaryBtnText}>
                {isScreenPinned ? 'Lanjut ke Langkah 3 →' : 'Sematkan Layar Sekarang'}
              </Text>
            </TouchableOpacity>

            <View style={styles.dualBtnRow}>
              <TouchableOpacity
                style={styles.secondaryBtn}
                activeOpacity={0.75}
                onPress={() => setStep(1)}
              >
                <Text style={styles.secondaryBtnText}>← Kembali</Text>
              </TouchableOpacity>

              <TouchableOpacity
                style={styles.secondaryBtn}
                activeOpacity={0.75}
                onPress={() => onOpenSecuritySettings?.()}
              >
                <Text style={styles.secondaryBtnText}>Keamanan HP</Text>
              </TouchableOpacity>
            </View>

            {!isScreenPinned && (
              <TouchableOpacity
                style={styles.skipLinkBtn}
                activeOpacity={0.7}
                onPress={() => setStep(3)}
              >
                <Text style={styles.skipLinkText}>
                  Lewati sementara jika HP tidak mendukung →
                </Text>
              </TouchableOpacity>
            )}
          </>
        )}

        {/* ================= LANGKAH 3: CEK KESIAPAN ================= */}
        {step === 3 && (
          <>
            <View style={styles.card}>
              <View style={styles.cardHeaderRow}>
                <Image source={ICON_SHIELD_SUCCESS} style={styles.cardIcon} contentFit="contain" />
                <View style={styles.cardHeaderText}>
                  <Text style={[styles.stepEyebrow, styles.stepEyebrowSuccess]}>
                    LANGKAH 3 DARI 3
                  </Text>
                  <Text style={styles.cardTitle}>Siap Masuk Portal Ujian</Text>
                </View>
              </View>

              <View style={styles.checklistWrap}>
                <View style={styles.checkRow}>
                  <Image source={ICON_CAMERA_CHECK} style={styles.checkIcon} contentFit="contain" />
                  <View style={styles.checkTextCol}>
                    <Text style={styles.checkLabel}>Akses Kamera</Text>
                    <Text style={[styles.checkValue, cameraGranted ? styles.valSuccess : styles.valWarning]}>
                      {cameraGranted ? '✓ Aktif' : '• Belum Aktif'}
                    </Text>
                  </View>
                </View>

                <View style={styles.checkRow}>
                  <Image source={ICON_PIN_CHECK} style={styles.checkIcon} contentFit="contain" />
                  <View style={styles.checkTextCol}>
                    <Text style={styles.checkLabel}>Sematkan Layar</Text>
                    <Text style={[styles.checkValue, isScreenPinned ? styles.valSuccess : styles.valWarning]}>
                      {isScreenPinned ? '✓ Terkunci Penuh' : '• Belum Disematkan'}
                    </Text>
                  </View>
                </View>

                <View style={styles.checkRow}>
                  <Image source={ICON_WIFI_CHECK} style={styles.checkIcon} contentFit="contain" />
                  <View style={styles.checkTextCol}>
                    <Text style={styles.checkLabel}>Koneksi Internet</Text>
                    <Text style={[styles.checkValue, deviceInfo.isOnline ? styles.valSuccess : styles.valDanger]}>
                      {deviceInfo.isOnline ? `✓ Online • ${networkLabel}` : '✕ Offline'}
                    </Text>
                  </View>
                </View>

                <View style={[styles.checkRow, styles.checkRowLast]}>
                  <Image source={ICON_BATTERY_CHECK} style={styles.checkIcon} contentFit="contain" />
                  <View style={styles.checkTextCol}>
                    <Text style={styles.checkLabel}>Perangkat &amp; Baterai</Text>
                    <Text style={styles.checkValueInk} numberOfLines={1}>
                      {deviceInfo.deviceDisplayName || 'Android'} • {pct}%
                    </Text>
                  </View>
                </View>
              </View>
            </View>

            {serverPolicy.snapshotEnabled && (
              <View style={styles.snapshotInfoBox}>
                <Image source={ICON_CAMERA_INDIGO} style={styles.snapshotIcon} contentFit="contain" />
                <Text style={styles.snapshotInfoText}>
                  Foto kamera depan diambil setiap {serverPolicy.snapshotIntervalMin || 5} menit untuk pengawasan ujian.
                </Text>
              </View>
            )}

            <Text style={styles.tipsText}>
              Tips: Halaman macet? Tekan Refresh di bar atas, jangan keluar dari aplikasi.
            </Text>

            <TouchableOpacity
              style={[styles.primaryBtn, styles.successBtn]}
              activeOpacity={0.82}
              onPress={() => onCompleteSetup?.()}
            >
              <Text style={styles.primaryBtnText}>Mulai &amp; Masuk Halaman Ujian</Text>
            </TouchableOpacity>

            <TouchableOpacity
              style={styles.textLinkBtn}
              activeOpacity={0.7}
              onPress={() => setStep(2)}
            >
              <Text style={styles.textLink}>← Kembali ke Langkah 2</Text>
            </TouchableOpacity>
          </>
        )}
      </View>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  scroll: {
    flex: 1,
    backgroundColor: COLORS.canvas,
  },
  scrollContent: {
    flexGrow: 1,
    paddingHorizontal: 20,
    paddingTop: 22,
    paddingBottom: 28,
    alignItems: 'center',
  },
  inner: {
    width: '100%',
    maxWidth: 380,
  },
  eyebrow: {
    color: COLORS.primary,
    fontSize: 10.5,
    fontWeight: '700',
    letterSpacing: 0.6,
    marginBottom: 6,
  },
  heroTitle: {
    color: COLORS.ink,
    fontSize: 26,
    fontWeight: '800',
    lineHeight: 34,
    marginBottom: 8,
  },
  heroSubtitle: {
    color: COLORS.muted,
    fontSize: 12.5,
    lineHeight: 18,
    marginBottom: 20,
  },
  progressRow: {
    flexDirection: 'row',
    gap: 10,
    marginBottom: 18,
  },
  progressCol: {
    flex: 1,
  },
  progressBar: {
    height: 4,
    borderRadius: 2,
    backgroundColor: COLORS.border,
    marginBottom: 8,
  },
  progressBarActive: {
    backgroundColor: COLORS.primary,
  },
  progressLabel: {
    color: COLORS.muted,
    fontSize: 11,
    fontWeight: '600',
  },
  progressLabelActive: {
    color: COLORS.primary,
  },
  card: {
    backgroundColor: COLORS.surface,
    borderRadius: 16,
    borderWidth: 1,
    borderColor: COLORS.border,
    padding: 20,
    marginBottom: 16,
  },
  cardHeaderRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 14,
    marginBottom: 14,
  },
  cardIcon: {
    width: 36,
    height: 36,
  },
  cardHeaderText: {
    flex: 1,
  },
  stepEyebrow: {
    color: COLORS.primary,
    fontSize: 9.5,
    fontWeight: '700',
    letterSpacing: 0.5,
    marginBottom: 2,
  },
  stepEyebrowSuccess: {
    color: COLORS.success,
  },
  cardTitle: {
    color: COLORS.ink,
    fontSize: 17.5,
    fontWeight: '800',
  },
  badgePill: {
    alignSelf: 'flex-start',
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 7,
    marginBottom: 12,
  },
  badgeWarning: {
    backgroundColor: COLORS.warningSoft,
  },
  badgeSuccess: {
    backgroundColor: COLORS.successSoft,
  },
  badgeText: {
    fontSize: 10,
    fontWeight: '700',
    letterSpacing: 0.4,
  },
  badgeWarningText: {
    color: COLORS.warning,
  },
  badgeSuccessText: {
    color: COLORS.success,
  },
  cardDesc: {
    color: COLORS.muted,
    fontSize: 13,
    lineHeight: 19,
    marginBottom: 16,
  },
  instructionBox: {
    backgroundColor: COLORS.canvas,
    borderRadius: 10,
    padding: 12,
    gap: 8,
    marginBottom: 16,
  },
  instructionRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },
  numBadge: {
    width: 24,
    height: 24,
    borderRadius: 7,
    backgroundColor: COLORS.primarySoft,
    alignItems: 'center',
    justifyContent: 'center',
  },
  numBadgeText: {
    color: COLORS.primary,
    fontSize: 10.5,
    fontWeight: '700',
  },
  instructionText: {
    flex: 1,
    color: COLORS.ink,
    fontSize: 11,
    lineHeight: 16,
  },
  statusDotText: {
    color: COLORS.warning,
    fontSize: 11.5,
    fontWeight: '600',
  },
  statusDotOk: {
    color: COLORS.success,
  },
  checklistWrap: {
    marginTop: 4,
    gap: 14,
  },
  checkRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },
  checkRowLast: {
    marginBottom: 0,
  },
  checkIcon: {
    width: 22,
    height: 22,
  },
  checkTextCol: {
    flex: 1,
  },
  checkLabel: {
    color: COLORS.muted,
    fontSize: 11,
    marginBottom: 1,
  },
  checkValue: {
    fontSize: 12.5,
    fontWeight: '700',
  },
  checkValueInk: {
    color: COLORS.ink,
    fontSize: 12.5,
    fontWeight: '700',
  },
  valSuccess: {
    color: COLORS.success,
  },
  valWarning: {
    color: COLORS.warning,
  },
  valDanger: {
    color: COLORS.danger,
  },
  snapshotInfoBox: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: COLORS.indigoSoft,
    borderRadius: 10,
    paddingHorizontal: 12,
    paddingVertical: 10,
    gap: 10,
    marginBottom: 12,
  },
  snapshotIcon: {
    width: 20,
    height: 20,
  },
  snapshotInfoText: {
    flex: 1,
    color: COLORS.indigo,
    fontSize: 11,
    lineHeight: 16,
  },
  tipsText: {
    color: COLORS.muted,
    fontSize: 11.5,
    lineHeight: 17,
    marginBottom: 16,
    paddingHorizontal: 4,
  },
  primaryBtn: {
    height: 48,
    backgroundColor: COLORS.primary,
    borderRadius: 12,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 16,
  },
  successBtn: {
    backgroundColor: COLORS.success,
  },
  primaryBtnText: {
    color: '#ffffff',
    fontSize: 14,
    fontWeight: '600',
  },
  dualBtnRow: {
    flexDirection: 'row',
    gap: 12,
    marginTop: 10,
  },
  secondaryBtn: {
    flex: 1,
    height: 48,
    backgroundColor: COLORS.surface,
    borderWidth: 1,
    borderColor: COLORS.border,
    borderRadius: 12,
    alignItems: 'center',
    justifyContent: 'center',
  },
  secondaryBtnText: {
    color: COLORS.ink,
    fontSize: 12.5,
    fontWeight: '600',
  },
  textLinkBtn: {
    paddingVertical: 14,
    alignItems: 'center',
  },
  textLink: {
    color: COLORS.primary,
    fontSize: 11.5,
    fontWeight: '600',
    textAlign: 'center',
  },
  skipLinkBtn: {
    paddingVertical: 12,
    alignItems: 'center',
  },
  skipLinkText: {
    color: COLORS.primary,
    fontSize: 10.5,
    fontWeight: '500',
    textAlign: 'center',
  },
});
