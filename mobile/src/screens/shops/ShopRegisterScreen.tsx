import React, { useState } from 'react';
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
import { useNavigation } from '@react-navigation/native';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { COLORS, RADIUS, SHADOWS, SPACING } from '../../constants/theme';
import { RootStackParamList } from '../../navigation/types';
import { extractErrorMessage } from '../../services/api';
import { useToast } from '../../contexts/ToastContext';
import { shopService } from '../../services/shopService';

export const ShopRegisterScreen: React.FC = () => {
  const navigation = useNavigation<NativeStackNavigationProp<RootStackParamList>>();
  const { showToast } = useToast();
  const [shopName, setShopName] = useState('');
  const [pickupAddress, setPickupAddress] = useState('');
  const [description, setDescription] = useState('');
  const [image, setImage] = useState<{ uri: string; name?: string; type?: string } | null>(null);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const handlePickImage = async () => {
    const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!perm.granted) {
      Alert.alert('Quyền truy cập', 'Vui lòng cấp quyền truy cập thư viện ảnh để chọn ảnh cửa hàng.');
      return;
    }

    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ['images'],
      allowsMultipleSelection: false,
      quality: 0.8,
    });

    if (!result.canceled && result.assets.length > 0) {
      const asset = result.assets[0];
      setImage({
        uri: asset.uri,
        name: asset.fileName || `shop_${Date.now()}.jpg`,
        type: asset.mimeType || 'image/jpeg',
      });
    }
  };

  const handleSubmit = async () => {
    if (!shopName.trim()) {
      showToast('Vui lòng nhập tên cửa hàng.', 'error');
      return;
    }
    if (!pickupAddress.trim()) {
      showToast('Vui lòng nhập địa chỉ lấy hàng.', 'error');
      return;
    }

    setSaving(true);
    try {
      const res = await shopService.registerShop({
        shop_name: shopName.trim(),
        pickup_address: pickupAddress.trim(),
        description: description.trim() || undefined,
        image,
      });
      if (res.success) {
        showToast('Đăng ký cửa hàng thành công! Vui lòng chờ Admin duyệt.', 'success');
        navigation.goBack();
      }
    } catch (err) {
      showToast(extractErrorMessage(err, 'Không thể đăng ký cửa hàng.'), 'error');
    } finally {
      setSaving(false);
    }
  };

  return (
    <ScrollView style={styles.container} contentContainerStyle={styles.content}>
      <View style={styles.card}>
        <Text style={styles.label}>Tên cửa hàng *</Text>
        <TextInput
          style={styles.input}
          value={shopName}
          onChangeText={setShopName}
          placeholder="Ví dụ: Tiệm Sách Cũ Nhà Mây"
          placeholderTextColor={COLORS.indigoLight}
        />

        <Text style={styles.label}>Địa chỉ lấy hàng *</Text>
        <TextInput
          style={styles.input}
          value={pickupAddress}
          onChangeText={setPickupAddress}
          placeholder="Số nhà, đường, quận/huyện, tỉnh/thành phố"
          placeholderTextColor={COLORS.indigoLight}
        />

        <Text style={styles.label}>Mô tả cửa hàng</Text>
        <TextInput
          style={[styles.input, styles.textArea]}
          value={description}
          onChangeText={setDescription}
          multiline
          numberOfLines={4}
          placeholder="Giới thiệu ngắn về cửa hàng của bạn..."
          placeholderTextColor={COLORS.indigoLight}
        />

        <Text style={styles.label}>Hình ảnh cửa hàng</Text>
        <TouchableOpacity style={styles.pickBtn} onPress={handlePickImage}>
          <Ionicons name="image-outline" size={18} color={COLORS.primaryHover} />
          <Text style={styles.pickBtnText}>
            {image ? 'Chọn ảnh khác' : 'Chọn ảnh cửa hàng'}
          </Text>
        </TouchableOpacity>

        {image ? (
          <View style={styles.previewWrap}>
            <Image source={{ uri: image.uri }} style={styles.previewImage} contentFit="cover" />
            <TouchableOpacity style={styles.removeBtn} onPress={() => setImage(null)}>
              <Ionicons name="close-circle" size={22} color={COLORS.errorText} />
            </TouchableOpacity>
          </View>
        ) : null}
      </View>

      <TouchableOpacity
        style={styles.submitBtn}
        onPress={handleSubmit}
        disabled={saving}
        activeOpacity={0.85}
      >
        {saving ? (
          <ActivityIndicator color={COLORS.white} />
        ) : (
          <Text style={styles.submitText}>Gửi đăng ký cửa hàng</Text>
        )}
      </TouchableOpacity>
    </ScrollView>
  );
};

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },
  content: { padding: SPACING.lg, paddingBottom: 40 },
  errorText: {
    backgroundColor: COLORS.errorBg,
    color: COLORS.errorText,
    padding: SPACING.sm,
    borderRadius: RADIUS.sm,
    marginBottom: SPACING.md,
    fontSize: 13,
  },
  card: {
    backgroundColor: COLORS.surface,
    borderRadius: RADIUS.lg,
    padding: SPACING.lg,
    ...SHADOWS.sm,
  },
  label: {
    fontSize: 13,
    fontWeight: '700',
    color: COLORS.indigo,
    marginBottom: 6,
    marginTop: SPACING.md,
  },
  input: {
    backgroundColor: COLORS.surfaceWarm,
    borderWidth: 1,
    borderColor: COLORS.border,
    borderRadius: RADIUS.md,
    paddingHorizontal: SPACING.md,
    paddingVertical: 11,
    fontSize: 14,
    color: COLORS.indigo,
  },
  textArea: { minHeight: 92, textAlignVertical: 'top' },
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
  previewWrap: {
    position: 'relative',
    marginTop: SPACING.md,
    alignSelf: 'flex-start',
  },
  previewImage: {
    width: 120,
    height: 120,
    borderRadius: RADIUS.md,
    backgroundColor: COLORS.surfaceWarm,
  },
  removeBtn: {
    position: 'absolute',
    top: -8,
    right: -8,
    backgroundColor: COLORS.surface,
    borderRadius: RADIUS.full,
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
