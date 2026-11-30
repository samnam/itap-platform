import { useState } from 'react';
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { api, errorMessage, type Paginated } from '@/lib/api';
import type { Order, OrderStatus } from '@/lib/types';
import { useDebounced } from '@/lib/hooks';
import { dateTime, num, personName, qar } from '@/lib/format';
import { PageHead } from '@/layout/AppShell';
import { DataTable } from '@/components/DataTable';
import { StatTile } from '@/components/charts';
import { useToast } from '@/components/toast';
import { Badge, Button, EmptyState, ErrorState, Modal, Pagination, SearchInput, SelectInput, Skeleton } from '@/components/ui';

const STATUSES: OrderStatus[] = ['pending', 'processing', 'shipped', 'completed', 'cancelled'];

export function OrderStatusBadge({ status }: { status: string }) {
  const { t } = useTranslation();
  const s = status.toLowerCase();
  const tone = s === 'completed' ? 'success' : s === 'cancelled' ? 'error' : s === 'shipped' ? 'info' : s === 'processing' ? 'accent' : 'warning';
  return <Badge tone={tone}>{t(`orders.status.${s}`, { defaultValue: status })}</Badge>;
}

export default function OrdersPage() {
  const { t } = useTranslation();
  const [search, setSearch] = useState('');
  const [status, setStatus] = useState('');
  const [page, setPage] = useState(1);
  const [open, setOpen] = useState<Order | null>(null);
  const q = useDebounced(search);
  const stats = useQuery({ queryKey: ['admin', 'orders-stats'], queryFn: async () => (await api.get<Record<string, number>>('/admin/orders-stats')).data });
  const list = useQuery({
    queryKey: ['admin', 'orders', q, status, page],
    queryFn: async () => (await api.get<Paginated<Order>>('/admin/orders', { params: { search: q || undefined, status: status || undefined, page } })).data,
    placeholderData: keepPreviousData,
  });
  const rows = list.data?.data ?? [];
  return (
    <>
      <PageHead title={t('orders.title')} />
      <div className="dash-kpis">
        <StatTile icon="receipt" label={t('orders.totalOrders')} value={stats.data?.total_orders} loading={stats.isLoading} />
        <StatTile icon="hourglass" label={t('orders.status.pending')} value={stats.data?.pending} loading={stats.isLoading} />
        <StatTile icon="truck" label={t('orders.status.shipped')} value={stats.data?.shipped} loading={stats.isLoading} />
        <StatTile icon="check-circle" label={t('orders.status.completed')} value={stats.data?.completed} loading={stats.isLoading} />
      </div>
      <section className="it-card dash-flush">
        <div className="dash-card-head"><div className="dash-toolbar" style={{ flex: 1 }}>
          <SearchInput value={search} onChange={(v) => { setSearch(v); setPage(1); }} placeholder={t('orders.search')} />
          <SelectInput label={t('team.statusLabel')} value={status} onChange={(e) => { setStatus(e.target.value); setPage(1); }}
            options={[{ value: '', label: t('common.all') }, ...STATUSES.map((s) => ({ value: s, label: t(`orders.status.${s}`) }))]} />
        </div></div>
        {list.isLoading ? <div style={{ padding: 16 }}><Skeleton h={200} /></div>
          : list.isError ? <ErrorState error={errorMessage(list.error)} onRetry={() => list.refetch()} />
          : rows.length === 0 ? <EmptyState icon="receipt" title={q || status ? t('common.noResults') : t('orders.empty')} />
          : <DataTable caption={t('orders.title')} rows={rows} rowKey={(r) => r.id} onRowClick={setOpen}
              columns={[
                { key: 'id', header: '#', cell: (r) => <span className="it-num">{r.id}</span> },
                { key: 'who', header: t('orders.customer'), cell: (r) => (
                  <span><span dir="auto">{r.user ? personName(r.user) : t('orders.guest')}</span><span className="dash-cell-sub" dir="ltr" style={{ textAlign: 'start' }}>{r.email ?? r.user?.email}</span></span>) },
                { key: 'qty', header: t('orders.qty'), numeric: true, cell: (r) => num(r.qty) },
                { key: 'total', header: t('orders.total'), numeric: true, cell: (r) => qar(r.total_cost) },
                { key: 'status', header: t('team.statusLabel'), cell: (r) => <OrderStatusBadge status={r.status} /> },
                { key: 'date', header: t('leads.date'), cell: (r) => <span style={{ whiteSpace: 'nowrap' }}>{dateTime(r.created_at)}</span> },
              ]}
              mobile={(r) => ({ title: <span>#{r.id} · <span dir="auto">{r.user ? personName(r.user) : r.email}</span></span>, subtitle: qar(r.total_cost), trail: <OrderStatusBadge status={r.status} /> })} />}
        {list.data && <Pagination page={list.data.current_page} lastPage={list.data.last_page} total={list.data.total} onPage={setPage} />}
      </section>
      {open && <OrderDetail order={open} onClose={() => setOpen(null)} />}
    </>
  );
}

function OrderDetail({ order, onClose }: { order: Order; onClose: () => void }) {
  const { t } = useTranslation();
  const toast = useToast();
  const qc = useQueryClient();
  const [status, setStatus] = useState(order.status.toLowerCase());
  const save = useMutation({
    mutationFn: async () => api.put(`/admin/orders/${order.id}/status`, { status }),
    onSuccess: () => { toast(t('orders.updated')); onClose(); qc.invalidateQueries({ queryKey: ['admin'] }); },
    onError: (e) => toast(errorMessage(e), 'error'),
  });
  return (
    <Modal open onClose={onClose} title={t('orders.order', { id: order.id })} footer={<>
      <Button variant="secondary" onClick={onClose}>{t('common.cancel')}</Button>
      <Button loading={save.isPending} disabled={status === order.status.toLowerCase()} onClick={() => save.mutate()}>{t('orders.updateStatus')}</Button>
    </>}>
      <dl className="dash-dl">
        <dt>{t('orders.customer')}</dt><dd dir="auto">{order.user ? personName(order.user) : t('orders.guest')}</dd>
        <dt>{t('fields.email')}</dt><dd dir="ltr" style={{ textAlign: 'start' }}>{order.email ?? order.user?.email ?? '—'}</dd>
        <dt>{t('fields.phone')}</dt><dd dir="ltr" style={{ textAlign: 'start' }}>{order.phone_num ?? order.user?.phone_num ?? '—'}</dd>
        <dt>{t('orders.address')}</dt><dd dir="auto">{order.address || '—'}</dd>
        <dt>{t('orders.qty')}</dt><dd className="it-num" style={{ textAlign: 'start' }}>{num(order.qty)}</dd>
        <dt>{t('orders.total')}</dt><dd>{qar(order.total_cost)}</dd>
        <dt>{t('leads.date')}</dt><dd>{dateTime(order.created_at)}</dd>
      </dl>
      <SelectInput label={t('team.statusLabel')} value={status} onChange={(e) => setStatus(e.target.value)}
        options={STATUSES.map((s) => ({ value: s, label: t(`orders.status.${s}`) }))} />
      <p className="it-caption it-muted">{t('orders.notifyHint')}</p>
    </Modal>
  );
}
