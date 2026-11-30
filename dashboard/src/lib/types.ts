// Response shapes of the iTap API, as returned by the backend controllers.

export type AccountType = 'individual' | 'employee' | 'super_admin' | 'review' | 'company';
export type EmployeeRole = 'admin' | 'employee' | 'manager' | 'subscriber';
export type EmployeeStatus = 'active' | 'pending' | 'inactive';
export type CardStatus = 'ACTIVE' | 'FROZEN' | 'SUSPENDED' | 'BLOCKED';
export type TagStatus = 'IN_STOCK' | 'CLAIMED' | 'LOST' | 'BLACKLISTED' | 'SUSPENDED';
export type OrderStatus = 'pending' | 'processing' | 'shipped' | 'completed' | 'cancelled';

export interface User {
  id: number;
  type: Exclude<AccountType, 'company'>;
  fName: string;
  mName: string | null;
  lName: string | null;
  email: string;
  email_verified_at: string | null;
  phone_num: string | null;
  sex: string | null;
  age: string | number | null;
  profile_url_slug: string | null;
  profile_image: string | null;
  profile_image_url?: string | null;
  bio: string | null;
  company_name: string | null;
  position: string | null;
  created_at: string;
  updated_at: string;
}

export interface Company {
  id: number;
  name: string;
  email: string;
  website: string | null;
  logo: string | null;
  logo_url: string | null;
  employees_size: string | null;
  slug: string | null;
  industry: string | null;
  phone_num: string | null;
  address: string | null;
  description: string | null;
  created_at: string;
  updated_at: string;
}

/** GET /api/user for a user token (employee or individual). */
export interface Me extends User {
  account_type: 'employee' | 'individual';
  company_info: Company | null;
  role?: EmployeeRole | null;
}

export interface LoginResponse {
  message: string;
  account_type: AccountType;
  data: User | Company;
  token: string;
}

export interface Department {
  id: number;
  company_id: number;
  name: string;
  description: string | null;
  members: number | null;
  status: string;
  created_at: string;
}

export interface CardLite {
  id: string;
  user_id: number;
  full_name: string;
  position: string | null;
  status: CardStatus;
}

export interface EmployeeRow {
  id: number;
  user_id: number;
  company_id: number;
  department_id: number | null;
  position: string | null;
  role: EmployeeRole | null;
  status: EmployeeStatus | null;
  created_at: string;
  user: (User & { cards: CardLite[] }) | null;
  department: Department | null;
  card: CardLite | null;
  statistics: { taps: number; leads: number; contacts: number };
}

export interface Lead {
  id: number;
  card_id: string | null;
  name: string;
  email: string | null;
  phone: string;
  company: string | null;
  notes: string | null;
  latitude: string | number | null;
  longitude: string | number | null;
  connected_with: string | null;
  created_at: string;
  employee_id: number | null;
  card: { id: string; full_name: string; position: string | null; profile_image_url: string | null; user_id: number | null } | null;
}

export interface Card {
  id: string;
  user_id: number | null;
  company_id: number | null;
  card_number: number;
  full_name: string;
  email: string | null;
  phone_num: string | null;
  type: 'PERSONAL' | 'EMPLOYEE' | 'COMPANY';
  status: CardStatus;
  is_primary: boolean;
  contacts_count: number;
  position: string | null;
  profile_image_url: string | null;
  created_at: string;
  user?: { id: number; fName: string; lName: string | null; email: string; phone_num: string | null } | null;
}

export interface CompanyNfcTag {
  id: string;
  variant_id: number | null;
  user_id: number | null;
  status: TagStatus;
  batch: string;
  created_at: string;
  image_url?: string;
  user: { id: number; fname?: string; lname?: string; fName?: string; lName?: string; email: string } | null;
}

export interface CompanyOverview {
  employees_count: number;
  departments_count: number;
  company_taps: number;
  total_taps: number;
  total_leads: number;
  analytic_map: { id: string; value: number }[];
}

export interface ActivityChart {
  categories: string[];
  series: { name: string; data: number[] }[];
}

export interface LabelSeries { labels: string[]; series: number[] }
export interface DeviceStats { devices: LabelSeries; browsers: LabelSeries; platforms: LabelSeries; cities: LabelSeries }

export interface TopEmployee {
  id: number;
  full_name: string;
  position: string | null;
  profile_image_url: string | null;
  taps: number;
  leads: number;
  score: number;
}

export interface CompanySettings {
  meta_title: string | null;
  meta_description: string | null;
  keywords: string | null;
  primary_color: string | null;
  secondary_color: string | null;
  template: string | null;
  font: string | null;
  lead_notification_emails: string[] | null;
  lead_notification_frequency: string | null;
  lead_notification_enabled: boolean;
  google_business_enabled: boolean;
  google_business_api_key_set: boolean;
  linkedin_enabled: boolean;
  webhook_url: string | null;
}

export interface Order {
  id: number;
  user_id: number | null;
  email: string | null;
  phone_num: string | null;
  qty: number;
  total_cost: string;
  address: string | null;
  status: string;
  created_at: string;
  user: { id: number; fName: string; lName: string | null; email?: string; phone_num?: string | null } | null;
}

export interface AdminStatistics {
  counts: { users: number; companies: number; employees: number; orders: number; active_cards: number; nfc_tags: number; products: number; revenue: number };
  recent_orders: Order[];
  recent_users: { id: number; fName: string; email: string; created_at: string }[];
}

export interface AdminTag {
  id: string;
  variant_id: number | null;
  user_id: number | null;
  company_id: number | null;
  assigned: boolean | 0 | 1;
  status: TagStatus;
  batch: string;
  created_at: string;
  claimed_slug: string | null;
}

export interface SentNotification {
  id: string;
  data: { title: string; body: string };
  read_at: string | null;
  created_at: string;
  notifiable: Pick<User, 'id' | 'fName' | 'lName' | 'email'> | null;
}

export interface CompanySearchRow extends Company { employees_count: number; cards_count: number }
