# API Documentation

## Python FastAPI (Face)
Base URL: `http://PY_HOST:8001`

### POST /register-face
Registers/updates a user face.

- Content-Type: `multipart/form-data`
- Fields:
  - `user_id` (number, required)
  - `image` (file, required, jpeg/png)
- Response 200
```json
{
  "success": true,
  "message": "Face registered",
  "image_path": "face_images/user_1_...jpg"
}
```

### POST /verify-face
Verifies image and returns best match.

- Body: `image` file
- Response
```json
{
  "success": true,
  "message": "Face recognized",
  "user_id": 1,
  "confidence": 0.83
}
```

### POST /mark-attendance-face
Verifies and marks attendance.

- Body: `image` file
- Response
```json
{
  "success": true,
  "message": "Attendance marked via face",
  "user_id": 1,
  "confidence": 0.81,
  "date": "2025-11-29",
  "time": "09:30:00"
}
```

## PHP Backend
Base URL: `http://PHP_HOST:8000`

### Auth
#### POST /api/auth/signup
- Body JSON: `{ "name", "email", "password" }`
- Response: `{ "token", "user" }`

#### POST /api/auth/login
- Body JSON: `{ "email", "password" }`
- Response: `{ "token", "user" }`

`token` is a JWT to send as `Authorization: Bearer <token>`.

### Users (Admin)
All require admin JWT.

#### GET /api/users
List users.

#### POST /api/users
Create user.

```json
{ "name": "John", "email": "john@example.com", "password": "secret", "role": "user" }
```

#### PUT /api/users/{id}
Update fields `name`, `email`, `role`, `password` (optional).

#### DELETE /api/users/{id}
Delete user.

### QR
#### POST /api/qr/generate
Generate encrypted QR payload.

- Auth: any logged-in user; admin can pass `user_id` in JSON.
- Response:
```json
{ "qr": "BASE64_ENCRYPTED_STRING" }
```

#### POST /api/qr/validate
Validate QR and mark attendance.

- Body: `{ "qr": "BASE64_ENCRYPTED_STRING" }`
- Response:
```json
{
  "message": "QR validated and attendance marked",
  "user_id": 1,
  "date": "2025-11-29",
  "time": "09:32:00"
}
```

### Attendance
#### GET /api/attendance
Return attendance records.

- Query params (optional): `user_id`, `date_from`, `date_to`, `method`, `status`.

#### GET /api/attendance/export
Download CSV of all attendance (admin only).

### Notes
- All PHP endpoints return JSON on success/error except CSV export.
- Use HTTPS and secure JWT secret + QR encryption key in production.
