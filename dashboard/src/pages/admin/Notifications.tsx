import { useState } from 'react';
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { api, errorMessage, fieldErrors, type Paginated } from '@/lib/api';
import type { SentNotification } from '@/lib/types';
import { dateTime, personName } from '@/lib/format';
import { PageHead } from '@/layout/AppShell';
import { DataTable } from '@/components/DataTable';
import { useToast } from '@/components/toast';
import { Alert, Badge, Button, Card, ConfirmDialog, EmptyState, ErrorState, Pagination, Skeleton, TextArea, TextInput } from '@/components/ui';

export default function NotificationsPage() {
  const { t } = useTranslation();
  const toast = useToast();
  const qc = useQueryClient();
  const [title, setTitle] = useState('');
  const [body, setBody] = useState('');
  const [url, setUrl] = useState('');
  const [confirm, setConfirm] = useState(false);
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [page, setPage] = useState(1);

  const history = useQuery({
    queryKey: ['admin', 'notifications', page],
    queryFn: async () => (await api.get<{ data: Paginated<SentNotification> }>('/admin/notifications/history', { params: { page, per_page: 20 } })).data.data,
    placeholderData: keepPreviousData,
  });
  const send = useMutation({
    mutationFn: async () => (await api.post<{ message: string; count: number }>('/admin/notifications/send', { title, body, url: url || undefined, send_to_all: true })).data,
    onSuccess: (d) => { toast(d.message); setConfirm(false); setTitle(''); setBody(''); setUrl(''); setErrors({}); qc.invalidateQueries({ queryKey: ['admin', 'notifications'] }); },
    onError: (e) => { setConfirm(false); setErrors(fieldErrors(e)); toast(errorMessage(e), 'error'); },
  });

  const rows = history.data?.data ?? [];
  return (
    <>
      <PageHead title={t('notify.title')} subtitle={t('notify.subtitle')} />
      <Card title={t('notify.compose')}>
        <form style={{ display: 'flex', flexDirection: 'column', gap: 16, maxWidth: 640 }} onSubmit={(e) => { e.preventDefault(); setConfirm(true); }}>
          <TextInput label={t('notify.titleField')} required maxLength={255} value={title} onChange={(e) => setTitle(e.target.value)} error={errors.title} />
          <TextArea label={t('notify.body')} required maxLength={5000} value={body} onChange={(e) => setBody(e.target.value)} error={errors.body} />
          <TextInput label={t('notify.link')} type="url" ltr value={url} onChange={(e) => setUrl(e.target.value)} error={errors.url} placeholder="https://itap.qa/…" />
          <Alert tone="warning">{t('notify.allWarning')}</Alert>
          <div><Button type="submit" icon="paper-plane-tilt" disabled={!title.trim() || !body.trim()}>{t('notify.send')}</Button></div>
        </form>
      </Card>
      <section className="it-card dash-flush">
        <div className="dash-card-head"><h2 className="it-h4">{t('notify.history')}</h2></div>
        {history.isLoading ? <div style={{ padding: 16 }}><Skeleton h={200} /></div>
          : history.isError ? <ErrorState error={errorMessage(history.error)} onRetry={() => history.refetch()} />
          : rows.length === 0 ? <EmptyState icon="bell" title={t('notify.empty')} />
          : <DataTable caption={t('notify.history')} rows={rows} rowKey={(r) => r.id}
              columns={[
                { key: 'title', header: t('notify.titleField'), cell: (r) => <span><b style={{ fontWeight: 500 }} dir="auto">{r.data?.title}</b><span className="dash-cell-sub" dir="auto">{r.data?.body}</span></span> },
                { key: 'to', header: t('notify.recipient'), cell: (r) => <span dir="auto">{personName(r.notifiable)}</span> },
                { key: 'read', header: t('team.statusLabel'), cell: (r) => r.read_at ? <Badge tone="success">{t('notify.read')}</Badge> : <Badge>{t('notify.unread')}</Badge> },
                { key: 'date', header: t('leads.date'), cell: (r) => <span style={{ whiteSpace: 'nowrap' }}>{dateTime(r.created_at)}</span> },
              ]}
              mobile={(r) => ({ title: <span dir="auto">{r.data?.title}</span>, subtitle: personName(r.notifiable), trail: <span className="it-caption it-muted">{dateTime(r.created_at)}</span> })} />}
        {history.data && <Pagination page={history.data.current_page} lastPage={history.data.last_page} total={history.data.total} onPage={setPage} />}
      </section>
      <ConfirmDialog open={confirm} destructive={false} title={t('notify.confirmTitle')} body={t('notify.confirmBody')}
        confirmLabel={t('notify.send')} loading={send.isPending} onClose={() => setConfirm(false)} onConfirm={() => send.mutate()} />
    </>
  );
}
