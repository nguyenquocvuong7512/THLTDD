import React from 'react';
import { ActivityIndicator, StyleSheet, Text, View } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { COLORS, RADIUS, SPACING } from '../constants/theme';

export const SplashScreen: React.FC = () => {
  return (
    <View style={styles.container}>
      <View style={styles.sakuraOrbTop} />
      <View style={styles.sakuraOrbBottom} />

      <View style={styles.logoCard}>
        <Ionicons name="book-outline" size={44} color={COLORS.primaryHover} />
      </View>

      <Text style={styles.brand}>BookSwap</Text>
      <Text style={styles.tagline}>Tiệm sách nhỏ mang phong vị Nhật Bản</Text>

      <ActivityIndicator size="small" color={COLORS.primary} style={styles.loader} />
    </View>
  );
};

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: COLORS.background,
    alignItems: 'center',
    justifyContent: 'center',
    padding: SPACING.xl,
  },
  sakuraOrbTop: {
    position: 'absolute',
    top: -60,
    right: -60,
    width: 220,
    height: 220,
    borderRadius: 110,
    backgroundColor: COLORS.primarySoft,
    opacity: 0.45,
  },
  sakuraOrbBottom: {
    position: 'absolute',
    bottom: -80,
    left: -60,
    width: 240,
    height: 240,
    borderRadius: 120,
    backgroundColor: COLORS.successBg,
    opacity: 0.6,
  },
  logoCard: {
    width: 88,
    height: 88,
    borderRadius: RADIUS.xxl,
    backgroundColor: COLORS.surface,
    borderWidth: 2,
    borderColor: COLORS.primarySoft,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: SPACING.lg,
  },
  brand: {
    fontSize: 30,
    fontWeight: '800',
    color: COLORS.indigo,
    letterSpacing: -0.5,
  },
  tagline: {
    fontSize: 14,
    color: COLORS.indigoMuted,
    marginTop: SPACING.xs,
  },
  loader: {
    marginTop: SPACING.xxl,
  },
});
