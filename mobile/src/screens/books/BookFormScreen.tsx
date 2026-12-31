import React, { useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  Platform,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { Image } from 'expo-image';
import * as ImagePicker from 'expo-image-picker';
import { RouteProp, useNavigation, useRoute } from '@react-navigation/native';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { Ionicons } from '@expo/vector-icons';
import { StateView } from '../../components/StateView';
import { resolveImageUrl } from '../../constants/config';
import { COLORS, RADIUS, SHADOWS, SPACING } from '../../constants/theme';
import { RootStackParamList } from '../../navigation/types';
import { extractErrorMessage } from '../../services/api';
import { useToast } from '../../contexts/ToastContext';
import { bookService } from '../../services/bookService';
import { categoryService } from '../../services/categoryService';
import { BookImage, Category } from '../../types/api';

type RouteProps = RouteProp<RootStackParamList, 'BookForm'>;
type NavProp = NativeStackNavigationProp<RootStackParamList>;

const CONDITIONS = [
  { value: 'NEW', label: 'Mới 100%' },
  { value: 'LIKE_NEW', label: 'Như mới' },
  { value: 'GOOD', label: 'Tốt' },
  { value: 'FAIR', label: 'Khá' },
];

const LISTING_TYPES = [
  { value: 'SELL', label: 'Chỉ bán' },
  { value: 'EXCHANGE', label: 'Chỉ trao đổi' },
  { value: 'BOTH', label: 'Bán & Trao đổi' },
];

export const BookFormScreen: React.FC = () => {
  const route = useRoute<RouteProps>();
  const navigation = useNavigation<NavProp>();
  const { showToast, showConfirm } = useToast();
  const bookId = route.params?.bookId;
  const isEdit = Boolean(bookId);

  const [categories, setCategories] = useState<Category[]>([]);
  const [categoryDropdownOpen, setCategoryDropdownOpen] = useState(false);
  const [loadingInit, setLoadingInit] = useState(true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const [title, setTitle] = useState('');
  const [author, setAuthor] = useState('');
  const [categoryId, setCategoryId] = useState<number | null>(null);
  const [bookCondition, setBookCondition] = useState('GOOD');
  const [conditionPercent, setConditionPercent] = useState('90');
  const [listingType, setListingType] = useState('SELL');
  const [price, setPrice] = useState('');
  const [stockQuantity, setStockQuantity] = useState('1');
  const [isbn, setIsbn] = useState('');
  const [publisher, setPublisher] = useState('');
  const [publishYear, setPublishYear] = useState('');
  const [description, setDescription] = useState('');

  const [existingImages, setExistingImages] = useState<BookImage[]>([]);
  const [deletedImageIds, setDeletedImageIds] = useState<number[]>([]);
  const [pickedImages, setPickedImages] = useState<Array<{ uri: string; name?: string; type?: string }>>([]);

  useEffect(() => {
    navigation.setOptions({ title: isEdit ? 'Chỉnh sửa sách' : 'Đăng sách mới' });
  }, [isEdit, navigation]);

  useEffect(() => {
    const init = async () => {
      setLoadingInit(true);
      try {
        const catRes = await categoryService.getCategories();
        if (catRes.success) {
          const list = catRes.data || [];
          setCategories(list);
          if (!isEdit && list.length > 0) {
            setCategoryId(list[0].id);
          }
        }

        if (bookId) {
          const bookRes = await bookService.getBookDetail(bookId);
          if (bookRes.success && bookRes.data) {
            const b = bookRes.data;
            setTitle(b.title);
            setAuthor(b.author);
            setCategoryId(b.category_id);
            setBookCondition(b.book_condition || 'GOOD');
            setConditionPercent(String(b.condition_percent || 90));
            setListingType(b.listing_type || 'SALE');
            setPrice(String(b.price ?? 0));
            setStockQuantity(String(b.stock_quantity || 1));
            setIsbn(b.isbn || '');
            setPublisher(b.publisher || '');
            setPublishYear(b.publish_year ? String(b.publish_year) : '');
            setDescription(b.description || '');
            setExistingImages(b.images || (b.primary_image ? [b.primary_image] : []));
          }
        }
      } catch (err) {
        setError(extractErrorMessage(err, 'Không thể tải dữ liệu biểu mẫu.'));
      } finally {
        setLoadingInit(false);
      }
    };
    init();
  }, [bookId, isEdit]);

  const handlePickImages = async () => {
    const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!perm.granted) {
      Alert.alert('Quyền truy cập', 'Vui lòng cấp quyền truy cập thư viện ảnh để tải ảnh sách.');
      return;
    }

    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ['images'],
      allowsMultipleSelection: true,
      selectionLimit: 5,
      quality: 0.8,
    });

    if (!result.canceled && result.assets.length > 0) {
      const selected = result.assets.slice(0, 5).map((asset, idx) => ({
        uri: asset.uri,
        name: asset.fileName || `book_${Date.now()}_${idx}.jpg`,
        type: asset.mimeType || 'image/jpeg',
      }));
      setPickedImages((prev) => [...prev, ...selected].slice(0, 5));
    }
  };

  const handleSubmit = async () => {
    setError(null);
    if (!title.trim()) {
      const msg = 'Vui lòng nhập tên sách.';
      setError(msg);
      showToast(msg, 'error');
      return;
    }
    if (!author.trim()) {
      const msg = 'Vui lòng nhập tên tác giả.';
      setError(msg);
      showToast(msg, 'error');
      return;
    }
    if (!categoryId) {
      const msg = 'Vui lòng chọn thể loại sách.';
      setError(msg);
      showToast(msg, 'error');
      return;
    }

    const numericPrice = Number(price || 0);
    if ((listingType === 'SELL' || listingType === 'BOTH') && (Number.isNaN(numericPrice) || numericPrice <= 0)) {
      const msg = 'Vui lòng nhập giá bán hợp lệ lớn hơn 0.';
      setError(msg);
      showToast(msg, 'error');
      return;
    }

    const numericPercent = Number(conditionPercent || 90);
    if (Number.isNaN(numericPercent) || numericPercent < 10 || numericPercent > 100) {
      const msg = 'Độ mới (%) phải từ 10 đến 100.';
      setError(msg);
      showToast(msg, 'error');
      return;
    }

    const numericStock = Number(stockQuantity || 1);
    if (Number.isNaN(numericStock) || numericStock < 1) {
      const msg = 'Số lượng phải ít nhất là 1.';
      setError(msg);
      showToast(msg, 'error');
      return;
    }

    setSaving(true);
    try {
      const payload = {
        category_id: categoryId,
        title: title.trim(),
        author: author.trim(),
        book_condition: bookCondition,
        condition_percent: numericPercent,
        listing_type: listingType,
        price: listingType === 'EXCHANGE' ? 0 : numericPrice,
        stock_quantity: numericStock,
        isbn: isbn.trim() || null,
        publisher: publisher.trim() || null,
        publish_year: publishYear.trim() ? Number(publishYear.trim()) : null,
        description: description.trim() || null,
      };

      let savedId = bookId;
      if (isEdit && bookId) {
        await bookService.updateBook(bookId, payload);
        for (const imgId of deletedImageIds) {
          await bookService.deleteBookImage(bookId, imgId);
        }
      } else {
        const res = await bookService.createBook(payload);
        savedId = res.data?.id;
      }

      if (savedId && pickedImages.length > 0) {
        await bookService.uploadBookImages(savedId, pickedImages);
      }

      const successMsg = isEdit ? 'Đã cập nhật thông tin sách thành công.' : 'Đã đăng sách mới thành công.';
      showToast(successMsg, 'success');
      navigation.goBack();
    } catch (err) {
      const msg = extractErrorMessage(err, 'Không thể lưu thông tin sách.');
      setError(msg);
      showToast(msg, 'error');
    } finally {
      setSaving(false);
    }
  };

  if (loadingInit) {
    return <StateView type="loading" />;
  }

  return (
    <ScrollView style={styles.container} contentContainerStyle={styles.content}>
      <View style={styles.card}>
        <Text style={styles.label}>Tên sách *</Text>
        <TextInput
          style={styles.input}
          value={title}
          onChangeText={setTitle}
          placeholder="Ví dụ: Đắc Nhân Tâm"
          placeholderTextColor={COLORS.indigoLight}
        />

        <Text style={styles.label}>Tác giả *</Text>
        <TextInput
          style={styles.input}
          value={author}
          onChangeText={setAuthor}
          placeholder="Ví dụ: Dale Carnegie"
          placeholderTextColor={COLORS.indigoLight}
        />

        <Text style={styles.label}>Thể loại *</Text>
        <TouchableOpacity
          style={styles.dropdownTrigger}
          activeOpacity={0.75}
          onPress={() => setCategoryDropdownOpen((prev) => !prev)}
        >
          <Text style={styles.dropdownTriggerText}>
            {categories.find((c) => c.id === categoryId)?.name || 'Chọn thể loại sách'}
          </Text>
          <Ionicons
            name={categoryDropdownOpen ? 'chevron-up' : 'chevron-down'}
            size={18}
            color={COLORS.indigoMuted}
          />
        </TouchableOpacity>
        {categoryDropdownOpen ? (
          <View style={styles.dropdownList}>
            <ScrollView nestedScrollEnabled style={styles.dropdownScroll}>
              {categories.map((cat) => {
                const active = categoryId === cat.id;
                return (
                  <TouchableOpacity
                    key={cat.id}
                    style={[styles.dropdownItem, active && styles.dropdownItemActive]}
                    onPress={() => {
                      setCategoryId(cat.id);
                      setCategoryDropdownOpen(false);
                    }}
                  >
                    <Text style={[styles.dropdownItemText, active && styles.dropdownItemTextActive]}>
                      {cat.name}
                    </Text>
                    {active ? (
                      <Ionicons name="checkmark" size={16} color={COLORS.primaryHover} />
                    ) : null}
                  </TouchableOpacity>
                );
              })}
            </ScrollView>
          </View>
        ) : null}

        <Text style={styles.label}>Hình thức *</Text>
        <View style={styles.chipWrap}>
          {LISTING_TYPES.map((item) => {
            const active = listingType === item.value;
            return (
              <TouchableOpacity
                key={item.value}
                style={[styles.chip, active && styles.chipActive]}
                onPress={() => setListingType(item.value)}
              >
                <Text style={[styles.chipText, active && styles.chipTextActive]}>
                  {item.label}
                </Text>
              </TouchableOpacity>
            );
          })}
        </View>

        {listingType !== 'EXCHANGE' ? (
          <>
            <Text style={styles.label}>Giá bán (VNĐ) *</Text>
            <TextInput
              style={styles.input}
              value={price}
              onChangeText={setPrice}
              keyboardType="numeric"
              placeholder="Ví dụ: 75000"
              placeholderTextColor={COLORS.indigoLight}
            />
          </>
        ) : null}

        <Text style={styles.label}>Tình trạng sách *</Text>
        <View style={styles.chipWrap}>
          {CONDITIONS.map((item) => {
            const active = bookCondition === item.value;
            return (
              <TouchableOpacity
                key={item.value}
                style={[styles.chip, active && styles.chipActive]}
                onPress={() => setBookCondition(item.value)}
              >
                <Text style={[styles.chipText, active && styles.chipTextActive]}>
                  {item.label}
                </Text>
              </TouchableOpacity>
            );
          })}
        </View>

        <View style={styles.row}>
          <View style={styles.halfCol}>
            <Text style={styles.label}>Độ mới (%)</Text>
            <TextInput
              style={styles.input}
              value={conditionPercent}
              onChangeText={setConditionPercent}
              keyboardType="numeric"
              placeholder="90"
              placeholderTextColor={COLORS.indigoLight}
            />
          </View>
          <View style={styles.halfCol}>
            <Text style={styles.label}>Số lượng tồn kho *</Text>
            <TextInput
              style={styles.input}
              value={stockQuantity}
              onChangeText={setStockQuantity}
              keyboardType="numeric"
              placeholder="1"
              placeholderTextColor={COLORS.indigoLight}
            />
          </View>
        </View>

        <View style={styles.row}>
          <View style={styles.halfCol}>
            <Text style={styles.label}>Nhà xuất bản</Text>
            <TextInput
              style={styles.input}
              value={publisher}
              onChangeText={setPublisher}
              placeholder="NXB Trẻ"
              placeholderTextColor={COLORS.indigoLight}
            />
          </View>
          <View style={styles.halfCol}>
            <Text style={styles.label}>Năm xuất bản</Text>
            <TextInput
              style={styles.input}
              value={publishYear}
              onChangeText={setPublishYear}
              keyboardType="numeric"
              placeholder="2023"
              placeholderTextColor={COLORS.indigoLight}
            />
          </View>
        </View>

        <Text style={styles.label}>ISBN</Text>
        <TextInput
          style={styles.input}
          value={isbn}
          onChangeText={setIsbn}
          placeholder="Mã ISBN (nếu có)"
          placeholderTextColor={COLORS.indigoLight}
        />

        <Text style={styles.label}>Mô tả</Text>
        <TextInput
          style={[styles.input, styles.textArea]}
          value={description}
          onChangeText={setDescription}
          multiline
          numberOfLines={4}
          placeholder="Mô tả chi tiết tình trạng sách, ghi chú thêm..."
          placeholderTextColor={COLORS.indigoLight}
        />

        <Text style={styles.label}>Hình ảnh sách (tối đa 5 ảnh)</Text>
        <TouchableOpacity style={styles.pickBtn} onPress={handlePickImages}>
          <Ionicons name="images-outline" size={18} color={COLORS.primaryHover} />
          <Text style={styles.pickBtnText}>Chọn ảnh từ thư viện</Text>
        </TouchableOpacity>

        <View style={styles.imageGrid}>
          {existingImages.map((img) => {
            const url = resolveImageUrl(img.image_url);
            if (!url) return null;
            return (
              <View key={`old-${img.id}`} style={styles.thumbWrap}>
                <Image
                  source={{ uri: url }}
                  style={styles.thumb}
                  contentFit="cover"
                />
                {bookId ? (
                  <TouchableOpacity
                    style={styles.removeThumb}
                    onPress={() => {
                      showConfirm({
                        title: 'Xóa ảnh',
                        message: 'Bạn có chắc chắn muốn xóa ảnh này không?',
                        confirmText: 'Xóa',
                        destructive: true,
                        onConfirm: () => {
                          setExistingImages((prev) => prev.filter((item) => item.id !== img.id));
                          setDeletedImageIds((prev) => [...prev, img.id]);
                        },
                      });
                    }}
                  >
                    <Ionicons name="close-circle" size={20} color={COLORS.errorText} />
                  </TouchableOpacity>
                ) : null}
              </View>
            );
          })}
          {pickedImages.map((img, idx) => (
            <View key={`new-${idx}`} style={styles.thumbWrap}>
              <Image source={{ uri: img.uri }} style={styles.thumb} contentFit="cover" />
              <TouchableOpacity
                style={styles.removeThumb}
                onPress={() =>
                  setPickedImages((prev) => prev.filter((_, i) => i !== idx))
                }
              >
                <Ionicons name="close-circle" size={18} color={COLORS.errorText} />
              </TouchableOpacity>
            </View>
          ))}
        </View>

        <TouchableOpacity
          style={styles.submitBtn}
          onPress={handleSubmit}
          disabled={saving}
        >
          {saving ? (
            <ActivityIndicator color={COLORS.white} />
          ) : (
            <Text style={styles.submitText}>
              {isEdit ? 'Lưu thay đổi' : 'Đăng sách'}
            </Text>
          )}
        </TouchableOpacity>
      </View>
    </ScrollView>
  );
};

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },
  content: { padding: SPACING.lg, paddingBottom: SPACING.xxxl },
  card: {
    backgroundColor: COLORS.surface,
    borderRadius: RADIUS.xl,
    padding: SPACING.lg,
    borderWidth: 1,
    borderColor: COLORS.border,
    ...SHADOWS.card,
  },
  errorText: {
    backgroundColor: COLORS.errorBg,
    color: COLORS.errorText,
    padding: SPACING.md,
    borderRadius: RADIUS.md,
    marginBottom: SPACING.md,
    fontSize: 13,
    fontWeight: '600',
  },
  label: {
    fontSize: 13,
    fontWeight: '700',
    color: COLORS.indigo,
    marginTop: SPACING.md,
    marginBottom: SPACING.xs,
  },
  input: {
    backgroundColor: COLORS.surfaceSoft,
    borderWidth: 1,
    borderColor: COLORS.border,
    borderRadius: RADIUS.md,
    paddingHorizontal: SPACING.md,
    paddingVertical: 11,
    fontSize: 14,
    color: COLORS.indigo,
  },
  textArea: { minHeight: 92, textAlignVertical: 'top' },
  row: { flexDirection: 'row', gap: SPACING.md },
  halfCol: { flex: 1 },
  chipWrap: { flexDirection: 'row', flexWrap: 'wrap', gap: SPACING.xs },
  chip: {
    paddingHorizontal: SPACING.md,
    paddingVertical: 7,
    borderRadius: RADIUS.full,
    backgroundColor: COLORS.surfaceWarm,
    borderWidth: 1,
    borderColor: COLORS.border,
  },
  chipActive: {
    backgroundColor: COLORS.primaryHover,
    borderColor: COLORS.primaryHover,
  },
  chipText: { fontSize: 12, fontWeight: '700', color: COLORS.indigoMuted },
  chipTextActive: { color: COLORS.white },
  dropdownTrigger: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    backgroundColor: COLORS.surfaceWarm,
    borderWidth: 1,
    borderColor: COLORS.border,
    borderRadius: RADIUS.md,
    paddingHorizontal: SPACING.md,
    paddingVertical: 12,
  },
  dropdownTriggerText: {
    fontSize: 14,
    color: COLORS.indigo,
    fontWeight: '600',
  },
  dropdownList: {
    marginTop: SPACING.xs,
    backgroundColor: COLORS.surface,
    borderWidth: 1,
    borderColor: COLORS.border,
    borderRadius: RADIUS.md,
    maxHeight: 210,
    ...SHADOWS.sm,
  },
  dropdownScroll: { maxHeight: 210 },
  dropdownItem: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: SPACING.md,
    paddingVertical: 11,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.borderLight,
  },
  dropdownItemActive: {
    backgroundColor: COLORS.primaryLight,
  },
  dropdownItemText: {
    fontSize: 14,
    color: COLORS.indigo,
  },
  dropdownItemTextActive: {
    color: COLORS.primaryHover,
    fontWeight: '700',
  },
  pickBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: SPACING.xs,
    borderWidth: 1,
    borderStyle: 'dashed',
    borderColor: COLORS.primaryHover,
    borderRadius: RADIUS.md,
    paddingVertical: 12,
    backgroundColor: COLORS.primaryLight,
  },
  pickBtnText: { fontSize: 13, fontWeight: '700', color: COLORS.primaryHover },
  imageGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: SPACING.sm,
    marginTop: SPACING.sm,
  },
  thumbWrap: { position: 'relative' },
  thumb: {
    width: 70,
    height: 92,
    borderRadius: RADIUS.sm,
    backgroundColor: COLORS.surfaceWarm,
  },
  removeThumb: {
    position: 'absolute',
    top: -6,
    right: -6,
    backgroundColor: COLORS.surface,
    borderRadius: RADIUS.full,
    zIndex: 10,
    elevation: 3,
  },
  submitBtn: {
    backgroundColor: COLORS.primaryHover,
    borderRadius: RADIUS.lg,
    paddingVertical: 15,
    alignItems: 'center',
    marginTop: SPACING.xl,
  },
  submitText: { color: COLORS.white, fontSize: 15, fontWeight: '800' },
});
