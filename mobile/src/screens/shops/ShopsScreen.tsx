import React, { useCallback, useEffect, useState } from 'react';
import {
  FlatList,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { Image } from 'expo-image';
import { Ionicons } from '@expo/vector-icons';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { StateView } from '../../components/StateView';
import { resolveImageUrl } from '../../constants/config';
import { COLORS, RADIUS, SHADOWS, SPACING } from '../../constants/theme';
import { RootStackParamList } from '../../navigation/types';
import { extractErrorMessage } from '../../services/api';
import { shopService } from '../../services/shopService';
import { Shop } from '../../types/api';

type NavProp = NativeStackNavigationProp<RootStackParamList>;

export const ShopsScreen: React.FC = () => {
  const navigation = useNavigation<NavProp>();
  const [query, setQuery] = useState('');
  const [shops, setShops] = useState<Shop[]>([]);
  const [myShop, setMyShop] = useState<Shop | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const fetchShops = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const [res, myRes] = await Promise.all([
        shopService.getShops(query.trim() || undefined, 1, 30),
        shopService.getMyShop().catch(() => null),
      ]);
      if (res.success) {
        setShops(res.data?.data || []);
      }
      if (myRes?.success) {
        setMyShop(myRes.data || null);
      }
    } catch (err) {
      setError(extractErrorMessage(err, 'Không thể tải danh sách cửa hàng.'));
    } finally {
      setLoading(false);
    }
  }, [query]);

  useFocusEffect(
    useCallback(() => {
      fetchShops();
    }, [fetchShops])
  );

  return (
    <View style={styles.container}>
      <View style={styles.searchBarWrap}>
        <View style={styles.searchBox}>
          <Ionicons name="search-outline" size={18} color={COLORS.indigoMuted} />
          <TextInput
            style={styles.searchInput}
            placeholder="Tìm tên cửa hàng..."
            placeholderTextColor={COLORS.indigoLight}
            value={query}
            onChangeText={setQuery}
            onSubmitEditing={fetchShops}
            returnKeyType="search"
          />
          {query ? (
            <TouchableOpacity onPress={() => setQuery('')}>
              <Ionicons name="close-circle" size={18} color={COLORS.indigoLight} />
            </TouchableOpacity>
          ) : null}
        </View>
      </View>

      {myShop ? (
        <View style={styles.myShopBanner}>
          <Ionicons name="storefront" size={18} color={COLORS.primaryHover} />
          <View style={{ flex: 1 }}>
            <Text style={styles.myShopTitle} numberOfLines={1}>
              Cửa hàng của bạn: {myShop.shop_name}
            </Text>
            <Text style={styles.myShopStatus}>
              Trạng thái:{' '}
              {myShop.approval_status === 'APPROVED'
                ? 'Đã duyệt'
                : myShop.approval_status === 'REJECTED'
                ? 'Bị từ chối'
                : myShop.approval_status === 'SUSPENDED'
                ? 'Tạm đình chỉ'
                : 'Đang chờ Admin duyệt'}
            </Text>
          </View>
        </View>
      ) : (
        <TouchableOpacity
          style={styles.registerBanner}
          activeOpacity={0.85}
          onPress={() => navigation.navigate('ShopRegister')}
        >
          <Ionicons name="add-circle-outline" size={20} color={COLORS.white} />
          <Text style={styles.registerBannerText}>Đăng ký mở cửa hàng của bạn</Text>
          <Ionicons name="chevron-forward" size={18} color={COLORS.white} />
        </TouchableOpacity>
      )}

      {loading ? (
        <StateView type="loading" message="Đang tải danh sách cửa hàng..." />
      ) : error ? (
        <StateView type="error" message={error} onRetry={fetchShops} />
      ) : shops.length === 0 ? (
        <StateView
          type="empty"
          message="Không tìm thấy cửa hàng nào phù hợp."
        />
      ) : (
        <FlatList
          data={shops}
          keyExtractor={(item) => String(item.id)}
          contentContainerStyle={styles.listContent}
          onRefresh={fetchShops}
          refreshing={loading}
          renderItem={({ item }) => (
            <TouchableOpacity
              style={styles.card}
              activeOpacity={0.85}
              onPress={() => navigation.navigate('ShopDetail', { shopId: item.id })}
            >
              <View style={styles.avatar}>
                {item.image_url ? (
                  <Image
                    source={{ uri: resolveImageUrl(item.image_url) || undefined }}
                    style={styles.avatarImg}
                    contentFit="cover"
                  />
                ) : (
                  <Ionicons name="storefront-outline" size={24} color={COLORS.primaryHover} />
                )}
              </View>
              <View style={styles.info}>
                <Text style={styles.name} numberOfLines={1}>
                  {item.shop_name}
                </Text>
                {item.description ? (
                  <Text style={styles.desc} numberOfLines={2}>
                    {item.description}
                  </Text>
                ) : null}
                <View style={styles.metaRow}>
                  <View style={styles.metaBadge}>
                    <Ionicons name="star" size={12} color={COLORS.warningText} />
                    <Text style={styles.metaText}>{item.rating_avg || '5.00'}</Text>
                  </View>
                  <Text style={styles.metaText}>
                    {item.books_count ?? 0} đầu sách
                  </Text>
                </View>
              </View>
              <Ionicons name="chevron-forward" size={18} color={COLORS.indigoLight} />
            </TouchableOpacity>
          )}
        />
      )}
    </View>
  );
};

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },
  searchBarWrap: {
    backgroundColor: COLORS.surface,
    padding: SPACING.md,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.border,
  },
  searchBox: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: COLORS.background,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.border,
    paddingHorizontal: SPACING.md,
    height: 44,
    gap: 8,
  },
  searchInput: { flex: 1, fontSize: 14, color: COLORS.indigo },
  listContent: { padding: SPACING.lg, gap: SPACING.md },
  card: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: COLORS.surface,
    borderRadius: RADIUS.xl,
    borderWidth: 1,
    borderColor: COLORS.border,
    padding: SPACING.md,
    gap: SPACING.md,
    ...SHADOWS.soft,
  },
  avatar: {
    width: 48,
    height: 48,
    borderRadius: 24,
    backgroundColor: COLORS.primarySoft,
    alignItems: 'center',
    justifyContent: 'center',
    overflow: 'hidden',
  },
  avatarImg: {
    width: 48,
    height: 48,
  },
  registerBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: SPACING.sm,
    backgroundColor: COLORS.primaryHover,
    marginHorizontal: SPACING.lg,
    marginBottom: SPACING.sm,
    paddingHorizontal: SPACING.md,
    paddingVertical: 12,
    borderRadius: RADIUS.md,
    ...SHADOWS.sm,
  },
  registerBannerText: {
    flex: 1,
    color: COLORS.white,
    fontSize: 14,
    fontWeight: '700',
  },
  myShopBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: SPACING.sm,
    backgroundColor: COLORS.primaryLight,
    marginHorizontal: SPACING.lg,
    marginBottom: SPACING.sm,
    paddingHorizontal: SPACING.md,
    paddingVertical: 10,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  myShopTitle: {
    fontSize: 13,
    fontWeight: '800',
    color: COLORS.indigo,
  },
  myShopStatus: {
    fontSize: 12,
    color: COLORS.indigoMuted,
    marginTop: 2,
  },
  info: { flex: 1 },
  name: { fontSize: 15, fontWeight: '800', color: COLORS.indigo, marginBottom: 4 },
  desc: { fontSize: 13, color: COLORS.indigoMuted, marginBottom: 6 },
  metaRow: { flexDirection: 'row', alignItems: 'center', gap: SPACING.md },
  metaBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: COLORS.warningBg,
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderRadius: RADIUS.full,
  },
  metaText: { fontSize: 12, fontWeight: '700', color: COLORS.indigoMuted },
});
