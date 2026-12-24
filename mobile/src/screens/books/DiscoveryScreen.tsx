import React, { useCallback, useEffect, useState } from 'react';
import {
  FlatList,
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
  }, [query, selectedCategoryId]);

  useEffect(() => {
    fetchBooks();
  }, [fetchBooks]);

  return (
    <View style={styles.container}>
      <View style={styles.topBar}>
        <View style={styles.searchBox}>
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
            <View style={styles.gridItem}>
              <BookCard
                book={item}
                onPress={() => navigation.navigate('BookDetail', { bookId: item.id })}
              />
            </View>
          )}
        />
      )}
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
  searchInput: { flex: 1, fontSize: 14, color: COLORS.indigo },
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
