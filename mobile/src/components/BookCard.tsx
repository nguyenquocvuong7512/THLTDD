import React from 'react';
import { StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { Image } from 'expo-image';
import { Book } from '../types/api';
import { COLORS, RADIUS, SHADOWS, SPACING } from '../constants/theme';
import { resolveImageUrl } from '../constants/config';

interface BookCardProps {
  book: Book;
  onPress: () => void;
  compact?: boolean;
}

const formatPrice = (price: string | number): string => {
  const num = Number(price);
  if (Number.isNaN(num) || num <= 0) return 'Thương lượng';
  return `${num.toLocaleString('vi-VN')} đ`;
};

const getListingBadge = (type: string) => {
  switch (type) {
    case 'EXCHANGE':
      return { label: 'Trao đổi', bg: COLORS.purpleBg, text: COLORS.purpleText, border: COLORS.purpleBorder };
    case 'BOTH':
      return { label: 'Bán & Đổi', bg: COLORS.successBg, text: COLORS.successText, border: COLORS.successBorder };
    default:
      return { label: 'Bán sách', bg: COLORS.primaryLight, text: COLORS.primaryHover, border: COLORS.primarySoft };
  }
};

export const BookCard: React.FC<BookCardProps> = ({ book, onPress, compact = false }) => {
  const badge = getListingBadge(book.listing_type);
  const coverUrl = resolveImageUrl(book.primary_image?.image_url);

  return (
    <TouchableOpacity
      activeOpacity={0.85}
      onPress={onPress}
      style={[styles.card, compact && styles.cardCompact]}
    >
      <View style={styles.imageWrapper}>
        <Image source={{ uri: coverUrl }} style={styles.cover} contentFit="cover" transition={200} />
        <View style={[styles.badge, { backgroundColor: badge.bg, borderColor: badge.border }]}>
          <Text style={[styles.badgeText, { color: badge.text }]}>{badge.label}</Text>
        </View>
      </View>

      <View style={styles.body}>
        {book.category?.name ? (
          <Text style={styles.category} numberOfLines={1}>
            {book.category.name}
          </Text>
        ) : null}
        <Text style={styles.title} numberOfLines={2}>
          {book.title}
        </Text>
        <Text style={styles.author} numberOfLines={1}>
          {book.author}
        </Text>

        <View style={styles.footer}>
          <Text style={styles.price}>
            {book.listing_type === 'EXCHANGE' ? 'Trao đổi' : formatPrice(book.price)}
          </Text>
          <Text style={styles.condition}>{book.condition_percent}%</Text>
        </View>
      </View>
    </TouchableOpacity>
  );
};

const styles = StyleSheet.create({
  card: {
    backgroundColor: COLORS.surface,
    borderRadius: RADIUS.lg,
    borderWidth: 1,
    borderColor: COLORS.border,
    overflow: 'hidden',
    ...SHADOWS.card,
  },
  cardCompact: {
    width: 168,
    marginRight: SPACING.md,
  },
  imageWrapper: {
    position: 'relative',
    width: '100%',
    aspectRatio: 3 / 4,
    backgroundColor: COLORS.surfaceWarm,
  },
  cover: {
    width: '100%',
    height: '100%',
  },
  badge: {
    position: 'absolute',
    top: SPACING.sm,
    left: SPACING.sm,
    paddingHorizontal: SPACING.sm,
    paddingVertical: 3,
    borderRadius: RADIUS.full,
    borderWidth: 1,
  },
  badgeText: {
    fontSize: 10,
    fontWeight: '700',
  },
  body: {
    padding: SPACING.md,
  },
  category: {
    fontSize: 11,
    fontWeight: '600',
    color: COLORS.primaryHover,
    marginBottom: 2,
  },
  title: {
    fontSize: 14,
    fontWeight: '700',
    color: COLORS.indigo,
    lineHeight: 19,
    minHeight: 38,
  },
  author: {
    fontSize: 12,
    color: COLORS.indigoMuted,
    marginTop: 4,
  },
  footer: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginTop: SPACING.sm,
    paddingTop: SPACING.sm,
    borderTopWidth: 1,
    borderTopColor: COLORS.border,
  },
  price: {
    fontSize: 13,
    fontWeight: '800',
    color: COLORS.primaryHover,
  },
  condition: {
    fontSize: 11,
    fontWeight: '600',
    color: COLORS.successText,
    backgroundColor: COLORS.successBg,
    paddingHorizontal: 6,
    paddingVertical: 2,
    borderRadius: RADIUS.sm,
  },
});
