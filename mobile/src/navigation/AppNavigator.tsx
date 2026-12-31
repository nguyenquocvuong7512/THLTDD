import React from 'react';
import { NavigationContainer } from '@react-navigation/native';
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import { createBottomTabNavigator } from '@react-navigation/bottom-tabs';
import { Ionicons } from '@expo/vector-icons';
import { useAuth } from '../contexts/AuthContext';
import { SplashScreen } from '../screens/SplashScreen';
import { LoginScreen } from '../screens/auth/LoginScreen';
import { RegisterScreen } from '../screens/auth/RegisterScreen';
import { HomeScreen } from '../screens/home/HomeScreen';
import { DiscoveryScreen } from '../screens/books/DiscoveryScreen';
import { BookDetailScreen } from '../screens/books/BookDetailScreen';
import { BookReviewsScreen } from '../screens/books/BookReviewsScreen';
import { MyBooksScreen } from '../screens/books/MyBooksScreen';
import { BookFormScreen } from '../screens/books/BookFormScreen';
import { ShopsScreen } from '../screens/shops/ShopsScreen';
import { ShopDetailScreen } from '../screens/shops/ShopDetailScreen';
import { ShopRegisterScreen } from '../screens/shops/ShopRegisterScreen';
import { OrdersScreen } from '../screens/orders/OrdersScreen';
import { OrderDetailScreen } from '../screens/orders/OrderDetailScreen';
import { CartScreen } from '../screens/orders/CartScreen';
import { CheckoutScreen } from '../screens/orders/CheckoutScreen';
import { ExchangesScreen } from '../screens/exchanges/ExchangesScreen';
import { ExchangeDetailScreen } from '../screens/exchanges/ExchangeDetailScreen';
import { ExchangeProposeScreen } from '../screens/exchanges/ExchangeProposeScreen';
import { WishlistScreen } from '../screens/wishlist/WishlistScreen';
import { ProfileScreen } from '../screens/profile/ProfileScreen';
import { EditProfileScreen } from '../screens/profile/EditProfileScreen';
import { COLORS } from '../constants/theme';
import { MainTabParamList, RootStackParamList } from './types';

const Stack = createNativeStackNavigator<RootStackParamList>();
const Tab = createBottomTabNavigator<MainTabParamList>();

const MainTabs: React.FC = () => {
  return (
    <Tab.Navigator
      screenOptions={({ route }) => ({
        headerStyle: { backgroundColor: COLORS.surface },
        headerTitleStyle: { color: COLORS.indigo, fontWeight: '800', fontSize: 17 },
        headerShadowVisible: false,
        tabBarActiveTintColor: COLORS.primaryHover,
        tabBarInactiveTintColor: COLORS.indigoLight,
        tabBarStyle: {
          backgroundColor: COLORS.surface,
          borderTopColor: COLORS.border,
          height: 62,
          paddingBottom: 8,
          paddingTop: 6,
        },
        tabBarLabelStyle: { fontSize: 11, fontWeight: '700' },
        tabBarIcon: ({ focused, color, size }) => {
          let iconName: keyof typeof Ionicons.glyphMap = 'home-outline';
          if (route.name === 'Home') iconName = focused ? 'home' : 'home-outline';
          else if (route.name === 'Discovery') iconName = focused ? 'search' : 'search-outline';
          else if (route.name === 'Wishlist') iconName = focused ? 'heart' : 'heart-outline';
          else if (route.name === 'Cart') iconName = focused ? 'cart' : 'cart-outline';
          else if (route.name === 'Profile') iconName = focused ? 'person' : 'person-outline';
          return <Ionicons name={iconName} size={size} color={color} />;
        },
      })}
    >
      <Tab.Screen name="Home" component={HomeScreen} options={{ title: 'Trang chủ' }} />
      <Tab.Screen name="Discovery" component={DiscoveryScreen} options={{ title: 'Khám phá' }} />
      <Tab.Screen name="Wishlist" component={WishlistScreen} options={{ title: 'Yêu thích' }} />
      <Tab.Screen name="Cart" component={CartScreen} options={{ title: 'Giỏ hàng' }} />
      <Tab.Screen name="Profile" component={ProfileScreen} options={{ title: 'Tài khoản' }} />
    </Tab.Navigator>
  );
};

export const AppNavigator: React.FC = () => {
  const { isLoading, isAuthenticated } = useAuth();

  if (isLoading) {
    return <SplashScreen />;
  }

  return (
    <NavigationContainer>
      <Stack.Navigator
        screenOptions={{
          headerStyle: { backgroundColor: COLORS.surface },
          headerTintColor: COLORS.indigo,
          headerTitleStyle: { fontWeight: '800', fontSize: 17 },
          headerShadowVisible: false,
        }}
      >
        {isAuthenticated ? (
          <>
            <Stack.Screen
              name="MainTabs"
              component={MainTabs}
              options={{ headerShown: false }}
            />
            <Stack.Screen
              name="BookDetail"
              component={BookDetailScreen}
              options={{ title: 'Chi tiết sách' }}
            />
            <Stack.Screen
              name="BookReviews"
              component={BookReviewsScreen}
              options={{ title: 'Đánh giá & Bình luận' }}
            />
            <Stack.Screen
              name="Shops"
              component={ShopsScreen}
              options={{ title: 'Cửa hàng sách' }}
            />
            <Stack.Screen
              name="ShopDetail"
              component={ShopDetailScreen}
              options={{ title: 'Chi tiết gian hàng' }}
            />
            <Stack.Screen
              name="ShopRegister"
              component={ShopRegisterScreen}
              options={{ title: 'Đăng ký cửa hàng' }}
            />
            <Stack.Screen
              name="MyBooks"
              component={MyBooksScreen}
              options={{ title: 'Sách của tôi' }}
            />
            <Stack.Screen
              name="EditProfile"
              component={EditProfileScreen}
              options={{ title: 'Thông tin cá nhân' }}
            />
            <Stack.Screen
              name="BookForm"
              component={BookFormScreen}
              options={{ title: 'Đăng sách mới' }}
            />
            <Stack.Screen
              name="Orders"
              component={OrdersScreen}
              options={{ title: 'Đơn hàng' }}
            />
            <Stack.Screen
              name="OrderDetail"
              component={OrderDetailScreen}
              options={{ title: 'Chi tiết đơn hàng' }}
            />
            <Stack.Screen
              name="Cart"
              component={CartScreen}
              options={{ title: 'Giỏ hàng' }}
            />
            <Stack.Screen
              name="Checkout"
              component={CheckoutScreen}
              options={{ title: 'Thanh toán' }}
            />
            <Stack.Screen
              name="Exchanges"
              component={ExchangesScreen}
              options={{ title: 'Trao đổi sách' }}
            />
            <Stack.Screen
              name="ExchangeDetail"
              component={ExchangeDetailScreen}
              options={{ title: 'Chi tiết trao đổi' }}
            />
            <Stack.Screen
              name="ExchangePropose"
              component={ExchangeProposeScreen}
              options={{ title: 'Đề nghị trao đổi' }}
            />
          </>
        ) : (
          <>
            <Stack.Screen
              name="Login"
              component={LoginScreen}
              options={{ headerShown: false }}
            />
            <Stack.Screen
              name="Register"
              component={RegisterScreen}
              options={{ title: 'Đăng ký tài khoản' }}
            />
          </>
        )}
      </Stack.Navigator>
    </NavigationContainer>
  );
};
