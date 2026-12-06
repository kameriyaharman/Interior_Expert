import { createContext, useCallback, useContext, useEffect, useState } from 'react';
import { api, loadToken, setToken, setUnauthorizedHandler } from './api';

const AuthCtx = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null);
  const [config, setConfig] = useState(null);
  const [ready, setReady] = useState(false);

  const logout = useCallback(async () => {
    try {
      await api.post('auth/logout');
    } catch (e) {}
    await setToken(null);
    setUser(null);
  }, []);

  useEffect(() => {
    setUnauthorizedHandler(async () => {
      await setToken(null);
      setUser(null);
    });
    (async () => {
      try {
        setConfig(await api.get('config'));
      } catch (e) {}
      const t = await loadToken();
      if (t) {
        try {
          const r = await api.get('me');
          setUser(r.user);
        } catch (e) {
          await setToken(null);
        }
      }
      setReady(true);
    })();
  }, []);

  const login = useCallback(async (token, u) => {
    await setToken(token);
    setUser(u);
  }, []);

  const refreshMe = useCallback(async () => {
    const r = await api.get('me');
    setUser(r.user);
  }, []);

  return <AuthCtx.Provider value={{ user, config, ready, login, logout, refreshMe }}>{children}</AuthCtx.Provider>;
}

export const useAuth = () => useContext(AuthCtx);
