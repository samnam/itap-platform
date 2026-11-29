# iTap API compatibility contract (draft)

The new backend must answer these paths with the same request and response formats as the current Laravel API at `https://app.itap.qa`, so existing iOS/Android app versions keep working after cutover (option a).

- Auth: `POST /api/login` returns `{message, account_type, data, token}`; later calls send `Authorization: Bearer <token>`.
- Lists: Laravel paginator envelope (`current_page`, `data`, `per_page`, `total`, `last_page`, ...).
- Files: served from `/storage/...` on the same host.
- Account types seen: `super_admin`, `individual`, `company`, `employee`.

Source: current web dashboard bundle (`admin.itap.qa/assets/index-DqO-UKDh.js`), extracted 2026-11-29.

> **Gap:** the mobile apps call endpoints the web dashboard does not (sign-up, social login, orders, virtual cards, QR, AI video, push). Waiting on `php artisan route:list` from the original developer. Cutover is blocked until this list is complete.

## Endpoints with known method

| Method | Path | Notes |
|---|---|---|
| POST | `/api/admin/analytics/fake` | test-data generator, do not port |
| POST | `/api/admin/companies/bulk-delete` |  |
| POST | `/api/admin/leads/random` | test-data generator, do not port |
| POST | `/api/admin/nfc-tags/fake-claimed` | test-data generator, do not port |
| GET | `/api/admin/orders-stats` |  |
| PUT | `/api/admin/orders/{id}/status` |  |
| GET | `/api/admin/search` |  |
| GET | `/api/admin/search/counts` |  |
| GET | `/api/admin/statistics` |  |
| POST | `/api/admin/users/bulk-delete` |  |
| GET | `/api/cards/me` |  |
| GET | `/api/cards/{id}/statistics` |  |
| POST | `/api/cards/{id}/stats` |  |
| GET | `/api/company/analytics/activity` |  |
| GET | `/api/company/analytics/devices` |  |
| GET | `/api/company/analytics/leads-heatmap` |  |
| GET | `/api/company/analytics/overview` |  |
| GET | `/api/company/analytics/top-employees` |  |
| GET | `/api/company/business-hours` |  |
| POST | `/api/company/business-hours` |  |
| GET | `/api/company/employees` |  |
| GET | `/api/company/leads/notification-settings` |  |
| PUT | `/api/company/leads/notification-settings` |  |
| POST | `/api/company/leads/notification-settings/resubscribe` |  |
| GET | `/api/company/locations` |  |
| POST | `/api/company/locations` |  |
| DELETE | `/api/company/locations/{id}` |  |
| PUT | `/api/company/locations/{id}` |  |
| GET | `/api/company/media` |  |
| POST | `/api/company/media` |  |
| DELETE | `/api/company/media/{id}` |  |
| GET | `/api/company/nfc-tags` |  |
| POST | `/api/company/nfc-tags/assign` |  |
| GET | `/api/company/nfc-tags/{id}` |  |
| POST | `/api/company/nfc-tags/{id}/blacklist` |  |
| POST | `/api/company/nfc-tags/{id}/unassign` |  |
| PUT | `/api/company/profile/info` |  |
| GET | `/api/company/services` |  |
| POST | `/api/company/services` |  |
| POST | `/api/company/services/reorder` |  |
| DELETE | `/api/company/services/{id}` |  |
| POST | `/api/company/services/{id}` |  |
| GET | `/api/company/settings/branding` |  |
| POST | `/api/company/settings/branding` |  |
| GET | `/api/company/settings/qr-config` |  |
| PUT | `/api/company/settings/qr-config` |  |
| GET | `/api/company/{id}` |  |
| GET | `/api/link-types` |  |
| POST | `/api/login` |  |
| POST | `/api/logout` |  |
| GET | `/api/profile/links` |  |
| POST | `/api/profile/links` |  |
| PATCH | `/api/profile/links/reorder` |  |
| PUT | `/api/profile/links/reorder` |  |
| DELETE | `/api/profile/links/{id}` |  |
| PATCH | `/api/profile/links/{id}` |  |
| POST | `/api/profile/links/{id}` |  |
| PUT | `/api/profile/links/{id}` |  |
| GET | `/api/user` |  |

## Referenced by full URL (method to confirm)

- `/api/admin/companies`
- `/api/admin/employees/bulk`
- `/api/admin/products`
- `/api/admin/products/variant/add`
- `/api/admin/products/variants`
- `/api/cards`
- `/api/cards/virtual`
- `/api/company/departments`
- `/api/company/departments/export`
- `/api/company/departments/import`
- `/api/company/employees/department`
- `/api/products`
- `/api/profile/delete`
- `/api/profile/info`
- `/api/profile/upload-image`
- `/api/qr`

## Data model notes (from read-only responses)

- **users**: id, type, fName, mName, lName, email, phone_num, sex, age, profile_url_slug, profile_image, profile_video, profile_animation, bio, profile_language, email_signature, company_name, position, fcm_token, account_type, timestamps.
- **companies**: id, name, email, industry, phone_num, address, description, website, employees_size, main_reason, booked_date, logo, slug.
- **employees**: id, user_id, company_id, department_id, position, role, status.
- **orders**: id, user_id, varianse_id (sic, keep spelling for compatibility), email, phone_num, qty, total_cost, address, out_for_delivery, delivered, status.
- **nfc_tags**: id (uuid), variant_id, assigned, status (IN_STOCK | CLAIMED | BLACKLISTED), batch, user_id, company_id, claimed_slug.
- **notifications**: Laravel database notifications (uuid id, type, notifiable, data JSON, read_at).
- **products** with variants and images.

## Not to port as-is

- `fcm_token` and full user rows are returned in admin lists. The new API keeps the same field names but drops push tokens and other private fields from list responses (mobile apps don't read other users' tokens).
- Test-data endpoints marked above.

