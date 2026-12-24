import React, { useCallback, useEffect, useState } from 'react';
import {
  FlatList,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { useNavigation } from '@react-navigation/native';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useAuth } from '../../contexts/AuthContext';
import { bookService } from '../../services/bookService';
import { categoryService } from '../../services/categoryService';
import { shopService } from '../../services/shopService';
import { extractErrorMessage } from '../../services/api';
import { Book, Category, Shop } from '../../types/api';
import { BookCard } from '../../components/BookCard';
import { StateView } from '../../components/StateView';
import { COLORS, RADIUS, SHADOWS, SPACING } from '../../constants/theme';
import { RootStackParamList } from '../../navigation/types';

type NavProp = NativeStackNavigationProp<RootStackParamList>;

export const HomeScreen: React.FC = () => {
  const navigation = useNavigation<NavProp>();
  const { user } = useAuth();

  const [categories, setCategories] = useState<Category[]>([]);
  const [recentBooks, setRecentBooks] = useState<Book[]>([]);
  const [exchangeBooks, setExchangeBooks] = useState<Book[]>([]);
  const [shops, setShops] = useState<Shop[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const fetchData = useCallback(async (isRefresh = false) => {
    if (!isRefresh) setLoading(true);
    setError(null);
    try {
      const [catRes, recentRes, exchangeRes, shopRes] = await Promise.all([
        categoryService.getCategories(),
        bookService.getBooks({ per_page: 8 }),
        bookService.getBooks({ listing_type: 'EXCHANGE', per_page: 8 }),
        shopService.getShops(undefined, 1, 6),
      ]);

      if (catRes.success) setCategories(catRes.data || []);
      if (recentRes.success) setRecentBooks(recentRes.data?.data || []);
      if (exchangeRes.success) setExchangeBooks(exchangeRes.data?.data || []);
      if (shopRes.success) setShops(shopRes.data?.data || []);
    } catch (err) {
      setError(extractErrorMessage(err, 'Không thể tải dữ liệu trang chủ.'));
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useEffect(() => {
    fetchData();
  }, [fetchData]);

  const onRefresh = () => {
    setRefreshing(true);
    fetchData(true);
  };

  const openBook = (bookId: number) => {
    navigation.navigate('BookDetail', { bookId });
  };

  if (loading && !refreshing) {
    return <StateView type="loading" message="Đang mở cửa tiệm sách BookSwap..." />;
  }

  if (error && recentBooks.length === 0) {
    return <StateView type="error" message={error} onRetry={() => fetchData()} />;
  }

  return (
    <ScrollView
      style={styles.container}
      contentContainerStyle={styles.content}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor={COLORS.primary} />}
    >
      {/* Header */}
      <View style={styles.header}>
        <View>
          <Text style={styles.greeting}>Xin chào, {user?.full_name || 'Bạn đọc'} 🌸</Text>
          <Text style={styles.subtitle}>Hôm nay bạn muốn tìm cuốn sách nào?</Text>
        </View>
        <View style={styles.avatar}>
          <Text style={styles.avatarText}>
            {(user?.full_name || 'B').charAt(0).toUpperCase()}
          </Text>
        </View>
      </View>

      {/* Anime Bookstore Banner */}
      <View style={styles.banner}>
        <View style={styles.bannerBadge}>
          <Ionicons name="book-outline" size={14} color={COLORS.primaryHover} />
          <Text style={styles.bannerBadgeText}>Tiệm Sách Nhỏ BookSwap</Text>
        </View>
        <Text style={styles.bannerTitle}>Góc đọc bình yên giữa lòng phố thị</Text>
        <Text style={styles.bannerDesc}>
          Mua bán & trao đổi sách cũ chất lượng, kết nối cộng đồng yêu sách.
        </Text>
      </View>

      {/* Categories */}
      <View style={styles.section}>
        <Text style={styles.sectionTitle}>Thể loại sách</Text>
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.chipRow}>
          {categories.map((cat) => (
            <TouchableOpacity
              key={cat.id}
              style={styles.chip}
              onPress={() => navigation.navigate('MainTabs', { screen: 'Discovery' } as never)}
              activeOpacity={0.8}
            >
              <Text style={styles.chipText}>{cat.name}</Text>
              {typeof cat.books_count === 'number' ? (
                <Text style={styles.chipCount}>{cat.books_count}</Text>
              ) : null}
            </TouchableOpacity>
          ))}
        </ScrollView>
      </View>

      {/* Recent Books */}
      <View style={styles.section}>
        <View style={styles.sectionHeader}>
          <Text style={styles.sectionTitle}>Sách mới lên kệ</Text>
          <TouchableOpacity onPress={() => navigation.navigate('MainTabs', { screen: 'Discovery' } as never)}>
            <Text style={styles.seeAll}>Xem tất cả</Text>
          </TouchableOpacity>
        </View>
        {recentBooks.length === 0 ? (
          <StateView type="empty" message="Chưa có sách mới nào." />
        ) : (
          <FlatList
            horizontal
            showsHorizontalScrollIndicator={false}
            data={recentBooks}
            keyExtractor={(item) => String(item.id)}
            renderItem={({ item }) => (
              <BookCard book={item} compact onPress={() => openBook(item.id)} />
            )}
          />
        )}
      </View>

      {/* Exchange Books */}
      {exchangeBooks.length > 0 ? (
        <View style={styles.section}>
          <Text style={styles.sectionTitle}>Sách đang trao đổi</Text>
          <FlatList
            horizontal
            showsHorizontalScrollIndicator={false}
            data={exchangeBooks}
            keyExtractor={(item) => String(item.id)}
            renderItem={({ item }) => (
              <BookCard book={item} compact onPress={() => openBook(item.id)} />
            )}
          />
        </View>
      ) : null}

      {/* Shops */}
      {shops.length > 0 ? (
        <View style={styles.section}>
          <Text style={styles.sectionTitle}>Gian hàng nổi bật</Text>
          {shops.map((shop) => (
            <TouchableOpacity
              key={shop.id}
              style={styles.shopCard}
              activeOpacity={0.85}
              onPress={() => navigation.navigate('ShopDetail', { shopId: shop.id })}
            >
              <View style={styles.shopIcon}>
                <Ionicons name="storefront-outline" size={20} color={COLORS.primaryHover} />
              </View>
              <View style={styles.shopInfo}>
                <Text style={styles.shopName}>{shop.shop_name}</Text>
                <Text style={styles.shopMeta} numberOfLines={1}>
                  {shop.pickup_address || 'Tiệm sách BookSwap'} • ★ {shop.rating_avg}
                </Text>
              </View>
              <Text style={styles.shopCount}>{shop.books_count ?? 0} sách</Text>
            </TouchableOpacity>
          ))}
        </View>
      ) : null}
    </ScrollView>
  );
};

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },
  content: { padding: SPACING.lg, paddingBottom: SPACING.xxxl, maxWidth: 960, width: '100%', alignSelf: 'center' },
  header: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: SPACING.lg },
  greeting: { fontSize: 20, fontWeight: '800', color: COLORS.indigo },
  subtitle: { fontSize: 13, color: COLORS.indigoMuted, marginTop: 2 },
  avatar: {
    width: 44,
    height: 44,
    borderRadius: 22,
    backgroundColor: COLORS.primaryLight,
    borderWidth: 1.5,
    borderColor: COLORS.primarySoft,
    alignItems: 'center',
    justifyContent: 'center',
  },
  avatarText: { fontSize: 17, fontWeight: '800', color: COLORS.primaryHover },
  banner: {
    backgroundColor: COLORS.surface,
    borderRadius: RADIUS.xxl,
    borderWidth: 1,
    borderColor: COLORS.primarySoft,
    padding: SPACING.xl,
    marginBottom: SPACING.xl,
    ...SHADOWS.card,
  },
  bannerBadge: {
    alignSelf: 'flex-start',
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: COLORS.primaryLight,
    paddingHorizontal: SPACING.md,
    paddingVertical: 4,
    borderRadius: RADIUS.full,
    marginBottom: SPACING.sm,
  },
  bannerBadgeText: { fontSize: 11, fontWeight: '700', color: COLORS.primaryHover },
  bannerTitle: { fontSize: 18, fontWeight: '800', color: COLORS.indigo, marginBottom: 4 },
  bannerDesc: { fontSize: 13, color: COLORS.indigoMuted, lineHeight: 19 },
  section: { marginBottom: SPACING.xl },
  sectionHeader: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: SPACING.md },
  sectionTitle: { fontSize: 17, fontWeight: '800', color: COLORS.indigo, marginBottom: SPACING.md },
  seeAll: { fontSize: 13, fontWeight: '700', color: COLORS.primaryHover },
  chipRow: { gap: SPACING.sm },
  chip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: COLORS.surface,
    borderWidth: 1,
    borderColor: COLORS.border,
    paddingHorizontal: SPACING.md,
    paddingVertical: SPACING.sm,
    borderRadius: RADIUS.full,
  },
  chipText: { fontSize: 13, fontWeight: '600', color: COLORS.indigo },
  chipCount: {
    fontSize: 11,
    fontWeight: '700',
    color: COLORS.primaryHover,
    backgroundColor: COLORS.primaryLight,
    paddingHorizontal: 6,
    paddingVertical: 1,
    borderRadius: RADIUS.full,
  },
  shopCard: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: COLORS.surface,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.border,
    padding: SPACING.md,
    marginBottom: SPACING.sm,
    ...SHADOWS.soft,
  },
  shopIcon: {
    width: 42,
    height: 42,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.primaryLight,
    alignItems: 'center',
    justifyContent: 'center',
    marginRight: SPACING.md,
  },
  shopInfo: { flex: 1 },
  shopName: { fontSize: 14, fontWeight: '700', color: COLORS.indigo },
  shopMeta: { fontSize: 12, color: COLORS.indigoMuted, marginTop: 2 },
  shopCount: { fontSize: 12, fontWeight: '700', color: COLORS.successText },
});
