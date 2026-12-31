import React, { useState } from 'react';
import {
  ActivityIndicator,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { useNavigation } from '@react-navigation/native';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { COLORS, RADIUS, SHADOWS, SPACING } from '../../constants/theme';
import { useCart } from '../../contexts/CartContext';
import { useToast } from '../../contexts/ToastContext';
import { RootStackParamList } from '../../navigation/types';
import { extractErrorMessage } from '../../services/api';
import { orderService } from '../../services/orderService';

type PaymentMethod = 'COD' | 'BANK_TRANSFER';

export const CheckoutScreen: React.FC = () => {
  const navigation = useNavigation<NativeStackNavigationProp<RootStackParamList>>();
  const { items, totalPrice, clearCart } = useCart();
  const { showToast } = useToast();

  const [paymentMethod, setPaymentMethod] = useState<PaymentMethod>('COD');
  const [note, setNote] = useState('');
  const [voucherCode, setVoucherCode] = useState('');
  const [applyingVoucher, setApplyingVoucher] = useState(false);
  const [voucherError, setVoucherError] = useState<string | null>(null);
  const [appliedVoucher, setAppliedVoucher] = useState<{
    code: string;
    discountAmount: number;
  } | null>(null);
  const [submitting, setSubmitting] = useState(false);

  const shippingFee = items.length > 0 ? 20000 : 0;
  const discount = appliedVoucher ? appliedVoucher.discountAmount : 0;
  const finalTotal = Math.max(0, totalPrice - discount) + shippingFee;

  const handleApplyVoucher = async () => {
    if (!voucherCode.trim()) return;
    setVoucherError(null);
    setApplyingVoucher(true);
    try {
      const res = await orderService.validateVoucher(voucherCode.trim(), totalPrice);
      if (res.success && res.data) {
        setAppliedVoucher({
          code: res.data.voucher.code,
          discountAmount: Number(res.data.discount_amount || 0),
        });
        showToast(`Đã áp dụng mã ${res.data.voucher.code}`, 'success');
      }
    } catch (err) {
      setAppliedVoucher(null);
      setVoucherError(extractErrorMessage(err, 'Mã giảm giá không hợp lệ.'));
    } finally {
      setApplyingVoucher(false);
    }
  };

  const handleConfirmPayment = async () => {
    if (items.length === 0) {
      showToast('Giỏ hàng của bạn đang trống.', 'error');
      return;
    }

    setSubmitting(true);
    try {
      for (let i = 0; i < items.length; i++) {
        const item = items[i];
        await orderService.createOrder({
          book_id: item.book.id,
          quantity: item.quantity,
          payment_method: paymentMethod,
          voucher_code: i === 0 ? appliedVoucher?.code : undefined,
          note: note.trim() || undefined,
        });
      }
      clearCart();
      showToast('Thanh toán thành công! Đơn hàng đang chờ Admin duyệt.', 'success');
      navigation.navigate('Orders');
    } catch (err) {
      showToast(extractErrorMessage(err, 'Không thể hoàn tất thanh toán.'), 'error');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <ScrollView style={styles.container} contentContainerStyle={styles.content}>
      <View style={styles.card}>
        <Text style={styles.sectionTitle}>Sản phẩm ({items.length})</Text>
        {items.map((item) => (
          <View key={item.book.id} style={styles.itemRow}>
            <Text style={styles.itemTitle} numberOfLines={1}>
              {item.book.title} x{item.quantity}
            </Text>
            <Text style={styles.itemPrice}>
              {(Number(item.book.price || 0) * item.quantity).toLocaleString('vi-VN')} đ
            </Text>
          </View>
        ))}
      </View>

      <View style={styles.card}>
        <Text style={styles.sectionTitle}>Mã giảm giá</Text>
        <View style={styles.voucherRow}>
          <TextInput
            style={styles.voucherInput}
            placeholder="Nhập mã giảm giá (nếu có)"
            placeholderTextColor={COLORS.indigoLight}
            value={voucherCode}
            onChangeText={(text) => {
              setVoucherCode(text);
              setVoucherError(null);
              if (!text.trim()) setAppliedVoucher(null);
            }}
            autoCapitalize="characters"
          />
          <TouchableOpacity
            style={styles.voucherBtn}
            disabled={applyingVoucher || !voucherCode.trim()}
            onPress={handleApplyVoucher}
          >
            {applyingVoucher ? (
              <ActivityIndicator size="small" color={COLORS.primaryHover} />
            ) : (
              <Text style={styles.voucherBtnText}>Áp dụng</Text>
            )}
          </TouchableOpacity>
        </View>
        {voucherError ? <Text style={styles.errorText}>{voucherError}</Text> : null}
        {appliedVoucher ? (
          <Text style={styles.successText}>
            Đã áp dụng {appliedVoucher.code}: -{appliedVoucher.discountAmount.toLocaleString('vi-VN')} đ
          </Text>
        ) : null}
      </View>

      <View style={styles.card}>
        <Text style={styles.sectionTitle}>Phương thức thanh toán</Text>

        <TouchableOpacity
          style={[styles.methodOption, paymentMethod === 'COD' && styles.methodActive]}
          onPress={() => setPaymentMethod('COD')}
        >
          <Ionicons
            name={paymentMethod === 'COD' ? 'radio-button-on' : 'radio-button-off'}
            size={20}
            color={paymentMethod === 'COD' ? COLORS.primaryHover : COLORS.indigoMuted}
          />
          <View style={{ flex: 1 }}>
            <Text style={styles.methodTitle}>Tiền mặt khi nhận hàng (COD)</Text>
            <Text style={styles.methodDesc}>Thanh toán trực tiếp cho shipper</Text>
          </View>
        </TouchableOpacity>

        <TouchableOpacity
          style={[styles.methodOption, paymentMethod === 'BANK_TRANSFER' && styles.methodActive]}
          onPress={() => setPaymentMethod('BANK_TRANSFER')}
        >
          <Ionicons
            name={paymentMethod === 'BANK_TRANSFER' ? 'radio-button-on' : 'radio-button-off'}
            size={20}
            color={paymentMethod === 'BANK_TRANSFER' ? COLORS.primaryHover : COLORS.indigoMuted}
          />
          <View style={{ flex: 1 }}>
            <Text style={styles.methodTitle}>Chuyển khoản ngân hàng</Text>
            <Text style={styles.methodDesc}>Chờ Admin xác nhận sau khi chuyển khoản</Text>
          </View>
        </TouchableOpacity>

        {paymentMethod === 'BANK_TRANSFER' ? (
          <View style={styles.bankBox}>
            <Text style={styles.bankTitle}>Thông tin chuyển khoản</Text>
            <Text style={styles.bankText}>Ngân hàng: Vietcombank</Text>
            <Text style={styles.bankText}>Số tài khoản: 1029384756</Text>
            <Text style={styles.bankText}>Chủ tài khoản: BOOK EXCHANGE</Text>
            <Text style={styles.bankText}>Nội dung: THANH TOAN DON SACH</Text>
          </View>
        ) : null}
      </View>

      <View style={styles.card}>
        <Text style={styles.sectionTitle}>Ghi chú đơn hàng</Text>
        <TextInput
          style={styles.noteInput}
          placeholder="Địa chỉ giao hàng hoặc ghi chú cho người bán..."
          placeholderTextColor={COLORS.indigoLight}
          value={note}
          onChangeText={setNote}
          multiline
          numberOfLines={3}
        />
      </View>

      <View style={styles.card}>
        <View style={styles.summaryRow}>
          <Text style={styles.summaryLabel}>Tiền hàng:</Text>
          <Text style={styles.summaryValue}>{totalPrice.toLocaleString('vi-VN')} đ</Text>
        </View>
        <View style={styles.summaryRow}>
          <Text style={styles.summaryLabel}>Phí vận chuyển:</Text>
          <Text style={styles.summaryValue}>{shippingFee.toLocaleString('vi-VN')} đ</Text>
        </View>
        {discount > 0 ? (
          <View style={styles.summaryRow}>
            <Text style={styles.summaryLabel}>Giảm giá:</Text>
            <Text style={[styles.summaryValue, { color: COLORS.successText }]}>
              -{discount.toLocaleString('vi-VN')} đ
            </Text>
          </View>
        ) : null}
        <View style={[styles.summaryRow, styles.totalRow]}>
          <Text style={styles.totalLabel}>Tổng thanh toán:</Text>
          <Text style={styles.totalValue}>{finalTotal.toLocaleString('vi-VN')} đ</Text>
        </View>

        <TouchableOpacity
          style={styles.payBtn}
          disabled={submitting || items.length === 0}
          onPress={handleConfirmPayment}
        >
          {submitting ? (
            <ActivityIndicator color={COLORS.white} />
          ) : (
            <Text style={styles.payBtnText}>Xác nhận thanh toán</Text>
          )}
        </TouchableOpacity>
      </View>
    </ScrollView>
  );
};

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },
  content: { padding: SPACING.lg, paddingBottom: 40, gap: SPACING.md },
  card: {
    backgroundColor: COLORS.surface,
    borderRadius: RADIUS.lg,
    padding: SPACING.lg,
    borderWidth: 1,
    borderColor: COLORS.border,
    ...SHADOWS.sm,
  },
  sectionTitle: { fontSize: 15, fontWeight: '800', color: COLORS.indigo, marginBottom: SPACING.sm },
  itemRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    paddingVertical: 6,
    borderBottomWidth: 1,
    borderBottomColor: COLORS.borderLight,
  },
  itemTitle: { flex: 1, fontSize: 13, color: COLORS.indigo, marginRight: SPACING.sm },
  itemPrice: { fontSize: 13, fontWeight: '700', color: COLORS.primaryHover },
  voucherRow: { flexDirection: 'row', gap: SPACING.sm },
  voucherInput: {
    flex: 1,
    height: 42,
    borderWidth: 1,
    borderColor: COLORS.border,
    borderRadius: RADIUS.md,
    paddingHorizontal: SPACING.md,
    backgroundColor: COLORS.surfaceWarm,
    color: COLORS.indigo,
    fontSize: 14,
  },
  voucherBtn: {
    height: 42,
    paddingHorizontal: SPACING.md,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.primarySoft,
    borderWidth: 1,
    borderColor: COLORS.primaryHover,
    justifyContent: 'center',
    alignItems: 'center',
  },
  voucherBtnText: { color: COLORS.primaryHover, fontWeight: '700', fontSize: 13 },
  errorText: { color: COLORS.errorText, fontSize: 12, marginTop: 6 },
  successText: { color: COLORS.successText, fontSize: 12, marginTop: 6, fontWeight: '700' },
  methodOption: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: SPACING.sm,
    padding: SPACING.md,
    borderRadius: RADIUS.md,
    borderWidth: 1,
    borderColor: COLORS.border,
    marginBottom: SPACING.sm,
    backgroundColor: COLORS.surfaceWarm,
  },
  methodActive: {
    borderColor: COLORS.primaryHover,
    backgroundColor: COLORS.primaryLight,
  },
  methodTitle: { fontSize: 14, fontWeight: '700', color: COLORS.indigo },
  methodDesc: { fontSize: 12, color: COLORS.indigoMuted, marginTop: 2 },
  bankBox: {
    backgroundColor: COLORS.primaryLight,
    borderRadius: RADIUS.md,
    padding: SPACING.md,
    borderWidth: 1,
    borderColor: COLORS.border,
    marginTop: 4,
  },
  bankTitle: { fontSize: 13, fontWeight: '800', color: COLORS.primaryHover, marginBottom: 4 },
  bankText: { fontSize: 12, color: COLORS.indigo, lineHeight: 18 },
  noteInput: {
    backgroundColor: COLORS.surfaceWarm,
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
  summaryRow: { flexDirection: 'row', justifyContent: 'space-between', marginBottom: 6 },
  summaryLabel: { fontSize: 13, color: COLORS.indigoMuted },
  summaryValue: { fontSize: 13, fontWeight: '700', color: COLORS.indigo },
  totalRow: {
    borderTopWidth: 1,
    borderTopColor: COLORS.border,
    paddingTop: SPACING.sm,
    marginTop: SPACING.xs,
    marginBottom: SPACING.md,
  },
  totalLabel: { fontSize: 15, fontWeight: '800', color: COLORS.indigo },
  totalValue: { fontSize: 18, fontWeight: '800', color: COLORS.primaryHover },
  payBtn: {
    backgroundColor: COLORS.primaryHover,
    borderRadius: RADIUS.lg,
    paddingVertical: 14,
    alignItems: 'center',
  },
  payBtnText: { color: COLORS.white, fontSize: 15, fontWeight: '800' },
});
