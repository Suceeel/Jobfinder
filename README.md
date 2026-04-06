# CAAM (caam.com)

CAAM is a premium Nepal-focused job portal built with Laravel (API) and React (SPA).
Job seekers must complete a one-time Rs 500 payment via eSewa test flow before full access.

## Monorepo Structure

- `backend/` - Laravel REST API (Sanctum, RBAC, payment/access logic)
- `frontend/` - React SPA (public pages, dashboards, paywall UX)

## Backend Setup

1. `cd backend`
2. Copy env: `cp .env.example .env` (or duplicate manually on Windows)
3. Set database to MySQL in `.env`:
   - `DB_CONNECTION=mysql`
   - `DB_HOST=127.0.0.1`
   - `DB_PORT=3306`
   - `DB_DATABASE=caam`
   - `DB_USERNAME=root`
   - `DB_PASSWORD=...`
4. Configure eSewa test values:
   - `ESEWA_TEST_MERCHANT_CODE=EPAYTEST`
   - `ESEWA_TEST_SECRET_KEY=TEST_SECRET`
5. Run migrations and seed:
   - `php artisan migrate --seed`
6. Serve API:
   - `php artisan serve`

Default seeded admin:
- `admin@caam.com`
- `password123`

## Frontend Setup

1. `cd frontend`
2. `npm install`
3. `npm run dev`

Vite is configured to proxy `/api` to `http://127.0.0.1:8000`.

## Implemented API Endpoints

- Auth:
  - `POST /api/register`
  - `POST /api/login`
  - `POST /api/logout`
- Payment:
  - `POST /api/payment/initiate-esewa`
  - `POST /api/payment/verify-esewa`
- Jobs:
  - `GET /api/jobs`
  - `GET /api/jobs/{id}`
  - `POST /api/jobs`
  - `PUT /api/jobs/{id}`
  - `DELETE /api/jobs/{id}`
  - `POST /api/jobs/{id}/save`
  - `DELETE /api/jobs/{id}/save`
  - `GET /api/saved-jobs`
- Applications:
  - `POST /api/apply-job`
  - `GET /api/applications`
  - `GET /api/my-applications`
  - `POST /api/applications/{id}/shortlist`
  - `GET /api/applications/{id}/download-cv`
- Admin:
  - `GET /api/admin/users`
  - `GET /api/admin/companies`
  - `POST /api/admin/approve-company`
  - `POST /api/admin/verify-payment`
  - `GET /api/admin/analytics`

## Notes

- Job seeker login is blocked until payment succeeds.
- Unpaid users are limited in job detail responses.
- Company users require admin approval before full access.
- eSewa integration is currently implemented in sandbox/test verification flow.
