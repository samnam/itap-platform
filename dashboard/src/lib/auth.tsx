import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';
import { useQueryClient } from '@tanstack/react-query';
import { api, setUnauthorizedHandler, tokenStore } from './api';
import type { Company, LoginResponse, Me, User } from './types';

/** Which dashboard a signed-in account sees. */
export type Area = 'admin' | 'company';

export interface Session {
  area: Area;
  name: string;
  email: string;
  avatar: string | null;
  /** Company name, for company admins. */
  companyName: string | null;
  /** Signed in with the company account itself (can change its email/password). */
  owner: boolean;
}

interface AuthState {
  session: Session | null;
  ready: boolean;
  signIn: (email: string, password: string) => Promise<Session>;
  signOut: () => Promise<void>;
}

const AuthContext = createContext<AuthState | null>(null);
const SESSION_KEY = 'itap.session';

export class NotAllowedError extends Error {}

function fullName(u: Pick<User, 'fName' | 'lName'>) {
  return [u.fName, u.lName].filter(Boolean).join(' ');
}

/** Works out the dashboard area for a token; throws NotAllowedError for app-only accounts. */
async function resolveSession(login: Pick<LoginResponse, 'account_type' | 'data'>): Promise<Session> {
  if (login.account_type === 'super_admin') {
    const u = login.data as User;
    return { area: 'admin', name: fullName(u), email: u.email, avatar: null, companyName: null, owner: false };
  }
  if (login.account_type === 'company') {
    const c = login.data as Company;
    return { area: 'company', name: c.name, email: c.email, avatar: c.logo_url, companyName: c.name, owner: true };
  }
  if (login.account_type === 'employee') {
    const { data: me } = await api.get<Me>('/user');
    if (me.role === 'admin') {
      return { area: 'company', name: fullName(me), email: me.email, avatar: me.profile_image, companyName: me.company_info?.name ?? null, owner: false };
    }
  }
  throw new NotAllowedError();
}

function loadSession(): Session | null {
  try {
    const raw = localStorage.getItem(SESSION_KEY);
    return raw && tokenStore.get() ? (JSON.parse(raw) as Session) : null;
  } catch { return null; }
}

function saveSession(s: Session | null) {
  try {
    if (s) localStorage.setItem(SESSION_KEY, JSON.stringify(s));
    else localStorage.removeItem(SESSION_KEY);
  } catch { /* ignore */ }
}

export function AuthProvider({ children }: { children: ReactNode }) {
  const [session, setSession] = useState<Session | null>(loadSession);
  const queryClient = useQueryClient();

  const clear = useCallback(() => {
    tokenStore.set(null);
    saveSession(null);
    setSession(null);
    queryClient.clear();
  }, [queryClient]);

  useEffect(() => { setUnauthorizedHandler(clear); }, [clear]);

  const signIn = useCallback(async (email: string, password: string) => {
    const { data } = await api.post<LoginResponse>('/login', { email, password });
    tokenStore.set(data.token);
    try {
      const s = await resolveSession(data);
      saveSession(s);
      setSession(s);
      return s;
    } catch (e) {
      // App-only account: revoke the token we just created.
      await api.post('/logout').catch(() => {});
      tokenStore.set(null);
      throw e;
    }
  }, []);

  const signOut = useCallback(async () => {
    await api.post('/logout').catch(() => {});
    clear();
  }, [clear]);

  const value = useMemo(() => ({ session, ready: true, signIn, signOut }), [session, signIn, signOut]);
  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth() {
  const ctx = useContext(AuthContext);
  if (!ctx) throw new Error('useAuth outside AuthProvider');
  return ctx;
}
