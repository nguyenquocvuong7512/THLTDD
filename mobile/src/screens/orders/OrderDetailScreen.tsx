import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  ScrollView,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { RouteProp, useNavigation, useRoute } from '@react-navigation/native';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { StateView } from '../../components/StateView';
import { COLORS, RADIUS, SHADOWS, SPACING } from '../../constants/theme';
import { useAuth } from '../../contexts/AuthContext';
import { RootStackParamList } from '../../navigation/types';
import { extractErrorMessage } from '../../services/api';
import { orderService } from '../../services/orderService';
import { Order } from '../../types/api';

type RouteProps = RouteProp<RootStackParamList, 'OrderDetail'>;
type NavProp = NativeStackNavigationProp<RootStackParamList>;

const STATUS_LABEL: Record<string, string> = {
  PENDING: 'Chờ xác nhận',
  CONFIRMED: 'Đã xác nhận',
  SHIPPING: 'Đang giao hàng',
  COMPLETED: 'Hoàn thành',
  CANCELLED: 'Đã hủy',
};

export const OrderDetailScreen: React.FC = () => {
  const route = useRoute<RouteProps>();
  const navigation = useNavigation<NavProp>();
  const { user } = useAuth();
  const { orderId } = route.params;

  const [order, setOrder] = useState<Order | null>(null);
  const [loading, setLoading] = useState(true);
  const [cancelling, setCancelling] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const loadOrder = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const res = await orderService.getOrderDetail(orderId);
      if (res.success) {
        setOrder(res.data);
      }
    } catch (err) {
      setError(extractErrorMessage(err, 'Không thể tải chi tiết đơn hàng.'));
    } finally {
      setLoading(false);
    }
  }, [orderId]);

  useEffect(() => {
    loadOrder();
  }, [loadOrder]);

  const handleCancel = () => {
    if (!order) return;
    Alert.alert('Hủy đơn hàng', 'Bạn có chắc muốn hủy đơn hàng này?', [
      { text: 'Không', style: 'cancel' },
      {
        text: 'Hủy đơn',
        style: 'destructive',
        onPress: async () => {
          setCancelling(true);
          try {
            const res = await orderService.cancelOrder(order.id);
            if (res.success) {
              setOrder(res.data);
              Alert.alert('Thành công', 'Đã hủy đơn hàng.');
            }
          } catch (err) {
            Alert.alert('Lỗi', extractErrorMessage(err, 'Không thể hủy đơn hàng.'));
          } finally {
            setCancelling(false);
          }
        },
      },
    ]);
  };

  if (loading) {
    return <StateView type="loading" />;
  }

  if (error || !order) {
    return <StateView type="error" message={error || 'Không tìm thấy đơn hàng.'} onRetry={loadOrder} />;
  }

  const isBuyer = order.buyer_id === user?.id;
  const isSeller = order.seller_id === user?.id;
  const canCancel = isBuyer && order.order_status === 'PENDING';

  const nextSellerStatus: 'CONFIRMED' | 'SHIPPING' | 'COMPLETED' | null =
    order.order_status === 'PENDING'
      ? 'CONFIRMED'
      : order.order_status === 'CONFIRMED'
      ? 'SHIPPING'
      : order.order_status === 'SHIPPING'
      ? 'COMPLETED'
      : null;

  const sellerActionLabel =
    nextSellerStatus === 'CONFIRMED'
      ? 'Xác nhận đơn hàng'
      : nextSellerStatus === 'SHIPPING'
      ? 'Bắt đầu giao hàng'
      : nextSellerStatus === 'COMPLETED'
      ? 'Hoàn thành đơn hàng'
      : null;

  const handleSellerUpdate = async () => {
    if (!nextSellerStatus) return;
    setCancelling(true);
    try {
      const res = await orderService.updateOrderStatus(order.id, nextSellerStatus);
      if (res.success && res.data) {
        setOrder(res.data);
        Alert.alert('Thành công', res.message || 'Đã cập nhật trạng thái đơn hàng.');
      }
    } catch (err) {
      Alert.alert('Lỗi', extractErrorMessage(err, 'Không thể cập nhật trạng thái đơn hàng.'));
    } finally {
      setCancelling(false);
    }
  };

  return (
    <ScrollView style={styles.container} contentContainerStyle={styles.content}>
      <View style={styles.card}>
        <View style={styles.rowBetween}>
          <Text style={styles.code}>Đơn #{order.order_code}</Text>
          <View style={styles.statusBadge}>
            <Text style={styles.statusText}>
              {STATUS_LABEL[order.order_status] || order.order_status}
            </Text>
          </View>
        </View>
        <Text style={styles.roleText}>
          Vai trò của bạn: {isBuyer ? 'Người mua' : 'Người bán'}
        </Text>
        <Text style={styles.metaText}>
          {isBuyer
            ? `Người bán: ${order.seller?.full_name || 'N/A'}`
            : `Người mua: ${order.buyer?.full_name || 'N/A'}`}
        </Text>
        <Text style={styles.metaText}>
          Thanh toán: {order.payment_method} ({order.payment_status})
        </Text>
        {order.note ? <Text style={styles.note}>Ghi chú: {order.note}</Text> : null}
      </View>

      <View style={styles.card}>
        <Text style={styles.sectionTitle}>Sản phẩm</Text>
        {(order.items || []).map((item) => (
          <TouchableOpacity
            key={item.id}
            style={styles.itemRow}
            onPress={() =>
              item.book_id && navigation.navigate('BookDetail', { bookId: item.book_id })
            }
          >
            <View style={{ flex: 1 }}>
              <Text style={styles.itemTitle}>{item.book?.title || `Sách #${item.book_id}`}</Text>
              <Text style={styles.itemSub}>
                Số lượng: {item.quantity} × {Number(item.unit_price).toLocaleString('vi-VN')} đ
              </Text>
            </View>
            <Text style={styles.itemPrice}>
              {Number(item.line_total ?? item.subtotal ?? 0).toLocaleString('vi-VN')} đ
            </Text>
          </TouchableOpacity>
        ))}

        <View style={styles.divider} />
        <View style={styles.rowBetween}>
          <Text style={styles.totalLabel}>Tổng thanh toán</Text>
          <Text style={styles.totalValue}>
            {Number(order.total_amount ?? order.final_amount ?? 0).toLocaleString('vi-VN')} đ
          </Text>
        </View>
      </View>

      {isSeller && nextSellerStatus && sellerActionLabel ? (
        <TouchableOpacity
          style={[styles.cancelBtn, { backgroundColor: COLORS.primaryHover, borderColor: COLORS.primaryHover, marginBottom: SPACING.md }]}
          onPress={handleSellerUpdate}
          disabled={cancelling}
        >
          {cancelling ? (
            <ActivityIndicator color={COLORS.white} />
          ) : (
            <Text style={[styles.cancelBtnText, { color: COLORS.white }]}>{sellerActionLabel}</Text>
          )}
        </TouchableOpacity>
      ) : null}

      {canCancel ? (
        <TouchableOpacity
          style={styles.cancelBtn}
          onPress={handleCancel}
          disabled={cancelling}
        >
          {cancelling ? (
            <ActivityIndicator color={COLORS.errorText} />
          ) : (
            <Text style={styles.cancelBtnText}>Hủy đơn hàng</Text>
          )}
        </TouchableOpacity>
      ) : null}
    </ScrollView>
  );
};

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },
  content: { padding: SPACING.lg, paddingBottom: SPACING.xxxl },
  card: {
    backgroundColor: COLORS.surface,
    borderRadius: RADIUS.xl,
    padding: SPACING.lg,
    borderWidth: 1,
    borderColor: COLORS.border,
    marginBottom: SPACING.md,
    ...SHADOWS.soft,
  },
  rowBetween: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  code: { fontSize: 16, fontWeight: '800', color: COLORS.indigo },
  statusBadge: {
    backgroundColor: COLORS.surfaceWarm,
    paddingHorizontal: SPACING.md,
    paddingVertical: 4,
    borderRadius: RADIUS.full,
  },
  statusText: { fontSize: 12, fontWeight: '700', color: COLORS.primaryHover },
  roleText: {
    fontSize: 13,
    fontWeight: '700',
    color: COLORS.indigo,
    marginTop: SPACING.sm,
  },
  metaText: { fontSize: 13, color: COLORS.indigoMuted, marginTop: 4 },
  note: {
    fontSize: 13,
    color: COLORS.indigo,
    backgroundColor: COLORS.surfaceSoft,
    padding: SPACING.sm,
    borderRadius: RADIUS.md,
    marginTop: SPACING.sm,
  },
  sectionTitle: {
    fontSize: 15,
    fontWeight: '800',
    color: COLORS.indigo,
    marginBottom: SPACING.sm,
  },
  itemRow: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingVertical: SPACING.sm,
    gap: SPACING.sm,
  },
  itemTitle: { fontSize: 14, fontWeight: '700', color: COLORS.indigo },
  itemSub: { fontSize: 12, color: COLORS.indigoMuted, marginTop: 2 },
  itemPrice: { fontSize: 14, fontWeight: '800', color: COLORS.primaryHover },
  divider: {
    height: 1,
    backgroundColor: COLORS.border,
    marginVertical: SPACING.md,
  },
  totalLabel: { fontSize: 14, fontWeight: '700', color: COLORS.indigo },
  totalValue: { fontSize: 17, fontWeight: '800', color: COLORS.primaryHover },
  cancelBtn: {
    backgroundColor: COLORS.errorBg,
    borderWidth: 1,
    borderColor: COLORS.errorBorder,
    borderRadius: RADIUS.lg,
    paddingVertical: 14,
    alignItems: 'center',
    marginTop: SPACING.sm,
  },
  cancelBtnText: { fontSize: 14, fontWeight: '800', color: COLORS.errorText },
});
