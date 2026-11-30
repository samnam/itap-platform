# API changes for app clients

Every change to request or response formats made during the refactor, so the Flutter app and React dashboard can be updated. Newest first.

| Date | Endpoint | Change | Client action |
|---|---|---|---|
| 2026-11-30 | `POST /api/auth/apple/auto` | First sign-in where Apple gives no email: **422** `{"status": "error", "message": "We could not get an email address from your Apple account. ..."}` (was a 500). | Show the message. |
| 2026-11-30 | `POST /api/reset-password` | No fixed code accepted (was `999999` for `test@itap.qa`). After 5 wrong codes per account in 15 min: **429** `{"message": "Too many incorrect codes. Please request a new code."}` and the code is cancelled. A successful reset **signs out all existing sessions** (tokens revoked). Route limit 10/min per IP. | Handle 429 by sending the user to request a new code; expect other devices to need a new login after a reset. |
| 2026-11-30 | `POST /api/verify-otp` | Same 5-wrong-codes limit (**429**). Route limit 10/min per IP. Fixed review code only if configured on the server, and only for `email_verification`. Company verification failure no longer includes an `error` field. | Handle 429. |
| 2026-11-30 | `POST /api/forgot-password` | Limited to 5 requests/min per IP (**429**). | Handle 429. |
| 2026-11-30 | `POST /api/in.register` | Registering the review email only replaces the old review account when `REVIEW_ACCOUNT_EMAIL` is set on the server; otherwise normal "email taken" rules apply. | None for normal users. |
| 2026-11-30 | `POST /api/login` | After 5 failed attempts in a minute for the same email + IP, returns **429** `{"message": "Too many login attempts. Please try again in N seconds."}` until the minute passes. | Show the message; don't retry automatically. |
| 2026-11-30 | `POST /api/cards/{cardId}/leads` | Unknown card: **404** `{"message": "Card not found"}` (was 500 "Failed to save contact"). Frozen/suspended/blocked card: **403** `{"message": "This card is not accepting contacts"}` (was 201, lead saved). | Handle 404/403 on the share-back form. |
| 2026-11-30 | `GET /api/{slug}`, `GET /api/{card_number}/{slug}`, `POST /api/cards/{id}/analytics/track` | **BLOCKED** cards are now treated like FROZEN/SUSPENDED (403/404, interaction ignored). Previously shown. | None (existing inactive-card handling applies). |
| 2026-11-30 | `PUT /api/cards/{id}/profile`, `PATCH /api/cards/{id}/primary`, `POST /api/cards/{id}/freeze`, `POST /api/cards/{id}/upload-image` | A card that doesn't exist or isn't yours returns **404** `{"message": "Card not found"}` (was a 500 crash; upload returned `["Card Not Found!"]`). | Handle 404. |
| 2026-11-30 | `POST /api/cards/claim` | Blacklisted, lost or suspended tags: **400** `{"message": "This NFC tag is not available."}`. Unexpected server errors: **500** with a generic message (was 400 with the raw internal error). | Show the message. |
| 2026-11-30 | `POST /api/cards/virtual` | Failure: **500** `{"message": "Could not create the card. Please try again."}`, no `error` field (was 400 `"Checkout failed."` + raw error). | Don't read `error`. |
| 2026-11-30 | `DELETE /api/cards/{id}` | Other cards keep their **card_number** (no re-numbering), so printed `/{card_number}/{slug}` links stay valid. Message is now `"Card deleted permanently."`. | Don't assume numbers run 1..n without gaps. |
