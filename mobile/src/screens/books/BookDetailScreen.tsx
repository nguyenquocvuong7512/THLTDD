import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { Image } from 'expo-image';
import * as ImagePicker from 'expo-image-picker';
import { Ionicons } from '@expo/vector-icons';
import { NativeStackScreenProps } from '@react-navigation/native-stack';
import { bookService } from '../../services/bookService';
import { orderService } from '../../services/orderService';
import { wishlistService } from '../../services/wishlistService';
import { extractErrorMessage } from '../../services/api';
import { useAuth } from '../../contexts/AuthContext';
import { useCart } from '../../contexts/CartContext';
import { useToast } from '../../contexts/ToastContext';
import { Book, BookReview } from '../../types/api';
import { StateView } from '../../components/StateView';
import { COLORS, RADIUS, SHADOWS, SPACING } from '../../constants/theme';
import { resolveImageUrl } from '../../constants/config';
import { RootStackParamList } from '../../navigation/types';

type Props = NativeStackScreenProps<RootStackParamList, 'BookDetail'>;

export const BookDetailScreen: React.FC<Props> = ({ route, navigation }) => {
  const { bookId } = route.params;
  const { user } = useAuth();
  const { addToCart, totalCount } = useCart();
  const { showToast } = useToast();
  const [reviews, setReviews] = useState<BookReview[]>([]);
  const [avgRating, setAvgRating] = useState(0);
  const [reviewRating, setReviewRating] = useState(5);
  const [reviewComment, setReviewComment] = useState('');
  const [reviewImage, setReviewImage] = useState<{ uri: string; name?: string; type?: string } | null>(null);
  const [submittingReview, setSubmittingReview] = useState(false);
  const [book, setBook] = useState<Book | null>(null);
  const [isWishlisted, setIsWishlisted] = useState(false);
  const [togglingWish, setTogglingWish] = useState(false);
  const [ordering, setOrdering] = useState(false);
  const [voucherCode, setVoucherCode] = useState('');
  const [applyingVoucher, setApplyingVoucher] = useState(false);
  const [appliedVoucher, setAppliedVoucher] = useState<{ code: string; discountAmount: number } | null>(null);
  const [voucherError, setVoucherError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [feedback, setFeedback] = useState<string | null>(null);

  const fetchDetail = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const [bookRes, wishRes, reviewsRes] = await Promise.all([
        bookService.getBookDetail(bookId),
        wishlistService.checkWishlist(bookId).catch(() => null),
        bookService.getBookReviews(bookId).catch(() => null),
      ]);
      if (reviewsRes?.success && reviewsRes.data) {
        setReviews(reviewsRes.data.reviews || []);
        setAvgRating(reviewsRes.data.avg_rating || 0);
      }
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
              {['SELL', 'BOTH'].includes(book.listing_type) ? (
                  <View style={styles.actionButtonsRow}>
                    <TouchableOpacity
                      style={styles.buyBtn}
                      disabled={ordering}
                    onPress={() => {
                      const basePrice = Number(book.price || 0);
                      const discount = appliedVoucher ? appliedVoucher.discountAmount : 0;
                      const estimatedTotal = Math.max(0, basePrice - discount) + 20000;
                      Alert.alert(
                        'Xác nhận đặt mua',
                        `Đặt mua "${book.title}"?\nTạm tính: ${estimatedTotal.toLocaleString('vi-VN')} đ (COD, gồm 20.000 đ phí ship${appliedVoucher ? `, đã giảm ${discount.toLocaleString('vi-VN')} đ` : ''})`,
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
                                  voucher_code: appliedVoucher?.code || null,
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
                    <TouchableOpacity
                      style={styles.cartBtn}
                      onPress={() => {
                        addToCart(book, 1);
                        showToast(`Đã thêm "${book.title}" vào giỏ hàng (${totalCount + 1})`, 'success');
                      }}
                    >
                      <Ionicons name="cart-outline" size={18} color={COLORS.primaryHover} />
                      <Text style={styles.cartBtnText}>Thêm giỏ hàng</Text>
                    </TouchableOpacity>
                  </View>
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

      <TouchableOpacity
        style={styles.reviewNavCard}
        activeOpacity={0.8}
        onPress={() =>
          navigation.navigate('BookReviews', {
            bookId: book.id,
            bookTitle: book.title,
          })
        }
      >
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: SPACING.sm }}>
          <Ionicons name="star" size={20} color={COLORS.warningText} />
          <View>
            <Text style={styles.descTitle}>Đánh giá & Bình luận</Text>
            <Text style={{ fontSize: 12, color: COLORS.indigoMuted }}>
              {reviews.length > 0
                ? `${avgRating} ★ (${reviews.length} đánh giá đã duyệt)`
                : 'Xem & viết đánh giá cho sách này'}
            </Text>
          </View>
        </View>
        <Ionicons name="chevron-forward" size={20} color={COLORS.indigoLight} />
      </TouchableOpacity>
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
  tradeActions: { flexDirection: 'column', gap: SPACING.sm, marginTop: SPACING.md },
  actionButtonsRow: { flexDirection: 'row', gap: SPACING.sm },
  buyBtn: {
    flex: 1,
    backgroundColor: COLORS.primaryHover,
    borderRadius: RADIUS.lg,
    paddingVertical: 13,
    alignItems: 'center',
  },
  buyBtnText: { color: COLORS.white, fontSize: 14, fontWeight: '800' },
  cartBtn: {
    flex: 1,
    flexDirection: 'row',
    gap: 6,
    backgroundColor: COLORS.primaryLight,
    borderWidth: 1,
    borderColor: COLORS.primaryHover,
    borderRadius: RADIUS.lg,
    paddingVertical: 13,
    alignItems: 'center',
    justifyContent: 'center',
  },
  cartBtnText: { color: COLORS.primaryHover, fontSize: 14, fontWeight: '800' },
  exchangeBtn: {
    flex: 1,
    backgroundColor: COLORS.purpleText,
    borderRadius: RADIUS.lg,
    paddingVertical: 13,
    alignItems: 'center',
  },
  exchangeBtnText: { color: COLORS.white, fontSize: 14, fontWeight: '800' },
  reviewNavCard: {
    backgroundColor: COLORS.surface,
    marginTop: SPACING.md,
    borderRadius: RADIUS.xl,
    borderWidth: 1,
    borderColor: COLORS.border,
    padding: SPACING.xl,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    ...SHADOWS.soft,
  },
  otherReviewsTitle: {
    fontSize: 14,
    fontWeight: '800',
    color: COLORS.indigo,
    marginBottom: SPACING.sm,
  },
  reviewHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginBottom: SPACING.md,
  },
  avgBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: COLORS.warningBg,
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: RADIUS.full,
  },
  avgText: { fontSize: 12, fontWeight: '700', color: COLORS.warningText },
  reviewForm: {
    backgroundColor: COLORS.surfaceWarm,
    borderRadius: RADIUS.md,
    padding: SPACING.md,
    marginBottom: SPACING.md,
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  reviewFormLabel: { fontSize: 13, fontWeight: '700', color: COLORS.indigo, marginBottom: 6 },
  starsRow: { flexDirection: 'row', gap: 6, marginBottom: SPACING.sm },
  reviewInput: {
    backgroundColor: COLORS.surface,
    borderWidth: 1,
    borderColor: COLORS.border,
    borderRadius: RADIUS.md,
    paddingHorizontal: SPACING.md,
    paddingVertical: 10,
    fontSize: 14,
    color: COLORS.indigo,
    minHeight: 72,
    textAlignVertical: 'top',
  },
  reviewActionsRow: {
    flexDirection: 'row',
    gap: SPACING.sm,
    marginTop: SPACING.sm,
  },
  pickReviewImgBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    paddingHorizontal: SPACING.md,
    paddingVertical: 10,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.primaryHover,
    backgroundColor: COLORS.primaryLight,
  },
  pickReviewImgText: { fontSize: 13, fontWeight: '700', color: COLORS.primaryHover },
  submitReviewBtn: {
    flex: 1,
    backgroundColor: COLORS.primaryHover,
    borderRadius: RADIUS.md,
    paddingVertical: 10,
    alignItems: 'center',
    justifyContent: 'center',
  },
  submitReviewText: { color: COLORS.white, fontSize: 13, fontWeight: '800' },
  reviewPreviewWrap: { position: 'relative', marginTop: SPACING.sm, alignSelf: 'flex-start' },
  reviewPreviewImg: { width: 80, height: 80, borderRadius: RADIUS.sm },
  removeReviewImg: {
    position: 'absolute',
    top: -6,
    right: -6,
    backgroundColor: COLORS.surface,
    borderRadius: RADIUS.full,
  },
  emptyReviewText: { fontSize: 13, color: COLORS.indigoMuted, fontStyle: 'italic' },
  reviewItem: {
    borderTopWidth: 1,
    borderTopColor: COLORS.borderLight,
    paddingTop: SPACING.md,
    marginTop: SPACING.sm,
  },
  reviewItemHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 4,
  },
  reviewUser: { fontSize: 13, fontWeight: '700', color: COLORS.indigo },
  reviewStarsSmall: { flexDirection: 'row', gap: 2 },
  reviewComment: { fontSize: 13, color: COLORS.indigoMuted, lineHeight: 19 },
  reviewImg: {
    width: 120,
    height: 120,
    borderRadius: RADIUS.sm,
    marginTop: SPACING.xs,
    backgroundColor: COLORS.surfaceWarm,
  },
});
