import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { Link } from 'react-router-dom';
import { api, errorMessage } from '@/lib/api';
import type { ActivityChart as Activity, CompanyOverview, DeviceStats, TopEmployee } from '@/lib/types';
import { PageHead } from '@/layout/AppShell';
import { Avatar, Card, ErrorState, Segmented, Skeleton } from '@/components/ui';
import { ActivityChart, BarList, StatTile } from '@/components/charts';
import { num } from '@/lib/format';

type Range = '7_days' | '30_days' | 'year';

export default function CompanyOverviewPage() {
  const { t } = useTranslation();
  const [range, setRange] = useState<Range>('30_days');

  const overview = useQuery({ queryKey: ['company', 'overview'], queryFn: async () => (await api.get<CompanyOverview>('/company/analytics/overview')).data });
  const activity = useQuery({ queryKey: ['company', 'activity', range], queryFn: async () => (await api.get<Activity>('/company/analytics/activity', { params: { range } })).data });
  const devices = useQuery({ queryKey: ['company', 'devices'], queryFn: async () => (await api.get<DeviceStats>('/company/analytics/devices')).data });
  const top = useQuery({ queryKey: ['company', 'top'], queryFn: async () => (await api.get<{ data: TopEmployee[] }>('/company/analytics/top-employees')).data.data });

  const o = overview.data;
  const pairs = (ls?: { labels: string[]; series: number[] }) => (ls?.labels ?? []).map((label, i) => ({ label: label || t('common.unknown'), value: ls!.series[i] ?? 0 }));

  return (
    <>
      <PageHead title={t('company.overview.title')} subtitle={t('company.overview.subtitle')} />
      {overview.isError ? <ErrorState error={errorMessage(overview.error)} onRetry={() => overview.refetch()} /> : (
        <div className="dash-kpis">
          <StatTile icon="users-three" label={t('company.overview.members')} value={o?.employees_count} loading={overview.isLoading} />
          <StatTile icon="hand-tap" label={t('company.overview.taps')} value={o?.total_taps} loading={overview.isLoading} />
          <StatTile icon="user-plus" label={t('company.overview.leads')} value={o?.total_leads} loading={overview.isLoading} />
          <StatTile icon="buildings" label={t('company.overview.departments')} value={o?.departments_count} loading={overview.isLoading} />
        </div>
      )}

      <Card title={t('company.overview.activity')} actions={
        <Segmented label={t('analytics.range')} value={range} onChange={setRange}
          items={[{ value: '7_days', label: t('analytics.week') }, { value: '30_days', label: t('analytics.month') }, { value: 'year', label: t('analytics.year') }]} />
      }>
        {activity.isLoading ? <Skeleton h={280} /> : activity.isError ? <ErrorState error={errorMessage(activity.error)} onRetry={() => activity.refetch()} /> : (
          <ActivityChart categories={activity.data!.categories} taps={activity.data!.series[0]?.data ?? []} leads={activity.data!.series[1]?.data ?? []} />
        )}
      </Card>

      <div className="dash-grid-2">
        <Card title={t('company.overview.topMembers')} actions={<Link to="/team" className="it-link it-body-sm">{t('common.viewAll')}</Link>}>
          {top.isLoading ? <Skeleton h={160} /> : top.isError ? <ErrorState error={errorMessage(top.error)} /> : top.data!.length === 0 ? (
            <p className="it-body-sm it-muted">{t('company.overview.noActivity')}</p>
          ) : (
            <ol className="dash-rank" style={{ listStyle: 'none', margin: 0, padding: 0 }}>
              {top.data!.map((e, i) => (
                <li key={e.id} className="it-li">
                  <span className="it-caption it-muted it-num" style={{ width: 16 }}>{i + 1}</span>
                  <Avatar name={e.full_name} src={e.profile_image_url} />
                  <div className="it-li-body" style={{ flex: 1, minWidth: 0 }}>
                    <div className="it-li-title" dir="auto">{e.full_name}</div>
                    <div className="it-li-sub">{e.position || '—'}</div>
                  </div>
                  <div className="it-li-trail it-caption" style={{ textAlign: 'end' }}>
                    <div><span className="it-num">{num(e.taps)}</span> {t('analytics.tapsShort')}</div>
                    <div className="it-muted"><span className="it-num">{num(e.leads)}</span> {t('analytics.leadsShort')}</div>
                  </div>
                </li>
              ))}
            </ol>
          )}
        </Card>
        <Card title={t('company.overview.where')}>
          {overview.isLoading ? <Skeleton h={160} /> : (
            <BarList items={(o?.analytic_map ?? []).map((c) => ({ label: c.id || t('common.unknown'), value: c.value }))} empty={t('company.overview.noActivity')} />
          )}
        </Card>
        <Card title={t('company.overview.devices')}>
          {devices.isLoading ? <Skeleton h={160} /> : <BarList items={pairs(devices.data?.platforms)} empty={t('company.overview.noActivity')} />}
        </Card>
        <Card title={t('company.overview.browsers')}>
          {devices.isLoading ? <Skeleton h={160} /> : <BarList items={pairs(devices.data?.browsers)} empty={t('company.overview.noActivity')} />}
        </Card>
      </div>
    </>
  );
}
