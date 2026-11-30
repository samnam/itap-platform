import { useState, type FormEvent } from 'react';
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { api, download, errorMessage, fieldErrors, type Paginated } from '@/lib/api';
import type { Department, EmployeeRole, EmployeeRow, EmployeeStatus } from '@/lib/types';
import { useDebounced } from '@/lib/hooks';
import { num, personName } from '@/lib/format';
import { PageHead } from '@/layout/AppShell';
import { DataTable } from '@/components/DataTable';
import { useToast } from '@/components/toast';
import { Alert, Avatar, Badge, Button, ConfirmDialog, EmptyState, ErrorState, IconButton, Modal, Pagination, SearchInput, SelectInput, Skeleton, TextInput } from '@/components/ui';

const ROLES: EmployeeRole[] = ['employee', 'manager', 'admin'];
const STATUSES: EmployeeStatus[] = ['active', 'pending', 'inactive'];

export function StatusBadge({ status }: { status: EmployeeStatus | null }) {
  const { t } = useTranslation();
  const tone = status === 'active' ? 'success' : status === 'pending' ? 'info' : 'error';
  return <Badge tone={tone}>{t(`team.status.${status ?? 'inactive'}`)}</Badge>;
}

export default function TeamPage() {
  const { t } = useTranslation();
  const toast = useToast();
  const qc = useQueryClient();
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(1);
  const [adding, setAdding] = useState(false);
  const [editing, setEditing] = useState<EmployeeRow | null>(null);
  const [removing, setRemoving] = useState<EmployeeRow | null>(null);
  const q = useDebounced(search);

  const list = useQuery({
    queryKey: ['company', 'employees', q, page],
    queryFn: async () => (await api.get<{ data: Paginated<EmployeeRow> }>('/company/employees', { params: { search: q || undefined, page, per_page: 25 } })).data.data,
    placeholderData: keepPreviousData,
  });

  const remove = useMutation({
    mutationFn: async (e: EmployeeRow) => (await api.delete<{ message: string }>(`/company/employees/${e.id}`)).data,
    onSuccess: (d) => { toast(d.message); setRemoving(null); qc.invalidateQueries({ queryKey: ['company'] }); },
    onError: (e) => toast(errorMessage(e), 'error'),
  });

  const exportFile = async (format: 'csv' | 'xlsx') => {
    try { await download('/company/employees/export', `team.${format}`, { format }); }
    catch (e) { toast(errorMessage(e), 'error'); }
  };

  const rows = list.data?.data ?? [];

  return (
    <>
      <PageHead title={t('team.title')} subtitle={list.data ? t('team.count', { count: list.data.total }) : undefined} actions={<>
        <Button variant="secondary" size="sm" icon="download-simple" onClick={() => exportFile('xlsx')}>{t('common.export')}</Button>
        <Button size="sm" icon="user-plus" onClick={() => setAdding(true)}>{t('team.add')}</Button>
      </>} />

      <section className="it-card dash-flush">
        <div className="dash-card-head">
          <div className="dash-toolbar" style={{ flex: 1 }}>
            <SearchInput value={search} onChange={(v) => { setSearch(v); setPage(1); }} placeholder={t('team.search')} />
          </div>
        </div>
        {list.isLoading ? <div style={{ padding: 16 }}><Skeleton h={200} /></div>
          : list.isError ? <ErrorState error={errorMessage(list.error)} onRetry={() => list.refetch()} />
          : rows.length === 0 ? <EmptyState icon="users-three" title={q ? t('common.noResults') : t('team.empty')} body={q ? undefined : t('team.emptyBody')}
              action={!q && <Button size="sm" icon="user-plus" onClick={() => setAdding(true)}>{t('team.add')}</Button>} />
          : (
            <DataTable caption={t('team.title')} rows={rows} rowKey={(r) => r.id} onRowClick={setEditing}
              columns={[
                { key: 'name', header: t('team.member'), cell: (r) => (
                  <span className="dash-cell-main"><Avatar name={personName(r.user)} src={r.user?.profile_image_url} />
                    <span style={{ minWidth: 0 }}><b dir="auto">{personName(r.user)}</b><span className="dash-cell-sub" dir="ltr" style={{ textAlign: 'start' }}>{r.user?.email}</span></span></span>) },
                { key: 'position', header: t('team.position'), cell: (r) => <span dir="auto">{r.position || '—'}</span> },
                { key: 'dept', header: t('team.department'), cell: (r) => <span dir="auto">{r.department?.name || '—'}</span> },
                { key: 'role', header: t('team.role'), cell: (r) => t(`team.roles.${r.role ?? 'employee'}`) },
                { key: 'status', header: t('team.statusLabel'), cell: (r) => <StatusBadge status={r.status} /> },
                { key: 'taps', header: t('analytics.taps'), numeric: true, cell: (r) => num(r.statistics?.taps) },
                { key: 'leads', header: t('analytics.leads'), numeric: true, cell: (r) => num(r.statistics?.leads) },
                { key: 'actions', header: '', actions: true, cell: (r) => (
                  <span className="it-row" style={{ gap: 0, flexWrap: 'nowrap', justifyContent: 'flex-end' }}>
                    <IconButton icon="pencil-simple" size="sm" label={t('common.edit')} onClick={() => setEditing(r)} />
                    <IconButton icon="trash" size="sm" label={t('common.remove')} onClick={() => setRemoving(r)} />
                  </span>) },
              ]}
              mobile={(r) => ({
                lead: <Avatar name={personName(r.user)} src={r.user?.profile_image_url} />,
                title: <span dir="auto">{personName(r.user)}</span>,
                subtitle: r.position || r.department?.name || r.user?.email,
                trail: <StatusBadge status={r.status} />,
              })} />
          )}
        {list.data && <Pagination page={list.data.current_page} lastPage={list.data.last_page} total={list.data.total} onPage={setPage} />}
      </section>

      <AddMember open={adding} onClose={() => setAdding(false)} />
      {editing && <EditMember member={editing} onClose={() => setEditing(null)} />}
      <ConfirmDialog open={!!removing} title={t('team.removeTitle', { name: personName(removing?.user) })} body={t('team.removeBody')}
        confirmLabel={t('common.remove')} loading={remove.isPending} onClose={() => setRemoving(null)} onConfirm={() => removing && remove.mutate(removing)} />
    </>
  );
}

export function useDepartments() {
  return useQuery({ queryKey: ['company', 'departments'], queryFn: async () => (await api.get<{ data: Department[] }>('/company/departments')).data.data });
}

function AddMember({ open, onClose }: { open: boolean; onClose: () => void }) {
  const { t } = useTranslation();
  const toast = useToast();
  const qc = useQueryClient();
  const depts = useDepartments();
  const blank = { fName: '', lName: '', email: '', phone_num: '', position: '', department_id: '', role: 'employee' };
  const [f, setF] = useState(blank);
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [error, setError] = useState('');
  const set = (k: keyof typeof blank) => (e: { target: { value: string } }) => setF({ ...f, [k]: e.target.value });

  const save = useMutation({
    mutationFn: async () => (await api.post('/company/employees', { ...f, department_id: f.department_id || undefined })).data,
    onSuccess: () => { toast(t('team.added')); setF(blank); onClose(); qc.invalidateQueries({ queryKey: ['company'] }); },
    onError: (e) => {
      setErrors(fieldErrors(e));
      const data = (e as { response?: { data?: { error?: string } } }).response?.data;
      setError(data?.error ?? (Object.keys(fieldErrors(e)).length ? '' : errorMessage(e)));
    },
  });

  const submit = (e: FormEvent) => { e.preventDefault(); setErrors({}); setError(''); save.mutate(); };

  return (
    <Modal open={open} onClose={onClose} title={t('team.add')} wide footer={<>
      <Button variant="secondary" onClick={onClose}>{t('common.cancel')}</Button>
      <Button type="submit" form="add-member" loading={save.isPending}>{t('team.addSubmit')}</Button>
    </>}>
      <form id="add-member" className="dash-form-grid" onSubmit={submit} noValidate>
        {error && <div className="dash-span-2"><Alert tone="error">{error}</Alert></div>}
        <TextInput label={t('fields.firstName')} required value={f.fName} onChange={set('fName')} error={errors.fName} autoComplete="off" />
        <TextInput label={t('fields.lastName')} value={f.lName} onChange={set('lName')} error={errors.lName} autoComplete="off" />
        <TextInput label={t('fields.email')} type="email" required ltr value={f.email} onChange={set('email')} error={errors.email} autoComplete="off" />
        <TextInput label={t('fields.phone')} type="tel" required ltr value={f.phone_num} onChange={set('phone_num')} error={errors.phone_num} placeholder="+974 5000 0000" />
        <TextInput label={t('team.position')} value={f.position} onChange={set('position')} error={errors.position} />
        <SelectInput label={t('team.department')} value={f.department_id} onChange={set('department_id')} error={errors.department_id}
          options={[{ value: '', label: t('common.none') }, ...(depts.data ?? []).map((d) => ({ value: String(d.id), label: d.name }))]} />
        <SelectInput label={t('team.role')} value={f.role} onChange={set('role')} options={ROLES.map((r) => ({ value: r, label: t(`team.roles.${r}`) }))} />
        <div className="dash-span-2"><Alert tone="info">{t('team.passwordHint')}</Alert></div>
      </form>
    </Modal>
  );
}

function EditMember({ member, onClose }: { member: EmployeeRow; onClose: () => void }) {
  const { t } = useTranslation();
  const toast = useToast();
  const qc = useQueryClient();
  const depts = useDepartments();
  const [role, setRole] = useState<EmployeeRole>(member.role ?? 'employee');
  const [status, setStatus] = useState<EmployeeStatus>(member.status ?? 'active');
  const [dept, setDept] = useState(member.department_id ? String(member.department_id) : '');

  const save = useMutation({
    mutationFn: async () => {
      if (role !== member.role || status !== member.status) await api.put(`/company/employees/${member.id}/status`, { role, status });
      if (dept !== (member.department_id ? String(member.department_id) : '') && dept) await api.put(`/company/employees/${member.id}/department`, { department_id: Number(dept) });
    },
    onSuccess: () => { toast(t('common.saved')); onClose(); qc.invalidateQueries({ queryKey: ['company'] }); },
    onError: (e) => toast(errorMessage(e), 'error'),
  });

  return (
    <Modal open onClose={onClose} title={personName(member.user)} footer={<>
      <Button variant="secondary" onClick={onClose}>{t('common.cancel')}</Button>
      <Button loading={save.isPending} onClick={() => save.mutate()}>{t('common.save')}</Button>
    </>}>
      <dl className="dash-dl">
        <dt>{t('fields.email')}</dt><dd dir="ltr" style={{ textAlign: 'start' }}>{member.user?.email}</dd>
        <dt>{t('fields.phone')}</dt><dd dir="ltr" style={{ textAlign: 'start' }}>{member.user?.phone_num || '—'}</dd>
        <dt>{t('team.position')}</dt><dd dir="auto">{member.position || '—'}</dd>
        <dt>{t('analytics.taps')}</dt><dd className="it-num" style={{ textAlign: 'start' }}>{num(member.statistics?.taps)}</dd>
        <dt>{t('analytics.leads')}</dt><dd className="it-num" style={{ textAlign: 'start' }}>{num(member.statistics?.leads)}</dd>
      </dl>
      <SelectInput label={t('team.role')} value={role} onChange={(e) => setRole(e.target.value as EmployeeRole)}
        options={ROLES.map((r) => ({ value: r, label: t(`team.roles.${r}`) }))} />
      {role === 'admin' && <Alert tone="warning">{t('team.adminWarning')}</Alert>}
      <SelectInput label={t('team.statusLabel')} value={status} onChange={(e) => setStatus(e.target.value as EmployeeStatus)}
        options={STATUSES.map((s) => ({ value: s, label: t(`team.status.${s}`) }))} />
      <SelectInput label={t('team.department')} value={dept} onChange={(e) => setDept(e.target.value)}
        options={[{ value: '', label: t('common.none') }, ...(depts.data ?? []).map((d) => ({ value: String(d.id), label: d.name }))]} />
    </Modal>
  );
}
