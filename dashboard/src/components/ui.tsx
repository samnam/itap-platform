import { useEffect, useId, useRef, type ButtonHTMLAttributes, type InputHTMLAttributes, type ReactNode, type SelectHTMLAttributes } from 'react';
import { createPortal } from 'react-dom';
import { useTranslation } from 'react-i18next';

type Variant = 'primary' | 'secondary' | 'tertiary' | 'ghost' | 'destructive' | 'accent';

export function Button({ variant = 'primary', size, icon, loading, children, className = '', ...rest }:
  ButtonHTMLAttributes<HTMLButtonElement> & { variant?: Variant; size?: 'sm' | 'lg'; icon?: string; loading?: boolean }) {
  const cls = ['it-btn', `it-btn-${variant}`, size && `it-btn-${size}`, loading && 'is-loading', className].filter(Boolean).join(' ');
  return (
    <button type="button" className={cls} disabled={rest.disabled || loading} aria-busy={loading || undefined} {...rest}>
      {icon && <i className={`ph ph-${icon}`} aria-hidden />}
      {children}
    </button>
  );
}

export function IconButton({ icon, label, size, className = '', ...rest }:
  ButtonHTMLAttributes<HTMLButtonElement> & { icon: string; label: string; size?: 'sm' | 'lg' }) {
  return (
    <button type="button" className={['it-icon-btn', size && `it-${size}`, className].filter(Boolean).join(' ')} aria-label={label} title={label} {...rest}>
      <i className={`ph ph-${icon}`} aria-hidden />
    </button>
  );
}

export function Field({ label, error, help, required, children, id }:
  { label: string; error?: string; help?: string; required?: boolean; children: ReactNode; id: string }) {
  return (
    <div className={`it-field${error ? ' is-error' : ''}`}>
      <label className="it-field-label" htmlFor={id}>{label}{required && <span className="it-req" aria-hidden> *</span>}</label>
      {children}
      {(error || help) && <span className="it-help" id={`${id}-help`} role={error ? 'alert' : undefined}>{error || help}</span>}
    </div>
  );
}

export function TextInput({ label, error, help, icon, ltr, ...rest }:
  InputHTMLAttributes<HTMLInputElement> & { label: string; error?: string; help?: string; icon?: string; ltr?: boolean }) {
  const id = useId();
  return (
    <Field label={label} error={error} help={help} required={rest.required} id={id}>
      <span className="it-control">
        {icon && <i className={`ph ph-${icon}`} aria-hidden />}
        <input id={id} dir={ltr ? 'ltr' : undefined} aria-invalid={!!error || undefined}
          aria-describedby={error || help ? `${id}-help` : undefined} {...rest} />
      </span>
    </Field>
  );
}

export function SelectInput({ label, error, options, ...rest }:
  SelectHTMLAttributes<HTMLSelectElement> & { label: string; error?: string; options: { value: string; label: string }[] }) {
  const id = useId();
  return (
    <Field label={label} error={error} required={rest.required} id={id}>
      <span className="it-control it-select">
        <select id={id} {...rest}>
          {options.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
        </select>
        <i className="ph ph-caret-down" aria-hidden />
      </span>
    </Field>
  );
}

export function TextArea({ label, error, ...rest }:
  React.TextareaHTMLAttributes<HTMLTextAreaElement> & { label: string; error?: string }) {
  const id = useId();
  return (
    <Field label={label} error={error} required={rest.required} id={id}>
      <span className="it-control it-control-textarea"><textarea id={id} rows={4} {...rest} /></span>
    </Field>
  );
}

export function SearchInput({ value, onChange, placeholder }: { value: string; onChange: (v: string) => void; placeholder: string }) {
  return (
    <span className="it-control it-control-search">
      <i className="ph ph-magnifying-glass" aria-hidden />
      <input type="search" value={value} placeholder={placeholder} aria-label={placeholder} onChange={(e) => onChange(e.target.value)} />
    </span>
  );
}

export function Switch({ checked, onChange, label, disabled }: { checked: boolean; onChange: (v: boolean) => void; label: string; disabled?: boolean }) {
  return (
    <label className={`it-switch${checked ? ' is-on' : ''}${disabled ? ' is-disabled' : ''}`}>
      <input type="checkbox" role="switch" className="it-sr" checked={checked} disabled={disabled} onChange={(e) => onChange(e.target.checked)} />
      <span className="it-track" aria-hidden />
      <span>{label}</span>
    </label>
  );
}

const badgeIcon = { success: 'check', error: 'x', warning: 'warning', info: 'info', accent: 'star', neutral: '' } as const;
export function Badge({ tone = 'neutral', children }: { tone?: keyof typeof badgeIcon; children: ReactNode }) {
  return (
    <span className={`it-badge${tone !== 'neutral' ? ` it-badge-${tone}` : ''}`}>
      {badgeIcon[tone] && <i className={`ph-bold ph-${badgeIcon[tone]}`} aria-hidden />}{children}
    </span>
  );
}

export function Avatar({ name, src, size = 'sm' }: { name: string; src?: string | null; size?: 'sm' | 'md' | 'lg' }) {
  const initials = name.split(/\s+/).filter(Boolean).slice(0, 2).map((p) => [...p][0]).join('').toUpperCase() || '?';
  return (
    <span className={`it-avatar${size !== 'md' ? ` it-avatar-${size}` : ''}`} aria-hidden>
      {src ? <img src={src} alt="" loading="lazy" /> : initials}
    </span>
  );
}

export function Card({ children, className = '', title, actions }: { children: ReactNode; className?: string; title?: ReactNode; actions?: ReactNode }) {
  return (
    <section className={`it-card ${className}`}>
      {(title || actions) && (
        <header className="dash-card-head">
          {title && <h2 className="it-h4">{title}</h2>}
          {actions && <div className="it-row dash-gap-xs">{actions}</div>}
        </header>
      )}
      {children}
    </section>
  );
}

export function Alert({ tone = 'info', title, children }: { tone?: 'info' | 'success' | 'warning' | 'error'; title?: string; children: ReactNode }) {
  const icon = { info: 'info', success: 'check-circle', warning: 'warning', error: 'warning-octagon' }[tone];
  return (
    <div className={`it-alert it-alert-${tone}`} role={tone === 'error' ? 'alert' : 'status'}>
      <i className={`ph-fill ph-${icon}`} aria-hidden />
      <div className="it-alert-body">{title && <b className="it-alert-title">{title}</b>}<div>{children}</div></div>
    </div>
  );
}

export function Spinner({ large }: { large?: boolean }) {
  const { t } = useTranslation();
  return <span className={`it-spinner${large ? ' it-lg' : ''}`} role="status" aria-label={t('common.loading')} />;
}

export function Skeleton({ h = 16, w = '100%' }: { h?: number; w?: number | string }) {
  return <span className="it-skeleton" style={{ display: 'block', height: h, width: w }} aria-hidden />;
}

export function EmptyState({ icon, title, body, action }: { icon: string; title: string; body?: string; action?: ReactNode }) {
  return (
    <div className="it-empty">
      <span className="dash-empty-icon" aria-hidden><i className={`ph ph-${icon}`} /></span>
      <h3 className="it-h4">{title}</h3>
      {body && <p className="it-body-sm it-muted">{body}</p>}
      {action}
    </div>
  );
}

export function ErrorState({ error, onRetry }: { error: string; onRetry?: () => void }) {
  const { t } = useTranslation();
  return (
    <EmptyState icon="cloud-slash" title={t('common.loadFailed')} body={error}
      action={onRetry && <Button variant="secondary" size="sm" icon="arrow-clockwise" onClick={onRetry}>{t('common.retry')}</Button>} />
  );
}

export function Tabs<T extends string>({ value, onChange, items }: { value: T; onChange: (v: T) => void; items: { value: T; label: string }[] }) {
  return (
    <div className="it-tabs" role="tablist">
      {items.map((it) => (
        <button key={it.value} type="button" role="tab" aria-selected={value === it.value}
          className={`it-tab${value === it.value ? ' is-active' : ''}`} onClick={() => onChange(it.value)}>{it.label}</button>
      ))}
    </div>
  );
}

export function Segmented<T extends string>({ value, onChange, items, label }: { value: T; onChange: (v: T) => void; items: { value: T; label: string }[]; label: string }) {
  return (
    <div className="it-seg" role="radiogroup" aria-label={label}>
      {items.map((it) => (
        <button key={it.value} type="button" role="radio" aria-checked={value === it.value}
          className={`it-seg-item${value === it.value ? ' is-selected' : ''}`} onClick={() => onChange(it.value)}>{it.label}</button>
      ))}
    </div>
  );
}

/** Centred modal dialog with focus handling and Escape to close. */
export function Modal({ open, onClose, title, children, footer, wide }:
  { open: boolean; onClose: () => void; title: string; children: ReactNode; footer?: ReactNode; wide?: boolean }) {
  const ref = useRef<HTMLDivElement>(null);
  const { t } = useTranslation();
  useEffect(() => {
    if (!open) return;
    const prev = document.activeElement as HTMLElement | null;
    const onKey = (e: KeyboardEvent) => { if (e.key === 'Escape') onClose(); };
    document.addEventListener('keydown', onKey);
    const first = ref.current?.querySelector<HTMLElement>('input, select, textarea, button:not([data-close])');
    first?.focus();
    return () => { document.removeEventListener('keydown', onKey); prev?.focus(); };
  }, [open, onClose]);
  if (!open) return null;
  return createPortal(
    <div className="it-scrim dash-overlay" onMouseDown={(e) => { if (e.target === e.currentTarget) onClose(); }}>
      <div ref={ref} className={`it-dialog it-modal${wide ? ' dash-modal-wide' : ''}`} role="dialog" aria-modal="true" aria-labelledby="dash-modal-title">
        <div className="it-modal-head">
          <h2 id="dash-modal-title" className="it-h4" style={{ flex: 1 }}>{title}</h2>
          <IconButton icon="x" label={t('common.close')} onClick={onClose} data-close />
        </div>
        <div className="it-modal-body">{children}</div>
        {footer && <div className="it-modal-foot">{footer}</div>}
      </div>
    </div>,
    document.body,
  );
}

export function ConfirmDialog({ open, title, body, confirmLabel, destructive = true, loading, onConfirm, onClose }:
  { open: boolean; title: string; body: string; confirmLabel: string; destructive?: boolean; loading?: boolean; onConfirm: () => void; onClose: () => void }) {
  const { t } = useTranslation();
  useEffect(() => {
    if (!open) return;
    const onKey = (e: KeyboardEvent) => { if (e.key === 'Escape') onClose(); };
    document.addEventListener('keydown', onKey);
    return () => document.removeEventListener('keydown', onKey);
  }, [open, onClose]);
  if (!open) return null;
  return createPortal(
    <div className="it-scrim dash-overlay" onMouseDown={(e) => { if (e.target === e.currentTarget) onClose(); }}>
      <div className="it-dialog" role="alertdialog" aria-modal="true" aria-labelledby="dash-confirm-title">
        {destructive && <span className="it-dialog-icon"><i className="ph ph-warning" aria-hidden /></span>}
        <h2 id="dash-confirm-title" className="it-h4">{title}</h2>
        <p className="it-body-sm it-muted">{body}</p>
        <div className="it-dialog-actions">
          <Button variant="secondary" onClick={onClose} autoFocus>{t('common.cancel')}</Button>
          <Button variant={destructive ? 'destructive' : 'primary'} loading={loading} onClick={onConfirm}>{confirmLabel}</Button>
        </div>
      </div>
    </div>,
    document.body,
  );
}

export function Pagination({ page, lastPage, total, onPage }: { page: number; lastPage: number; total?: number; onPage: (p: number) => void }) {
  const { t } = useTranslation();
  if (lastPage <= 1) return null;
  return (
    <nav className="dash-pager" aria-label={t('common.pagination')}>
      {total !== undefined && <span className="it-caption it-muted">{t('common.totalCount', { count: total })}</span>}
      <span className="it-spacer" />
      <IconButton icon="caret-left" className="it-flip" label={t('common.previous')} size="sm" disabled={page <= 1} onClick={() => onPage(page - 1)} />
      <span className="it-caption"><span className="it-num">{page}</span> / <span className="it-num">{lastPage}</span></span>
      <IconButton icon="caret-right" className="it-flip" label={t('common.next')} size="sm" disabled={page >= lastPage} onClick={() => onPage(page + 1)} />
    </nav>
  );
}
