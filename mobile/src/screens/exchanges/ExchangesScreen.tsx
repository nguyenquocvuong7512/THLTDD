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
import { exchangeService } from '../../services/exchangeService';
import { Exchange } from '../../types/api';

type NavProp = NativeStackNavigationProp<RootStackParamList>;

const STATUS_LABEL: Record<string, string> = {
  PENDING: 'Chờ phản hồi',
  ACCEPTED: 'Đã chấp nhận',
  REJECTED: 'Đã từ chối',
  CANCELLED: 'Đã hủy',
  COMPLETED: 'Hoàn thành',
};

export const ExchangesScreen: React.FC = () => {
  const navigation = useNavigation<NavProp>();
  const { user } = useAuth();
  const [tab, setTab] = useState<'SENT' | 'RECEIVED'>('SENT');
  const [exchanges, setExchanges] = useState<Exchange[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const loadExchanges = useCallback(async (isRefresh = false) => {
    if (isRefresh) setRefreshing(true);
    else setLoading(true);
    setError(null);

    try {
      const res = await exchangeService.getExchanges(1, 50);
      if (res.success) {
        setExchanges(res.data?.data || []);
      }
    } catch (err) {
      setError(extractErrorMessage(err, 'Không thể tải danh sách trao đổi.'));
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useFocusEffect(
    useCallback(() => {
      loadExchanges();
    }, [loadExchanges])
  );

  const filtered = exchanges.filter((e) =>
    tab === 'SENT' ? e.requester_id === user?.id : e.receiver_id === user?.id
  );

  if (loading && exchanges.length === 0) {
    return <StateView type="loading" />;
  }

  if (error && exchanges.length === 0) {
    return <StateView type="error" message={error} onRetry={() => loadExchanges()} />;
  }

  return (
    <View style={styles.container}>
      <View style={styles.tabRow}>
        <TouchableOpacity
          style={[styles.tabBtn, tab === 'SENT' && styles.tabBtnActive]}
          onPress={() => setTab('SENT')}
        >
          <Text style={[styles.tabText, tab === 'SENT' && styles.tabTextActive]}>
            Đã gửi
          </Text>
        </TouchableOpacity>
        <TouchableOpacity
          style={[styles.tabBtn, tab === 'RECEIVED' && styles.tabBtnActive]}
          onPress={() => setTab('RECEIVED')}
        >
          <Text style={[styles.tabText, tab === 'RECEIVED' && styles.tabTextActive]}>
            Nhận được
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
            onRefresh={() => loadExchanges(true)}
            tintColor={COLORS.primary}
          />
        }
        renderItem={({ item }) => {
          const offered = item.items?.find((i) => i.role === 'OFFERED')?.book;
          const requested = item.items?.find((i) => i.role === 'REQUESTED')?.book;
          return (
            <TouchableOpacity
              style={styles.card}
              activeOpacity={0.85}
              onPress={() => navigation.navigate('ExchangeDetail', { exchangeId: item.id })}
            >
              <View style={styles.cardTop}>
                <Text style={styles.code}>#{item.exchange_code}</Text>
                <View style={styles.badge}>
                  <Text style={styles.badgeText}>
                    {STATUS_LABEL[item.status] || item.status}
                  </Text>
                </View>
              </View>

              <Text style={styles.bookLine} numberOfLines={1}>
                Đề nghị: {offered?.title || 'Sách của bạn'}
              </Text>
              <Text style={styles.bookLine} numberOfLines={1}>
                Đổi lấy: {requested?.title || 'Sách muốn đổi'}
              </Text>
              <Text style={styles.partner}>
                {tab === 'SENT'
                  ? `Người nhận: ${item.receiver?.full_name || 'N/A'}`
                  : `Người gửi: ${item.requester?.full_name || 'N/A'}`}
              </Text>
            </TouchableOpacity>
          );
        }}
        ListEmptyComponent={
          <StateView
            type="empty"
            message={
              tab === 'SENT'
                ? 'Chưa có yêu cầu trao đổi đã gửi.'
                : 'Chưa có yêu cầu trao đổi nào nhận được.'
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
    marginBottom: SPACING.xs,
  },
  code: { fontSize: 13, fontWeight: '800', color: COLORS.indigo },
  badge: {
    backgroundColor: COLORS.purpleBg,
    paddingHorizontal: SPACING.sm,
    paddingVertical: 4,
    borderRadius: RADIUS.full,
  },
  badgeText: { fontSize: 11, fontWeight: '700', color: COLORS.purpleText },
  bookLine: { fontSize: 14, fontWeight: '700', color: COLORS.indigo, marginTop: 2 },
  partner: { fontSize: 12, color: COLORS.indigoMuted, marginTop: SPACING.xs },
});
