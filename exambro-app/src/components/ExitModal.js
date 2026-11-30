import React, { useState, useEffect } from 'react';
import {
  Modal,
  View,
  Text,
  TextInput,
  TouchableOpacity,
  ActivityIndicator,
  BackHandler,
  StyleSheet,
  KeyboardAvoidingView,
  Platform,
} from 'react-native';
import { Image } from 'expo-image';
import { validateExitCode } from '../utils/exitCodeValidator';
import { COLORS } from '../theme/figmaTheme';

const ICON_KEY_PRIMARY = require('../../assets/figma/icon-key-primary.svg');
const ICON_SHIELD_MODAL = require('../../assets/figma/icon-shield-modal.svg');

/**
 * Modal Verifikasi Pengawas (Figma 07a • Input kode pengawas & 07b • Akses diberikan)
 */
export default function ExitModal({
  visible,
  isOnline,
  examContext,
  onClose,
  onUnlockSuccess,
  onBeforeExitApp,
  onOpenSettings,
}) {
  const [code, setCode] = useState('');
  const [loading, setLoading] = useState(false);
  const [errorMsg, setErrorMsg] = useState('');
  const [verifiedInfo, setVerifiedInfo] = useState(null);

  useEffect(() => {
    if (!visible) {
      setCode('');
      setErrorMsg('');
      setLoading(false);
      setVerifiedInfo(null);
    }
  }, [visible]);

  const handleVerify = async () => {
    if (!code.trim()) {
      setErrorMsg('Masukkan kode pengawas terlebih dahulu.');
      return;
    }

    setLoading(true);
    setErrorMsg('');

    try {
      const result = await validateExitCode({
        code: code.trim(),
        isOnline,
        examContext,
      });

      if (result.valid) {
        setVerifiedInfo(result);
        onUnlockSuccess?.();
      } else {
        setErrorMsg(result.message || 'Kode tidak valid.');
      }
    } catch {
      setErrorMsg('Terjadi kesalahan saat memverifikasi kode.');
    } finally {
      setLoading(false);
    }
  };

  const handleExitApp = async () => {
    if (typeof onBeforeExitApp === 'function') {
      await onBeforeExitApp();
    }
    onClose?.();
    if (Platform.OS === 'android') {
      BackHandler.exitApp();
    }
  };

  const handleOpenSettings = () => {
    onClose?.();
    onOpenSettings?.();
  };

  return (
    <Modal
      visible={visible}
      transparent={true}
      animationType="fade"
      onRequestClose={onClose}
    >
      <KeyboardAvoidingView
        style={styles.backdrop}
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        {!verifiedInfo ? (
          /* State 07a: Input Kode Pengawas */
          <View style={styles.card}>
            <Image source={ICON_KEY_PRIMARY} style={styles.keyIcon} contentFit="contain" />

            <Text style={styles.title}>Verifikasi Pengawas</Text>
            <Text style={styles.subtitle}>
              Masukkan kode harian, token, atau kode master darurat dari pengawas ujian.
            </Text>

            <View style={[styles.modeBadge, isOnline ? styles.modeOnline : styles.modeOffline]}>
              <Text style={[styles.modeBadgeText, isOnline ? styles.modeOnlineText : styles.modeOfflineText]}>
                ● {isOnline ? 'Mode Online' : 'Mode Offline'}
              </Text>
            </View>

            <Text style={styles.fieldLabel}>KODE PENGAWAS</Text>
            <TextInput
              style={styles.input}
              placeholder="Masukkan kode pengawas..."
              placeholderTextColor={COLORS.muted}
              value={code}
              onChangeText={(val) => {
                setCode(val);
                if (errorMsg) setErrorMsg('');
              }}
              autoCapitalize="characters"
              autoCorrect={false}
              editable={!loading}
              onSubmitEditing={handleVerify}
            />

            {errorMsg ? (
              <Text style={styles.errorText}>{errorMsg}</Text>
            ) : (
              <Text style={styles.helperText}>Kode hanya boleh diisi oleh pengawas.</Text>
            )}

            <View style={styles.actions}>
              <TouchableOpacity
                style={styles.cancelBtn}
                activeOpacity={0.75}
                onPress={onClose}
                disabled={loading}
              >
                <Text style={styles.cancelBtnText}>Batal</Text>
              </TouchableOpacity>

              <TouchableOpacity
                style={styles.verifyBtn}
                activeOpacity={0.82}
                onPress={handleVerify}
                disabled={loading}
              >
                {loading ? (
                  <ActivityIndicator size="small" color="#ffffff" />
                ) : (
                  <Text style={styles.verifyBtnText}>Verifikasi Kode</Text>
                )}
              </TouchableOpacity>
            </View>
          </View>
        ) : (
          /* State 07b: Akses Pengawas Diberikan */
          <View style={styles.verifiedWrapper}>
            <View style={[styles.card, styles.cardCentered]}>
              <View style={styles.successIconSurface}>
                <Image source={ICON_SHIELD_MODAL} style={styles.shieldIcon} contentFit="contain" />
              </View>

              <Text style={styles.verifiedTitle}>{'Akses Pengawas\nDiberikan'}</Text>
              <Text style={styles.verifiedDesc}>
                {verifiedInfo.message || 'Terverifikasi. Pilih tindakan yang diperlukan.'}
              </Text>

              <TouchableOpacity
                style={styles.settingsBtn}
                activeOpacity={0.82}
                onPress={handleOpenSettings}
              >
                <Text style={styles.primaryBtnText}>Buka Pengaturan &amp; Diagnostik</Text>
              </TouchableOpacity>

              <TouchableOpacity
                style={styles.exitAppBtn}
                activeOpacity={0.82}
                onPress={handleExitApp}
              >
                <Text style={styles.primaryBtnText}>Keluar dari Aplikasi</Text>
              </TouchableOpacity>

              <TouchableOpacity
                style={styles.continueBtn}
                activeOpacity={0.75}
                onPress={onClose}
              >
                <Text style={styles.continueBtnText}>Tutup Dialog</Text>
              </TouchableOpacity>
            </View>

            <Text style={styles.outsideHint}>
              Keluar akan melepas sematan layar dengan aman.
            </Text>
          </View>
        )}
      </KeyboardAvoidingView>
    </Modal>
  );
}

const styles = StyleSheet.create({
  backdrop: {
    flex: 1,
    backgroundColor: COLORS.scrim,
    justifyContent: 'center',
    alignItems: 'center',
    padding: 20,
  },
  verifiedWrapper: {
    width: '100%',
    maxWidth: 340,
    alignItems: 'center',
  },
  card: {
    width: '100%',
    maxWidth: 340,
    backgroundColor: COLORS.surface,
    borderRadius: 20,
    paddingHorizontal: 20,
    paddingVertical: 24,
  },
  cardCentered: {
    alignItems: 'center',
  },
  keyIcon: {
    width: 32,
    height: 32,
    marginBottom: 18,
  },
  title: {
    color: COLORS.ink,
    fontSize: 22,
    fontWeight: '800',
    marginBottom: 8,
  },
  subtitle: {
    color: COLORS.muted,
    fontSize: 12.5,
    lineHeight: 18,
    marginBottom: 16,
  },
  modeBadge: {
    alignSelf: 'flex-start',
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 7,
    marginBottom: 18,
  },
  modeOnline: {
    backgroundColor: COLORS.successSoft,
  },
  modeOffline: {
    backgroundColor: COLORS.warningSoft,
  },
  modeBadgeText: {
    fontSize: 10.5,
    fontWeight: '700',
  },
  modeOnlineText: {
    color: COLORS.success,
  },
  modeOfflineText: {
    color: COLORS.warning,
  },
  fieldLabel: {
    color: COLORS.muted,
    fontSize: 10,
    fontWeight: '700',
    letterSpacing: 0.5,
    marginBottom: 8,
  },
  input: {
    height: 52,
    backgroundColor: COLORS.surface,
    borderWidth: 1,
    borderColor: COLORS.border,
    borderRadius: 10,
    color: COLORS.ink,
    fontSize: 14,
    fontWeight: '600',
    paddingHorizontal: 14,
    marginBottom: 8,
  },
  helperText: {
    color: COLORS.muted,
    fontSize: 10.5,
    marginBottom: 20,
  },
  errorText: {
    color: COLORS.danger,
    fontSize: 11.5,
    fontWeight: '600',
    marginBottom: 20,
  },
  actions: {
    flexDirection: 'row',
    gap: 10,
  },
  cancelBtn: {
    flex: 1,
    height: 48,
    backgroundColor: COLORS.surface,
    borderWidth: 1,
    borderColor: COLORS.border,
    borderRadius: 10,
    alignItems: 'center',
    justifyContent: 'center',
  },
  cancelBtnText: {
    color: COLORS.ink,
    fontWeight: '600',
    fontSize: 12.5,
  },
  verifyBtn: {
    flex: 1.75,
    height: 48,
    backgroundColor: COLORS.primary,
    borderRadius: 10,
    alignItems: 'center',
    justifyContent: 'center',
  },
  verifyBtnText: {
    color: '#ffffff',
    fontWeight: '600',
    fontSize: 12.5,
  },
  successIconSurface: {
    width: 68,
    height: 68,
    borderRadius: 20,
    backgroundColor: COLORS.successSoft,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 18,
  },
  shieldIcon: {
    width: 36,
    height: 36,
  },
  verifiedTitle: {
    color: COLORS.success,
    fontSize: 23,
    fontWeight: '800',
    lineHeight: 30,
    textAlign: 'center',
    marginBottom: 10,
  },
  verifiedDesc: {
    color: COLORS.muted,
    fontSize: 12.5,
    lineHeight: 18,
    textAlign: 'center',
    marginBottom: 22,
  },
  settingsBtn: {
    width: '100%',
    height: 48,
    backgroundColor: COLORS.primary,
    borderRadius: 10,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 10,
  },
  exitAppBtn: {
    width: '100%',
    height: 48,
    backgroundColor: COLORS.danger,
    borderRadius: 10,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 10,
  },
  primaryBtnText: {
    color: '#ffffff',
    fontWeight: '600',
    fontSize: 12.5,
  },
  continueBtn: {
    width: '100%',
    height: 48,
    backgroundColor: COLORS.surface,
    borderWidth: 1,
    borderColor: COLORS.border,
    borderRadius: 10,
    alignItems: 'center',
    justifyContent: 'center',
  },
  continueBtnText: {
    color: COLORS.ink,
    fontWeight: '600',
    fontSize: 12.5,
  },
  outsideHint: {
    color: '#e2e8f0',
    fontSize: 10.5,
    marginTop: 14,
    textAlign: 'center',
  },
});
