import React, { useCallback, useEffect, useState } from 'react';
import {
  FlatList,
  RefreshControl,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { RouteProp, useNavigation, useRoute } from '@react-navigation/native';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { Ionicons } from '@expo/vector-icons';
import { BookCard } from '../../components/BookCard';
import { StateView } from '../../components/StateView';
import { COLORS, RADIUS, SHADOWS, SPACING } from '../../constants/theme';
import { RootStackParamList } from '../../navigation/types';
import { extractErrorMessage } from '../../services/api';
import { shopService } from '../../services/shopService';
import { Book, Shop } from '../../types/api';

type RouteProps = RouteProp<RootStackParamList, 'ShopDetail'>;
type NavProp = NativeStackNavigationProp<RootStackParamList>;

export const ShopDetailScreen: React.FC = () => {
  const route = useRoute<RouteProps>();
  const navigation = useNavigation<NavProp>();
  const { shopId } = route.params;

  const [shop, setShop] = useState<Shop | null>(null);
  const [books, setBooks] = useState<Book[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const loadShop = useCallback(async (isRefresh = false) => {
    if (isRefresh) setRefreshing(true);
    else setLoading(true);
    setError(null);

    try {
      const [shopRes, booksRes] = await Promise.all([
        shopService.getShopDetail(shopId),
        shopService.getShopBooks(shopId, 1, 30),
      ]);
      if (shopRes.success) {
        setShop(shopRes.data);
      }
      if (booksRes.success) {
        setBooks(booksRes.data?.data || []);
      }
    } catch (err) {
      setError(extractErrorMessage(err, 'Không thể tải thông tin gian hàng.'));
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, [shopId]);

  useEffect(() => {
    loadShop();
  }, [loadShop]);

  if (loading && !shop) {
    return <StateView type="loading" />;
  }

  if (error && !shop) {
    return <StateView type="error" message={error} onRetry={() => loadShop()} />;
  }

  if (!shop) {
    return (
      <StateView
        type="empty"
        message="Không tìm thấy gian hàng. Gian hàng có thể đã bị xóa hoặc tạm ẩn."
      />
    );
  }

  return (
    <FlatList
      style={styles.container}
      contentContainerStyle={styles.content}
      data={books}
      keyExtractor={(item) => String(item.id)}
      numColumns={2}
      columnWrapperStyle={styles.row}
      refreshControl={
        <RefreshControl
          refreshing={refreshing}
          onRefresh={() => loadShop(true)}
          tintColor={COLORS.primary}
        />
      }
      ListHeaderComponent={
        <View style={styles.headerWrap}>
          <View style={styles.shopCard}>
            <View style={styles.shopTop}>
              <View style={styles.shopIcon}>
                <Ionicons name="storefront" size={26} color={COLORS.primaryHover} />
              </View>
              <View style={styles.shopTitleWrap}>
                <Text style={styles.shopName}>{shop.shop_name}</Text>
                <View style={styles.ratingRow}>
                  <Ionicons name="star" size={14} color={COLORS.warningText} />
                  <Text style={styles.ratingText}>
                    {shop.rating_avg || '5.0'} • {shop.books_count ?? books.length} cuốn sách
                  </Text>
                </View>
              </View>
            </View>

            {shop.description ? (
              <Text style={styles.description}>{shop.description}</Text>
            ) : null}

            <View style={styles.metaList}>
              {shop.pickup_address ? (
                <View style={styles.metaItem}>
                  <Ionicons name="location-outline" size={16} color={COLORS.indigoMuted} />
                  <Text style={styles.metaText}>{shop.pickup_address}</Text>
                </View>
              ) : null}
              {shop.seller?.full_name ? (
                <View style={styles.metaItem}>
                  <Ionicons name="person-outline" size={16} color={COLORS.indigoMuted} />
                  <Text style={styles.metaText}>
                    Chủ gian hàng: {shop.seller.full_name} (Uy tín: {shop.seller.trust_score})
                  </Text>
                </View>
              ) : null}
            </View>
          </View>

          <Text style={styles.sectionTitle}>Sách của gian hàng ({books.length})</Text>
        </View>
      }
      renderItem={({ item }) => (
        <View style={styles.cardItem}>
          <BookCard
            book={item}
            onPress={() => navigation.navigate('BookDetail', { bookId: item.id })}
          />
        </View>
      )}
      ListEmptyComponent={
        <StateView
          type="empty"
          message="Gian hàng chưa có sách nào được đăng bán hoặc trao đổi."
        />
      }
    />
  );
};

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },
  content: { padding: SPACING.lg, paddingBottom: SPACING.xxxl },
  headerWrap: { marginBottom: SPACING.md },
  shopCard: {
    backgroundColor: COLORS.surface,
    borderRadius: RADIUS.xl,
    padding: SPACING.lg,
    borderWidth: 1,
    borderColor: COLORS.border,
    marginBottom: SPACING.lg,
    ...SHADOWS.card,
  },
  shopTop: { flexDirection: 'row', alignItems: 'center', gap: SPACING.md },
  shopIcon: {
    width: 52,
    height: 52,
    borderRadius: RADIUS.lg,
    backgroundColor: COLORS.primaryLight,
    alignItems: 'center',
    justifyContent: 'center',
  },
  shopTitleWrap: { flex: 1 },
  shopName: { fontSize: 18, fontWeight: '800', color: COLORS.indigo },
  ratingRow: { flexDirection: 'row', alignItems: 'center', gap: 4, marginTop: 4 },
  ratingText: { fontSize: 13, fontWeight: '600', color: COLORS.indigoMuted },
  description: {
    fontSize: 14,
    color: COLORS.indigoMuted,
    lineHeight: 20,
    marginTop: SPACING.md,
  },
  metaList: { marginTop: SPACING.md, gap: SPACING.xs },
  metaItem: { flexDirection: 'row', alignItems: 'center', gap: SPACING.xs },
  metaText: { fontSize: 13, color: COLORS.indigo, flex: 1 },
  sectionTitle: { fontSize: 16, fontWeight: '800', color: COLORS.indigo },
  row: { justifyContent: 'space-between', marginBottom: SPACING.md },
  cardItem: { width: '48.5%' },
});
