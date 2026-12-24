import React, { useCallback, useState } from 'react';
import {
  FlatList,
  RefreshControl,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { Image } from 'expo-image';
import { Ionicons } from '@expo/vector-icons';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { wishlistService } from '../../services/wishlistService';
import { extractErrorMessage } from '../../services/api';
import { WishlistItem } from '../../types/api';
import { StateView } from '../../components/StateView';
import { COLORS, RADIUS, SHADOWS, SPACING } from '../../constants/theme';
import { resolveImageUrl } from '../../constants/config';
import { RootStackParamList } from '../../navigation/types';

type NavProp = NativeStackNavigationProp<RootStackParamList>;

export const WishlistScreen: React.FC = () => {
  const navigation = useNavigation<NavProp>();
  const [items, setItems] = useState<WishlistItem[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const fetchWishlists = useCallback(async (isRefresh = false) => {
    if (!isRefresh) setLoading(true);
    setError(null);
    try {
      const res = await wishlistService.getWishlists();
      if (res.success) {
        setItems(res.data || []);
      }
    } catch (err) {
      setError(extractErrorMessage(err, 'Không thể tải danh sách yêu thích.'));
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useFocusEffect(
    useCallback(() => {
      fetchWishlists();
    }, [fetchWishlists])
  );

  const handleRemove = async (id: number) => {
    try {
      await wishlistService.removeFromWishlist(id);
      setItems((prev) => prev.filter((item) => item.id !== id));
    } catch (err) {
      setError(extractErrorMessage(err, 'Không thể xóa sách khỏi yêu thích.'));
    }
  };

  if (loading && !refreshing) {
    return <StateView type="loading" message="Đang tải danh sách yêu thích..." />;
  }

  if (error && items.length === 0) {
    return <StateView type="error" message={error} onRetry={() => fetchWishlists()} />;
  }

  return (
    <View style={styles.container}>
      <FlatList
        data={items}
        keyExtractor={(item) => String(item.id)}
        contentContainerStyle={styles.list}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={() => {
              setRefreshing(true);
              fetchWishlists(true);
            }}
            tintColor={COLORS.primary}
          />
        }
        ListEmptyComponent={
          <StateView type="empty" message="Bạn chưa lưu cuốn sách yêu thích nào." />
        }
        renderItem={({ item }) => {
          const book = item.book;
          const coverUrl = resolveImageUrl(book?.primary_image?.image_url);
          return (
            <TouchableOpacity
              style={styles.card}
              activeOpacity={0.85}
              onPress={() => book && navigation.navigate('BookDetail', { bookId: book.id })}
            >
              <Image source={{ uri: coverUrl }} style={styles.thumb} contentFit="cover" />
              <View style={styles.info}>
                <Text style={styles.title} numberOfLines={2}>
                  {book?.title || item.desired_title || 'Sách'}
                </Text>
                <Text style={styles.author} numberOfLines={1}>
                  {book?.author || item.desired_author || 'Chưa rõ tác giả'}
                </Text>
                {book ? (
                  <Text style={styles.price}>
                    {book.listing_type === 'EXCHANGE'
                      ? 'Trao đổi'
                      : `${Number(book.price).toLocaleString('vi-VN')} đ`}
                  </Text>
                ) : null}
              </View>
              <TouchableOpacity style={styles.removeBtn} onPress={() => handleRemove(item.id)}>
                <Ionicons name="trash-outline" size={20} color={COLORS.errorText} />
              </TouchableOpacity>
            </TouchableOpacity>
          );
        }}
      />
    </View>
  );
};

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },
  list: { padding: SPACING.lg, maxWidth: 820, width: '100%', alignSelf: 'center', flexGrow: 1 },
  card: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: COLORS.surface,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.border,
    padding: SPACING.md,
    marginBottom: SPACING.md,
    ...SHADOWS.soft,
  },
  thumb: { width: 64, height: 86, borderRadius: RADIUS.sm, backgroundColor: COLORS.surfaceWarm },
  info: { flex: 1, marginLeft: SPACING.md },
  title: { fontSize: 15, fontWeight: '700', color: COLORS.indigo },
  author: { fontSize: 12, color: COLORS.indigoMuted, marginTop: 3 },
  price: { fontSize: 14, fontWeight: '800', color: COLORS.primaryHover, marginTop: 6 },
  removeBtn: { padding: SPACING.sm },
});
