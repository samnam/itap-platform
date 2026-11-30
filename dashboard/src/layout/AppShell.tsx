import { useEffect, useState } from 'react';
import { NavLink, Outlet, useLocation } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { useAuth } from '@/lib/auth';
import { Avatar, IconButton } from '@/components/ui';

interface NavItem { to: string; icon: string; label: string }
interface NavGroup { label?: string; items: NavItem[] }

export function AppShell({ nav }: { nav: NavGroup[] }) {
  const { t, i18n } = useTranslation();
  const { session, signOut } = useAuth();
  const [drawer, setDrawer] = useState(false);
  const location = useLocation();

  useEffect(() => { setDrawer(false); }, [location.pathname]);
  useEffect(() => {
    if (!drawer) return;
    const onKey = (e: KeyboardEvent) => { if (e.key === 'Escape') setDrawer(false); };
    document.addEventListener('keydown', onKey);
    return () => document.removeEventListener('keydown', onKey);
  }, [drawer]);

  const otherLang = i18n.language === 'ar' ? 'en' : 'ar';

  return (
    <div className={`dash-shell${drawer ? ' is-drawer-open' : ''}`}>
      <a href="#main" className="it-btn it-btn-primary it-btn-sm dash-skip">{t('common.skip')}</a>
      <nav className="it-sidebar dash-side" aria-label={t('nav.dashboard')}>
        <NavLink to="/" className="it-wordmark" dir="ltr">iTap</NavLink>
        <div className="dash-side-role">{session?.area === 'admin' ? t('nav.superAdmin') : session?.companyName}</div>
        {nav.map((g, gi) => (
          <div key={gi} style={{ display: 'contents' }}>
            {g.label && <div className="it-side-group">{g.label}</div>}
            {g.items.map((it) => (
              <NavLink key={it.to} to={it.to} end={it.to === '/'} title={it.label} aria-label={it.label}
                className={({ isActive }) => `it-side-item${isActive ? ' is-active' : ''}`}>
                {({ isActive }) => (<><i className={`${isActive ? 'ph-fill' : 'ph'} ph-${it.icon}`} aria-hidden /><span>{it.label}</span></>)}
              </NavLink>
            ))}
          </div>
        ))}
        <div className="dash-side-foot">
          <button type="button" className="it-side-item" style={{ width: '100%', border: 0, background: 'none', cursor: 'pointer', fontFamily: 'inherit' }}
            onClick={() => signOut()} title={t('nav.signOut')}>
            <i className="ph ph-sign-out it-flip" aria-hidden /><span>{t('nav.signOut')}</span>
          </button>
        </div>
      </nav>
      {drawer && <div className="dash-drawer-scrim" onClick={() => setDrawer(false)} aria-hidden />}
      <div className="dash-main">
        <header className="it-web-header dash-header">
          <IconButton icon="list" label={t('nav.menu')} className="dash-menu-btn" onClick={() => setDrawer(true)} />
          <span className="it-spacer" />
          <button type="button" className="it-btn it-btn-ghost it-btn-sm" lang={otherLang} onClick={() => i18n.changeLanguage(otherLang)}>
            <i className="ph ph-globe-simple" aria-hidden />{otherLang === 'ar' ? 'عربي' : 'English'}
          </button>
          <span className="it-row" style={{ gap: 8, flexWrap: 'nowrap' }} title={session?.email}>
            <Avatar name={session?.name ?? ''} src={session?.avatar} />
          </span>
        </header>
        <main id="main" className="dash-content" tabIndex={-1}>
          <Outlet />
        </main>
      </div>
    </div>
  );
}

export function PageHead({ title, subtitle, actions }: { title: string; subtitle?: string; actions?: React.ReactNode }) {
  useEffect(() => { document.title = `${title} · iTap`; }, [title]);
  return (
    <div className="dash-page-head">
      <div>
        <h1 className="it-h2">{title}</h1>
        {subtitle && <p className="it-body-sm">{subtitle}</p>}
      </div>
      {actions && <div className="dash-actions">{actions}</div>}
    </div>
  );
}
