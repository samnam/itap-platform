import { useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { useNavigate } from 'react-router-dom';
import { NotAllowedError, useAuth } from '@/lib/auth';
import { errorMessage, fieldErrors } from '@/lib/api';
import { Alert, Button, TextInput } from '@/components/ui';

export default function Login() {
  const { t, i18n } = useTranslation();
  const { signIn } = useAuth();
  const navigate = useNavigate();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [busy, setBusy] = useState(false);
  const otherLang = i18n.language === 'ar' ? 'en' : 'ar';

  async function submit(e: FormEvent) {
    e.preventDefault();
    setBusy(true); setError(''); setErrors({});
    try {
      await signIn(email.trim(), password);
      navigate('/', { replace: true });
    } catch (err) {
      if (err instanceof NotAllowedError) setError(t('auth.notAllowed'));
      else { setErrors(fieldErrors(err)); setError(Object.keys(fieldErrors(err)).length ? '' : errorMessage(err)); }
    } finally { setBusy(false); }
  }

  return (
    <div className="dash-auth">
      <div className="dash-auth-panel">
        <div className="dash-auth-top">
          <span className="it-wordmark" dir="ltr">iTap</span>
          <button type="button" className="it-btn it-btn-ghost it-btn-sm" lang={otherLang} onClick={() => i18n.changeLanguage(otherLang)}>
            <i className="ph ph-globe-simple" aria-hidden />{otherLang === 'ar' ? 'عربي' : 'English'}
          </button>
        </div>
        <form className="dash-auth-form" onSubmit={submit} noValidate>
          <div>
            <h1 className="it-h2">{t('auth.title')}</h1>
            <p className="it-body-sm it-muted" style={{ marginTop: 4 }}>{t('auth.subtitle')}</p>
          </div>
          {error && <Alert tone="error">{error}</Alert>}
          <TextInput label={t('auth.email')} type="email" autoComplete="username" icon="envelope-simple" ltr required
            value={email} onChange={(e) => setEmail(e.target.value)} error={errors.email} />
          <TextInput label={t('auth.password')} type="password" autoComplete="current-password" icon="lock-simple" ltr required
            value={password} onChange={(e) => setPassword(e.target.value)} error={errors.password} />
          <Button type="submit" className="it-btn-block" loading={busy} disabled={!email || !password}>{t('auth.signIn')}</Button>
          <p className="it-caption it-muted">{t('auth.forgotHint')}</p>
        </form>
        <div style={{ marginTop: 'auto' }} />
      </div>
      <div className="dash-auth-art" aria-hidden>
        <span className="it-wordmark" dir="ltr">iTap</span>
        <h2 className="it-h1">{t('auth.artTitle')}</h2>
        <p className="it-body-lg">{t('auth.artBody')}</p>
      </div>
    </div>
  );
}
