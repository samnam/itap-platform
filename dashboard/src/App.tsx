import { lazy, Suspense } from 'react';
import { Navigate, Route, Routes } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { useAuth } from '@/lib/auth';
import { AppShell } from '@/layout/AppShell';
import { EmptyState, Spinner } from '@/components/ui';
import Login from '@/pages/Login';

const CompanyOverview = lazy(() => import('@/pages/company/Overview'));
const Team = lazy(() => import('@/pages/company/Team'));
const Departments = lazy(() => import('@/pages/company/Departments'));
const Leads = lazy(() => import('@/pages/company/Leads'));
const Cards = lazy(() => import('@/pages/company/Cards'));
const Settings = lazy(() => import('@/pages/company/Settings'));
const AdminOverview = lazy(() => import('@/pages/admin/Overview'));
const Accounts = lazy(() => import('@/pages/admin/Accounts'));
const Orders = lazy(() => import('@/pages/admin/Orders'));
const Inventory = lazy(() => import('@/pages/admin/Inventory'));
const AllCards = lazy(() => import('@/pages/admin/AllCards'));
const Notifications = lazy(() => import('@/pages/admin/Notifications'));

function Loading() {
  return <div className="dash-center"><Spinner large /></div>;
}

function NotFound() {
  const { t } = useTranslation();
  return <EmptyState icon="compass" title={t('common.notFound')} />;
}

export default function App() {
  const { session } = useAuth();
  const { t } = useTranslation();

  if (!session) {
    return (
      <Routes>
        <Route path="/login" element={<Login />} />
        <Route path="*" element={<Navigate to="/login" replace />} />
      </Routes>
    );
  }

  const page = (el: React.ReactNode) => <Suspense fallback={<Loading />}>{el}</Suspense>;

  if (session.area === 'admin') {
    const nav = [
      { items: [
        { to: '/', icon: 'squares-four', label: t('nav.overview') },
        { to: '/users', icon: 'users', label: t('nav.users') },
        { to: '/companies', icon: 'buildings', label: t('nav.companies') },
        { to: '/orders', icon: 'receipt', label: t('nav.orders') },
      ] },
      { label: t('nav.groupInventory'), items: [
        { to: '/cards', icon: 'cardholder', label: t('nav.cards') },
        { to: '/inventory', icon: 'contactless-payment', label: t('nav.inventory') },
      ] },
      { label: t('nav.groupEngage'), items: [{ to: '/notifications', icon: 'bell', label: t('nav.notifications') }] },
    ];
    return (
      <Routes>
        <Route element={<AppShell nav={nav} />}>
          <Route index element={page(<AdminOverview />)} />
          <Route path="users" element={page(<Accounts initial="individuals" />)} />
          <Route path="companies" element={page(<Accounts initial="companies" />)} />
          <Route path="orders" element={page(<Orders />)} />
          <Route path="cards" element={page(<AllCards />)} />
          <Route path="inventory" element={page(<Inventory />)} />
          <Route path="notifications" element={page(<Notifications />)} />
          <Route path="login" element={<Navigate to="/" replace />} />
          <Route path="*" element={<NotFound />} />
        </Route>
      </Routes>
    );
  }

  const nav = [
    { items: [
      { to: '/', icon: 'squares-four', label: t('nav.overview') },
      { to: '/team', icon: 'users-three', label: t('nav.team') },
      { to: '/leads', icon: 'user-plus', label: t('nav.leads') },
      { to: '/cards', icon: 'cardholder', label: t('nav.cards') },
    ] },
    { label: t('nav.groupCompany'), items: [
      { to: '/departments', icon: 'buildings', label: t('nav.departments') },
      { to: '/settings', icon: 'gear-six', label: t('nav.settings') },
    ] },
  ];
  return (
    <Routes>
      <Route element={<AppShell nav={nav} />}>
        <Route index element={page(<CompanyOverview />)} />
        <Route path="team" element={page(<Team />)} />
        <Route path="departments" element={page(<Departments />)} />
        <Route path="leads" element={page(<Leads />)} />
        <Route path="cards" element={page(<Cards />)} />
        <Route path="settings" element={page(<Settings />)} />
        <Route path="login" element={<Navigate to="/" replace />} />
        <Route path="*" element={<NotFound />} />
      </Route>
    </Routes>
  );
}
