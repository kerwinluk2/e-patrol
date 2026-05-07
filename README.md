# e-Patrol - Multi-Tenant SaaS Patrol System

A complete multi-tenant e-Patrol system with PWA frontend and PHP/Laravel backend.

## Features

- 🔐 Multi-tenant isolation with role-based access (Admin, Tenant Admin, Patroller, Supervisor)
- 📱 Installable PWA with offline support
- 🔒 NFC tag scanning (Web NFC API)
- 📷 QR code scanning (@zxing/browser)
- 💾 Offline-first with IndexedDB sync
- 📊 Patrol reports and analytics
- 💰 Targets ≤$20/month hosting (single server)

## Tech Stack

### Backend
- PHP 8.2 + Laravel 11
- MySQL 8
- Laravel Sanctum (token auth)
- REST API (JSON only)

### Frontend (PWA)
- Vue 3 + Vite
- Tailwind CSS 4
- Workbox (Service Worker)
- IndexedDB (idb)
- Web NFC API
- @zxing/browser (QR scanning)
- Pinia (state management)

## Quick Start

### Option 1: Docker (Recommended)

```bash
cd e-patrol
docker-compose up -d
```

- Frontend: http://localhost:5173
- Backend API: http://localhost:8000/api

### Option 2: Manual

**Backend:**
```bash
cd backend
composer install
cp .env.example .env
# Configure DB in .env
php artisan key:generate
php artisan migrate
php artisan serve --port=8000
```

**Frontend:**
```bash
cd frontend
npm install
npm run dev
```

## API Endpoints

### Auth
- `POST /api/auth/register` - Register tenant admin
- `POST /api/auth/login` - Login
- `POST /api/auth/logout` - Logout
- `GET /api/auth/me` - Current user

### Patrol Routes (Tenant Admin)
- `GET/POST /api/patrol-routes`
- `GET /api/patrol-routes/{id}/points`

### Patrol Points (Tenant Admin)
- `GET/POST /api/patrol-points`
- `POST /api/patrol-points/{id}/bind-nfc` - Bind NFC tag
- `POST /api/patrol-points/{id}/qr` - Generate QR token

### Patrol Execution (Patroller)
- `POST /api/patrol-instances` - Start patrol
- `GET /api/patrol-instances/{id}` - Get patrol with checkpoints
- `POST /api/checkpoints/verify` - Verify NFC/QR and checkin
- `POST /api/patrol-points/{id}/skip` - Skip with reason

### Reports (Supervisor)
- `GET /api/reports/routes` - Route summary
- `GET /api/reports/routes/{id}` - Route detail
- `GET /api/reports/analytics` - Late/skip analytics

## Default Roles

- `TENANT_ADMIN` - Can manage routes and points
- `PATROLLER` - Can execute patrols
- `SUPERVISOR` - Can view reports

## Status Roll-Up Rules

1. Any `INVALID_SEQUENCE` → `FAILED_SEQUENCE`
2. Any `MISSED` or `SKIPPED_WITH_REASON` on mandatory → `FAILED_MISSED_POINT`
3. Any `LATE` → `COMPLETED_LATE`
4. Otherwise → `COMPLETED_OK`

## Offline Support

The PWA stores patrol data in IndexedDB when offline:
- Queues check-ins and skips
- Syncs automatically when back online
- Server wins on conflict resolution

## Deployment (≤$20/month)

- Single VPS with 2GB RAM (e.g., DigitalOcean, Vultr)
- Nginx + PHP-FPM
- MySQL on same server
- Static assets served by Nginx
- SSL via Let's Encrypt

## License

MIT