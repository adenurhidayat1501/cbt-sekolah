import React from 'react';
import { Modal, View, Text, TouchableOpacity, StyleSheet } from 'react-native';
import { Image } from 'expo-image';
import { COLORS } from '../theme/figmaTheme';

const ICON_ALERT_WARN = require('../../assets/figma/icon-alert-warn.svg');
const ICON_LOCK_DANGER = require('../../assets/figma/icon-lock-danger.svg');

/**
 * Modal Peringatan Pelanggaran Layar (Figma 06a • Peringatan 1-2/3 & 06b • Ujian Terkunci 3/3)
 */
export default function ViolationModal({
  visible,
  violationCount = 0,
  maxViolations = 3,
  onAcknowledge,
  onOpenExitModal,
}) {
  const isLimitReached = violationCount >= maxViolations;
  const remaining = Math.max(0, maxViolations - violationCount);

  return (
    <Modal visible={visible} transparent={true} animationType="fade" onRequestClose={() => {}}>
      <View style={styles.backdrop}>
        <View style={[styles.card, isLimitReached ? styles.cardLocked : styles.cardWarning]}>
          <View style={[styles.iconSurface, isLimitReached ? styles.iconSurfaceLocked : styles.iconSurfaceWarn]}>
            <Image
              source={isLimitReached ? ICON_LOCK_DANGER : ICON_ALERT_WARN}
              style={styles.icon}
              contentFit="contain"
            />
          </View>

          <Text style={[styles.title, isLimitReached && styles.titleLocked]}>
            {isLimitReached ? 'Ujian Terkunci!' : 'Peringatan Pelanggaran\nLayar'}
          </Text>

          {isLimitReached && (
            <Text style={styles.lockedSubBadge}>BATAS PELANGGARAN TERCAPAI</Text>
          )}

          <View style={[styles.counterBox, isLimitReached ? styles.counterBoxLocked : styles.counterBoxWarn]}>
            <Text style={[styles.counterValue, isLimitReached ? styles.counterValueLocked : styles.counterValueWarn]}>
              {violationCount} / {maxViolations}
            </Text>
          </View>

          {isLimitReached ? (
            <>
              <Text style={styles.message}>
                Batas toleransi pelanggaran telah tercapai. Panggil pengawas untuk membuka kunci.
              </Text>
              <TouchableOpacity
                style={styles.proctorBtn}
                activeOpacity={0.82}
                onPress={onOpenExitModal}
              >
                <Text style={styles.btnText}>Panggil Pengawas (Verifikasi Kode)</Text>
              </TouchableOpacity>
              <Text style={styles.footerDanger}>
                Hanya pengawas yang dapat melanjutkan ujian.
              </Text>
            </>
          ) : (
            <>
              <Text style={styles.message}>
                Tersisa {remaining} kesempatan lagi sebelum layar ujian dikunci otomatis.
              </Text>
              <TouchableOpacity
                style={styles.ackBtn}
                activeOpacity={0.82}
                onPress={onAcknowledge}
              >
                <Text style={styles.btnText}>Saya Mengerti &amp; Kembali ke Ujian</Text>
              </TouchableOpacity>
              <Text style={styles.footerMuted}>
                Tetap di aplikasi selama ujian berlangsung.
              </Text>
            </>
          )}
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
    padding: 20,
  },
  card: {
    width: '100%',
    maxWidth: 340,
    backgroundColor: COLORS.surface,
    borderRadius: 20,
    borderWidth: 1.5,
    paddingHorizontal: 20,
    paddingVertical: 24,
    alignItems: 'center',
  },
  cardWarning: {
    borderColor: COLORS.warningBorder,
  },
  cardLocked: {
    borderColor: COLORS.dangerBorder,
  },
  iconSurface: {
    width: 68,
    height: 68,
    borderRadius: 20,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 20,
  },
  iconSurfaceWarn: {
    backgroundColor: COLORS.warningSoft,
  },
  iconSurfaceLocked: {
    backgroundColor: COLORS.dangerSoft,
  },
  icon: {
    width: 36,
    height: 36,
  },
  title: {
    color: COLORS.ink,
    fontSize: 22,
    fontWeight: '800',
    lineHeight: 30,
    textAlign: 'center',
    marginBottom: 14,
  },
  titleLocked: {
    color: COLORS.danger,
    fontSize: 24,
    marginBottom: 4,
  },
  lockedSubBadge: {
    color: COLORS.danger,
    fontSize: 9.5,
    fontWeight: '700',
    letterSpacing: 0.6,
    marginBottom: 18,
    textAlign: 'center',
  },
  counterBox: {
    width: '100%',
    height: 78,
    borderRadius: 12,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 18,
  },
  counterBoxWarn: {
    backgroundColor: COLORS.warningSoft,
  },
  counterBoxLocked: {
    backgroundColor: COLORS.dangerSoft,
  },
  counterValue: {
    fontSize: 34,
    fontWeight: '800',
  },
  counterValueWarn: {
    color: COLORS.warning,
  },
  counterValueLocked: {
    color: COLORS.danger,
  },
  message: {
    color: COLORS.muted,
    fontSize: 13,
    lineHeight: 19,
    textAlign: 'center',
    marginBottom: 22,
  },
  ackBtn: {
    width: '100%',
    height: 48,
    backgroundColor: COLORS.primary,
    borderRadius: 10,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 14,
  },
  proctorBtn: {
    width: '100%',
    height: 48,
    backgroundColor: COLORS.danger,
    borderRadius: 10,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 14,
  },
  btnText: {
    color: '#ffffff',
    fontSize: 12.5,
    fontWeight: '600',
  },
  footerMuted: {
    color: COLORS.muted,
    fontSize: 10.5,
    textAlign: 'center',
  },
  footerDanger: {
    color: COLORS.danger,
    fontSize: 10.5,
    fontWeight: '500',
    textAlign: 'center',
  },
});
