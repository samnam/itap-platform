import { useState } from 'react';
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { api, errorMessage, type Paginated } from '@/lib/api';
import type { Card, CardStatus, CompanyNfcTag, EmployeeRow, TagStatus } from '@/lib/types';
import { useDebounced } from '@/lib/hooks';
import { date, num, personName } from '@/lib/format';
import { PageHead } from '@/layout/AppShell';
import { DataTable } from '@/components/DataTable';
import { useToast } from '@/components/toast';
import { Avatar, Badge, Button, ConfirmDialog, EmptyState, ErrorState, Modal, Pagination, SearchInput, SelectInput, Skeleton, Tabs } from '@/components/ui';

export function CardStatusBadge({ status }: { status: CardStatus }) {
  const { t } = useTranslation();
  const tone = status === 'ACTIVE' ? 'success' : status === 'FROZEN' ? 'info' : 'error';
  return <Badge tone={tone}>{t(`cards.status.${status}`)}</Badge>;
}

export function TagStatusBadge({ status }: { status: TagStatus }) {
  const { t } = useTranslation();
  const tone = status === 'CLAIMED' ? 'success' : status === 'IN_STOCK' ? 'info' : status === 'SUSPENDED' ? 'warning' : 'error';
  return <Badge tone={tone}>{t(`tags.status.${status}`)}</Badge>;
}

export default function CardsPage() {
  const { t } = useTranslation();
  const [tab, setTab] = useState<'cards' | 'tags'>('cards');
  return (
    <>
      <PageHead title={t('cards.title')} subtitle={t('cards.subtitle')} />
      <Tabs value={tab} onChange={setTab} items={[{ value: 'cards', label: t('cards.digital') }, { value: 'tags', label: t('cards.nfc') }]} />
      {tab === 'cards' ? <CardList /> : <TagList />}
    </>
  );
}

function CardList() {
  const { t } = useTranslation();
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(1);
  const q = useDebounced(search);
  const list = useQuery({
    queryKey: ['company', 'cards', q, page],
    queryFn: async () => (await api.get<{ data: Paginated<Card> }>('/company/cards', { params: { search: q || undefined, page } })).data.data,
    placeholderData: keepPreviousData,
  });
  const rows = list.data?.data ?? [];
  return (
    <section className="it-card dash-flush">
      <div className="dash-card-head"><div className="dash-toolbar" style={{ flex: 1 }}>
        <SearchInput value={search} onChange={(v) => { setSearch(v); setPage(1); }} placeholder={t('cards.search')} />
      </div></div>
      {list.isLoading ? <div style={{ padding: 16 }}><Skeleton h={200} /></div>
        : list.isError ? <ErrorState error={errorMessage(list.error)} onRetry={() => list.refetch()} />
        : rows.length === 0 ? <EmptyState icon="cardholder" title={q ? t('common.noResults') : t('cards.empty')} />
        : <DataTable caption={t('cards.digital')} rows={rows} rowKey={(r) => r.id}
            columns={[
              { key: 'name', header: t('cards.holder'), cell: (r) => (
                <span className="dash-cell-main"><Avatar name={r.full_name} src={r.profile_image_url} />
                  <span style={{ minWidth: 0 }}><b dir="auto">{r.full_name}</b><span className="dash-cell-sub" dir="auto">{r.position || r.user?.email}</span></span></span>) },
              { key: 'number', header: t('cards.number'), numeric: true, cell: (r) => r.card_number },
              { key: 'type', header: t('cards.type'), cell: (r) => t(`cards.types.${r.type}`) },
              { key: 'status', header: t('team.statusLabel'), cell: (r) => <CardStatusBadge status={r.status} /> },
              { key: 'contacts', header: t('cards.contacts'), numeric: true, cell: (r) => num(r.contacts_count) },
              { key: 'created', header: t('common.created'), cell: (r) => date(r.created_at) },
            ]}
            mobile={(r) => ({ lead: <Avatar name={r.full_name} src={r.profile_image_url} />, title: <span dir="auto">{r.full_name}</span>,
              subtitle: <span className="it-num">#{r.card_number}</span>, trail: <CardStatusBadge status={r.status} /> })} />}
      {list.data && <Pagination page={list.data.current_page} lastPage={list.data.last_page} total={list.data.total} onPage={setPage} />}
    </section>
  );
}

function TagList() {
  const { t } = useTranslation();
  const toast = useToast();
  const qc = useQueryClient();
  const [search, setSearch] = useState('');
  const [status, setStatus] = useState('');
  const [page, setPage] = useState(1);
  const [assigning, setAssigning] = useState<CompanyNfcTag | null>(null);
  const [action, setAction] = useState<{ tag: CompanyNfcTag; kind: 'unassign' | 'blacklist' } | null>(null);
  const q = useDebounced(search);

  const list = useQuery({
    queryKey: ['company', 'tags', q, status, page],
    queryFn: async () => (await api.get<{ data: Paginated<CompanyNfcTag> }>('/company/nfc-tags', { params: { search: q || undefined, status: status || undefined, page } })).data.data,
    placeholderData: keepPreviousData,
  });

  const act = useMutation({
    mutationFn: async (a: NonNullable<typeof action>) => (await api.post<{ message: string }>(`/company/nfc-tags/${a.tag.id}/${a.kind}`)).data,
    onSuccess: (d) => { toast(d.message); setAction(null); qc.invalidateQueries({ queryKey: ['company'] }); },
    onError: (e) => toast(errorMessage(e), 'error'),
  });

  const rows = list.data?.data ?? [];
  const statuses: TagStatus[] = ['IN_STOCK', 'CLAIMED', 'SUSPENDED', 'LOST', 'BLACKLISTED'];
  return (
    <section className="it-card dash-flush">
      <div className="dash-card-head"><div className="dash-toolbar" style={{ flex: 1 }}>
        <SearchInput value={search} onChange={(v) => { setSearch(v); setPage(1); }} placeholder={t('tags.search')} />
        <SelectInput label={t('team.statusLabel')} value={status} onChange={(e) => { setStatus(e.target.value); setPage(1); }}
          options={[{ value: '', label: t('common.all') }, ...statuses.map((s) => ({ value: s, label: t(`tags.status.${s}`) }))]} />
      </div></div>
      {list.isLoading ? <div style={{ padding: 16 }}><Skeleton h={200} /></div>
        : list.isError ? <ErrorState error={errorMessage(list.error)} onRetry={() => list.refetch()} />
        : rows.length === 0 ? <EmptyState icon="contactless-payment" title={q || status ? t('common.noResults') : t('tags.empty')} body={q || status ? undefined : t('tags.emptyBody')} />
        : <DataTable caption={t('cards.nfc')} rows={rows} rowKey={(r) => r.id}
            columns={[
              { key: 'id', header: t('tags.tag'), cell: (r) => <code dir="ltr" className="it-caption">{r.id.slice(0, 8)}…</code> },
              { key: 'user', header: t('tags.assignedTo'), cell: (r) => r.user ? <span dir="auto">{personName(r.user)}</span> : <span className="it-muted">{t('tags.unassigned')}</span> },
              { key: 'status', header: t('team.statusLabel'), cell: (r) => <TagStatusBadge status={r.status} /> },
              { key: 'batch', header: t('tags.batch'), cell: (r) => <span dir="ltr">{r.batch || '—'}</span> },
              { key: 'actions', header: '', actions: true, cell: (r) => (
                <span className="it-row" style={{ gap: 4, flexWrap: 'nowrap', justifyContent: 'flex-end' }}>
                  {r.user ? <Button variant="ghost" size="sm" onClick={() => setAction({ tag: r, kind: 'unassign' })}>{t('tags.unassign')}</Button>
                    : r.status !== 'BLACKLISTED' && <Button variant="ghost" size="sm" onClick={() => setAssigning(r)}>{t('tags.assign')}</Button>}
                  {r.status !== 'BLACKLISTED' && <Button variant="ghost" size="sm" onClick={() => setAction({ tag: r, kind: 'blacklist' })}>{t('tags.block')}</Button>}
                </span>) },
            ]}
            mobile={(r) => ({ title: r.user ? personName(r.user) : t('tags.unassigned'), subtitle: <code dir="ltr">{r.id.slice(0, 8)}…</code>,
              trail: <TagStatusBadge status={r.status} /> })} />}
      {list.data && <Pagination page={list.data.current_page} lastPage={list.data.last_page} total={list.data.total} onPage={setPage} />}
      {assigning && <AssignTag tag={assigning} onClose={() => setAssigning(null)} />}
      <ConfirmDialog open={!!action} destructive={action?.kind === 'blacklist'}
        title={action?.kind === 'blacklist' ? t('tags.blockTitle') : t('tags.unassignTitle')}
        body={action?.kind === 'blacklist' ? t('tags.blockBody') : t('tags.unassignBody')}
        confirmLabel={action?.kind === 'blacklist' ? t('tags.block') : t('tags.unassign')}
        loading={act.isPending} onClose={() => setAction(null)} onConfirm={() => action && act.mutate(action)} />
    </section>
  );
}

function AssignTag({ tag, onClose }: { tag: CompanyNfcTag; onClose: () => void }) {
  const { t } = useTranslation();
  const toast = useToast();
  const qc = useQueryClient();
  const [userId, setUserId] = useState('');
  const members = useQuery({
    queryKey: ['company', 'employees', 'all'],
    queryFn: async () => (await api.get<{ data: Paginated<EmployeeRow> }>('/company/employees', { params: { per_page: 100 } })).data.data.data,
  });
  const save = useMutation({
    mutationFn: async () => (await api.post<{ message: string }>('/company/nfc-tags/assign', { tag_id: tag.id, user_id: Number(userId) })).data,
    onSuccess: (d) => { toast(d.message); onClose(); qc.invalidateQueries({ queryKey: ['company'] }); },
    onError: (e) => toast(errorMessage(e), 'error'),
  });
  return (
    <Modal open onClose={onClose} title={t('tags.assignTitle')} footer={<>
      <Button variant="secondary" onClick={onClose}>{t('common.cancel')}</Button>
      <Button loading={save.isPending} disabled={!userId} onClick={() => save.mutate()}>{t('tags.assign')}</Button>
    </>}>
      <SelectInput label={t('leads.member')} value={userId} onChange={(e) => setUserId(e.target.value)}
        options={[{ value: '', label: t('common.choose') }, ...(members.data ?? []).map((m) => ({ value: String(m.user_id), label: personName(m.user) }))]} />
    </Modal>
  );
}
