import React, { useEffect, useRef } from 'react';
import { View, Text, StyleSheet, Animated } from 'react-native';
import { Image } from 'expo-image';
import { APP_CONFIG } from '../config/constants';
import { COLORS } from '../theme/figmaTheme';

const LOGO_SEKOLAH = require('../../assets/figma/logo-sekolah.png');

/**
 * Layar Splash (Figma 00 • Splash)
 * Muncul singkat saat aplikasi dibuka sambil mengecek pembaruan OTA (expo-updates)
 * dan mengambil kebijakan versi server CBT.
 */
export default function SplashOverlay({ statusText = 'Menyiapkan ruang ujian aman...' }) {
  const progressAnim = useRef(new Animated.Value(0.35)).current;

  useEffect(() => {
    const loop = Animated.loop(
      Animated.sequence([
        Animated.timing(progressAnim, {
          toValue: 1,
          duration: 900,
          useNativeDriver: false,
        }),
        Animated.timing(progressAnim, {
          toValue: 0.35,
          duration: 900,
          useNativeDriver: false,
        }),
      ])
    );
    loop.start();
    return () => loop.stop();
  }, [progressAnim]);

  const progressWidth = progressAnim.interpolate({
    inputRange: [0, 1],
    outputRange: [24, 80],
  });

  return (
    <View style={styles.container}>
      <Text style={styles.schoolName}>SMP NEGERI SATU ATAP 2 CIPATUJAH</Text>

      <View style={styles.centerBlock}>
        <Image
          source={LOGO_SEKOLAH}
          style={styles.logo}
          contentFit="contain"
          accessibilityLabel="Logo SMP Negeri Satu Atap 2 Cipatujah"
        />
        <Text style={styles.brandPrimary}>SADUCI</Text>
        <Text style={styles.brandSecondary}>EXAMBRO</Text>
        <Text style={styles.tagline}>Fokus ujian. Raih masa depan.</Text>
      </View>

      <View style={styles.bottomBlock}>
        <View style={styles.progressTrack}>
          <Animated.View style={[styles.progressFill, { width: progressWidth }]} />
        </View>
        <Text style={styles.statusText}>{statusText}</Text>
        <Text style={styles.footerText}>
          SECURE EXAM BROWSER  •  v{APP_CONFIG.APP_VERSION}
        </Text>
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: COLORS.surface,
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingTop: 48,
    paddingBottom: 34,
    paddingHorizontal: 24,
  },
  schoolName: {
    color: COLORS.muted,
    fontSize: 10.5,
    fontWeight: '600',
    letterSpacing: 0.8,
    textAlign: 'center',
  },
  centerBlock: {
    alignItems: 'center',
  },
  logo: {
    width: 140,
    height: 140,
    marginBottom: 18,
  },
  brandPrimary: {
    color: COLORS.ink,
    fontSize: 36,
    fontWeight: '800',
    letterSpacing: 1.5,
    lineHeight: 42,
  },
  brandSecondary: {
    color: COLORS.primary,
    fontSize: 16,
    fontWeight: '700',
    letterSpacing: 3,
    marginTop: 2,
  },
  tagline: {
    color: COLORS.muted,
    fontSize: 13,
    marginTop: 18,
    textAlign: 'center',
  },
  bottomBlock: {
    alignItems: 'center',
    width: '100%',
  },
  progressTrack: {
    width: 80,
    height: 4,
    borderRadius: 2,
    backgroundColor: COLORS.primarySoft,
    overflow: 'hidden',
    marginBottom: 14,
  },
  progressFill: {
    height: 4,
    borderRadius: 2,
    backgroundColor: COLORS.primary,
  },
  statusText: {
    color: COLORS.muted,
    fontSize: 11.5,
    textAlign: 'center',
    marginBottom: 42,
  },
  footerText: {
    color: COLORS.muted,
    fontSize: 10,
    fontWeight: '500',
    letterSpacing: 0.6,
    textAlign: 'center',
  },
});
