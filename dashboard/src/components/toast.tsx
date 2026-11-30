import { createContext, useCallback, useContext, useState, type ReactNode } from 'react';

type Tone = 'success' | 'error' | 'info';
interface Toast { id: number; tone: Tone; message: string }
const ToastContext = createContext<(message: string, tone?: Tone) => void>(() => {});

export function ToastProvider({ children }: { children: ReactNode }) {
  const [toasts, setToasts] = useState<Toast[]>([]);
  const push = useCallback((message: string, tone: Tone = 'success') => {
    const id = Date.now() + Math.random();
    setToasts((t) => [...t.slice(-2), { id, tone, message }]);
    setTimeout(() => setToasts((t) => t.filter((x) => x.id !== id)), tone === 'error' ? 7000 : 4000);
  }, []);
  const icon = { success: 'check-circle', error: 'warning-circle', info: 'info' };
  return (
    <ToastContext.Provider value={push}>
      {children}
      <div className="dash-toasts" aria-live="polite">
        {toasts.map((t) => (
          <div key={t.id} className={`it-toast${t.tone !== 'info' ? ` it-toast-${t.tone}` : ''}`} role={t.tone === 'error' ? 'alert' : 'status'}>
            <i className={`ph-fill ph-${icon[t.tone]}`} aria-hidden />
            <span>{t.message}</span>
          </div>
        ))}
      </div>
    </ToastContext.Provider>
  );
}

export const useToast = () => useContext(ToastContext);
