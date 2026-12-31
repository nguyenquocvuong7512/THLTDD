import React from 'react';
import {
  ScrollView,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { useNavigation } from '@react-navigation/native';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useAuth } from '../../contexts/AuthContext';
import { RootStackParamList } from '../../navigation/types';
import { COLORS, RADIUS, SHADOWS, SPACING } from '../../constants/theme';

export const ProfileScreen: React.FC = () => {
  const navigation = useNavigation<NativeStackNavigationProp<RootStackParamList>>();
  const { user, logout } = useAuth();

  return (
    <ScrollView style={styles.container} contentContainerStyle={styles.content}>
      <View style={styles.profileCard}>
        <View style={styles.avatar}>
          <Text style={styles.avatarText}>
            {(user?.full_name || 'B').charAt(0).toUpperCase()}
          </Text>
        </View>
        <Text style={styles.name}>{user?.full_name}</Text>
        <Text style={styles.email}>{user?.email}</Text>
        <View style={styles.scoreBadge}>
          <Ionicons name="shield-checkmark-outline" size={14} color={COLORS.successText} />
          <Text style={styles.scoreText}>Điểm uy tín: {user?.trust_score ?? '5.00'}</Text>
        </View>
      </View>

      <View style={styles.menuCard}>
        <TouchableOpacity
          style={styles.menuItem}
          onPress={() => navigation.navigate('EditProfile')}
        >
          <Ionicons name="person-outline" size={20} color={COLORS.primaryHover} />
          <Text style={styles.menuText}>Thông tin cá nhân</Text>
          <Ionicons name="chevron-forward" size={18} color={COLORS.indigoLight} />
        </TouchableOpacity>
        <View style={styles.menuDivider} />
        <TouchableOpacity
          style={styles.menuItem}
          onPress={() => navigation.navigate('MyBooks')}
        >
          <Ionicons name="library-outline" size={20} color={COLORS.primaryHover} />
          <Text style={styles.menuText}>Sách của tôi</Text>
          <Ionicons name="chevron-forward" size={18} color={COLORS.indigoLight} />
        </TouchableOpacity>
        <View style={styles.menuDivider} />
        <TouchableOpacity
          style={styles.menuItem}
          onPress={() => navigation.navigate('Orders')}
        >
          <Ionicons name="receipt-outline" size={20} color={COLORS.primaryHover} />
          <Text style={styles.menuText}>Đơn hàng của tôi</Text>
          <Ionicons name="chevron-forward" size={18} color={COLORS.indigoLight} />
        </TouchableOpacity>
        <View style={styles.menuDivider} />
        <TouchableOpacity
          style={styles.menuItem}
          onPress={() => navigation.navigate('Exchanges')}
        >
          <Ionicons name="swap-horizontal-outline" size={20} color={COLORS.purpleText} />
          <Text style={styles.menuText}>Trao đổi sách</Text>
          <Ionicons name="chevron-forward" size={18} color={COLORS.indigoLight} />
        </TouchableOpacity>
        <View style={styles.menuDivider} />
        <TouchableOpacity
          style={styles.menuItem}
          onPress={() => navigation.navigate('Shops')}
        >
          <Ionicons name="storefront-outline" size={20} color={COLORS.primaryHover} />
          <Text style={styles.menuText}>Cửa hàng sách</Text>
          <Ionicons name="chevron-forward" size={18} color={COLORS.indigoLight} />
        </TouchableOpacity>
      </View>

      <TouchableOpacity style={styles.logoutBtn} onPress={logout} activeOpacity={0.85}>
        <Ionicons name="log-out-outline" size={20} color={COLORS.errorText} />
        <Text style={styles.logoutText}>Đăng xuất</Text>
      </TouchableOpacity>
    </ScrollView>
  );
};

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },
  content: { padding: SPACING.lg, paddingBottom: 40 },
  profileCard: {
    backgroundColor: COLORS.surface,
    borderRadius: RADIUS.lg,
    padding: SPACING.xl,
    alignItems: 'center',
    marginBottom: SPACING.lg,
    ...SHADOWS.sm,
  },
  avatar: {
    width: 68,
    height: 68,
    borderRadius: 34,
    backgroundColor: COLORS.primaryLight,
    justifyContent: 'center',
    alignItems: 'center',
    marginBottom: SPACING.sm,
  },
  avatarText: { fontSize: 28, fontWeight: '800', color: COLORS.primaryHover },
  name: { fontSize: 20, fontWeight: '800', color: COLORS.indigo },
  email: { fontSize: 13, color: COLORS.indigoMuted, marginTop: 2 },
  scoreBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: COLORS.successBg,
    paddingHorizontal: SPACING.md,
    paddingVertical: 5,
    borderRadius: RADIUS.full,
    marginTop: SPACING.sm,
  },
  scoreText: { fontSize: 12, fontWeight: '700', color: COLORS.successText },
  menuCard: {
    backgroundColor: COLORS.surface,
    borderRadius: RADIUS.lg,
    marginBottom: SPACING.lg,
    ...SHADOWS.sm,
  },
  menuItem: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: SPACING.lg,
    paddingVertical: 15,
    gap: SPACING.md,
  },
  menuText: {
    flex: 1,
    fontSize: 15,
    fontWeight: '700',
    color: COLORS.indigo,
  },
  menuDivider: {
    height: 1,
    backgroundColor: COLORS.borderLight,
    marginHorizontal: SPACING.lg,
  },
  logoutBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: SPACING.sm,
    backgroundColor: COLORS.errorBg,
    borderRadius: RADIUS.md,
    paddingVertical: 14,
  },
  logoutText: { color: COLORS.errorText, fontSize: 15, fontWeight: '700' },
});
