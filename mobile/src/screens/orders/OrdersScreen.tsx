import React, { useCallback, useState } from 'react';
import {
  FlatList,
  RefreshControl,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { StateView } from '../../components/StateView';
import { COLORS, RADIUS, SHADOWS, SPACING } from '../../constants/theme';
import { useAuth } from '../../contexts/AuthContext';
import { RootStackParamList } from '../../navigation/types';
import { extractErrorMessage } from '../../services/api';
import { orderService } from '../../services/orderService';
import { Order } from '../../types/api';

type NavProp = NativeStackNavigationProp<RootStackParamList>;

const STATUS_LABEL: Record<string, string> = {
  PENDING: 'Chờ xác nhận',
  CONFIRMED: 'Đã xác nhận',
  SHIPPING: 'Đang giao',
  COMPLETED: 'Hoàn thành',
  CANCELLED: 'Đã hủy',
};

export const OrdersScreen: React.FC = () => {
  const navigation = useNavigation<NavProp>();
  const { user } = useAuth();
  const [tab, setTab] = useState<'BUY' | 'SELL'>('BUY');
  const [orders, setOrders] = useState<Order[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const loadOrders = useCallback(async (isRefresh = false) => {
    if (isRefresh) setRefreshing(true);
    else setLoading(true);
    setError(null);

    try {
      const res = await orderService.getOrders(1, 50);
      if (res.success) {
        setOrders(res.data?.data || []);
      }
    } catch (err) {
      setError(extractErrorMessage(err, 'Không thể tải danh sách đơn hàng.'));
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useFocusEffect(
    useCallback(() => {
      loadOrders();
    }, [loadOrders])
  );

  const filtered = orders.filter((o) =>
    tab === 'BUY' ? o.buyer_id === user?.id : o.seller_id === user?.id
  );

  if (loading && orders.length === 0) {
    return <StateView type="loading" />;
  }

  if (error && orders.length === 0) {
    return <StateView type="error" message={error} onRetry={() => loadOrders()} />;
  }

  return (
    <View style={styles.container}>
      <View style={styles.tabRow}>
        <TouchableOpacity
          style={[styles.tabBtn, tab === 'BUY' && styles.tabBtnActive]}
          onPress={() => setTab('BUY')}
        >
          <Text style={[styles.tabText, tab === 'BUY' && styles.tabTextActive]}>
            Đơn đã mua
          </Text>
        </TouchableOpacity>
        <TouchableOpacity
          style={[styles.tabBtn, tab === 'SELL' && styles.tabBtnActive]}
          onPress={() => setTab('SELL')}
        >
          <Text style={[styles.tabText, tab === 'SELL' && styles.tabTextActive]}>
            Đơn nhận được
          </Text>
        </TouchableOpacity>
      </View>

      <FlatList
        data={filtered}
        keyExtractor={(item) => String(item.id)}
        contentContainerStyle={styles.listContent}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={() => loadOrders(true)}
            tintColor={COLORS.primary}
          />
        }
        renderItem={({ item }) => {
          const firstBook = item.items?.[0]?.book;
          const isCancelled = item.order_status === 'CANCELLED';
          const isCompleted = item.order_status === 'COMPLETED';
          return (
            <TouchableOpacity
              style={styles.card}
              activeOpacity={0.85}
              onPress={() => navigation.navigate('OrderDetail', { orderId: item.id })}
            >
              <View style={styles.cardTop}>
                <Text style={styles.code}>#{item.order_code}</Text>
                <View
                  style={[
                    styles.badge,
                    isCancelled
                      ? styles.badgeError
                      : isCompleted
                      ? styles.badgeSuccess
                      : styles.badgeDefault,
                  ]}
                >
                  <Text
                    style={[
                      styles.badgeText,
                      isCancelled
                        ? styles.badgeTextError
                        : isCompleted
                        ? styles.badgeTextSuccess
                        : styles.badgeTextDefault,
                    ]}
                  >
                    {STATUS_LABEL[item.order_status] || item.order_status}
                  </Text>
                </View>
              </View>

              <Text style={styles.bookTitle} numberOfLines={1}>
                {firstBook?.title || 'Đơn hàng sách'}
              </Text>
              <Text style={styles.partner}>
                {tab === 'BUY'
                  ? `Người bán: ${item.seller?.full_name || 'N/A'}`
                  : `Người mua: ${item.buyer?.full_name || 'N/A'}`}
              </Text>

              <View style={styles.cardBottom}>
                <Text style={styles.amount}>
                  {Number(item.total_amount ?? item.final_amount ?? 0).toLocaleString('vi-VN')} đ
                </Text>
                <Text style={styles.detailLink}>Xem chi tiết →</Text>
              </View>
            </TouchableOpacity>
          );
        }}
        ListEmptyComponent={
          <StateView
            type="empty"
            message={
              tab === 'BUY'
                ? 'Bạn chưa có đơn mua nào.'
                : 'Bạn chưa có đơn bán nào.'
            }
          />
        }
      />
    </View>
  );
};

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },
  tabRow: {
    flexDirection: 'row',
    padding: SPACING.md,
    gap: SPACING.sm,
    backgroundColor: COLORS.surface,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.border,
  },
  tabBtn: {
    flex: 1,
    paddingVertical: 10,
    borderRadius: RADIUS.lg,
    alignItems: 'center',
    backgroundColor: COLORS.surfaceWarm,
  },
  tabBtnActive: { backgroundColor: COLORS.primaryHover },
  tabText: { fontSize: 13, fontWeight: '700', color: COLORS.indigoMuted },
  tabTextActive: { color: COLORS.white },
  listContent: { padding: SPACING.lg, paddingBottom: SPACING.xxxl },
  card: {
    backgroundColor: COLORS.surface,
    borderRadius: RADIUS.lg,
    padding: SPACING.md,
    borderWidth: 1,
    borderColor: COLORS.border,
    marginBottom: SPACING.md,
    ...SHADOWS.soft,
  },
  cardTop: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  code: { fontSize: 13, fontWeight: '800', color: COLORS.indigo },
  badge: {
    paddingHorizontal: SPACING.sm,
    paddingVertical: 4,
    borderRadius: RADIUS.full,
  },
  badgeDefault: { backgroundColor: COLORS.surfaceWarm },
  badgeSuccess: { backgroundColor: COLORS.successBg },
  badgeError: { backgroundColor: COLORS.errorBg },
  badgeText: { fontSize: 11, fontWeight: '700' },
  badgeTextDefault: { color: COLORS.indigoMuted },
  badgeTextSuccess: { color: COLORS.successText },
  badgeTextError: { color: COLORS.errorText },
  bookTitle: {
    fontSize: 15,
    fontWeight: '700',
    color: COLORS.indigo,
    marginTop: SPACING.xs,
  },
  partner: { fontSize: 12, color: COLORS.indigoMuted, marginTop: 2 },
  cardBottom: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginTop: SPACING.sm,
    paddingTop: SPACING.sm,
    borderTopWidth: 1,
    borderTopColor: COLORS.border,
  },
  amount: { fontSize: 15, fontWeight: '800', color: COLORS.primaryHover },
  detailLink: { fontSize: 12, fontWeight: '700', color: COLORS.indigoMuted },
});
