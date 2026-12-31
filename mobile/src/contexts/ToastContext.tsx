import React, { createContext, useCallback, useContext, useRef, useState } from 'react';
import { Animated, Modal, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { COLORS, RADIUS, SHADOWS, SPACING } from '../constants/theme';

export type ToastType = 'success' | 'error' | 'info';

interface ToastState {
  visible: boolean;
  message: string;
  type: ToastType;
}

export interface ConfirmOptions {
  title: string;
  message: string;
  confirmText?: string;
  cancelText?: string;
  destructive?: boolean;
  onConfirm: () => void | Promise<void>;
}

interface ToastContextValue {
  showToast: (message: string, type?: ToastType) => void;
  showConfirm: (options: ConfirmOptions) => void;
}

const ToastContext = createContext<ToastContextValue | undefined>(undefined);

export const ToastProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const insets = useSafeAreaInsets();
  const [toast, setToast] = useState<ToastState>({
    visible: false,
    message: '',
    type: 'success',
  });
  const [confirmState, setConfirmState] = useState<(ConfirmOptions & { visible: boolean }) | null>(null);
  const translateY = useRef(new Animated.Value(-100)).current;
  const opacity = useRef(new Animated.Value(0)).current;
  const timerRef = useRef<ReturnType<typeof setTimeout> | null>(null);

  const hideToast = useCallback(() => {
    Animated.parallel([
      Animated.timing(translateY, {
        toValue: -100,
        duration: 220,
        useNativeDriver: true,
      }),
      Animated.timing(opacity, {
        toValue: 0,
        duration: 220,
        useNativeDriver: true,
      }),
    ]).start(() => {
      setToast((prev) => ({ ...prev, visible: false }));
    });
  }, [opacity, translateY]);

  const showToast = useCallback(
    (message: string, type: ToastType = 'success') => {
      if (timerRef.current) {
        clearTimeout(timerRef.current);
      }
      setToast({ visible: true, message, type });
      translateY.setValue(-80);
      opacity.setValue(0);

      Animated.parallel([
        Animated.spring(translateY, {
          toValue: 0,
          useNativeDriver: true,
          friction: 7,
          tension: 65,
        }),
        Animated.timing(opacity, {
          toValue: 1,
          duration: 200,
          useNativeDriver: true,
        }),
      ]).start();

      timerRef.current = setTimeout(() => {
        hideToast();
      }, 3000);
    },
    [hideToast, opacity, translateY]
  );

  const showConfirm = useCallback((options: ConfirmOptions) => {
    setConfirmState({ ...options, visible: true });
  }, []);

  const palette =
    toast.type === 'error'
      ? { bg: COLORS.errorBg, border: COLORS.errorText, text: COLORS.errorText, icon: 'alert-circle' as const }
      : toast.type === 'info'
      ? { bg: COLORS.primaryLight, border: COLORS.primaryHover, text: COLORS.primaryHover, icon: 'information-circle' as const }
      : { bg: COLORS.successBg, border: COLORS.successText, text: COLORS.successText, icon: 'checkmark-circle' as const };

  return (
    <ToastContext.Provider value={{ showToast, showConfirm }}>
      {children}
      {toast.visible ? (
        <Animated.View
          pointerEvents="box-none"
          style={[
            styles.wrapper,
            {
              top: Math.max(insets.top, 12) + 8,
              transform: [{ translateY }],
              opacity,
            },
          ]}
        >
          <TouchableOpacity
            activeOpacity={0.9}
            onPress={hideToast}
            style={[
              styles.toast,
              {
                backgroundColor: palette.bg,
                borderColor: palette.border,
              },
            ]}
          >
            <Ionicons name={palette.icon} size={20} color={palette.text} />
            <Text style={[styles.message, { color: palette.text }]} numberOfLines={3}>
              {toast.message}
            </Text>
            <Ionicons name="close" size={16} color={palette.text} />
          </TouchableOpacity>
        </Animated.View>
      ) : null}

      <Modal
        visible={Boolean(confirmState?.visible)}
        transparent
        animationType="fade"
        onRequestClose={() => setConfirmState(null)}
      >
        <View style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <Text style={styles.modalTitle}>{confirmState?.title}</Text>
            <Text style={styles.modalMessage}>{confirmState?.message}</Text>
            <View style={styles.modalActions}>
              <TouchableOpacity
                style={styles.modalCancelBtn}
                onPress={() => setConfirmState(null)}
              >
                <Text style={styles.modalCancelText}>
                  {confirmState?.cancelText || 'Hủy'}
                </Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={[
                  styles.modalConfirmBtn,
                  confirmState?.destructive && styles.modalDestructiveBtn,
                ]}
                onPress={() => {
                  const cb = confirmState?.onConfirm;
                  setConfirmState(null);
                  if (cb) cb();
                }}
              >
                <Text style={styles.modalConfirmText}>
                  {confirmState?.confirmText || 'Xác nhận'}
                </Text>
              </TouchableOpacity>
            </View>
          </View>
        </View>
      </Modal>
    </ToastContext.Provider>
  );
};

export const useToast = (): ToastContextValue => {
  const ctx = useContext(ToastContext);
  if (!ctx) {
    throw new Error('useToast must be used within a ToastProvider');
  }
  return ctx;
};

const styles = StyleSheet.create({
  wrapper: {
    position: 'absolute',
    top: 0,
    bottom: 0,
    left: SPACING.xl,
    right: SPACING.xl,
    zIndex: 9999,
    elevation: 20,
    justifyContent: 'center',
    alignItems: 'center',
  },
  toast: {
    width: '100%',
    maxWidth: 360,
    flexDirection: 'row',
    alignItems: 'center',
    gap: SPACING.sm,
    paddingHorizontal: SPACING.lg,
    paddingVertical: 14,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    ...SHADOWS.md,
  },
  message: {
    flex: 1,
    fontSize: 13,
    fontWeight: '700',
    lineHeight: 18,
  },
  modalBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(15, 23, 42, 0.45)',
    justifyContent: 'center',
    alignItems: 'center',
    padding: SPACING.xl,
  },
  modalCard: {
    width: '100%',
    maxWidth: 360,
    backgroundColor: COLORS.surface,
    borderRadius: RADIUS.xl,
    padding: SPACING.xl,
    borderWidth: 1,
    borderColor: COLORS.border,
    ...SHADOWS.md,
  },
  modalTitle: {
    fontSize: 17,
    fontWeight: '800',
    color: COLORS.indigo,
    marginBottom: SPACING.xs,
  },
  modalMessage: {
    fontSize: 14,
    color: COLORS.indigoMuted,
    lineHeight: 20,
    marginBottom: SPACING.lg,
  },
  modalActions: {
    flexDirection: 'row',
    gap: SPACING.sm,
    justifyContent: 'flex-end',
  },
  modalCancelBtn: {
    paddingHorizontal: SPACING.lg,
    paddingVertical: 10,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.surfaceWarm,
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  modalCancelText: {
    fontSize: 13,
    fontWeight: '700',
    color: COLORS.indigoMuted,
  },
  modalConfirmBtn: {
    paddingHorizontal: SPACING.lg,
    paddingVertical: 10,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.primaryHover,
  },
  modalDestructiveBtn: {
    backgroundColor: COLORS.errorText,
  },
  modalConfirmText: {
    fontSize: 13,
    fontWeight: '800',
    color: COLORS.white,
  },
});
