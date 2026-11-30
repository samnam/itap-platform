import i18n from 'i18next';

const loc = () => (i18n.language === 'ar' ? 'ar-QA-u-nu-latn' : 'en-GB');

/** Western digits in both languages, per the design system. */
export function num(n: number | string | null | undefined): string {
  const v = typeof n === 'string' ? Number(n) : n;
  if (v === null || v === undefined || Number.isNaN(v)) return '—';
  return new Intl.NumberFormat(loc()).format(v);
}

export function compact(n: number): string {
  return new Intl.NumberFormat(loc(), { notation: 'compact', maximumFractionDigits: 1 }).format(n);
}

export function date(s: string | null | undefined): string {
  if (!s) return '—';
  const d = new Date(s);
  if (Number.isNaN(d.getTime())) return '—';
  return new Intl.DateTimeFormat(loc(), { day: 'numeric', month: 'short', year: 'numeric' }).format(d);
}

export function dateTime(s: string | null | undefined): string {
  if (!s) return '—';
  const d = new Date(s);
  if (Number.isNaN(d.getTime())) return '—';
  return new Intl.DateTimeFormat(loc(), { day: 'numeric', month: 'short', year: 'numeric', hour: 'numeric', minute: '2-digit' }).format(d);
}

export function qar(n: number | string): string {
  const v = Number(n);
  return i18n.language === 'ar' ? `${num(v)} ر.ق` : `QAR ${num(v)}`;
}

export function personName(u: { fName?: string; lName?: string | null; fname?: string; lname?: string | null } | null | undefined): string {
  if (!u) return '—';
  return [u.fName ?? u.fname, u.lName ?? u.lname].filter(Boolean).join(' ') || '—';
}
