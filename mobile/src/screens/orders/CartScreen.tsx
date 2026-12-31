import React, { useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  FlatList,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { Image } from 'expo-image';
import { Ionicons } from '@expo/vector-icons';
import { useNavigation } from '@react-navigation/native';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { StateView } from '../../components/StateView';
import { resolveImageUrl } from '../../constants/config';
import { COLORS, RADIUS, SHADOWS, SPACING } from '../../constants/theme';
import { useCart } from '../../contexts/CartContext';
import { useToast } from '../../contexts/ToastContext';
import { RootStackParamList } from '../../navigation/types';
import { extractErrorMessage } from '../../services/api';
import { orderService } from '../../services/orderService';

export const CartScreen: React.FC = () => {
  const navigation = useNavigation<NativeStackNavigationProp<RootStackParamList>>();
  const { items, totalPrice, updateQuantity, removeFromCart, clearCart } = useCart();
  const { showToast } = useToast();
  const [submitting, setSubmitting] = useState(false);

  const handleCheckout = async () => {
    if (items.length === 0) return;
    setSubmitting(true);
    try {
      for (const item of items) {
        await orderService.createOrder({
          book_id: item.book.id,
          quantity: item.quantity,
          payment_method: 'COD',
        });
      }
      clearCart();
      showToast('Đặt hàng thành công! Các đơn hàng của bạn đã được tạo.', 'success');
      navigation.navigate('Orders');
    } catch (err) {
      showToast(extractErrorMessage(err, 'Không thể đặt hàng.'), 'error');
    } finally {
      setSubmitting(false);
    }
  };

  if (items.length === 0) {
    return (
      <StateView
        type="empty"
        message="Giỏ hàng của bạn đang trống."
      />
    );
  }

  return (
    <View style={styles.container}>
      <FlatList
        data={items}
        keyExtractor={(item) => String(item.book.id)}
        contentContainerStyle={styles.list}
        renderItem={({ item }) => {
          const thumb = resolveImageUrl(item.book.primary_image?.image_url);
          return (
            <View style={styles.card}>
              {thumb ? (
                <Image source={{ uri: thumb }} style={styles.thumb} contentFit="cover" />
              ) : (
                <View style={[styles.thumb, styles.thumbPlaceholder]}>
                  <Ionicons name="book-outline" size={24} color={COLORS.indigoLight} />
                </View>
              )}
              <View style={styles.info}>
                <Text style={styles.title} numberOfLines={2}>
                  {item.book.title}
                </Text>
                <Text style={styles.price}>
                  {Number(item.book.price || 0).toLocaleString('vi-VN')} đ
                </Text>
                <View style={styles.qtyRow}>
                  <TouchableOpacity
                    style={styles.qtyBtn}
                    onPress={() => updateQuantity(item.book.id, item.quantity - 1)}
                  >
                    <Ionicons name="remove" size={16} color={COLORS.indigo} />
                  </TouchableOpacity>
                  <Text style={styles.qtyText}>{item.quantity}</Text>
                  <TouchableOpacity
                    style={styles.qtyBtn}
                    onPress={() => updateQuantity(item.book.id, item.quantity + 1)}
                  >
                    <Ionicons name="add" size={16} color={COLORS.indigo} />
                  </TouchableOpacity>
                </View>
              </View>
              <TouchableOpacity
                style={styles.removeBtn}
                onPress={() => removeFromCart(item.book.id)}
              >
                <Ionicons name="trash-outline" size={20} color={COLORS.errorText} />
              </TouchableOpacity>
            </View>
          );
        }}
      />

      <View style={styles.footer}>
        <View style={styles.totalRow}>
          <Text style={styles.totalLabel}>Tổng tiền hàng:</Text>
          <Text style={styles.totalValue}>{totalPrice.toLocaleString('vi-VN')} đ</Text>
        </View>
        <TouchableOpacity
          style={styles.checkoutBtn}
          onPress={() => navigation.navigate('Checkout')}
        >
          <Text style={styles.checkoutText}>Tiến hành thanh toán</Text>
        </TouchableOpacity>
      </View>
    </View>
  );
};

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },
  list: { padding: SPACING.lg, gap: SPACING.md },
  card: {
    flexDirection: 'row',
    backgroundColor: COLORS.surface,
    borderRadius: RADIUS.lg,
    padding: SPACING.md,
    gap: SPACING.md,
    alignItems: 'center',
    ...SHADOWS.sm,
  },
  thumb: { width: 64, height: 86, borderRadius: RADIUS.sm, backgroundColor: COLORS.surfaceWarm },
  thumbPlaceholder: { justifyContent: 'center', alignItems: 'center' },
  info: { flex: 1 },
  title: { fontSize: 14, fontWeight: '700', color: COLORS.indigo },
  price: { fontSize: 14, fontWeight: '800', color: COLORS.primaryHover, marginTop: 4 },
  qtyRow: { flexDirection: 'row', alignItems: 'center', gap: SPACING.sm, marginTop: 8 },
  qtyBtn: {
    width: 28,
    height: 28,
    borderRadius: RADIUS.sm,
    backgroundColor: COLORS.surfaceWarm,
    justifyContent: 'center',
    alignItems: 'center',
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  qtyText: { fontSize: 14, fontWeight: '700', color: COLORS.indigo, minWidth: 20, textAlign: 'center' },
  removeBtn: { padding: SPACING.xs },
  footer: {
    backgroundColor: COLORS.surface,
    padding: SPACING.lg,
    borderTopWidth: 1,
    borderTopColor: COLORS.border,
  },
  totalRow: { flexDirection: 'row', justifyContent: 'space-between', marginBottom: SPACING.md },
  totalLabel: { fontSize: 14, fontWeight: '700', color: COLORS.indigoMuted },
  totalValue: { fontSize: 18, fontWeight: '800', color: COLORS.primaryHover },
  checkoutBtn: {
    backgroundColor: COLORS.primaryHover,
    borderRadius: RADIUS.lg,
    paddingVertical: 14,
    alignItems: 'center',
  },
  checkoutText: { color: COLORS.white, fontSize: 15, fontWeight: '800' },
});
