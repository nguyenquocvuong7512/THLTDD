import { NavigatorScreenParams } from '@react-navigation/native';

export type MainTabParamList = {
  Home: undefined;
  Discovery: undefined;
  Wishlist: undefined;
  Profile: undefined;
};

export type RootStackParamList = {
  Login: undefined;
  Register: undefined;
  MainTabs: NavigatorScreenParams<MainTabParamList> | undefined;
  BookDetail: { bookId: number };
  ShopDetail: { shopId: number };
  MyBooks: undefined;
  BookForm: { bookId?: number };
  Orders: undefined;
  OrderDetail: { orderId: number };
  Exchanges: undefined;
  ExchangeDetail: { exchangeId: number };
  ExchangePropose: { requestedBookId: number; requestedBookTitle: string };
};
