import { Area, AreaChart, CartesianGrid, Line, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';
import { useTranslation } from 'react-i18next';
import { num } from '@/lib/format';

export interface StatProps { icon: string; label: string; value: number | string | null | undefined; hint?: string; loading?: boolean }

export function StatTile({ icon, label, value, hint, loading }: StatProps) {
  return (
    <div className="it-stat">
      <span className="it-stat-label"><i className={`ph ph-${icon}`} aria-hidden />{label}</span>
      <span className="it-stat-value">
        {loading ? <span className="it-skeleton" style={{ display: 'block', height: 32, width: 80 }} /> : <span className="it-num">{typeof value === 'number' || value == null ? num(value) : value}</span>}
      </span>
      {hint && <span className="it-caption it-muted">{hint}</span>}
    </div>
  );
}

/** Taps (solid, chart-1 over a 12% area) vs leads (dashed, chart-4). Time axis mirrors in Arabic. */
export function ActivityChart({ categories, taps, leads }: { categories: string[]; taps: number[]; leads: number[] }) {
  const { t, i18n } = useTranslation();
  const rtl = i18n.dir() === 'rtl';
  const data = categories.map((c, i) => ({ c, taps: taps[i] ?? 0, leads: leads[i] ?? 0 }));
  const summary = t('analytics.chartSummary', { taps: num(taps.reduce((a, b) => a + b, 0)), leads: num(leads.reduce((a, b) => a + b, 0)) });
  return (
    <div>
      <div className="dash-chart" role="img" aria-label={summary}>
        <ResponsiveContainer width="100%" height="100%">
          <AreaChart data={data} margin={{ top: 8, right: 8, left: 8, bottom: 0 }}>
            <defs>
              <linearGradient id="dash-taps" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stopColor="var(--chart-1)" stopOpacity={0.12} />
                <stop offset="100%" stopColor="var(--chart-1)" stopOpacity={0} />
              </linearGradient>
            </defs>
            <CartesianGrid stroke="var(--chart-grid, var(--border-subtle))" vertical={false} />
            <XAxis dataKey="c" reversed={rtl} tickLine={false} axisLine={false} minTickGap={24}
              tick={{ fill: 'var(--text-tertiary)', fontSize: 12 }} />
            <YAxis orientation={rtl ? 'right' : 'left'} allowDecimals={false} tickLine={false} axisLine={false} width={40}
              tick={{ fill: 'var(--text-tertiary)', fontSize: 12 }} />
            <Tooltip contentStyle={{ background: 'var(--surface-elevated)', border: '1px solid var(--border-subtle)', borderRadius: 12, fontFamily: 'var(--font-sans)', fontSize: 13 }}
              labelStyle={{ color: 'var(--text-secondary)' }} />
            <Area type="monotone" dataKey="taps" name={t('analytics.taps')} stroke="var(--chart-1)" strokeWidth={2.5} fill="url(#dash-taps)" isAnimationActive={false} />
            <Line type="monotone" dataKey="leads" name={t('analytics.leads')} stroke="var(--chart-4)" strokeWidth={2} strokeDasharray="5 4" dot={false} isAnimationActive={false} />
          </AreaChart>
        </ResponsiveContainer>
      </div>
      <div className="dash-legend" aria-hidden>
        <span><i />{t('analytics.taps')}</span>
        <span><i style={{ borderTopStyle: 'dashed', borderTopColor: 'var(--chart-4)' }} />{t('analytics.leads')}</span>
      </div>
    </div>
  );
}

/** Ranked horizontal bars (top devices, cities...). */
export function BarList({ items, empty }: { items: { label: string; value: number }[]; empty: string }) {
  const max = Math.max(1, ...items.map((i) => i.value));
  if (!items.length) return <p className="it-body-sm it-muted">{empty}</p>;
  return (
    <div className="dash-bars">
      {items.map((it) => (
        <div key={it.label} className="dash-bar-row">
          <span dir="auto">{it.label}</span>
          <span className="it-num">{num(it.value)}</span>
          <div className="it-progress" role="presentation"><div className="it-progress-fill" style={{ width: `${(it.value / max) * 100}%` }} /></div>
        </div>
      ))}
    </div>
  );
}
