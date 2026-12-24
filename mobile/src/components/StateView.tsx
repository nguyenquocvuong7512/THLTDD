import React from 'react';
import { ActivityIndicator, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { COLORS, RADIUS, SPACING } from '../constants/theme';

interface StateViewProps {
  type: 'loading' | 'empty' | 'error';
  message?: string;
  onRetry?: () => void;
}

export const StateView: React.FC<StateViewProps> = ({ type, message, onRetry }) => {
  if (type === 'loading') {
    return (
      <View style={styles.container}>
        <ActivityIndicator size="large" color={COLORS.primary} />
        <Text style={styles.text}>{message || 'Đang tải dữ liệu từ tiệm sách...'}</Text>
      </View>
    );
  }

  const isError = type === 'error';

  return (
    <View style={styles.container}>
      <View style={[styles.iconBox, isError ? styles.errorIconBox : styles.emptyIconBox]}>
        <Ionicons
          name={isError ? 'alert-circle-outline' : 'book-outline'}
          size={32}
          color={isError ? COLORS.errorText : COLORS.primaryHover}
        />
      </View>
      <Text style={styles.title}>{isError ? 'Ôi, có chút trục trặc!' : 'Kệ sách đang trống'}</Text>
      <Text style={styles.text}>
        {message || (isError ? 'Không thể kết nối tới máy chủ.' : 'Chưa có dữ liệu phù hợp.')}
      </Text>
      {onRetry ? (
        <TouchableOpacity style={styles.retryBtn} onPress={onRetry} activeOpacity={0.85}>
          <Text style={styles.retryText}>Thử lại</Text>
        </TouchableOpacity>
      ) : null}
    </View>
  );
};

const styles = StyleSheet.create({
  container: {
    paddingVertical: SPACING.xxxl,
    paddingHorizontal: SPACING.xl,
    alignItems: 'center',
    justifyContent: 'center',
  },
  iconBox: {
    width: 64,
    height: 64,
    borderRadius: RADIUS.xl,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: SPACING.md,
  },
  emptyIconBox: {
    backgroundColor: COLORS.primaryLight,
    borderWidth: 1,
    borderColor: COLORS.primarySoft,
  },
  errorIconBox: {
    backgroundColor: COLORS.errorBg,
    borderWidth: 1,
    borderColor: COLORS.errorBorder,
  },
  title: {
    fontSize: 16,
    fontWeight: '700',
    color: COLORS.indigo,
    marginBottom: 4,
  },
  text: {
    fontSize: 13,
    color: COLORS.indigoMuted,
    textAlign: 'center',
    marginTop: SPACING.sm,
    lineHeight: 19,
  },
  retryBtn: {
    marginTop: SPACING.lg,
    backgroundColor: COLORS.primary,
    paddingHorizontal: SPACING.xl,
    paddingVertical: SPACING.sm + 2,
    borderRadius: RADIUS.full,
  },
  retryText: {
    color: COLORS.white,
    fontSize: 13,
    fontWeight: '700',
  },
});
