import { useEffect, useState, type FormEvent } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { api, errorMessage, fieldErrors } from '@/lib/api';
import type { Company, Me } from '@/lib/types';
import { useAuth } from '@/lib/auth';
import { PageHead } from '@/layout/AppShell';
import { useToast } from '@/components/toast';
import { Alert, Button, Card, ErrorState, SelectInput, Skeleton, Switch, Tabs, TextArea, TextInput } from '@/components/ui';

type Tab = 'profile' | 'branding' | 'notifications' | 'security';

export default function SettingsPage() {
  const { t } = useTranslation();
  const { session } = useAuth();
  const [tab, setTab] = useState<Tab>('profile');
  const items: { value: Tab; label: string }[] = [
    { value: 'profile', label: t('settings.profile') },
    { value: 'branding', label: t('settings.branding') },
    { value: 'notifications', label: t('settings.notifications') },
  ];
  if (session?.owner) items.push({ value: 'security', label: t('settings.security') });
  return (
    <>
      <PageHead title={t('settings.title')} />
      <Tabs value={tab} onChange={setTab} items={items} />
      <div style={{ maxWidth: 720 }}>
        {tab === 'profile' && <ProfileForm />}
        {tab === 'branding' && <BrandingForm />}
        {tab === 'notifications' && <NotificationsForm />}
        {tab === 'security' && <SecurityForm />}
      </div>
    </>
  );
}

function useCompany() {
  return useQuery({
    queryKey: ['company', 'me'],
    queryFn: async () => {
      const { data } = await api.get<Company | Me>('/user');
      return ('company_info' in data ? data.company_info : data) as Company;
    },
  });
}

function ProfileForm() {
  const { t } = useTranslation();
  const toast = useToast();
  const qc = useQueryClient();
  const company = useCompany();
  const [f, setF] = useState({ name: '', industry: '', phone_num: '', website: '', address: '', description: '' });
  const [errors, setErrors] = useState<Record<string, string>>({});
  useEffect(() => {
    const c = company.data;
    if (c) setF({ name: c.name ?? '', industry: c.industry ?? '', phone_num: c.phone_num ?? '', website: c.website ?? '', address: c.address ?? '', description: c.description ?? '' });
  }, [company.data]);
  const set = (k: keyof typeof f) => (e: { target: { value: string } }) => setF({ ...f, [k]: e.target.value });

  const save = useMutation({
    mutationFn: async () => api.put('/company/profile/info', Object.fromEntries(Object.entries(f).filter(([k, v]) => v !== '' || k === 'website'))),
    onSuccess: () => { toast(t('common.saved')); setErrors({}); qc.invalidateQueries({ queryKey: ['company', 'me'] }); },
    onError: (e) => { setErrors(fieldErrors(e)); if (!Object.keys(fieldErrors(e)).length) toast(errorMessage(e), 'error'); },
  });

  if (company.isLoading) return <Skeleton h={320} />;
  if (company.isError) return <ErrorState error={errorMessage(company.error)} onRetry={() => company.refetch()} />;
  return (
    <Card>
      <form className="dash-form-grid" onSubmit={(e: FormEvent) => { e.preventDefault(); save.mutate(); }}>
        <TextInput label={t('settings.companyName')} required value={f.name} onChange={set('name')} error={errors.name} />
        <TextInput label={t('settings.industry')} value={f.industry} onChange={set('industry')} error={errors.industry} />
        <TextInput label={t('fields.phone')} type="tel" ltr value={f.phone_num} onChange={set('phone_num')} error={errors.phone_num} />
        <TextInput label={t('settings.website')} type="url" ltr value={f.website} onChange={set('website')} error={errors.website} placeholder="https://" />
        <div className="dash-span-2"><TextInput label={t('settings.address')} value={f.address} onChange={set('address')} error={errors.address} /></div>
        <div className="dash-span-2"><TextArea label={t('fields.description')} value={f.description} onChange={set('description')} error={errors.description} maxLength={255} /></div>
        <div className="dash-span-2 dash-actions" style={{ justifyContent: 'flex-end' }}><Button type="submit" loading={save.isPending}>{t('common.save')}</Button></div>
      </form>
    </Card>
  );
}

interface Branding { logo_url: string | null; branding: { template: string; primary_color: string; secondary_color: string; font: string } }

function BrandingForm() {
  const { t } = useTranslation();
  const toast = useToast();
  const qc = useQueryClient();
  const q = useQuery({ queryKey: ['company', 'branding'], queryFn: async () => (await api.get<{ data: Branding }>('/company/settings/branding')).data.data });
  const [b, setB] = useState({ template: 'classic', primary_color: '#000000', secondary_color: '#ffffff', font: 'Inter' });
  const [logo, setLogo] = useState<File | null>(null);
  useEffect(() => { if (q.data) setB({ ...q.data.branding, secondary_color: q.data.branding.secondary_color || '#ffffff' }); }, [q.data]);

  const save = useMutation({
    mutationFn: async () => {
      const fd = new FormData();
      Object.entries(b).forEach(([k, v]) => fd.append(k, v));
      if (logo) fd.append('logo', logo);
      return api.post('/company/settings/branding', fd);
    },
    onSuccess: () => { toast(t('common.saved')); setLogo(null); qc.invalidateQueries({ queryKey: ['company', 'branding'] }); },
    onError: (e) => toast(errorMessage(e), 'error'),
  });

  if (q.isLoading) return <Skeleton h={320} />;
  if (q.isError) return <ErrorState error={errorMessage(q.error)} onRetry={() => q.refetch()} />;
  const templates = ['classic', 'modern', 'minimalist', 'bold', 'professional'];
  return (
    <Card>
      <form style={{ display: 'flex', flexDirection: 'column', gap: 16 }} onSubmit={(e) => { e.preventDefault(); save.mutate(); }}>
        <div className="it-row">
          {q.data?.logo_url && <img src={q.data.logo_url} alt={t('settings.logo')} style={{ width: 64, height: 64, objectFit: 'contain', borderRadius: 12, border: '1px solid var(--border-default)' }} />}
          <label className="it-btn it-btn-secondary it-btn-sm" style={{ cursor: 'pointer' }}>
            <i className="ph ph-upload-simple" aria-hidden />{logo ? logo.name : t('settings.uploadLogo')}
            <input type="file" accept="image/png,image/jpeg,image/webp" className="it-sr" onChange={(e) => setLogo(e.target.files?.[0] ?? null)} />
          </label>
          <span className="it-caption it-muted">{t('settings.logoHint')}</span>
        </div>
        <SelectInput label={t('settings.template')} value={b.template} onChange={(e) => setB({ ...b, template: e.target.value })}
          options={templates.map((x) => ({ value: x, label: t(`settings.templates.${x}`) }))} />
        <div className="dash-form-grid">
          {(['primary_color', 'secondary_color'] as const).map((k) => (
            <div key={k} className="it-field">
              <label className="it-field-label" htmlFor={k}>{t(`settings.${k}`)}</label>
              <span className="dash-color">
                <input id={k} type="color" value={b[k]} onChange={(e) => setB({ ...b, [k]: e.target.value })} />
                <code dir="ltr">{b[k]}</code>
              </span>
            </div>
          ))}
        </div>
        <div className="dash-actions" style={{ justifyContent: 'flex-end' }}><Button type="submit" loading={save.isPending}>{t('common.save')}</Button></div>
      </form>
    </Card>
  );
}

interface NotifySettings { emails: string[]; frequency: 'instant' | 'hourly' | 'daily' | null; daily_time: string | null; enabled: boolean; unsubscribed_at: string | null }

function NotificationsForm() {
  const { t } = useTranslation();
  const toast = useToast();
  const qc = useQueryClient();
  const q = useQuery({ queryKey: ['company', 'lead-notify'], queryFn: async () => {
    const { data } = await api.get<NotifySettings | { data: NotifySettings }>('/company/leads/notification-settings');
    return ('data' in data ? data.data : data) as NotifySettings;
  } });
  const [emails, setEmails] = useState('');
  const [frequency, setFrequency] = useState<'instant' | 'hourly' | 'daily'>('daily');
  const [time, setTime] = useState('09:00');
  const [enabled, setEnabled] = useState(true);
  const [errors, setErrors] = useState<Record<string, string>>({});
  useEffect(() => {
    if (!q.data) return;
    setEmails((q.data.emails ?? []).join('\n'));
    setFrequency(q.data.frequency ?? 'daily');
    setTime(q.data.daily_time?.slice(0, 5) || '09:00');
    setEnabled(q.data.enabled);
  }, [q.data]);

  const list = emails.split(/[\s,;]+/).map((e) => e.trim()).filter(Boolean);
  const save = useMutation({
    mutationFn: async () => api.put('/company/leads/notification-settings', { emails: list, frequency, daily_time: frequency === 'daily' ? time : null, enabled }),
    onSuccess: () => { toast(t('common.saved')); setErrors({}); qc.invalidateQueries({ queryKey: ['company', 'lead-notify'] }); },
    onError: (e) => { const fe = fieldErrors(e); setErrors(fe); toast(Object.values(fe)[0] ?? errorMessage(e), 'error'); },
  });
  const resubscribe = useMutation({
    mutationFn: async () => api.post('/company/leads/notification-settings/resubscribe'),
    onSuccess: () => { toast(t('common.saved')); qc.invalidateQueries({ queryKey: ['company', 'lead-notify'] }); },
    onError: (e) => toast(errorMessage(e), 'error'),
  });

  if (q.isLoading) return <Skeleton h={320} />;
  if (q.isError) return <ErrorState error={errorMessage(q.error)} onRetry={() => q.refetch()} />;
  return (
    <Card>
      <form style={{ display: 'flex', flexDirection: 'column', gap: 16 }} onSubmit={(e) => { e.preventDefault(); save.mutate(); }}>
        <p className="it-body-sm it-muted">{t('settings.notifyIntro')}</p>
        {q.data?.unsubscribed_at && (
          <Alert tone="warning" title={t('settings.unsubscribed')}>
            <Button variant="secondary" size="sm" loading={resubscribe.isPending} onClick={() => resubscribe.mutate()}>{t('settings.resubscribe')}</Button>
          </Alert>
        )}
        <Switch checked={enabled} onChange={setEnabled} label={t('settings.notifyEnabled')} />
        <TextArea label={t('settings.notifyEmails')} dir="ltr" value={emails} onChange={(e) => setEmails(e.target.value)} error={errors.emails}
          placeholder="sales@company.qa" />
        <span className="it-caption it-muted">{t('settings.notifyEmailsHint')}</span>
        <SelectInput label={t('settings.frequency')} value={frequency} onChange={(e) => setFrequency(e.target.value as typeof frequency)}
          options={(['instant', 'hourly', 'daily'] as const).map((x) => ({ value: x, label: t(`settings.freq.${x}`) }))} />
        {frequency === 'daily' && <TextInput label={t('settings.dailyTime')} type="time" ltr value={time} onChange={(e) => setTime(e.target.value)} error={errors.daily_time} />}
        <div className="dash-actions" style={{ justifyContent: 'flex-end' }}><Button type="submit" loading={save.isPending} disabled={!list.length}>{t('common.save')}</Button></div>
      </form>
    </Card>
  );
}

function SecurityForm() {
  const { t } = useTranslation();
  const toast = useToast();
  const [current, setCurrent] = useState('');
  const [next, setNext] = useState('');
  const [confirm, setConfirm] = useState('');
  const [errors, setErrors] = useState<Record<string, string>>({});
  const mismatch = confirm.length > 0 && next !== confirm;
  const save = useMutation({
    mutationFn: async () => api.put('/company/profile/info', { current_password: current, password: next }),
    onSuccess: () => { toast(t('settings.passwordChanged')); setCurrent(''); setNext(''); setConfirm(''); setErrors({}); },
    onError: (e) => { setErrors(fieldErrors(e)); if (!Object.keys(fieldErrors(e)).length) toast(errorMessage(e), 'error'); },
  });
  return (
    <Card title={t('settings.changePassword')}>
      <form style={{ display: 'flex', flexDirection: 'column', gap: 16, maxWidth: 400 }} onSubmit={(e) => { e.preventDefault(); save.mutate(); }}>
        <TextInput label={t('settings.currentPassword')} type="password" autoComplete="current-password" ltr value={current} onChange={(e) => setCurrent(e.target.value)} error={errors.current_password} />
        <TextInput label={t('settings.newPassword')} type="password" autoComplete="new-password" ltr minLength={8} value={next} onChange={(e) => setNext(e.target.value)} error={errors.password} help={t('settings.passwordHint')} />
        <TextInput label={t('settings.confirmPassword')} type="password" autoComplete="new-password" ltr value={confirm} onChange={(e) => setConfirm(e.target.value)} error={mismatch ? t('settings.passwordMismatch') : undefined} />
        <div><Button type="submit" loading={save.isPending} disabled={!current || next.length < 8 || next !== confirm}>{t('settings.changePassword')}</Button></div>
      </form>
    </Card>
  );
}
