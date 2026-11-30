import i18n from 'i18next';
import { initReactI18next } from 'react-i18next';
import en from './en';
import ar from './ar';

const LANG_KEY = 'itap.lang';

function initialLanguage(): 'en' | 'ar' {
  try {
    const saved = localStorage.getItem(LANG_KEY);
    if (saved === 'en' || saved === 'ar') return saved;
  } catch { /* ignore */ }
  return navigator.language?.startsWith('ar') ? 'ar' : 'en';
}

function applyDirection(lng: string) {
  document.documentElement.lang = lng;
  document.documentElement.dir = lng === 'ar' ? 'rtl' : 'ltr';
}

i18n.use(initReactI18next).init({
  resources: { en: { translation: en }, ar: { translation: ar } },
  lng: initialLanguage(),
  fallbackLng: 'en',
  interpolation: { escapeValue: false },
});
applyDirection(i18n.language);
i18n.on('languageChanged', (lng) => {
  applyDirection(lng);
  try { localStorage.setItem(LANG_KEY, lng); } catch { /* ignore */ }
});

export default i18n;
