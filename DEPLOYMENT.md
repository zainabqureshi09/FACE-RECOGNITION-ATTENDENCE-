# Deployment Guide

## 1. Prerequisites
- Python 3.10+
- PHP 8.1+ with PDO MySQL and OpenSSL
- Node.js 18+
- MySQL 8+

## 2. Database
```sql
SOURCE db/schema.sql;
```
Set env vars for all services:
- `DB_HOST`, `DB_PORT`, `DB_NAME=attendance`, `DB_USER`, `DB_PASSWORD`.

## 3. Python FastAPI (Face Service)

```bash
cd backend-python
python -m venv .venv
source .venv/bin/activate  # Windows: .venv\Scripts\activate
pip install -r requirements.txt

# Run (default port 8001)
uvicorn app.main:app --host 0.0.0.0 --port 8001
```

Env vars:
- `DB_*` as above
- `FACE_THRESHOLD` (0-1, default 0.5)
- `FACE_IMAGES_DIR` (directory for face images)

## 4. PHP Backend

```bash
cd backend-php
composer install

# Create .env
cp .env.example .env  # or create manually

# Run with built-in server
php -S 0.0.0.0:8000 -t public
```

`.env` example:
```env
DB_HOST=localhost
DB_PORT=3306
DB_NAME=attendance
DB_USER=root
DB_PASSWORD=secret
JWT_SECRET=change_me_long_random
JWT_TTL=3600
QR_ENCRYPTION_KEY=32_byte_secret_key_here________
FRONTEND_ORIGIN=http://localhost:3000
```

## 5. Next.js Frontend

```bash
cd frontend
npm install
npm run dev  # http://localhost:3000
```

Env vars in `.env.local`:
```env
NEXT_PUBLIC_PHP_API_URL=http://localhost:8000
NEXT_PUBLIC_PY_API_URL=http://localhost:8001
```

## 6. Production Recommendations
- Use Nginx/Apache as reverse proxy to route:
  - `/api/face/*` -> Python service
  - `/api/*` -> PHP backend
  - `/*` -> Next.js frontend (built and served via `next start` or static export + Node server).
- Use HTTPS with valid certificates.
- Store secrets (DB, JWT, QR key) in a secure secret manager.
- Run Python and PHP services under process managers (systemd, Supervisor, Docker, etc.).
- Configure CORS to only allow your frontend origin.
- Add logging/monitoring (e.g., fail2ban, centralized logs).

## 7. Email/SMS & Alerts
- Wire a job (cron or queue worker) reading `attendance` to send:
  - Late alerts based on cutoff time per role.
  - Absent alerts at end-of-day for users without a `present` record.
- Integrate Twilio / SendGrid / any provider inside PHP or a separate worker service.
