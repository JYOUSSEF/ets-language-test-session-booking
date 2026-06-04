# ETS - Language Test Session Booking

Fullstack application for booking language test sessions.

**Stack:** Symfony 7 (REST API) · Next.js 14 · MongoDB · JWT · Docker

---

## Project Structure

```
.
├── backend/          # Symfony API
├── frontend/         # Next.js application
└── docker-compose.yml
```

---

## Quick Start with Docker

### Prerequisites
- Docker ≥ 24 and Docker Compose ≥ 2

### Run the Application

```bash
# 1. Clone the project
git clone git@github.com:JYOUSSEF/ets-language-test-session-booking.git && cd ets-language-test-session-booking

# 2. Start all services
docker compose up --build

# Available services:
#   Frontend  → http://localhost:3000
#   Backend   → http://localhost:8080
#   MongoDB   → localhost:27017
```

> On first startup, Docker automatically generates RSA JWT keys.

---

## Manual Installation (without Docker)

### Backend Symfony

**Prerequisites:** PHP 8.2+, MongoDB extension (`pecl install mongodb`), Composer, MongoDB

```bash
cd backend

# Install dependencies
composer install

# Configure environment
cp .env .env.local
# Edit .env.local: MONGODB_URL, JWT_PASSPHRASE

# Generate JWT keys
mkdir -p config/jwt
openssl genpkey -algorithm RSA \
  -out config/jwt/private.pem \
  -pkeyopt rsa_keygen_bits:4096 \
  -pass pass:YOUR_PASSPHRASE

openssl rsa -pubout \
  -in config/jwt/private.pem \
  -out config/jwt/public.pem \
  -passin pass:YOUR_PASSPHRASE

# Run development server
php -S 0.0.0.0:8080 -t public
```

### Frontend Next.js

**Prerequisites:** Node.js 20+

```bash
cd frontend

# Install dependencies
npm install

# Configure API URL
echo "NEXT_PUBLIC_API_URL=http://localhost:8080" > .env.local

# Run in development
npm run dev
# → http://localhost:3000
```

---

## REST API — Endpoints

### Authentication

| Method | Route | Description | Auth |
|--------|-------|-------------|------|
| POST | `/api/auth/register` | Create an account | No |
| POST | `/api/auth/login` | Login (returns JWT) | No |

**Login example:**
```json
POST /api/auth/login
{ "email": "user@example.com", "password": "password123" }

→ { "token": "eyJ..." }
```

### User

| Method | Route | Description | Auth |
|--------|-------|-------------|------|
| GET | `/api/users/me` | User profile | JWT |
| PUT | `/api/users/me` | Update name/email | JWT |

### Sessions

| Method | Route | Description | Auth |
|--------|-------|-------------|------|
| GET | `/api/sessions?page=1&limit=10` | Paginated list | JWT |
| GET | `/api/sessions/{id}` | Session details | JWT |
| POST | `/api/sessions` | Create session | JWT |
| PUT | `/api/sessions/{id}` | Update session | JWT |
| DELETE | `/api/sessions/{id}` | Delete session | JWT |

### Reservations

| Method | Route | Description | Auth |
|--------|-------|-------------|------|
| GET | `/api/reservations` | My reservations | JWT |
| POST | `/api/reservations` | Book a session | JWT |
| DELETE | `/api/reservations/{id}` | Cancel a reservation | JWT |

---

## Tests

### Backend (PHPUnit)

```bash
cd backend

# Unit tests (without MongoDB)
php vendor/bin/phpunit tests/Unit

# Integration tests (requires MongoDB)
php vendor/bin/phpunit tests/Controller

# All tests with coverage
php vendor/bin/phpunit --coverage-text
```

### Frontend (Jest)

```bash
cd frontend

# All tests
npm test

# Watch mode
npm run test:watch

# With coverage
npm run test:coverage
```

---

## MongoDB Collections

### `users`
```json
{ "_id": ObjectId, "name": "string", "email": "string (unique)", "password": "bcrypt hash", "roles": ["ROLE_USER"], "createdAt": Date }
```

### `sessions`
```json
{ "_id": ObjectId, "language": "string", "date": Date, "time": "HH:MM", "location": "string", "totalSeats": int, "availableSeats": int, "createdAt": Date }
```

### `reservations`
```json
{ "_id": ObjectId, "sessionId": "string", "userId": "string", "reservedAt": Date }
```

Unique index: `(sessionId, userId)` — a user cannot book the same session more than once.

---

## Environment Variables

### Backend (`.env.local`)

| Variable | Description | Default |
|----------|-------------|---------|
| `APP_ENV` | Environment | `dev` |
| `APP_SECRET` | Symfony secret | Change it |
| `MONGODB_URL` | MongoDB URL | `mongodb://localhost:27017` |
| `MONGODB_DB` | Database name | `language_test_booking` |
| `JWT_PASSPHRASE` | JWT key passphrase | Change it |
| `JWT_TTL` | Token validity (seconds) | `3600` |

### Frontend (`.env.local`)

| Variable | Description | Default |
|----------|-------------|---------|
| `NEXT_PUBLIC_API_URL` | Backend API URL | `http://localhost:8080` |

---

## Architecture

```
backend/
├── src/
│   ├── Controller/
│   │   ├── AuthController.php        # POST /api/auth/*
│   │   ├── UserController.php        # GET|PUT /api/users/me
│   │   ├── SessionController.php     # CRUD /api/sessions
│   │   └── ReservationController.php # CRUD /api/reservations
│   ├── Document/
│   │   ├── User.php
│   │   ├── Session.php
│   │   └── Reservation.php
│   └── Security/
│       └── UserProvider.php
├── config/
│   ├── packages/
│   │   ├── security.yaml
│   │   ├── doctrine_mongodb.yaml
│   │   ├── lexik_jwt_authentication.yaml
│   │   └── nelmio_cors.yaml
│   └── jwt/  ← RSA keys (gitignored)
└── tests/
    ├── Unit/DocumentTest.php
    └── Controller/AuthControllerTest.php

frontend/
└── src/
    ├── app/
    │   ├── login/page.tsx      # Auth (login + registration)
    │   ├── sessions/page.tsx   # Session list + booking
    │   ├── reservations/page.tsx
    │   └── account/page.tsx
    ├── components/Navbar.tsx
    ├── hooks/useAuth.ts        # Route protection
    └── lib/
        ├── api.ts              # All Axios calls
        └── auth.ts             # JWT token management
```