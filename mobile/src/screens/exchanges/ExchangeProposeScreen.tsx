import React, { useEffect, useState } from 'react';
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
import { RouteProp, useNavigation, useRoute } from '@react-navigation/native';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { StateView } from '../../components/StateView';
import { COLORS, RADIUS, SHADOWS, SPACING } from '../../constants/theme';
import { RootStackParamList } from '../../navigation/types';
import { extractErrorMessage } from '../../services/api';
import { bookService } from '../../services/bookService';
import { exchangeService } from '../../services/exchangeService';
import { Book } from '../../types/api';

type RouteProps = RouteProp<RootStackParamList, 'ExchangePropose'>;
type NavProp = NativeStackNavigationProp<RootStackParamList>;

export const ExchangeProposeScreen: React.FC = () => {
  const route = useRoute<RouteProps>();
  const navigation = useNavigation<NavProp>();
  const { requestedBookId, requestedBookTitle } = route.params;

  const [myBooks, setMyBooks] = useState<Book[]>([]);
  const [selectedBookId, setSelectedBookId] = useState<number | null>(null);
  const [note, setNote] = useState('');
  const [loading, setLoading] = useState(true);
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    const loadMyBooks = async () => {
      setLoading(true);
      try {
        const res = await bookService.getMyBooks(1, 50);
        if (res.success) {
          const list = (res.data?.data || []).filter((b) => b.id !== requestedBookId);
          setMyBooks(list);
          if (list.length > 0) {
            setSelectedBookId(list[0].id);
          }
        }
      } catch (err) {
        setError(extractErrorMessage(err, 'Không thể tải danh sách sách của bạn.'));
      } finally {
        setLoading(false);
      }
    };
    loadMyBooks();
  }, [requestedBookId]);

  const handleSubmit = async () => {
    if (!selectedBookId) {
      Alert.alert('Thông báo', 'Vui lòng chọn một cuốn sách của bạn để đề nghị trao đổi.');
      return;
    }
    setSubmitting(true);
    try {
      const res = await exchangeService.createExchange({
        offered_book_id: selectedBookId,
        requested_book_id: requestedBookId,
        note: note.trim() || null,
      });
      if (res.success) {
        Alert.alert('Thành công', 'Đã gửi yêu cầu trao đổi sách.', [
          {
            text: 'Xem chi tiết',
            onPress: () => {
              navigation.goBack();
              navigation.navigate('ExchangeDetail', { exchangeId: res.data.id });
            },
          },
        ]);
      }
    } catch (err) {
      Alert.alert('Lỗi', extractErrorMessage(err, 'Không thể gửi yêu cầu trao đổi.'));
    } finally {
      setSubmitting(false);
    }
  };

  if (loading) {
    return <StateView type="loading" />;
  }

  if (error) {
    return <StateView type="error" message={error} />;
  }

  if (myBooks.length === 0) {
    return (
      <StateView
        type="empty"
        message="Bạn chưa có sách để trao đổi. Hãy đăng ít nhất một cuốn sách trong mục Sách của tôi."
      />
    );
  }

  return (
    <ScrollView style={styles.container} contentContainerStyle={styles.content}>
      <View style={styles.card}>
        <Text style={styles.label}>Sách bạn muốn nhận</Text>
        <Text style={styles.targetTitle}>{requestedBookTitle}</Text>

        <Text style={[styles.label, { marginTop: SPACING.lg }]}>
          Chọn sách của bạn để đổi *
        </Text>
        <View style={styles.bookList}>
          {myBooks.map((book) => {
            const active = selectedBookId === book.id;
            return (
              <TouchableOpacity
                key={book.id}
                style={[styles.bookOption, active && styles.bookOptionActive]}
                onPress={() => setSelectedBookId(book.id)}
              >
                <Text style={[styles.bookTitle, active && styles.bookTitleActive]}>
                  {book.title}
                </Text>
                <Text style={styles.bookAuthor}>{book.author}</Text>
              </TouchableOpacity>
            );
          })}
        </View>

        <Text style={[styles.label, { marginTop: SPACING.lg }]}>Ghi chú cho chủ sách</Text>
        <TextInput
          style={[styles.input, styles.textArea]}
          value={note}
          onChangeText={setNote}
          multiline
          numberOfLines={3}
          placeholder="Nhắn gửi thêm về tình trạng sách hoặc địa điểm trao đổi..."
          placeholderTextColor={COLORS.indigoLight}
        />

        <TouchableOpacity
          style={styles.submitBtn}
          onPress={handleSubmit}
          disabled={submitting}
        >
          {submitting ? (
            <ActivityIndicator color={COLORS.white} />
          ) : (
            <Text style={styles.submitText}>Gửi đề nghị trao đổi</Text>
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
  label: { fontSize: 13, fontWeight: '700', color: COLORS.indigoMuted, marginBottom: SPACING.xs },
  targetTitle: { fontSize: 16, fontWeight: '800', color: COLORS.indigo },
  bookList: { gap: SPACING.sm },
  bookOption: {
    borderWidth: 1,
    borderColor: COLORS.border,
    borderRadius: RADIUS.md,
    padding: SPACING.md,
    backgroundColor: COLORS.surfaceSoft,
  },
  bookOptionActive: {
    borderColor: COLORS.primaryHover,
    backgroundColor: COLORS.primaryLight,
  },
  bookTitle: { fontSize: 14, fontWeight: '700', color: COLORS.indigo },
  bookTitleActive: { color: COLORS.primaryHover },
  bookAuthor: { fontSize: 12, color: COLORS.indigoMuted, marginTop: 2 },
  input: {
    backgroundColor: COLORS.surfaceSoft,
    borderWidth: 1,
    borderColor: COLORS.border,
    borderRadius: RADIUS.md,
    padding: SPACING.md,
    fontSize: 14,
    color: COLORS.indigo,
  },
  textArea: { minHeight: 80, textAlignVertical: 'top' },
  submitBtn: {
    backgroundColor: COLORS.purpleText,
    borderRadius: RADIUS.lg,
    paddingVertical: 15,
    alignItems: 'center',
    marginTop: SPACING.xl,
  },
  submitText: { color: COLORS.white, fontSize: 15, fontWeight: '800' },
});
