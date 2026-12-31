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
import { exchangeService } from '../../services/exchangeService';
import { Exchange } from '../../types/api';

type RouteProps = RouteProp<RootStackParamList, 'ExchangeDetail'>;
type NavProp = NativeStackNavigationProp<RootStackParamList>;

const STATUS_LABEL: Record<string, string> = {
  PENDING: 'Chờ phản hồi',
  ACCEPTED: 'Đã chấp nhận',
  REJECTED: 'Đã từ chối',
  CANCELLED: 'Đã hủy',
  COMPLETED: 'Hoàn thành',
};

export const ExchangeDetailScreen: React.FC = () => {
  const route = useRoute<RouteProps>();
  const navigation = useNavigation<NavProp>();
  const { user } = useAuth();
  const { exchangeId } = route.params;

  const [exchange, setExchange] = useState<Exchange | null>(null);
  const [loading, setLoading] = useState(true);
  const [acting, setActing] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const loadExchange = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const res = await exchangeService.getExchangeDetail(exchangeId);
      if (res.success) {
        setExchange(res.data);
      }
    } catch (err) {
      setError(extractErrorMessage(err, 'Không thể tải chi tiết trao đổi.'));
    } finally {
      setLoading(false);
    }
  }, [exchangeId]);

  useEffect(() => {
    loadExchange();
  }, [loadExchange]);

  const handleAction = async (action: 'accept' | 'reject' | 'cancel' | 'complete') => {
    if (!exchange) return;
    setActing(true);
    try {
      const res =
        action === 'accept'
          ? await exchangeService.acceptExchange(exchange.id)
          : action === 'reject'
          ? await exchangeService.rejectExchange(exchange.id)
          : action === 'complete'
          ? await exchangeService.completeExchange(exchange.id)
          : await exchangeService.cancelExchange(exchange.id);
      if (res.success) {
        setExchange(res.data);
        Alert.alert('Thành công', res.message || 'Đã cập nhật trạng thái trao đổi.');
      }
    } catch (err) {
      Alert.alert('Lỗi', extractErrorMessage(err, 'Không thể thực hiện thao tác.'));
    } finally {
      setActing(false);
    }
  };

  if (loading) {
    return <StateView type="loading" />;
  }

  if (error || !exchange) {
    return <StateView type="error" message={error || 'Không tìm thấy yêu cầu trao đổi.'} onRetry={loadExchange} />;
  }

  const isRequester = exchange.requester_id === user?.id;
  const isReceiver = exchange.receiver_id === user?.id;
  const isPending = exchange.status === 'PENDING';
  const offered = exchange.items?.find((i) => i.role === 'OFFERED');
  const requested = exchange.items?.find((i) => i.role === 'REQUESTED');

  return (
    <ScrollView style={styles.container} contentContainerStyle={styles.content}>
      <View style={styles.card}>
        <View style={styles.rowBetween}>
          <Text style={styles.code}>Mã #{exchange.exchange_code}</Text>
          <View style={styles.badge}>
            <Text style={styles.badgeText}>
              {STATUS_LABEL[exchange.status] || exchange.status}
            </Text>
          </View>
        </View>
        <Text style={styles.metaText}>
          Người gửi: {exchange.requester?.full_name || 'N/A'}
        </Text>
        <Text style={styles.metaText}>
          Người nhận: {exchange.receiver?.full_name || 'N/A'}
        </Text>
        {exchange.note ? <Text style={styles.note}>Ghi chú: {exchange.note}</Text> : null}
      </View>

      <View style={styles.card}>
        <Text style={styles.sectionTitle}>Sách đề nghị trao đổi</Text>
        {offered?.book ? (
          <TouchableOpacity
            style={styles.bookBox}
            onPress={() => navigation.navigate('BookDetail', { bookId: offered.book!.id })}
          >
            <Text style={styles.bookTitle}>{offered.book.title}</Text>
            <Text style={styles.bookAuthor}>{offered.book.author}</Text>
          </TouchableOpacity>
        ) : null}

        <Text style={[styles.sectionTitle, { marginTop: SPACING.md }]}>Sách muốn nhận</Text>
        {requested?.book ? (
          <TouchableOpacity
            style={styles.bookBox}
            onPress={() => navigation.navigate('BookDetail', { bookId: requested.book!.id })}
          >
            <Text style={styles.bookTitle}>{requested.book.title}</Text>
            <Text style={styles.bookAuthor}>{requested.book.author}</Text>
          </TouchableOpacity>
        ) : null}
      </View>

      {isPending && isReceiver ? (
        <View style={styles.actionRow}>
          <TouchableOpacity
            style={[styles.btn, styles.acceptBtn]}
            onPress={() => handleAction('accept')}
            disabled={acting}
          >
            {acting ? (
              <ActivityIndicator color={COLORS.white} />
            ) : (
              <Text style={styles.acceptText}>Chấp nhận</Text>
            )}
          </TouchableOpacity>
          <TouchableOpacity
            style={[styles.btn, styles.rejectBtn]}
            onPress={() => handleAction('reject')}
            disabled={acting}
          >
            <Text style={styles.rejectText}>Từ chối</Text>
          </TouchableOpacity>
        </View>
      ) : null}

      {isPending && isRequester ? (
        <TouchableOpacity
          style={[styles.btn, styles.rejectBtn]}
          onPress={() => handleAction('cancel')}
          disabled={acting}
        >
          {acting ? (
            <ActivityIndicator color={COLORS.errorText} />
          ) : (
            <Text style={styles.rejectText}>Hủy yêu cầu trao đổi</Text>
          )}
        </TouchableOpacity>
      ) : null}

      {exchange.status === 'ACCEPTED' && (isRequester || isReceiver) ? (
        <TouchableOpacity
          style={[styles.btn, styles.acceptBtn]}
          onPress={() => handleAction('complete')}
          disabled={acting}
        >
          {acting ? (
            <ActivityIndicator color={COLORS.white} />
          ) : (
            <Text style={styles.acceptText}>Hoàn thành trao đổi</Text>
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
    marginBottom: SPACING.xs,
  },
  code: { fontSize: 16, fontWeight: '800', color: COLORS.indigo },
  badge: {
    backgroundColor: COLORS.purpleBg,
    paddingHorizontal: SPACING.md,
    paddingVertical: 4,
    borderRadius: RADIUS.full,
  },
  badgeText: { fontSize: 12, fontWeight: '700', color: COLORS.purpleText },
  metaText: { fontSize: 13, color: COLORS.indigoMuted, marginTop: 4 },
  note: {
    fontSize: 13,
    color: COLORS.indigo,
    backgroundColor: COLORS.surfaceSoft,
    padding: SPACING.sm,
    borderRadius: RADIUS.md,
    marginTop: SPACING.sm,
  },
  sectionTitle: { fontSize: 14, fontWeight: '800', color: COLORS.indigo, marginBottom: SPACING.xs },
  bookBox: {
    backgroundColor: COLORS.surfaceSoft,
    borderWidth: 1,
    borderColor: COLORS.border,
    borderRadius: RADIUS.md,
    padding: SPACING.md,
  },
  bookTitle: { fontSize: 14, fontWeight: '700', color: COLORS.indigo },
  bookAuthor: { fontSize: 12, color: COLORS.indigoMuted, marginTop: 2 },
  actionRow: { flexDirection: 'row', gap: SPACING.md },
  btn: {
    flex: 1,
    borderRadius: RADIUS.lg,
    paddingVertical: 14,
    alignItems: 'center',
  },
  acceptBtn: { backgroundColor: COLORS.primaryHover },
  acceptText: { color: COLORS.white, fontSize: 14, fontWeight: '800' },
  rejectBtn: {
    backgroundColor: COLORS.errorBg,
    borderWidth: 1,
    borderColor: COLORS.errorBorder,
  },
  rejectText: { color: COLORS.errorText, fontSize: 14, fontWeight: '800' },
});
