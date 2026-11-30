import { useEffect, useState, type FormEvent } from 'react';
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { api, errorMessage, fieldErrors, type Paginated } from '@/lib/api';
import type { CompanySearchRow, EmployeeRole, EmployeeStatus, User } from '@/lib/types';
import { useDebounced } from '@/lib/hooks';
import { date, num, personName } from '@/lib/format';
import { PageHead } from '@/layout/AppShell';
import { DataTable } from '@/components/DataTable';
import { useToast } from '@/components/toast';
import { Alert, Avatar, Badge, Button, EmptyState, ErrorState, Modal, Pagination, SearchInput, SelectInput, Skeleton, Tabs, TextArea, TextInput } from '@/components/ui';

type Kind = 'individuals' | 'employees' | 'companies' | 'review';
interface EmployeeSearchRow { id: number; user_id: number; role: EmployeeRole | null; status: EmployeeStatus | null; position: string | null;
  user: Pick<User, 'id' | 'fName' | 'lName' | 'email' | 'phone_num'> | null; company: { id: number; name: string; slug: string | null } | null }
type Row = User | EmployeeSearchRow | CompanySearchRow;

export default function AccountsPage({ initial = 'individuals' }: { initial?: Kind }) {
  const { t } = useTranslation();
  const [kind, setKind] = useState<Kind>(initial);
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(1);
  const [editing, setEditing] = useState<{ userId: number; name: string } | null>(null);
  const [creating, setCreating] = useState(false);
  const q = useDebounced(search);
  useEffect(() => { setKind(initial); }, [initial]);

  const counts = useQuery({ queryKey: ['admin', 'counts'], queryFn: async () => (await api.get<Record<Kind, number>>('/admin/search/counts')).data });
  const list = useQuery({
    queryKey: ['admin', 'search', kind, q, page],
    queryFn: async () => (await api.get<Paginated<Row>>('/admin/search', { params: { type: kind, search: q || undefined, page, per_page: 25 } })).data,
    placeholderData: keepPreviousData,
  });
  const label = (k: Kind) => `${t(`admin.accounts.${k}`)}${counts.data ? ` (${num(counts.data[k])})` : ''}`;
  const rows = list.data?.data ?? [];
  const isCompanies = kind === 'companies';

  return (
    <>
      <PageHead title={isCompanies ? t('admin.accounts.companies') : t('admin.accounts.title')}
        actions={isCompanies && <Button size="sm" icon="plus" onClick={() => setCreating(true)}>{t('admin.accounts.addCompany')}</Button>} />
      {!isCompanies && <Tabs value={kind} onChange={(k) => { setKind(k); setPage(1); }}
        items={(['individuals', 'employees', 'review'] as Kind[]).map((k) => ({ value: k, label: label(k) }))} />}
      <section className="it-card dash-flush">
        <div className="dash-card-head"><div className="dash-toolbar" style={{ flex: 1 }}>
          <SearchInput value={search} onChange={(v) => { setSearch(v); setPage(1); }} placeholder={t('admin.accounts.search')} />
        </div></div>
        {list.isLoading ? <div style={{ padding: 16 }}><Skeleton h={240} /></div>
          : list.isError ? <ErrorState error={errorMessage(list.error)} onRetry={() => list.refetch()} />
          : rows.length === 0 ? <EmptyState icon="users" title={t('common.noResults')} />
          : isCompanies ? (
            <DataTable caption={label(kind)} rows={rows as CompanySearchRow[]} rowKey={(r) => r.id}
              columns={[
                { key: 'name', header: t('fields.name'), cell: (r) => (
                  <span className="dash-cell-main"><Avatar name={r.name} src={r.logo_url} />
                    <span><b dir="auto">{r.name}</b><span className="dash-cell-sub" dir="ltr" style={{ textAlign: 'start' }}>{r.email}</span></span></span>) },
                { key: 'industry', header: t('settings.industry'), cell: (r) => <span dir="auto">{r.industry || '—'}</span> },
                { key: 'emp', header: t('admin.overview.employees'), numeric: true, cell: (r) => num(r.employees_count) },
                { key: 'cards', header: t('cards.title'), numeric: true, cell: (r) => num(r.cards_count) },
                { key: 'created', header: t('common.joined'), cell: (r) => date(r.created_at) },
              ]}
              mobile={(r) => ({ lead: <Avatar name={r.name} src={r.logo_url} />, title: <span dir="auto">{r.name}</span>, subtitle: t('team.count', { count: r.employees_count }) })} />
          ) : kind === 'employees' ? (
            <DataTable caption={label(kind)} rows={rows as EmployeeSearchRow[]} rowKey={(r) => r.id}
              onRowClick={(r) => r.user && setEditing({ userId: r.user.id, name: personName(r.user) })}
              columns={[
                { key: 'name', header: t('fields.name'), cell: (r) => (
                  <span className="dash-cell-main"><Avatar name={personName(r.user)} />
                    <span><b dir="auto">{personName(r.user)}</b><span className="dash-cell-sub" dir="ltr" style={{ textAlign: 'start' }}>{r.user?.email}</span></span></span>) },
                { key: 'company', header: t('admin.accounts.company'), cell: (r) => <span dir="auto">{r.company?.name ?? '—'}</span> },
                { key: 'role', header: t('team.role'), cell: (r) => t(`team.roles.${r.role ?? 'employee'}`) },
                { key: 'status', header: t('team.statusLabel'), cell: (r) => <Badge tone={r.status === 'active' ? 'success' : r.status === 'pending' ? 'info' : 'error'}>{t(`team.status.${r.status ?? 'inactive'}`)}</Badge> },
              ]}
              mobile={(r) => ({ lead: <Avatar name={personName(r.user)} />, title: personName(r.user), subtitle: r.company?.name })} />
          ) : (
            <DataTable caption={label(kind)} rows={rows as User[]} rowKey={(r) => r.id} onRowClick={(r) => setEditing({ userId: r.id, name: personName(r) })}
              columns={[
                { key: 'name', header: t('fields.name'), cell: (r) => (
                  <span className="dash-cell-main"><Avatar name={personName(r)} />
                    <span><b dir="auto">{personName(r)}</b><span className="dash-cell-sub" dir="ltr" style={{ textAlign: 'start' }}>{r.email}</span></span></span>) },
                { key: 'phone', header: t('fields.phone'), cell: (r) => <span dir="ltr">{r.phone_num || '—'}</span> },
                { key: 'slug', header: t('admin.accounts.profile'), cell: (r) => r.profile_url_slug
                  ? <a className="it-link" href={`https://in.itap.qa/${encodeURIComponent(r.profile_url_slug)}`} target="_blank" rel="noreferrer noopener" dir="ltr">{r.profile_url_slug}</a> : '—' },
                { key: 'verified', header: t('admin.accounts.verified'), cell: (r) => r.email_verified_at ? <Badge tone="success">{t('common.yes')}</Badge> : <Badge>{t('common.no')}</Badge> },
                { key: 'joined', header: t('common.joined'), cell: (r) => date(r.created_at) },
              ]}
              mobile={(r) => ({ lead: <Avatar name={personName(r)} />, title: <span dir="auto">{personName(r)}</span>, subtitle: <span dir="ltr">{r.email}</span> })} />
          )}
        {list.data && <Pagination page={list.data.current_page} lastPage={list.data.last_page} total={list.data.total} onPage={setPage} />}
      </section>
      {editing && <EditUser userId={editing.userId} name={editing.name} onClose={() => setEditing(null)} />}
      {creating && <CreateCompany onClose={() => setCreating(false)} />}
    </>
  );
}

function EditUser({ userId, name, onClose }: { userId: number; name: string; onClose: () => void }) {
  const { t } = useTranslation();
  const toast = useToast();
  const qc = useQueryClient();
  const full = useQuery({
    queryKey: ['admin', 'user', userId],
    queryFn: async () => (await api.get<{ user: User & { employee: { role: EmployeeRole | null; status: EmployeeStatus | null } | null } }>(`/admin/users/${userId}/full`)).data.user,
  });
  const [f, setF] = useState<Record<string, string>>({});
  const [errors, setErrors] = useState<Record<string, string>>({});
  useEffect(() => {
    const u = full.data;
    if (u) setF({ fName: u.fName ?? '', lName: u.lName ?? '', email: u.email ?? '', phone_num: u.phone_num ?? '', position: u.position ?? '',
      role: u.employee?.role ?? '', status: u.employee?.status ?? '' });
  }, [full.data]);
  const set = (k: string) => (e: { target: { value: string } }) => setF({ ...f, [k]: e.target.value });

  const save = useMutation({
    mutationFn: async () => {
      const body: Record<string, string> = { fName: f.fName, lName: f.lName, email: f.email, phone_num: f.phone_num, position: f.position };
      if (full.data?.employee) { if (f.role) body.role = f.role; if (f.status) body.status = f.status; }
      return api.put(`/admin/users/${userId}`, body);
    },
    onSuccess: () => { toast(t('common.saved')); onClose(); qc.invalidateQueries({ queryKey: ['admin'] }); },
    onError: (e) => { setErrors(fieldErrors(e)); if (!Object.keys(fieldErrors(e)).length) toast(errorMessage(e), 'error'); },
  });

  return (
    <Modal open onClose={onClose} title={name} wide footer={<>
      <Button variant="secondary" onClick={onClose}>{t('common.cancel')}</Button>
      <Button loading={save.isPending} disabled={!full.data} onClick={() => save.mutate()}>{t('common.save')}</Button>
    </>}>
      {full.isLoading ? <Skeleton h={240} /> : full.isError ? <ErrorState error={errorMessage(full.error)} /> : (
        <form className="dash-form-grid" onSubmit={(e: FormEvent) => { e.preventDefault(); save.mutate(); }}>
          <TextInput label={t('fields.firstName')} value={f.fName ?? ''} onChange={set('fName')} error={errors.fName} />
          <TextInput label={t('fields.lastName')} value={f.lName ?? ''} onChange={set('lName')} error={errors.lName} />
          <TextInput label={t('fields.email')} type="email" ltr value={f.email ?? ''} onChange={set('email')} error={errors.email} />
          <TextInput label={t('fields.phone')} type="tel" ltr value={f.phone_num ?? ''} onChange={set('phone_num')} error={errors.phone_num} />
          <TextInput label={t('team.position')} value={f.position ?? ''} onChange={set('position')} error={errors.position} />
          {full.data?.employee && <>
            <SelectInput label={t('team.role')} value={f.role} onChange={set('role')}
              options={(['employee', 'manager', 'admin', 'subscriber'] as const).map((r) => ({ value: r, label: t(`team.roles.${r}`) }))} />
            <SelectInput label={t('team.statusLabel')} value={f.status} onChange={set('status')}
              options={(['active', 'pending', 'inactive'] as const).map((s) => ({ value: s, label: t(`team.status.${s}`) }))} />
          </>}
          <dl className="dash-dl dash-span-2">
            <dt>{t('admin.accounts.type')}</dt><dd>{full.data?.type}</dd>
            <dt>{t('common.joined')}</dt><dd>{date(full.data?.created_at)}</dd>
          </dl>
        </form>
      )}
    </Modal>
  );
}

function CreateCompany({ onClose }: { onClose: () => void }) {
  const { t } = useTranslation();
  const toast = useToast();
  const qc = useQueryClient();
  const [f, setF] = useState({ name: '', email: '', password: '', industry: '', phone_num: '', website: '', address: '', description: '' });
  const [logo, setLogo] = useState<File | null>(null);
  const [errors, setErrors] = useState<Record<string, string>>({});
  const set = (k: keyof typeof f) => (e: { target: { value: string } }) => setF({ ...f, [k]: e.target.value });
  const save = useMutation({
    mutationFn: async () => {
      const fd = new FormData();
      Object.entries(f).forEach(([k, v]) => { if (v) fd.append(k, k === 'email' ? v.toLowerCase().trim() : v); });
      if (logo) fd.append('logo', logo);
      return api.post('/admin/companies', fd);
    },
    onSuccess: () => { toast(t('admin.accounts.companyCreated')); onClose(); qc.invalidateQueries({ queryKey: ['admin'] }); },
    onError: (e) => { setErrors(fieldErrors(e)); if (!Object.keys(fieldErrors(e)).length) toast(errorMessage(e), 'error'); },
  });
  return (
    <Modal open onClose={onClose} title={t('admin.accounts.addCompany')} wide footer={<>
      <Button variant="secondary" onClick={onClose}>{t('common.cancel')}</Button>
      <Button type="submit" form="new-company" loading={save.isPending} disabled={!f.name || !f.email || !f.password || !logo}>{t('admin.accounts.create')}</Button>
    </>}>
      <form id="new-company" className="dash-form-grid" onSubmit={(e) => { e.preventDefault(); save.mutate(); }} noValidate>
        <TextInput label={t('settings.companyName')} required value={f.name} onChange={set('name')} error={errors.name} />
        <TextInput label={t('fields.email')} type="email" required ltr value={f.email} onChange={set('email')} error={errors.email} />
        <TextInput label={t('admin.accounts.initialPassword')} type="password" autoComplete="new-password" required ltr value={f.password} onChange={set('password')} error={errors.password} help={t('settings.passwordHint')} />
        <TextInput label={t('settings.industry')} value={f.industry} onChange={set('industry')} error={errors.industry} />
        <TextInput label={t('fields.phone')} type="tel" ltr value={f.phone_num} onChange={set('phone_num')} error={errors.phone_num} />
        <TextInput label={t('settings.website')} type="url" ltr value={f.website} onChange={set('website')} error={errors.website} placeholder="https://" />
        <div className="dash-span-2"><TextInput label={t('settings.address')} value={f.address} onChange={set('address')} error={errors.address} /></div>
        <div className="dash-span-2"><TextArea label={t('fields.description')} value={f.description} onChange={set('description')} error={errors.description} maxLength={255} /></div>
        <div className="dash-span-2 it-field">
          <span className="it-field-label">{t('settings.logo')} *</span>
          <label className="it-btn it-btn-secondary it-btn-sm" style={{ cursor: 'pointer', alignSelf: 'flex-start' }}>
            <i className="ph ph-upload-simple" aria-hidden />{logo ? logo.name : t('settings.uploadLogo')}
            <input type="file" accept="image/png,image/jpeg,image/webp" className="it-sr" onChange={(e) => setLogo(e.target.files?.[0] ?? null)} />
          </label>
          {errors.logo && <span className="it-help" style={{ color: 'var(--state-error)' }}>{errors.logo}</span>}
        </div>
        <div className="dash-span-2"><Alert tone="info">{t('admin.accounts.passwordShare')}</Alert></div>
      </form>
    </Modal>
  );
}
