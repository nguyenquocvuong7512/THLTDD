import React, { useCallback, useEffect, useState } from 'react';
import {
  FlatList,
  Modal,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
  useWindowDimensions,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { useNavigation } from '@react-navigation/native';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { bookService } from '../../services/bookService';
import { categoryService } from '../../services/categoryService';
import { extractErrorMessage } from '../../services/api';
import { Book, Category } from '../../types/api';
import { BookCard } from '../../components/BookCard';
import { StateView } from '../../components/StateView';
import { COLORS, RADIUS, SPACING } from '../../constants/theme';
import { RootStackParamList } from '../../navigation/types';

type NavProp = NativeStackNavigationProp<RootStackParamList>;

export const DiscoveryScreen: React.FC = () => {
  const navigation = useNavigation<NavProp>();
  const { width } = useWindowDimensions();
  const numColumns = width >= 900 ? 4 : width >= 600 ? 3 : 2;

  const [query, setQuery] = useState('');
  const [selectedCategoryId, setSelectedCategoryId] = useState<number | null>(null);
  const [listingType, setListingType] = useState<string | null>(null);
  const [bookCondition, setBookCondition] = useState<string | null>(null);
  const [minPrice, setMinPrice] = useState('');
  const [maxPrice, setMaxPrice] = useState('');
  const [sortBy, setSortBy] = useState<'newest' | 'price_asc' | 'price_desc' | 'title_asc'>('newest');
  const [filterVisible, setFilterVisible] = useState(false);

  const [draftListingType, setDraftListingType] = useState<string | null>(null);
  const [draftCondition, setDraftCondition] = useState<string | null>(null);
  const [draftMinPrice, setDraftMinPrice] = useState('');
  const [draftMaxPrice, setDraftMaxPrice] = useState('');
  const [draftSort, setDraftSort] = useState<'newest' | 'price_asc' | 'price_desc' | 'title_asc'>('newest');

  const [categories, setCategories] = useState<Category[]>([]);
  const [books, setBooks] = useState<Book[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    categoryService.getCategories().then((res) => {
      if (res.success) setCategories(res.data || []);
    }).catch(() => {});
  }, []);

  const fetchBooks = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const res = await bookService.getBooks({
        q: query.trim() || undefined,
        category_id: selectedCategoryId || undefined,
        listing_type: listingType || undefined,
        book_condition: bookCondition || undefined,
        min_price: minPrice ? Number(minPrice) : undefined,
        max_price: maxPrice ? Number(maxPrice) : undefined,
        sort: sortBy,
        per_page: 24,
      });
      if (res.success) {
        setBooks(res.data?.data || []);
      }
    } catch (err) {
      setError(extractErrorMessage(err, 'Không thể tải danh sách sách.'));
    } finally {
      setLoading(false);
    }
  }, [query, selectedCategoryId, listingType, bookCondition, minPrice, maxPrice, sortBy]);

  useEffect(() => {
    fetchBooks();
  }, [fetchBooks]);

  return (
    <View style={styles.container}>
      <View style={styles.topBar}>
        <View style={{ flexDirection: 'row', gap: 8, alignItems: 'center' }}>
          <View style={[styles.searchBox, { flex: 1 }]}>
            <Ionicons name="search-outline" size={18} color={COLORS.indigoMuted} />
            <TextInput
              style={styles.searchInput}
              placeholder="Tìm tên sách, tác giả, ISBN..."
              placeholderTextColor={COLORS.indigoLight}
              value={query}
              onChangeText={setQuery}
              onSubmitEditing={fetchBooks}
              returnKeyType="search"
            />
            {query ? (
              <TouchableOpacity onPress={() => setQuery('')}>
                <Ionicons name="close-circle" size={18} color={COLORS.indigoLight} />
              </TouchableOpacity>
            ) : null}
          </View>
          <TouchableOpacity
            style={{
              height: 44,
              paddingHorizontal: 12,
              borderRadius: RADIUS.lg,
              borderWidth: 1,
              borderColor:
                listingType || bookCondition || minPrice || maxPrice || sortBy !== 'newest'
                  ? COLORS.primaryHover
                  : COLORS.border,
              backgroundColor:
                listingType || bookCondition || minPrice || maxPrice || sortBy !== 'newest'
                  ? COLORS.primarySoft
                  : COLORS.background,
              flexDirection: 'row',
              alignItems: 'center',
              gap: 4,
            }}
            onPress={() => {
              setDraftListingType(listingType);
              setDraftCondition(bookCondition);
              setDraftMinPrice(minPrice);
              setDraftMaxPrice(maxPrice);
              setDraftSort(sortBy);
              setFilterVisible(true);
            }}
          >
            <Ionicons name="options-outline" size={18} color={COLORS.primaryHover} />
            <Text style={{ fontSize: 13, fontWeight: '700', color: COLORS.primaryHover }}>Lọc</Text>
          </TouchableOpacity>
        </View>

        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.filterRow}>
          <TouchableOpacity
            style={[styles.filterChip, selectedCategoryId === null && styles.filterChipActive]}
            onPress={() => setSelectedCategoryId(null)}
          >
            <Text style={[styles.filterText, selectedCategoryId === null && styles.filterTextActive]}>
              Tất cả
            </Text>
          </TouchableOpacity>
          {categories.map((cat) => {
            const active = selectedCategoryId === cat.id;
            return (
              <TouchableOpacity
                key={cat.id}
                style={[styles.filterChip, active && styles.filterChipActive]}
                onPress={() => setSelectedCategoryId(cat.id)}
              >
                <Text style={[styles.filterText, active && styles.filterTextActive]}>{cat.name}</Text>
              </TouchableOpacity>
            );
          })}
        </ScrollView>
      </View>

      {loading ? (
        <StateView type="loading" message="Đang tìm sách trên kệ..." />
      ) : error ? (
        <StateView type="error" message={error} onRetry={fetchBooks} />
      ) : books.length === 0 ? (
        <StateView type="empty" message="Không tìm thấy cuốn sách nào phù hợp." />
      ) : (
        <FlatList
          key={`grid-${numColumns}`}
          data={books}
          numColumns={numColumns}
          keyExtractor={(item) => String(item.id)}
          contentContainerStyle={styles.grid}
          columnWrapperStyle={styles.columnWrapper}
          renderItem={({ item }) => (
            <View style={{ flex: 1 / numColumns }}>
              <BookCard
                book={item}
                onPress={() => navigation.navigate('BookDetail', { bookId: item.id })}
              />
            </View>
          )}
        />
      )}

      <Modal visible={filterVisible} animationType="slide" transparent>
        <View style={{ flex: 1, backgroundColor: 'rgba(0,0,0,0.4)', justifyContent: 'flex-end' }}>
          <View
            style={{
              backgroundColor: COLORS.surface,
              borderTopLeftRadius: RADIUS.xxl,
              borderTopRightRadius: RADIUS.xxl,
              padding: SPACING.lg,
              maxHeight: '85%',
            }}
          >
            <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: SPACING.md }}>
              <Text style={{ fontSize: 17, fontWeight: '800', color: COLORS.indigo }}>Bộ lọc & Sắp xếp</Text>
              <TouchableOpacity onPress={() => setFilterVisible(false)}>
                <Ionicons name="close" size={22} color={COLORS.indigoMuted} />
              </TouchableOpacity>
            </View>

            <ScrollView showsVerticalScrollIndicator={false}>
              <Text style={{ fontSize: 13, fontWeight: '700', color: COLORS.indigo, marginBottom: 8 }}>Sắp xếp theo</Text>
              <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginBottom: SPACING.md }}>
                {[
                  { value: 'newest', label: 'Mới nhất' },
                  { value: 'price_asc', label: 'Giá tăng dần' },
                  { value: 'price_desc', label: 'Giá giảm dần' },
                  { value: 'title_asc', label: 'Tên A-Z' },
                ].map((opt) => (
                  <TouchableOpacity
                    key={opt.value}
                    style={[styles.filterChip, draftSort === opt.value && styles.filterChipActive]}
                    onPress={() => setDraftSort(opt.value as typeof draftSort)}
                  >
                    <Text style={[styles.filterText, draftSort === opt.value && styles.filterTextActive]}>
                      {opt.label}
                    </Text>
                  </TouchableOpacity>
                ))}
              </View>

              <Text style={{ fontSize: 13, fontWeight: '700', color: COLORS.indigo, marginBottom: 8 }}>Hình thức</Text>
              <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginBottom: SPACING.md }}>
                {[
                  { value: null, label: 'Tất cả' },
                  { value: 'SELL', label: 'Chỉ bán' },
                  { value: 'EXCHANGE', label: 'Chỉ trao đổi' },
                  { value: 'BOTH', label: 'Bán & Trao đổi' },
                ].map((opt) => (
                  <TouchableOpacity
                    key={String(opt.value)}
                    style={[styles.filterChip, draftListingType === opt.value && styles.filterChipActive]}
                    onPress={() => setDraftListingType(opt.value)}
                  >
                    <Text style={[styles.filterText, draftListingType === opt.value && styles.filterTextActive]}>
                      {opt.label}
                    </Text>
                  </TouchableOpacity>
                ))}
              </View>

              <Text style={{ fontSize: 13, fontWeight: '700', color: COLORS.indigo, marginBottom: 8 }}>Tình trạng sách</Text>
              <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginBottom: SPACING.md }}>
                {[
                  { value: null, label: 'Tất cả' },
                  { value: 'NEW', label: 'Mới 100%' },
                  { value: 'LIKE_NEW', label: 'Như mới' },
                  { value: 'GOOD', label: 'Tốt' },
                  { value: 'FAIR', label: 'Khá' },
                ].map((opt) => (
                  <TouchableOpacity
                    key={String(opt.value)}
                    style={[styles.filterChip, draftCondition === opt.value && styles.filterChipActive]}
                    onPress={() => setDraftCondition(opt.value)}
                  >
                    <Text style={[styles.filterText, draftCondition === opt.value && styles.filterTextActive]}>
                      {opt.label}
                    </Text>
                  </TouchableOpacity>
                ))}
              </View>

              <Text style={{ fontSize: 13, fontWeight: '700', color: COLORS.indigo, marginBottom: 8 }}>Khoảng giá (VNĐ)</Text>
              <View style={{ flexDirection: 'row', gap: 8, marginBottom: SPACING.lg }}>
                <TextInput
                  style={[styles.searchBox, { flex: 1, height: 42 }]}
                  placeholder="Giá từ"
                  placeholderTextColor={COLORS.indigoLight}
                  keyboardType="numeric"
                  value={draftMinPrice}
                  onChangeText={setDraftMinPrice}
                />
                <TextInput
                  style={[styles.searchBox, { flex: 1, height: 42 }]}
                  placeholder="Giá đến"
                  placeholderTextColor={COLORS.indigoLight}
                  keyboardType="numeric"
                  value={draftMaxPrice}
                  onChangeText={setDraftMaxPrice}
                />
              </View>
            </ScrollView>

            <View style={{ flexDirection: 'row', gap: 10, marginTop: SPACING.sm }}>
              <TouchableOpacity
                style={{
                  flex: 1,
                  height: 46,
                  borderRadius: RADIUS.lg,
                  borderWidth: 1,
                  borderColor: COLORS.border,
                  justifyContent: 'center',
                  alignItems: 'center',
                }}
                onPress={() => {
                  setDraftListingType(null);
                  setDraftCondition(null);
                  setDraftMinPrice('');
                  setDraftMaxPrice('');
                  setDraftSort('newest');
                  setListingType(null);
                  setBookCondition(null);
                  setMinPrice('');
                  setMaxPrice('');
                  setSortBy('newest');
                  setFilterVisible(false);
                }}
              >
                <Text style={{ fontWeight: '700', color: COLORS.indigoMuted }}>Xóa bộ lọc</Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={{
                  flex: 1,
                  height: 46,
                  borderRadius: RADIUS.lg,
                  backgroundColor: COLORS.primaryHover,
                  justifyContent: 'center',
                  alignItems: 'center',
                }}
                onPress={() => {
                  setListingType(draftListingType);
                  setBookCondition(draftCondition);
                  setMinPrice(draftMinPrice);
                  setMaxPrice(draftMaxPrice);
                  setSortBy(draftSort);
                  setFilterVisible(false);
                }}
              >
                <Text style={{ fontWeight: '700', color: COLORS.white }}>Áp dụng</Text>
              </TouchableOpacity>
            </View>
          </View>
        </View>
      </Modal>
    </View>
  );
};

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },
  topBar: {
    backgroundColor: COLORS.surface,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.border,
    padding: SPACING.lg,
    gap: SPACING.md,
  },
  searchBox: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: COLORS.background,
    borderWidth: 1,
    borderColor: COLORS.borderStrong,
    borderRadius: RADIUS.full,
    paddingHorizontal: SPACING.md,
    height: 44,
    maxWidth: 600,
  },
  searchInput: { flex: 1, minWidth: 0, fontSize: 14, color: COLORS.indigo },
  filterRow: { gap: SPACING.sm },
  filterChip: {
    paddingHorizontal: SPACING.md,
    paddingVertical: 6,
    borderRadius: RADIUS.full,
    backgroundColor: COLORS.background,
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  filterChipActive: {
    backgroundColor: COLORS.primary,
    borderColor: COLORS.primary,
  },
  filterText: { fontSize: 12, fontWeight: '600', color: COLORS.indigoMuted },
  filterTextActive: { color: COLORS.white },
  grid: { padding: SPACING.lg, maxWidth: 1080, width: '100%', alignSelf: 'center' },
  columnWrapper: { gap: SPACING.md, marginBottom: SPACING.md },
  gridItem: { flex: 1 },
});
