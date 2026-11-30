import { useState } from 'react';
import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { api, errorMessage, type Paginated } from '@/lib/api';
import type { Card, CardStatus } from '@/lib/types';
import { useDebounced } from '@/lib/hooks';
import { date, num, personName } from '@/lib/format';
import { PageHead } from '@/layout/AppShell';
import { DataTable } from '@/components/DataTable';
import { Avatar, EmptyState, ErrorState, Pagination, SearchInput, SelectInput, Skeleton } from '@/components/ui';
import { CardStatusBadge } from '../company/Cards';

type AdminCard = Card & { company?: { id: number; name: string } | null };

export default function AllCardsPage() {
  const { t } = useTranslation();
  const [search, setSearch] = useState('');
  const [status, setStatus] = useState('');
  const [type, setType] = useState('');
  const [page, setPage] = useState(1);
  const q = useDebounced(search);
  const list = useQuery({
    queryKey: ['admin', 'cards', q, status, type, page],
    queryFn: async () => (await api.get<{ data: Paginated<AdminCard> }>('/admin/cards', { params: { search: q || undefined, status: status || undefined, type: type || undefined, page, per_page: 25 } })).data.data,
    placeholderData: keepPreviousData,
  });
  const rows = list.data?.data ?? [];
  const statuses: CardStatus[] = ['ACTIVE', 'FROZEN', 'SUSPENDED', 'BLOCKED'];
  return (
    <>
      <PageHead title={t('cards.allTitle')} />
      <section className="it-card dash-flush">
        <div className="dash-card-head"><div className="dash-toolbar" style={{ flex: 1 }}>
          <SearchInput value={search} onChange={(v) => { setSearch(v); setPage(1); }} placeholder={t('cards.adminSearch')} />
          <SelectInput label={t('team.statusLabel')} value={status} onChange={(e) => { setStatus(e.target.value); setPage(1); }}
            options={[{ value: '', label: t('common.all') }, ...statuses.map((s) => ({ value: s, label: t(`cards.status.${s}`) }))]} />
          <SelectInput label={t('cards.type')} value={type} onChange={(e) => { setType(e.target.value); setPage(1); }}
            options={[{ value: '', label: t('common.all') }, ...(['PERSONAL', 'EMPLOYEE', 'COMPANY'] as const).map((s) => ({ value: s, label: t(`cards.types.${s}`) }))]} />
        </div></div>
        {list.isLoading ? <div style={{ padding: 16 }}><Skeleton h={240} /></div>
          : list.isError ? <ErrorState error={errorMessage(list.error)} onRetry={() => list.refetch()} />
          : rows.length === 0 ? <EmptyState icon="cardholder" title={t('common.noResults')} />
          : <DataTable caption={t('cards.allTitle')} rows={rows} rowKey={(r) => r.id}
              columns={[
                { key: 'name', header: t('cards.holder'), cell: (r) => (
                  <span className="dash-cell-main"><Avatar name={r.full_name} src={r.profile_image_url} />
                    <span><b dir="auto">{r.full_name}</b><span className="dash-cell-sub" dir="ltr" style={{ textAlign: 'start' }}>{r.user?.email ?? ''}</span></span></span>) },
                { key: 'owner', header: t('cards.owner'), cell: (r) => <span dir="auto">{r.company?.name ?? (r.user ? personName(r.user) : '—')}</span> },
                { key: 'number', header: t('cards.number'), numeric: true, cell: (r) => r.card_number },
                { key: 'type', header: t('cards.type'), cell: (r) => t(`cards.types.${r.type}`) },
                { key: 'status', header: t('team.statusLabel'), cell: (r) => <CardStatusBadge status={r.status} /> },
                { key: 'contacts', header: t('cards.contacts'), numeric: true, cell: (r) => num(r.contacts_count) },
                { key: 'created', header: t('common.created'), cell: (r) => date(r.created_at) },
              ]}
              mobile={(r) => ({ lead: <Avatar name={r.full_name} src={r.profile_image_url} />, title: <span dir="auto">{r.full_name}</span>, subtitle: <span className="it-num">#{r.card_number}</span>, trail: <CardStatusBadge status={r.status} /> })} />}
        {list.data && <Pagination page={list.data.current_page} lastPage={list.data.last_page} total={list.data.total} onPage={setPage} />}
      </section>
    </>
  );
}
