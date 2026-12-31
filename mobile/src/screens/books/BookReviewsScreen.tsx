import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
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
import { StateView } from '../../components/StateView';
import { resolveImageUrl } from '../../constants/config';
import { COLORS, RADIUS, SHADOWS, SPACING } from '../../constants/theme';
import { useToast } from '../../contexts/ToastContext';
import { RootStackParamList } from '../../navigation/types';
import { extractErrorMessage } from '../../services/api';
import { bookService } from '../../services/bookService';
import { BookReview } from '../../types/api';

type Props = NativeStackScreenProps<RootStackParamList, 'BookReviews'>;

export const BookReviewsScreen: React.FC<Props> = ({ route }) => {
  const { bookId } = route.params;
  const { showToast } = useToast();

  const [reviews, setReviews] = useState<BookReview[]>([]);
  const [avgRating, setAvgRating] = useState(0);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const [reviewRating, setReviewRating] = useState(5);
  const [reviewComment, setReviewComment] = useState('');
  const [reviewImage, setReviewImage] = useState<{ uri: string; name?: string; type?: string } | null>(null);
  const [submittingReview, setSubmittingReview] = useState(false);

  const fetchReviews = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const res = await bookService.getBookReviews(bookId);
      if (res.success && res.data) {
        setReviews(res.data.reviews || []);
        setAvgRating(res.data.avg_rating || 0);
      }
    } catch (err) {
      setError(extractErrorMessage(err, 'Không thể tải danh sách đánh giá.'));
    } finally {
      setLoading(false);
    }
  }, [bookId]);

  useEffect(() => {
    fetchReviews();
  }, [fetchReviews]);

  const handlePickImage = async () => {
    const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!perm.granted) {
      showToast('Vui lòng cấp quyền truy cập thư viện ảnh.', 'error');
      return;
    }
    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ['images'],
      allowsMultipleSelection: false,
      quality: 0.8,
    });
    if (!result.canceled && result.assets.length > 0) {
      const asset = result.assets[0];
      setReviewImage({
        uri: asset.uri,
        name: asset.fileName || `review_${Date.now()}.jpg`,
        type: asset.mimeType || 'image/jpeg',
      });
    }
  };

  const handleSubmit = async () => {
    setSubmittingReview(true);
    try {
      const res = await bookService.createBookReview(bookId, {
        rating: reviewRating,
        comment: reviewComment.trim() || undefined,
        image: reviewImage,
      });
      if (res.success) {
        setReviewComment('');
        setReviewImage(null);
        setReviewRating(5);
        showToast(
          res.message || 'Đánh giá của bạn đã được gửi và đang chờ Admin duyệt.',
          'success'
        );
      }
    } catch (err) {
      showToast(extractErrorMessage(err, 'Không thể gửi đánh giá.'), 'error');
    } finally {
      setSubmittingReview(false);
    }
  };

  if (loading) {
    return <StateView type="loading" message="Đang tải đánh giá..." />;
  }

  if (error) {
    return <StateView type="error" message={error} onRetry={fetchReviews} />;
  }

  return (
    <ScrollView style={styles.container} contentContainerStyle={styles.content}>
      <View style={styles.card}>
        <View style={styles.header}>
          <Text style={styles.title}>Viết đánh giá của bạn</Text>
          {reviews.length > 0 ? (
            <View style={styles.avgBadge}>
              <Ionicons name="star" size={14} color={COLORS.warningText} />
              <Text style={styles.avgText}>
                {avgRating} ({reviews.length})
              </Text>
            </View>
          ) : null}
        </View>

        <View style={styles.starsRow}>
          {[1, 2, 3, 4, 5].map((star) => (
            <TouchableOpacity key={star} onPress={() => setReviewRating(star)}>
              <Ionicons
                name={star <= reviewRating ? 'star' : 'star-outline'}
                size={28}
                color={COLORS.warningText}
              />
            </TouchableOpacity>
          ))}
        </View>

        <TextInput
          style={styles.input}
          placeholder="Viết nhận xét về cuốn sách..."
          placeholderTextColor={COLORS.indigoLight}
          value={reviewComment}
          onChangeText={setReviewComment}
          multiline
          numberOfLines={3}
        />

        <View style={styles.actionsRow}>
          <TouchableOpacity style={styles.pickImgBtn} onPress={handlePickImage}>
            <Ionicons name="image-outline" size={18} color={COLORS.primaryHover} />
            <Text style={styles.pickImgText}>
              {reviewImage ? 'Đổi ảnh' : 'Thêm ảnh'}
            </Text>
          </TouchableOpacity>

          <TouchableOpacity
            style={styles.submitBtn}
            disabled={submittingReview}
            onPress={handleSubmit}
          >
            {submittingReview ? (
              <ActivityIndicator size="small" color={COLORS.white} />
            ) : (
              <Text style={styles.submitText}>Gửi đánh giá</Text>
            )}
          </TouchableOpacity>
        </View>

        {reviewImage ? (
          <View style={styles.previewWrap}>
            <Image source={{ uri: reviewImage.uri }} style={styles.previewImg} contentFit="cover" />
            <TouchableOpacity style={styles.removeImg} onPress={() => setReviewImage(null)}>
              <Ionicons name="close-circle" size={20} color={COLORS.errorText} />
            </TouchableOpacity>
          </View>
        ) : null}
      </View>

      <View style={styles.card}>
        <Text style={styles.title}>
          Đánh giá từ người dùng khác ({reviews.length})
        </Text>

        {reviews.length === 0 ? (
          <Text style={styles.emptyText}>
            Chưa có đánh giá nào được duyệt cho sách này.
          </Text>
        ) : (
          reviews.map((rev) => {
            const revImg = rev.image_url ? resolveImageUrl(rev.image_url) : null;
            return (
              <View key={rev.id} style={styles.reviewItem}>
                <View style={styles.reviewItemHeader}>
                  <Text style={styles.reviewUser}>{rev.user?.full_name || 'Người dùng'}</Text>
                  <View style={styles.reviewStarsSmall}>
                    {[1, 2, 3, 4, 5].map((s) => (
                      <Ionicons
                        key={s}
                        name={s <= rev.rating ? 'star' : 'star-outline'}
                        size={13}
                        color={COLORS.warningText}
                      />
                    ))}
                  </View>
                </View>
                {rev.comment ? <Text style={styles.reviewComment}>{rev.comment}</Text> : null}
                {revImg ? (
                  <Image source={{ uri: revImg }} style={styles.reviewImg} contentFit="cover" />
                ) : null}
              </View>
            );
          })
        )}
      </View>
    </ScrollView>
  );
};

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },
  content: { padding: SPACING.lg, paddingBottom: 40, gap: SPACING.md },
  card: {
    backgroundColor: COLORS.surface,
    borderRadius: RADIUS.xl,
    borderWidth: 1,
    borderColor: COLORS.border,
    padding: SPACING.xl,
    ...SHADOWS.soft,
  },
  header: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: SPACING.sm,
  },
  title: { fontSize: 16, fontWeight: '800', color: COLORS.indigo, marginBottom: SPACING.sm },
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
  starsRow: { flexDirection: 'row', gap: 8, marginBottom: SPACING.md },
  input: {
    backgroundColor: COLORS.surfaceWarm,
    borderWidth: 1,
    borderColor: COLORS.border,
    borderRadius: RADIUS.md,
    paddingHorizontal: SPACING.md,
    paddingVertical: 10,
    fontSize: 14,
    color: COLORS.indigo,
    minHeight: 80,
    textAlignVertical: 'top',
  },
  actionsRow: { flexDirection: 'row', gap: SPACING.sm, marginTop: SPACING.md },
  pickImgBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    paddingHorizontal: SPACING.md,
    paddingVertical: 11,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.primaryHover,
    backgroundColor: COLORS.primaryLight,
  },
  pickImgText: { fontSize: 13, fontWeight: '700', color: COLORS.primaryHover },
  submitBtn: {
    flex: 1,
    backgroundColor: COLORS.primaryHover,
    borderRadius: RADIUS.md,
    paddingVertical: 11,
    alignItems: 'center',
    justifyContent: 'center',
  },
  submitText: { color: COLORS.white, fontSize: 14, fontWeight: '800' },
  previewWrap: { position: 'relative', marginTop: SPACING.md, alignSelf: 'flex-start' },
  previewImg: { width: 88, height: 88, borderRadius: RADIUS.sm },
  removeImg: {
    position: 'absolute',
    top: -6,
    right: -6,
    backgroundColor: COLORS.surface,
    borderRadius: RADIUS.full,
  },
  emptyText: { fontSize: 13, color: COLORS.indigoMuted, fontStyle: 'italic' },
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
  reviewUser: { fontSize: 14, fontWeight: '700', color: COLORS.indigo },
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
