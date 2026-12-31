import { NavigatorScreenParams } from '@react-navigation/native';

export type MainTabParamList = {
  Home: undefined;
  Discovery: undefined;
  Wishlist: undefined;
  Cart: undefined;
  Profile: undefined;
};

export type RootStackParamList = {
  Login: undefined;
  Register: undefined;
  MainTabs: NavigatorScreenParams<MainTabParamList> | undefined;
  BookDetail: { bookId: number };
  BookReviews: { bookId: number; bookTitle: string };
  Shops: undefined;
  ShopDetail: { shopId: number };
  ShopRegister: undefined;
  MyBooks: undefined;
  BookForm: { bookId?: number };
  Orders: undefined;
  OrderDetail: { orderId: number };
  Cart: undefined;
  Checkout: undefined;
  Exchanges: undefined;
  ExchangeDetail: { exchangeId: number };
  ExchangePropose: { requestedBookId: number; requestedBookTitle: string };
  EditProfile: undefined;
};
