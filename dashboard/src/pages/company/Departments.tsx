import { useState, type FormEvent } from 'react';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { api, errorMessage, fieldErrors } from '@/lib/api';
import type { Department } from '@/lib/types';
import { PageHead } from '@/layout/AppShell';
import { DataTable } from '@/components/DataTable';
import { useToast } from '@/components/toast';
import { Badge, Button, ConfirmDialog, EmptyState, ErrorState, IconButton, Modal, Skeleton, TextArea, TextInput, Switch } from '@/components/ui';
import { date } from '@/lib/format';
import { useDepartments } from './Team';

export default function DepartmentsPage() {
  const { t } = useTranslation();
  const toast = useToast();
  const qc = useQueryClient();
  const list = useDepartments();
  const [editing, setEditing] = useState<Department | 'new' | null>(null);
  const [removing, setRemoving] = useState<Department | null>(null);

  const remove = useMutation({
    mutationFn: async (d: Department) => api.delete(`/company/departments/${d.id}`),
    onSuccess: () => { toast(t('departments.removed')); setRemoving(null); qc.invalidateQueries({ queryKey: ['company'] }); },
    onError: (e) => toast(errorMessage(e), 'error'),
  });

  const rows = list.data ?? [];
  return (
    <>
      <PageHead title={t('departments.title')} subtitle={t('departments.subtitle')}
        actions={<Button size="sm" icon="plus" onClick={() => setEditing('new')}>{t('departments.add')}</Button>} />
      <section className="it-card dash-flush">
        {list.isLoading ? <div style={{ padding: 16 }}><Skeleton h={160} /></div>
          : list.isError ? <ErrorState error={errorMessage(list.error)} onRetry={() => list.refetch()} />
          : rows.length === 0 ? <EmptyState icon="buildings" title={t('departments.empty')} body={t('departments.emptyBody')}
              action={<Button size="sm" icon="plus" onClick={() => setEditing('new')}>{t('departments.add')}</Button>} />
          : <DataTable caption={t('departments.title')} rows={rows} rowKey={(r) => r.id} onRowClick={setEditing}
              columns={[
                { key: 'name', header: t('fields.name'), cell: (r) => <b style={{ fontWeight: 500 }} dir="auto">{r.name}</b> },
                { key: 'desc', header: t('fields.description'), cell: (r) => <span className="it-muted" dir="auto">{r.description || '—'}</span> },
                { key: 'status', header: t('team.statusLabel'), cell: (r) => <Badge tone={r.status === 'active' ? 'success' : 'neutral'}>{t(r.status === 'active' ? 'common.active' : 'common.inactive')}</Badge> },
                { key: 'created', header: t('common.created'), cell: (r) => date(r.created_at) },
                { key: 'actions', header: '', actions: true, cell: (r) => (
                  <span className="it-row" style={{ gap: 0, flexWrap: 'nowrap', justifyContent: 'flex-end' }}>
                    <IconButton icon="pencil-simple" size="sm" label={t('common.edit')} onClick={() => setEditing(r)} />
                    <IconButton icon="trash" size="sm" label={t('common.remove')} onClick={() => setRemoving(r)} />
                  </span>) },
              ]}
              mobile={(r) => ({ title: <span dir="auto">{r.name}</span>, subtitle: r.description, trail: <i className="ph ph-caret-right it-flip" aria-hidden /> })} />}
      </section>
      {editing && <DepartmentForm department={editing === 'new' ? null : editing} onClose={() => setEditing(null)} />}
      <ConfirmDialog open={!!removing} title={t('departments.removeTitle', { name: removing?.name })} body={t('departments.removeBody')}
        confirmLabel={t('common.remove')} loading={remove.isPending} onClose={() => setRemoving(null)} onConfirm={() => removing && remove.mutate(removing)} />
    </>
  );
}

function DepartmentForm({ department, onClose }: { department: Department | null; onClose: () => void }) {
  const { t } = useTranslation();
  const toast = useToast();
  const qc = useQueryClient();
  const [name, setName] = useState(department?.name ?? '');
  const [description, setDescription] = useState(department?.description ?? '');
  const [active, setActive] = useState((department?.status ?? 'active') === 'active');
  const [errors, setErrors] = useState<Record<string, string>>({});

  const save = useMutation({
    mutationFn: async () => {
      const body = { name, description: description || '', status: active ? 'active' : 'inactive' };
      return department ? api.put(`/company/departments/${department.id}`, body) : api.post('/company/departments', body);
    },
    onSuccess: () => { toast(t('common.saved')); onClose(); qc.invalidateQueries({ queryKey: ['company'] }); },
    onError: (e) => { setErrors(fieldErrors(e)); if (!Object.keys(fieldErrors(e)).length) toast(errorMessage(e), 'error'); },
  });
  const submit = (e: FormEvent) => { e.preventDefault(); save.mutate(); };

  return (
    <Modal open onClose={onClose} title={department ? t('departments.edit') : t('departments.add')} footer={<>
      <Button variant="secondary" onClick={onClose}>{t('common.cancel')}</Button>
      <Button type="submit" form="dept-form" loading={save.isPending} disabled={!name.trim()}>{t('common.save')}</Button>
    </>}>
      <form id="dept-form" onSubmit={submit} style={{ display: 'flex', flexDirection: 'column', gap: 16 }}>
        <TextInput label={t('fields.name')} required value={name} onChange={(e) => setName(e.target.value)} error={errors.name} maxLength={255} />
        <TextArea label={t('fields.description')} value={description} onChange={(e) => setDescription(e.target.value)} error={errors.description} maxLength={255} />
        <Switch checked={active} onChange={setActive} label={t('common.active')} />
      </form>
    </Modal>
  );
}
