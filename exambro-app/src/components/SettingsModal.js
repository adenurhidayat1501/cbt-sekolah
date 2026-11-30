import React, { useState, useEffect } from 'react';
import {
  Modal,
  View,
  Text,
  TextInput,
  TouchableOpacity,
  ScrollView,
  Alert,
  StyleSheet,
  ActivityIndicator,
} from 'react-native';
import { Image } from 'expo-image';
import { APP_CONFIG } from '../config/constants';
import { COLORS } from '../theme/figmaTheme';

const ICON_SETTINGS = require('../../assets/figma/icon-settings.svg');

/**
 * Modal Pengaturan & Diagnostik Pengawas (Figma 08 • Pengaturan pengawas)
 */
export default function SettingsModal({
  visible,
  currentUrl,
  violationCount = 0,
  deviceInfo = {},
  onClose,
  onSaveUrl,
  onResetViolations,
  onReloadWeb,
  onCheckOtaUpdate,
}) {
  const [urlInput, setUrlInput] = useState(currentUrl || APP_CONFIG.DEFAULT_URL);
  const [checkingOta, setCheckingOta] = useState(false);

  useEffect(() => {
    if (visible) {
      setUrlInput(currentUrl || APP_CONFIG.DEFAULT_URL);
    }
  }, [visible, currentUrl]);

  const handleSave = () => {
    const trimmed = (urlInput || '').trim();
    if (!/^https?:\/\/.+/i.test(trimmed)) {
      Alert.alert(
        'URL Tidak Valid',
        'Masukkan URL lengkap yang diawali dengan https:// atau http://'
      );
      return;
    }
    onSaveUrl?.(trimmed);
    onClose?.();
  };

  const handleResetDefaultUrl = () => {
    setUrlInput(APP_CONFIG.DEFAULT_URL);
  };

  const handleManualOta = async () => {
    if (typeof onCheckOtaUpdate !== 'function') return;
    setCheckingOta(true);
    try {
      await onCheckOtaUpdate();
    } finally {
      setCheckingOta(false);
    }
  };

  const batteryPct = Math.round((deviceInfo.batteryLevel ?? 1) * 100);
  const netLabel = deviceInfo.networkType === 'CELLULAR' ? 'DATA' : deviceInfo.networkType || 'WIFI';

  return (
    <Modal visible={visible} transparent={true} animationType="slide" onRequestClose={onClose}>
      <View style={styles.backdrop}>
        <View style={styles.card}>
          {/* Header */}
          <View style={styles.headerRow}>
            <Image source={ICON_SETTINGS} style={styles.headerIcon} contentFit="contain" />
            <Text style={styles.title}>Pengaturan Pengawas</Text>
          </View>

          <View style={styles.verifiedPill}>
            <Text style={styles.verifiedPillText}>AKSES TERVERIFIKASI</Text>
          </View>

          <View style={styles.divider} />

          <ScrollView style={styles.scrollArea} showsVerticalScrollIndicator={false}>
            {/* URL Server CBT */}
            <Text style={styles.sectionLabel}>URL SERVER CBT</Text>
            <TextInput
              style={styles.input}
              value={urlInput}
              onChangeText={setUrlInput}
              placeholder={APP_CONFIG.DEFAULT_URL}
              placeholderTextColor={COLORS.muted}
              autoCapitalize="none"
              autoCorrect={false}
              keyboardType="url"
            />

            <View style={styles.rowBtns}>
              <TouchableOpacity
                style={styles.secondaryBtn}
                activeOpacity={0.75}
                onPress={handleResetDefaultUrl}
              >
                <Text style={styles.secondaryBtnText}>Default URL</Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={styles.primaryBtn}
                activeOpacity={0.82}
                onPress={handleSave}
              >
                <Text style={styles.primaryBtnText}>Simpan URL</Text>
              </TouchableOpacity>
            </View>

            {/* Diagnostik Perangkat */}
            <Text style={styles.sectionLabel}>DIAGNOSTIK PERANGKAT</Text>
            <View style={styles.diagBox}>
              <View style={styles.diagRow}>
                <Text style={styles.diagKey}>Nama Perangkat</Text>
                <Text style={styles.diagVal} numberOfLines={1}>
                  {deviceInfo.deviceDisplayName || deviceInfo.deviceName || '-'}
                </Text>
              </View>
              <View style={styles.diagRow}>
                <Text style={styles.diagKey}>Model HP</Text>
                <Text style={styles.diagVal} numberOfLines={1}>
                  {deviceInfo.deviceModel || '-'}
                </Text>
              </View>
              <View style={styles.diagRow}>
                <Text style={styles.diagKey}>OS</Text>
                <Text style={styles.diagVal}>{deviceInfo.osVersion || '-'}</Text>
              </View>
              <View style={styles.diagRow}>
                <Text style={styles.diagKey}>Baterai</Text>
                <Text style={styles.diagVal}>
                  {batteryPct}% • {deviceInfo.isCharging ? 'Mengisi' : 'Tidak dicas'}
                </Text>
              </View>
              <View style={styles.diagRow}>
                <Text style={styles.diagKey}>Jaringan</Text>
                <Text style={styles.diagVal}>
                  {deviceInfo.isOnline ? `${netLabel} • Online` : 'Offline'}
                </Text>
              </View>
              <View style={styles.diagRow}>
                <Text style={styles.diagKey}>Jumlah Pelanggaran</Text>
                <Text style={[styles.diagVal, violationCount > 0 && styles.diagValWarn]}>
                  {violationCount} dari {APP_CONFIG.MAX_TAB_VIOLATIONS}
                </Text>
              </View>
              <View style={styles.diagRow}>
                <Text style={styles.diagKey}>Versi Exambro</Text>
                <Text style={styles.diagVal}>v{APP_CONFIG.APP_VERSION}</Text>
              </View>
              <View style={styles.diagRow}>
                <Text style={styles.diagKey}>Heartbeat Terakhir</Text>
                <Text style={styles.diagVal}>{deviceInfo.lastHeartbeatAt || '-'}</Text>
              </View>
            </View>

            {/* Aksi Cepat */}
            <TouchableOpacity
              style={styles.actionBtn}
              activeOpacity={0.82}
              onPress={() => {
                onReloadWeb?.();
                onClose?.();
              }}
            >
              <Text style={styles.actionBtnText}>Muat Ulang Halaman Ujian</Text>
            </TouchableOpacity>

            <TouchableOpacity
              style={styles.resetViolationBtn}
              activeOpacity={0.82}
              onPress={() => {
                onResetViolations?.();
                Alert.alert('Berhasil', 'Counter pelanggaran siswa telah direset ke 0.');
              }}
            >
              <Text style={styles.resetViolationText}>Reset Counter Pelanggaran</Text>
            </TouchableOpacity>

            {typeof onCheckOtaUpdate === 'function' && (
              <TouchableOpacity
                style={styles.otaBtn}
                activeOpacity={0.75}
                onPress={handleManualOta}
                disabled={checkingOta}
              >
                {checkingOta ? (
                  <ActivityIndicator size="small" color={COLORS.primary} />
                ) : (
                  <Text style={styles.otaBtnText}>Cek Pembaruan Aplikasi (OTA)</Text>
                )}
              </TouchableOpacity>
            )}
          </ScrollView>

          <TouchableOpacity style={styles.closeBtn} activeOpacity={0.7} onPress={onClose}>
            <Text style={styles.closeBtnText}>Tutup Pengaturan</Text>
          </TouchableOpacity>
        </View>
      </View>
    </Modal>
  );
}

const styles = StyleSheet.create({
  backdrop: {
    flex: 1,
    backgroundColor: COLORS.scrim,
    justifyContent: 'center',
    alignItems: 'center',
    padding: 14,
  },
  card: {
    width: '100%',
    maxWidth: 360,
    maxHeight: '88%',
    backgroundColor: COLORS.surface,
    borderRadius: 18,
    paddingHorizontal: 18,
    paddingTop: 20,
    paddingBottom: 14,
  },
  headerRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    marginBottom: 12,
  },
  headerIcon: {
    width: 27,
    height: 27,
  },
  title: {
    color: COLORS.ink,
    fontSize: 18,
    fontWeight: '800',
  },
  verifiedPill: {
    alignSelf: 'flex-start',
    backgroundColor: COLORS.successSoft,
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 7,
    marginBottom: 14,
  },
  verifiedPillText: {
    color: COLORS.success,
    fontSize: 10,
    fontWeight: '700',
    letterSpacing: 0.4,
  },
  divider: {
    height: 1,
    backgroundColor: COLORS.border,
    marginBottom: 14,
  },
  scrollArea: {
    marginBottom: 8,
  },
  sectionLabel: {
    color: COLORS.muted,
    fontSize: 10,
    fontWeight: '700',
    letterSpacing: 0.5,
    marginBottom: 8,
  },
  input: {
    height: 46,
    backgroundColor: COLORS.canvas,
    borderWidth: 1,
    borderColor: COLORS.border,
    borderRadius: 10,
    color: COLORS.ink,
    fontSize: 12.5,
    fontWeight: '500',
    paddingHorizontal: 12,
    marginBottom: 10,
  },
  rowBtns: {
    flexDirection: 'row',
    gap: 10,
    marginBottom: 18,
  },
  secondaryBtn: {
    flex: 1,
    height: 46,
    backgroundColor: COLORS.surface,
    borderWidth: 1,
    borderColor: COLORS.border,
    borderRadius: 10,
    alignItems: 'center',
    justifyContent: 'center',
  },
  secondaryBtnText: {
    color: COLORS.ink,
    fontWeight: '600',
    fontSize: 12,
  },
  primaryBtn: {
    flex: 1,
    height: 46,
    backgroundColor: COLORS.primary,
    borderRadius: 10,
    alignItems: 'center',
    justifyContent: 'center',
  },
  primaryBtnText: {
    color: '#ffffff',
    fontWeight: '600',
    fontSize: 12,
  },
  diagBox: {
    backgroundColor: COLORS.canvas,
    borderRadius: 10,
    paddingHorizontal: 12,
    paddingVertical: 10,
    gap: 8,
    marginBottom: 16,
  },
  diagRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    gap: 8,
  },
  diagKey: {
    color: COLORS.muted,
    fontSize: 11,
  },
  diagVal: {
    color: COLORS.ink,
    fontSize: 11,
    fontWeight: '600',
    textAlign: 'right',
    flexShrink: 1,
  },
  diagValWarn: {
    color: COLORS.warning,
  },
  actionBtn: {
    height: 48,
    backgroundColor: COLORS.primary,
    borderRadius: 10,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 10,
  },
  actionBtnText: {
    color: '#ffffff',
    fontWeight: '600',
    fontSize: 12.5,
  },
  resetViolationBtn: {
    height: 48,
    backgroundColor: COLORS.warningSoft,
    borderRadius: 10,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 10,
  },
  resetViolationText: {
    color: COLORS.warning,
    fontWeight: '600',
    fontSize: 12.5,
  },
  otaBtn: {
    height: 44,
    backgroundColor: COLORS.surface,
    borderWidth: 1,
    borderColor: COLORS.border,
    borderRadius: 10,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 6,
  },
  otaBtnText: {
    color: COLORS.primary,
    fontWeight: '600',
    fontSize: 12,
  },
  closeBtn: {
    height: 40,
    alignItems: 'center',
    justifyContent: 'center',
  },
  closeBtnText: {
    color: COLORS.primary,
    fontWeight: '600',
    fontSize: 12.5,
  },
});
