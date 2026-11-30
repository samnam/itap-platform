import { useQuery } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { Link } from 'react-router-dom';
import { api, errorMessage } from '@/lib/api';
import type { AdminStatistics } from '@/lib/types';
import { PageHead } from '@/layout/AppShell';
import { StatTile } from '@/components/charts';
import { DataTable } from '@/components/DataTable';
import { Card, ErrorState, Skeleton } from '@/components/ui';
import { date, personName, qar } from '@/lib/format';
import { OrderStatusBadge } from './Orders';

export default function AdminOverview() {
  const { t } = useTranslation();
  const q = useQuery({ queryKey: ['admin', 'stats'], queryFn: async () => (await api.get<AdminStatistics>('/admin/statistics')).data });
  const c = q.data?.counts;
  return (
    <>
      <PageHead title={t('admin.overview.title')} subtitle={t('admin.overview.subtitle')} />
      {q.isError ? <ErrorState error={errorMessage(q.error)} onRetry={() => q.refetch()} /> : (
        <>
          <div className="dash-kpis">
            <StatTile icon="user" label={t('admin.overview.individuals')} value={c?.users} loading={q.isLoading} />
            <StatTile icon="buildings" label={t('admin.overview.companies')} value={c?.companies} loading={q.isLoading} />
            <StatTile icon="users-three" label={t('admin.overview.employees')} value={c?.employees} loading={q.isLoading} />
            <StatTile icon="cardholder" label={t('admin.overview.activeCards')} value={c?.active_cards} loading={q.isLoading} />
            <StatTile icon="receipt" label={t('admin.overview.orders')} value={c?.orders} loading={q.isLoading} />
            <StatTile icon="contactless-payment" label={t('admin.overview.tags')} value={c?.nfc_tags} loading={q.isLoading} />
            <StatTile icon="package" label={t('admin.overview.products')} value={c?.products} loading={q.isLoading} />
          </div>
          <div className="dash-grid-2">
            <Card title={t('admin.overview.recentOrders')} actions={<Link to="/orders" className="it-link it-body-sm">{t('common.viewAll')}</Link>}>
              {q.isLoading ? <Skeleton h={180} /> : (
                <DataTable caption={t('admin.overview.recentOrders')} rows={q.data!.recent_orders} rowKey={(r) => r.id}
                  columns={[
                    { key: 'id', header: '#', cell: (r) => <span className="it-num">{r.id}</span> },
                    { key: 'who', header: t('orders.customer'), cell: (r) => <span dir="auto">{r.user ? personName(r.user) : r.email}</span> },
                    { key: 'total', header: t('orders.total'), numeric: true, cell: (r) => qar(r.total_cost) },
                    { key: 'status', header: t('team.statusLabel'), cell: (r) => <OrderStatusBadge status={r.status} /> },
                  ]} />
              )}
            </Card>
            <Card title={t('admin.overview.recentUsers')} actions={<Link to="/users" className="it-link it-body-sm">{t('common.viewAll')}</Link>}>
              {q.isLoading ? <Skeleton h={180} /> : (
                <DataTable caption={t('admin.overview.recentUsers')} rows={q.data!.recent_users} rowKey={(r) => r.id}
                  columns={[
                    { key: 'name', header: t('fields.name'), cell: (r) => <span dir="auto">{r.fName}</span> },
                    { key: 'email', header: t('fields.email'), cell: (r) => <span dir="ltr">{r.email}</span> },
                    { key: 'date', header: t('common.joined'), cell: (r) => date(r.created_at) },
                  ]} />
              )}
            </Card>
          </div>
        </>
      )}
    </>
  );
}
