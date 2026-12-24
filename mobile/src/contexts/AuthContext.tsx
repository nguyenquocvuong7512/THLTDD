import React, { createContext, useCallback, useContext, useEffect, useState } from 'react';
import { authService, LoginParams, RegisterParams, UpdateProfileParams } from '../services/authService';
import { setUnauthorizedHandler } from '../services/api';
import { User } from '../types/api';
import { tokenStorage } from '../utils/storage';

interface AuthContextValue {
  user: User | null;
  isLoading: boolean;
  isAuthenticated: boolean;
  login: (params: LoginParams) => Promise<void>;
  register: (params: RegisterParams) => Promise<void>;
  logout: () => Promise<void>;
  refreshProfile: () => Promise<void>;
  updateProfile: (params: UpdateProfileParams) => Promise<void>;
}

const AuthContext = createContext<AuthContextValue | undefined>(undefined);

export const AuthProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [user, setUser] = useState<User | null>(null);
  const [isLoading, setIsLoading] = useState(true);

  const clearAuth = useCallback(() => {
    setUser(null);
  }, []);

  useEffect(() => {
    setUnauthorizedHandler(clearAuth);
  }, [clearAuth]);

  const bootstrapAuth = useCallback(async () => {
    try {
      const token = await tokenStorage.getToken();
      if (!token) {
        setUser(null);
        return;
      }
      const res = await authService.me();
      if (res.success && res.data) {
        setUser(res.data);
      } else {
        await tokenStorage.removeToken();
        setUser(null);
      }
    } catch {
      await tokenStorage.removeToken();
      setUser(null);
    } finally {
      setIsLoading(false);
    }
  }, []);

  useEffect(() => {
    bootstrapAuth();
  }, [bootstrapAuth]);

  const login = async (params: LoginParams) => {
    const res = await authService.login(params);
    if (res.success && res.data?.token) {
      await tokenStorage.setToken(res.data.token);
      setUser(res.data.user);
    }
  };

  const register = async (params: RegisterParams) => {
    const res = await authService.register(params);
    if (res.success && res.data?.token) {
      await tokenStorage.setToken(res.data.token);
      setUser(res.data.user);
    }
  };

  const logout = async () => {
    try {
      await authService.logout();
    } catch {
      // ignore network error on logout
    } finally {
      await tokenStorage.removeToken();
      setUser(null);
    }
  };

  const refreshProfile = async () => {
    const res = await authService.me();
    if (res.success && res.data) {
      setUser(res.data);
    }
  };

  const updateProfile = async (params: UpdateProfileParams) => {
    const res = await authService.updateProfile(params);
    if (res.success && res.data) {
      setUser(res.data);
    }
  };

  return (
    <AuthContext.Provider
      value={{
        user,
        isLoading,
        isAuthenticated: !!user,
        login,
        register,
        logout,
        refreshProfile,
        updateProfile,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
};

export const useAuth = (): AuthContextValue => {
  const ctx = useContext(AuthContext);
  if (!ctx) {
    throw new Error('useAuth must be used within AuthProvider');
  }
  return ctx;
};
