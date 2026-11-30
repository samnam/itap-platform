import { useState } from 'react';
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { api, errorMessage, type Paginated } from '@/lib/api';
import type { AdminTag, TagStatus } from '@/lib/types';
import { useDebounced } from '@/lib/hooks';
import { date } from '@/lib/format';
import { PageHead } from '@/layout/AppShell';
import { DataTable } from '@/components/DataTable';
import { StatTile } from '@/components/charts';
import { useToast } from '@/components/toast';
import { Button, EmptyState, ErrorState, Modal, Pagination, SearchInput, SelectInput, Skeleton } from '@/components/ui';
import { TagStatusBadge } from '../company/Cards';

type Action = 'ACTIVATE' | 'SUSPEND' | 'BLOCK' | 'UNLINK_TAG' | 'LOST';
const STATUSES: TagStatus[] = ['IN_STOCK', 'CLAIMED', 'SUSPENDED', 'LOST', 'BLACKLISTED'];

export default function InventoryPage() {
  const { t } = useTranslation();
  const [search, setSearch] = useState('');
  const [status, setStatus] = useState('');
  const [batch, setBatch] = useState('');
  const [page, setPage] = useState(1);
  const [open, setOpen] = useState<AdminTag | null>(null);
  const q = useDebounced(search);

  const batches = useQuery({ queryKey: ['admin', 'batches'], queryFn: async () => Object.values((await api.get<string[] | Record<string, string>>('/admin/nfc-tags/batches')).data) });
  const list = useQuery({
    queryKey: ['admin', 'tags', q, status, batch, page],
    queryFn: async () => (await api.get<{ statistics: { total: number; by_status: Partial<Record<TagStatus, number>> }; items: Paginated<AdminTag> }>('/admin/nfc-tags',
      { params: { search: q || undefined, status: status || undefined, batch: batch || undefined, page } })).data,
    placeholderData: keepPreviousData,
  });
  const s = list.data?.statistics;
  const rows = list.data?.items.data ?? [];
  return (
    <>
      <PageHead title={t('tags.inventory')} subtitle={t('tags.inventorySubtitle')} />
      <div className="dash-kpis">
        <StatTile icon="contactless-payment" label={t('tags.total')} value={s?.total} loading={list.isLoading} />
        <StatTile icon="package" label={t('tags.status.IN_STOCK')} value={s?.by_status.IN_STOCK ?? 0} loading={list.isLoading} />
        <StatTile icon="check-circle" label={t('tags.status.CLAIMED')} value={s?.by_status.CLAIMED ?? 0} loading={list.isLoading} />
        <StatTile icon="prohibit" label={t('tags.problem')} value={(s?.by_status.LOST ?? 0) + (s?.by_status.BLACKLISTED ?? 0) + (s?.by_status.SUSPENDED ?? 0)} loading={list.isLoading} />
      </div>
      <section className="it-card dash-flush">
        <div className="dash-card-head"><div className="dash-toolbar" style={{ flex: 1 }}>
          <SearchInput value={search} onChange={(v) => { setSearch(v); setPage(1); }} placeholder={t('tags.adminSearch')} />
          <SelectInput label={t('team.statusLabel')} value={status} onChange={(e) => { setStatus(e.target.value); setPage(1); }}
            options={[{ value: '', label: t('common.all') }, ...STATUSES.map((x) => ({ value: x, label: t(`tags.status.${x}`) }))]} />
          <SelectInput label={t('tags.batch')} value={batch} onChange={(e) => { setBatch(e.target.value); setPage(1); }}
            options={[{ value: '', label: t('common.all') }, ...(batches.data ?? []).map((b) => ({ value: b, label: b }))]} />
        </div></div>
        {list.isLoading ? <div style={{ padding: 16 }}><Skeleton h={240} /></div>
          : list.isError ? <ErrorState error={errorMessage(list.error)} onRetry={() => list.refetch()} />
          : rows.length === 0 ? <EmptyState icon="contactless-payment" title={t('common.noResults')} />
          : <DataTable caption={t('tags.inventory')} rows={rows} rowKey={(r) => r.id} onRowClick={setOpen}
              columns={[
                { key: 'id', header: t('tags.tag'), cell: (r) => <code dir="ltr" className="it-caption">{r.id}</code> },
                { key: 'status', header: t('team.statusLabel'), cell: (r) => <TagStatusBadge status={r.status} /> },
                { key: 'claimed', header: t('tags.claimedBy'), cell: (r) => r.claimed_slug ? <span dir="ltr">{r.claimed_slug}</span> : '—' },
                { key: 'batch', header: t('tags.batch'), cell: (r) => <span dir="ltr">{r.batch || '—'}</span> },
                { key: 'date', header: t('common.created'), cell: (r) => date(r.created_at) },
              ]}
              mobile={(r) => ({ title: <code dir="ltr">{r.id.slice(0, 13)}…</code>, subtitle: r.claimed_slug ?? r.batch, trail: <TagStatusBadge status={r.status} /> })} />}
        {list.data && <Pagination page={list.data.items.current_page} lastPage={list.data.items.last_page} total={list.data.items.total} onPage={setPage} />}
      </section>
      {open && <TagActions tag={open} onClose={() => setOpen(null)} />}
    </>
  );
}

function TagActions({ tag, onClose }: { tag: AdminTag; onClose: () => void }) {
  const { t } = useTranslation();
  const toast = useToast();
  const qc = useQueryClient();
  const [action, setAction] = useState<Action | ''>('');
  const save = useMutation({
    mutationFn: async () => (await api.post<{ message: string }>(`/admin/nfc-tags/${tag.id}/action`, { action })).data,
    onSuccess: (d) => { toast(d.message); onClose(); qc.invalidateQueries({ queryKey: ['admin', 'tags'] }); },
    onError: (e) => toast(errorMessage(e), 'error'),
  });
  const actions: Action[] = ['ACTIVATE', 'SUSPEND', 'LOST', 'BLOCK', 'UNLINK_TAG'];
  return (
    <Modal open onClose={onClose} title={t('tags.tag')} footer={<>
      <Button variant="secondary" onClick={onClose}>{t('common.cancel')}</Button>
      <Button variant={action === 'BLOCK' || action === 'UNLINK_TAG' ? 'destructive' : 'primary'} loading={save.isPending} disabled={!action} onClick={() => save.mutate()}>{t('common.apply')}</Button>
    </>}>
      <dl className="dash-dl">
        <dt>ID</dt><dd><code dir="ltr">{tag.id}</code></dd>
        <dt>{t('team.statusLabel')}</dt><dd><TagStatusBadge status={tag.status} /></dd>
        <dt>{t('tags.claimedBy')}</dt><dd dir="ltr" style={{ textAlign: 'start' }}>{tag.claimed_slug ?? '—'}</dd>
        <dt>{t('tags.batch')}</dt><dd dir="ltr" style={{ textAlign: 'start' }}>{tag.batch}</dd>
      </dl>
      <SelectInput label={t('tags.action')} value={action} onChange={(e) => setAction(e.target.value as Action)}
        options={[{ value: '', label: t('common.choose') }, ...actions.map((a) => ({ value: a, label: t(`tags.actions.${a}`) }))]} />
    </Modal>
  );
}
