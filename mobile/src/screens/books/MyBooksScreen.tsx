import React, { useCallback, useState } from 'react';
import {
  Alert,
  FlatList,
  RefreshControl,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { Image } from 'expo-image';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { Ionicons } from '@expo/vector-icons';
import { StateView } from '../../components/StateView';
import { resolveImageUrl } from '../../constants/config';
import { COLORS, RADIUS, SHADOWS, SPACING } from '../../constants/theme';
import { RootStackParamList } from '../../navigation/types';
import { extractErrorMessage } from '../../services/api';
import { useToast } from '../../contexts/ToastContext';
import { bookService } from '../../services/bookService';
import { Book } from '../../types/api';

type NavProp = NativeStackNavigationProp<RootStackParamList>;

const APPROVAL_LABEL: Record<string, string> = {
  APPROVED: 'Đã duyệt',
  PENDING: 'Chờ duyệt',
  REJECTED: 'Từ chối',
};

export const MyBooksScreen: React.FC = () => {
  const navigation = useNavigation<NavProp>();
  const { showToast, showConfirm } = useToast();
  const [books, setBooks] = useState<Book[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const loadBooks = useCallback(async (isRefresh = false) => {
    if (isRefresh) setRefreshing(true);
    else setLoading(true);
    setError(null);

    try {
      const res = await bookService.getMyBooks(1, 50);
      if (res.success) {
        setBooks(res.data?.data || []);
      }
    } catch (err) {
      setError(extractErrorMessage(err, 'Không thể tải danh sách sách của bạn.'));
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useFocusEffect(
    useCallback(() => {
      loadBooks();
    }, [loadBooks])
  );

  const handleDelete = (book: Book) => {
    showConfirm({
      title: 'Xóa sách',
      message: `Bạn có chắc muốn xóa cuốn "${book.title}"?`,
      confirmText: 'Xóa',
      destructive: true,
      onConfirm: async () => {
        try {
          await bookService.deleteBook(book.id);
          setBooks((prev) => prev.filter((item) => item.id !== book.id));
          showToast('Đã xóa sách thành công.', 'success');
        } catch (err) {
          showToast(extractErrorMessage(err, 'Không thể xóa sách.'), 'error');
        }
      },
    });
  };

  if (loading && books.length === 0) {
    return <StateView type="loading" />;
  }

  if (error && books.length === 0) {
    return <StateView type="error" message={error} onRetry={() => loadBooks()} />;
  }

  return (
    <View style={styles.container}>
      <FlatList
        data={books}
        keyExtractor={(item) => String(item.id)}
        contentContainerStyle={styles.listContent}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={() => loadBooks(true)}
            tintColor={COLORS.primary}
          />
        }
        ListHeaderComponent={
          <TouchableOpacity
            style={styles.addBtn}
            onPress={() => navigation.navigate('BookForm', {})}
          >
            <Ionicons name="add-circle-outline" size={20} color={COLORS.white} />
            <Text style={styles.addBtnText}>Đăng sách mới</Text>
          </TouchableOpacity>
        }
        renderItem={({ item }) => {
          const imageUrl = resolveImageUrl(
            item.primary_image?.image_url || item.images?.[0]?.image_url
          );
          const priceText =
            item.listing_type === 'EXCHANGE'
              ? 'Chỉ trao đổi'
              : `${Number(item.price || 0).toLocaleString('vi-VN')} đ`;

          return (
            <TouchableOpacity
              style={styles.card}
              activeOpacity={0.88}
              onPress={() => navigation.navigate('BookDetail', { bookId: item.id })}
            >
              {imageUrl ? (
                <Image source={{ uri: imageUrl }} style={styles.cover} contentFit="cover" />
              ) : (
                <View style={[styles.cover, styles.coverPlaceholder]}>
                  <Ionicons name="book-outline" size={24} color={COLORS.primaryHover} />
                </View>
              )}

              <View style={styles.info}>
                <Text style={styles.title} numberOfLines={2}>
                  {item.title}
                </Text>
                <Text style={styles.author} numberOfLines={1}>
                  {item.author}
                </Text>
                <View style={styles.metaRow}>
                  <Text style={styles.price}>{priceText}</Text>
                  <View style={styles.statusBadge}>
                    <Text style={styles.statusText}>
                      {APPROVAL_LABEL[item.approval_status] || item.approval_status}
                    </Text>
                  </View>
                </View>

                <View style={styles.actions}>
                  <TouchableOpacity
                    style={styles.editBtn}
                    onPress={() => navigation.navigate('BookForm', { bookId: item.id })}
                  >
                    <Ionicons name="create-outline" size={15} color={COLORS.indigo} />
                    <Text style={styles.editBtnText}>Sửa</Text>
                  </TouchableOpacity>
                  <TouchableOpacity
                    style={styles.deleteBtn}
                    onPress={() => handleDelete(item)}
                  >
                    <Ionicons name="trash-outline" size={15} color={COLORS.errorText} />
                    <Text style={styles.deleteBtnText}>Xóa</Text>
                  </TouchableOpacity>
                </View>
              </View>
            </TouchableOpacity>
          );
        }}
        ListEmptyComponent={
          <StateView
            type="empty"
            message="Bạn chưa đăng cuốn sách nào. Nhấn Đăng sách mới để chia sẻ sách lên BookSwap."
          />
        }
      />
    </View>
  );
};

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },
  listContent: { padding: SPACING.lg, paddingBottom: SPACING.xxxl },
  addBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: SPACING.xs,
    backgroundColor: COLORS.primaryHover,
    borderRadius: RADIUS.lg,
    paddingVertical: 14,
    marginBottom: SPACING.lg,
    ...SHADOWS.soft,
  },
  addBtnText: { color: COLORS.white, fontSize: 15, fontWeight: '800' },
  card: {
    flexDirection: 'row',
    backgroundColor: COLORS.surface,
    borderRadius: RADIUS.lg,
    padding: SPACING.md,
    borderWidth: 1,
    borderColor: COLORS.border,
    marginBottom: SPACING.md,
    gap: SPACING.md,
    ...SHADOWS.soft,
  },
  cover: {
    width: 82,
    height: 112,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.surfaceWarm,
  },
  coverPlaceholder: { alignItems: 'center', justifyContent: 'center' },
  info: { flex: 1, justifyContent: 'space-between' },
  title: { fontSize: 15, fontWeight: '800', color: COLORS.indigo },
  author: { fontSize: 13, color: COLORS.indigoMuted, marginTop: 2 },
  metaRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginTop: SPACING.xs,
  },
  price: { fontSize: 14, fontWeight: '800', color: COLORS.primaryHover },
  statusBadge: {
    backgroundColor: COLORS.surfaceWarm,
    paddingHorizontal: SPACING.sm,
    paddingVertical: 3,
    borderRadius: RADIUS.full,
  },
  statusText: { fontSize: 11, fontWeight: '700', color: COLORS.indigoMuted },
  actions: { flexDirection: 'row', gap: SPACING.sm, marginTop: SPACING.sm },
  editBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: COLORS.surfaceWarm,
    paddingHorizontal: SPACING.md,
    paddingVertical: 6,
    borderRadius: RADIUS.md,
  },
  editBtnText: { fontSize: 12, fontWeight: '700', color: COLORS.indigo },
  deleteBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: COLORS.errorBg,
    paddingHorizontal: SPACING.md,
    paddingVertical: 6,
    borderRadius: RADIUS.md,
  },
  deleteBtnText: { fontSize: 12, fontWeight: '700', color: COLORS.errorText },
});
