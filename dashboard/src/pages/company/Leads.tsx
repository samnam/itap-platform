import { useMemo, useState } from 'react';
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { api, errorMessage, type Paginated } from '@/lib/api';
import type { EmployeeRow, Lead } from '@/lib/types';
import { useDebounced } from '@/lib/hooks';
import { dateTime, personName } from '@/lib/format';
import { PageHead } from '@/layout/AppShell';
import { DataTable } from '@/components/DataTable';
import { useToast } from '@/components/toast';
import { Avatar, Button, EmptyState, ErrorState, Modal, Pagination, SearchInput, SelectInput, Skeleton } from '@/components/ui';

const PAGE = 25;

function useMembers() {
  return useQuery({
    queryKey: ['company', 'employees', 'all'],
    queryFn: async () => (await api.get<{ data: Paginated<EmployeeRow> }>('/company/employees', { params: { per_page: 100 } })).data.data.data,
    staleTime: 60_000,
  });
}

/** CSV with a UTF-8 BOM so Excel opens Arabic names correctly. */
function toCsv(leads: Lead[]): string {
  const esc = (v: unknown) => {
    const s = v == null ? '' : String(v);
    // Neutralise spreadsheet formulas (=, +, -, @) from visitor-entered values.
    const safe = /^[=+\-@\t\r]/.test(s) ? `'${s}` : s;
    return `"${safe.replace(/"/g, '""')}"`;
  };
  const head = ['Name', 'Email', 'Phone', 'Company', 'Notes', 'Member', 'Date'];
  const lines = leads.map((l) => [l.name, l.email, l.phone, l.company, l.notes, l.card?.full_name ?? l.connected_with, l.created_at].map(esc).join(','));
  return '﻿' + [head.join(','), ...lines].join('\r\n');
}

export default function LeadsPage() {
  const { t } = useTranslation();
  const [search, setSearch] = useState('');
  const [member, setMember] = useState('');
  const [page, setPage] = useState(1);
  const [selected, setSelected] = useState<Set<number>>(new Set());
  const [transferring, setTransferring] = useState(false);
  const q = useDebounced(search);
  const members = useMembers();

  const list = useQuery({
    queryKey: ['company', 'leads', q, member],
    queryFn: async () => (await api.get<Lead[]>('/company/leads/all', { params: { search: q || undefined, employee_ids: member || undefined } })).data,
    placeholderData: keepPreviousData,
  });

  const all = useMemo(() => list.data ?? [], [list.data]);
  const lastPage = Math.max(1, Math.ceil(all.length / PAGE));
  const rows = useMemo(() => all.slice((page - 1) * PAGE, page * PAGE), [all, page]);

  const exportCsv = () => {
    const blob = new Blob([toCsv(all)], { type: 'text/csv;charset=utf-8' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = `leads-${new Date().toISOString().slice(0, 10)}.csv`;
    a.click();
    URL.revokeObjectURL(a.href);
  };

  const toggle = (id: number) => setSelected((s) => { const n = new Set(s); if (n.has(id)) n.delete(id); else n.add(id); return n; });

  return (
    <>
      <PageHead title={t('leads.title')} subtitle={list.data ? t('leads.count', { count: all.length }) : undefined} actions={<>
        {selected.size > 0 && <Button variant="secondary" size="sm" icon="arrows-left-right" onClick={() => setTransferring(true)}>{t('leads.transfer', { count: selected.size })}</Button>}
        <Button variant="secondary" size="sm" icon="download-simple" onClick={exportCsv} disabled={!all.length}>{t('common.exportCsv')}</Button>
      </>} />
      <section className="it-card dash-flush">
        <div className="dash-card-head">
          <div className="dash-toolbar" style={{ flex: 1 }}>
            <SearchInput value={search} onChange={(v) => { setSearch(v); setPage(1); }} placeholder={t('leads.search')} />
            <SelectInput label={t('leads.member')} value={member} onChange={(e) => { setMember(e.target.value); setPage(1); }}
              options={[{ value: '', label: t('leads.allMembers') }, ...(members.data ?? []).map((m) => ({ value: String(m.user_id), label: personName(m.user) }))]} />
          </div>
        </div>
        {list.isLoading ? <div style={{ padding: 16 }}><Skeleton h={200} /></div>
          : list.isError ? <ErrorState error={errorMessage(list.error)} onRetry={() => list.refetch()} />
          : all.length === 0 ? <EmptyState icon="user-plus" title={q || member ? t('common.noResults') : t('leads.empty')} body={q || member ? undefined : t('leads.emptyBody')} />
          : <DataTable caption={t('leads.title')} rows={rows} rowKey={(r) => r.id}
              columns={[
                { key: 'sel', header: '', cell: (r) => (
                  <input type="checkbox" aria-label={t('leads.select', { name: r.name })} checked={selected.has(r.id)} onChange={() => toggle(r.id)} />) },
                { key: 'name', header: t('fields.name'), cell: (r) => (
                  <span style={{ minWidth: 0 }}><b style={{ fontWeight: 500 }} dir="auto">{r.name}</b>{r.company && <span className="dash-cell-sub" dir="auto">{r.company}</span>}</span>) },
                { key: 'contact', header: t('leads.contact'), cell: (r) => (
                  <span dir="ltr" style={{ display: 'block', textAlign: 'start' }}>
                    {r.email && <a className="it-link" href={`mailto:${r.email}`}>{r.email}</a>}
                    <span className="dash-cell-sub"><a className="it-link" href={`tel:${r.phone}`}>{r.phone}</a></span>
                  </span>) },
                { key: 'member', header: t('leads.member'), cell: (r) => (
                  <span className="dash-cell-main"><Avatar name={r.card?.full_name ?? r.connected_with ?? ''} src={r.card?.profile_image_url} />
                    <span dir="auto">{r.card?.full_name ?? r.connected_with ?? '—'}</span></span>) },
                { key: 'notes', header: t('leads.notes'), cell: (r) => <span className="it-muted" dir="auto" style={{ display: 'block', maxWidth: 240, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }} title={r.notes ?? ''}>{r.notes || '—'}</span> },
                { key: 'date', header: t('leads.date'), cell: (r) => <span style={{ whiteSpace: 'nowrap' }}>{dateTime(r.created_at)}</span> },
              ]}
              mobile={(r) => ({
                lead: <Avatar name={r.name} />,
                title: <span dir="auto">{r.name}</span>,
                subtitle: <span dir="ltr">{r.email || r.phone}</span>,
                trail: <span className="it-caption it-muted">{dateTime(r.created_at)}</span>,
              })} />}
        <Pagination page={page} lastPage={lastPage} total={all.length} onPage={setPage} />
      </section>
      {transferring && <TransferLeads ids={[...selected]} onClose={() => setTransferring(false)} onDone={() => { setSelected(new Set()); setTransferring(false); }} />}
    </>
  );
}

function TransferLeads({ ids, onClose, onDone }: { ids: number[]; onClose: () => void; onDone: () => void }) {
  const { t } = useTranslation();
  const toast = useToast();
  const qc = useQueryClient();
  const members = useMembers();
  const [to, setTo] = useState('');
  const save = useMutation({
    mutationFn: async () => (await api.post<{ message: string }>('/company/leads/transfer', { lead_ids: ids, employee_id: Number(to) })).data,
    onSuccess: (d) => { toast(d.message); qc.invalidateQueries({ queryKey: ['company', 'leads'] }); onDone(); },
    onError: (e) => toast(errorMessage(e), 'error'),
  });
  return (
    <Modal open onClose={onClose} title={t('leads.transferTitle', { count: ids.length })} footer={<>
      <Button variant="secondary" onClick={onClose}>{t('common.cancel')}</Button>
      <Button loading={save.isPending} disabled={!to} onClick={() => save.mutate()}>{t('leads.transferSubmit')}</Button>
    </>}>
      <p className="it-body-sm it-muted">{t('leads.transferBody')}</p>
      <SelectInput label={t('leads.transferTo')} value={to} onChange={(e) => setTo(e.target.value)}
        options={[{ value: '', label: t('common.choose') }, ...(members.data ?? []).map((m) => ({ value: String(m.user_id), label: personName(m.user) }))]} />
    </Modal>
  );
}
