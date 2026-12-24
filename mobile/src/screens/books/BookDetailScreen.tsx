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
import { Image } from 'expo-image';
import { Ionicons } from '@expo/vector-icons';
import { NativeStackScreenProps } from '@react-navigation/native-stack';
import { bookService } from '../../services/bookService';
import { orderService } from '../../services/orderService';
import { wishlistService } from '../../services/wishlistService';
import { extractErrorMessage } from '../../services/api';
import { useAuth } from '../../contexts/AuthContext';
import { Book } from '../../types/api';
import { StateView } from '../../components/StateView';
import { COLORS, RADIUS, SHADOWS, SPACING } from '../../constants/theme';
import { resolveImageUrl } from '../../constants/config';
import { RootStackParamList } from '../../navigation/types';

type Props = NativeStackScreenProps<RootStackParamList, 'BookDetail'>;

export const BookDetailScreen: React.FC<Props> = ({ route, navigation }) => {
  const { bookId } = route.params;
  const { user } = useAuth();
  const [book, setBook] = useState<Book | null>(null);
  const [isWishlisted, setIsWishlisted] = useState(false);
  const [togglingWish, setTogglingWish] = useState(false);
  const [ordering, setOrdering] = useState(false);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [feedback, setFeedback] = useState<string | null>(null);

  const fetchDetail = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const [bookRes, wishRes] = await Promise.all([
        bookService.getBookDetail(bookId),
        wishlistService.checkWishlist(bookId).catch(() => null),
      ]);
      if (bookRes.success) {
        setBook(bookRes.data);
      }
      if (wishRes && wishRes.success) {
        setIsWishlisted(Boolean(wishRes.data?.is_wishlisted));
      }
    } catch (err) {
      setError(extractErrorMessage(err, 'Không thể tải chi tiết sách.'));
    } finally {
      setLoading(false);
    }
  }, [bookId]);

  useEffect(() => {
    fetchDetail();
  }, [fetchDetail]);

  const handleToggleWishlist = async () => {
    if (!book || togglingWish) return;
    setTogglingWish(true);
    setFeedback(null);
    try {
      if (isWishlisted) {
        await wishlistService.removeFromWishlist(book.id);
        setIsWishlisted(false);
        setFeedback('Đã xóa khỏi danh sách yêu thích.');
      } else {
        await wishlistService.addToWishlist(book.id);
        setIsWishlisted(true);
        setFeedback('Đã thêm vào danh sách yêu thích!');
      }
    } catch (err) {
      setFeedback(extractErrorMessage(err, 'Không thể cập nhật yêu thích.'));
    } finally {
      setTogglingWish(false);
    }
  };

  if (loading) {
    return <StateView type="loading" message="Đang tải thông tin sách..." />;
  }

  if (error || !book) {
    return <StateView type="error" message={error || 'Không tìm thấy sách.'} onRetry={fetchDetail} />;
  }

  const coverUrl = resolveImageUrl(book.primary_image?.image_url || book.images?.[0]?.image_url);
  const priceText =
    book.listing_type === 'EXCHANGE'
      ? 'Chỉ trao đổi'
      : `${Number(book.price).toLocaleString('vi-VN')} đ`;

  return (
    <ScrollView style={styles.container} contentContainerStyle={styles.content}>
      <View style={styles.heroCard}>
        <Image source={{ uri: coverUrl }} style={styles.cover} contentFit="cover" transition={200} />

        <View style={styles.infoCol}>
          {book.category?.name ? (
            <View style={styles.catBadge}>
              <Text style={styles.catText}>{book.category.name}</Text>
            </View>
          ) : null}

          <Text style={styles.title}>{book.title}</Text>
          <Text style={styles.author}>Tác giả: {book.author}</Text>

          <Text style={styles.price}>{priceText}</Text>

          <View style={styles.metaGrid}>
            <View style={styles.metaItem}>
              <Text style={styles.metaLabel}>Tình trạng</Text>
              <Text style={styles.metaValue}>{book.condition_percent}% ({book.book_condition})</Text>
            </View>
            <View style={styles.metaItem}>
              <Text style={styles.metaLabel}>Số lượng</Text>
              <Text style={styles.metaValue}>{book.stock_quantity} cuốn</Text>
            </View>
            {book.publisher ? (
              <View style={styles.metaItem}>
                <Text style={styles.metaLabel}>Nhà xuất bản</Text>
                <Text style={styles.metaValue}>{book.publisher}</Text>
              </View>
            ) : null}
            {book.owner?.full_name ? (
              <View style={styles.metaItem}>
                <Text style={styles.metaLabel}>Người đăng</Text>
                <Text style={styles.metaValue}>{book.owner.full_name}</Text>
              </View>
            ) : null}
          </View>

          <TouchableOpacity
            style={[styles.wishBtn, isWishlisted && styles.wishBtnActive]}
            onPress={handleToggleWishlist}
            disabled={togglingWish}
            activeOpacity={0.85}
          >
            {togglingWish ? (
              <ActivityIndicator color={isWishlisted ? COLORS.white : COLORS.primaryHover} />
            ) : (
              <>
                <Ionicons
                  name={isWishlisted ? 'heart' : 'heart-outline'}
                  size={20}
                  color={isWishlisted ? COLORS.white : COLORS.primaryHover}
                />
                <Text style={[styles.wishBtnText, isWishlisted && styles.wishBtnTextActive]}>
                  {isWishlisted ? 'Đã yêu thích' : 'Thêm vào yêu thích'}
                </Text>
              </>
            )}
          </TouchableOpacity>

          {feedback ? <Text style={styles.feedback}>{feedback}</Text> : null}

          {book.owner_id !== user?.id ? (
            <View style={styles.tradeActions}>
              {['SALE', 'BOTH'].includes(book.listing_type) ? (
                <TouchableOpacity
                  style={styles.buyBtn}
                  disabled={ordering}
                  onPress={() => {
                    Alert.alert(
                      'Xác nhận đặt mua',
                      `Đặt mua "${book.title}" với giá ${Number(book.price || 0).toLocaleString('vi-VN')} đ (COD)?`,
                      [
                        { text: 'Hủy', style: 'cancel' },
                        {
                          text: 'Đặt mua',
                          onPress: async () => {
                            setOrdering(true);
                            try {
                              const res = await orderService.createOrder({
                                book_id: book.id,
                                quantity: 1,
                                payment_method: 'COD',
                              });
                              if (res.success && res.data) {
                                Alert.alert('Thành công', 'Đã tạo đơn hàng.', [
                                  {
                                    text: 'Xem đơn hàng',
                                    onPress: () =>
                                      navigation.navigate('OrderDetail', { orderId: res.data.id }),
                                  },
                                ]);
                              }
                            } catch (err) {
                              Alert.alert('Lỗi', extractErrorMessage(err, 'Không thể tạo đơn hàng.'));
                            } finally {
                              setOrdering(false);
                            }
                          },
                        },
                      ]
                    );
                  }}
                >
                  {ordering ? (
                    <ActivityIndicator color={COLORS.white} />
                  ) : (
                    <Text style={styles.buyBtnText}>Đặt mua sách</Text>
                  )}
                </TouchableOpacity>
              ) : null}

              {['EXCHANGE', 'BOTH'].includes(book.listing_type) ? (
                <TouchableOpacity
                  style={styles.exchangeBtn}
                  onPress={() =>
                    navigation.navigate('ExchangePropose', {
                      requestedBookId: book.id,
                      requestedBookTitle: book.title,
                    })
                  }
                >
                  <Text style={styles.exchangeBtnText}>Đề nghị trao đổi</Text>
                </TouchableOpacity>
              ) : null}
            </View>
          ) : null}
        </View>
      </View>

      <View style={styles.descCard}>
        <Text style={styles.descTitle}>Giới thiệu sách</Text>
        <Text style={styles.descText}>
          {book.description || 'Người đăng chưa cập nhật mô tả chi tiết cho cuốn sách này.'}
        </Text>
      </View>
    </ScrollView>
  );
};

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },
  content: { padding: SPACING.lg, maxWidth: 860, width: '100%', alignSelf: 'center', paddingBottom: SPACING.xxxl },
  heroCard: {
    backgroundColor: COLORS.surface,
    borderRadius: RADIUS.xxl,
    borderWidth: 1,
    borderColor: COLORS.border,
    padding: SPACING.lg,
    marginBottom: SPACING.lg,
    ...SHADOWS.card,
  },
  cover: {
    width: '100%',
    height: 300,
    borderRadius: RADIUS.lg,
    backgroundColor: COLORS.surfaceWarm,
    marginBottom: SPACING.lg,
  },
  infoCol: {},
  catBadge: {
    alignSelf: 'flex-start',
    backgroundColor: COLORS.primaryLight,
    borderWidth: 1,
    borderColor: COLORS.primarySoft,
    paddingHorizontal: SPACING.md,
    paddingVertical: 4,
    borderRadius: RADIUS.full,
    marginBottom: SPACING.sm,
  },
  catText: { fontSize: 12, fontWeight: '700', color: COLORS.primaryHover },
  title: { fontSize: 22, fontWeight: '800', color: COLORS.indigo, lineHeight: 29 },
  author: { fontSize: 14, color: COLORS.indigoMuted, marginTop: 4 },
  price: { fontSize: 22, fontWeight: '800', color: COLORS.primaryHover, marginTop: SPACING.md },
  metaGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: SPACING.md,
    marginTop: SPACING.lg,
    paddingTop: SPACING.lg,
    borderTopWidth: 1,
    borderTopColor: COLORS.border,
  },
  metaItem: { minWidth: '45%' },
  metaLabel: { fontSize: 11, color: COLORS.indigoLight, fontWeight: '600' },
  metaValue: { fontSize: 13, color: COLORS.indigo, fontWeight: '700', marginTop: 2 },
  wishBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    marginTop: SPACING.xl,
    height: 48,
    borderRadius: RADIUS.lg,
    borderWidth: 1.5,
    borderColor: COLORS.primary,
    backgroundColor: COLORS.primaryLight,
  },
  wishBtnActive: {
    backgroundColor: COLORS.primary,
  },
  wishBtnText: { fontSize: 14, fontWeight: '700', color: COLORS.primaryHover },
  wishBtnTextActive: { color: COLORS.white },
  feedback: { fontSize: 12, color: COLORS.successText, marginTop: SPACING.sm, textAlign: 'center', fontWeight: '600' },
  descCard: {
    backgroundColor: COLORS.surface,
    borderRadius: RADIUS.xl,
    borderWidth: 1,
    borderColor: COLORS.border,
    padding: SPACING.xl,
    ...SHADOWS.soft,
  },
  descTitle: { fontSize: 16, fontWeight: '800', color: COLORS.indigo, marginBottom: SPACING.sm },
  descText: { fontSize: 14, color: COLORS.indigoMuted, lineHeight: 22 },
  tradeActions: { flexDirection: 'row', gap: SPACING.sm, marginTop: SPACING.md },
  buyBtn: {
    flex: 1,
    backgroundColor: COLORS.primaryHover,
    borderRadius: RADIUS.lg,
    paddingVertical: 13,
    alignItems: 'center',
  },
  buyBtnText: { color: COLORS.white, fontSize: 14, fontWeight: '800' },
  exchangeBtn: {
    flex: 1,
    backgroundColor: COLORS.purpleText,
    borderRadius: RADIUS.lg,
    paddingVertical: 13,
    alignItems: 'center',
  },
  exchangeBtnText: { color: COLORS.white, fontSize: 14, fontWeight: '800' },
});
