# PHP to HTML/CSS/JS Conversion

This project has been converted from a monolithic PHP application to a modern architecture with:
- **Frontend**: Pure HTML, CSS, and JavaScript
- **Backend**: PHP REST API
- **Database**: MongoDB

## Architecture

### Backend (PHP API)
- Location: `/app/backend/php_api/`
- Entry point: `index.php`
- Routes:
  - `/api/php/auth/login` - User authentication
  - `/api/php/auth/me` - Get current user
  - `/api/php/users` - User management (CRUD)
  - `/api/php/leave` - Leave request management
  - `/api/php/attendance` - Attendance tracking

### Frontend (HTML/CSS/JS)
- Location: `/app/frontend/public/`
- Pages:
  - `index.html` - Login page
  - `dashboard.html` - User dashboard
  - `attendance.html` - Attendance management
  - `leave.html` - Leave request approval (Manager/CEO only)
  - `admin.html` - User administration (Admin only)

## Setup Instructions

### 1. Install Dependencies

**PHP MongoDB Extension:**
```bash
# For Ubuntu/Debian
sudo apt-get install php-mongodb

# For macOS with Homebrew
brew install php-mongodb

# Or via PECL
sudo pecl install mongodb
```

### 2. Configure Environment

The backend uses environment variables from `/app/backend/.env`:
- `MONGO_URL` - MongoDB connection string (already configured)
- `DB_NAME` - Database name

### 3. Seed Database

Run the seed script to create initial users:
```bash
cd /app/backend/php_api
php seed.php
```

This creates:
- Admin user: `admin@example.com` / `admin123`
- Sample users for testing

### 4. Start PHP API Server

```bash
cd /app/backend/php_api
php -S 0.0.0.0:8000 index.php
```

API will be available at: `http://localhost:8000/api/php/`

### 5. Configure Frontend

Update `/app/frontend/public/js/config.js` if needed:
```javascript
const API_BASE_URL = 'http://localhost:8000/api/php';
```

### 6. Serve Frontend

The React development server will serve the HTML files from `/app/frontend/public/`.

Access the application at: `http://localhost:3000`

## Features

### Role-Based Access Control
- **Team Member**: Request leave, mark attendance, view own records
- **Manager**: Approve team leave requests, view department attendance
- **CEO**: Approve manager leave requests, view all employee data
- **Admin**: Manage users, assign roles, configure system

### Leave Management
- Request leave with date range and reason
- Automatic leave balance deduction on approval
- Email-style notification system (stored in DB)
- Approval workflow: Team Member → Manager → CEO

### Attendance Tracking
- Mark daily attendance
- View attendance records by date
- Automatic status assignment
- Leave integration

## Technology Stack

### Frontend
- Pure HTML5
- Modern CSS3 with custom properties
- Vanilla JavaScript (ES6+)
- Fetch API for HTTP requests
- JWT-based authentication
- Google Fonts (Inter, Space Grotesk)

### Backend
- PHP 7.4+
- MongoDB PHP Extension
- Custom routing system
- JWT authentication
- RESTful API design

### Design System
- Color scheme: Professional blue-purple gradient
- Typography: Inter for body, Space Grotesk for headings
- Responsive design with mobile-first approach
- Smooth transitions and micro-interactions
- Accessible form controls

## API Endpoints

### Authentication
- `POST /api/php/auth/login` - Login with email/password
- `GET /api/php/auth/me` - Get current user info

### Users
- `GET /api/php/users` - List all users (Admin/CEO only)
- `POST /api/php/users` - Create new user (Admin only)
- `DELETE /api/php/users/{id}` - Delete user (Admin only)

### Leave Requests
- `GET /api/php/leave` - Get leave requests (filtered by role)
- `POST /api/php/leave` - Create leave request
- `PUT /api/php/leave/{id}` - Approve/reject leave request

### Attendance
- `GET /api/php/attendance?date=YYYY-MM-DD` - Get attendance records
- `POST /api/php/attendance` - Mark attendance

## Default Credentials

**Admin Account:**
- Email: `admin@example.com`
- Password: `admin123`

**Sample Accounts:**
- Manager: `john.manager@example.com` / `password123`
- CEO: `jane.ceo@example.com` / `password123`
- Team Member: `bob.team@example.com` / `password123`

## Notes

- Authentication uses JWT tokens stored in localStorage
- All API calls require Authorization header (except login)
- MongoDB is used instead of MySQL for better integration
- The original PHP application structure is preserved in `/app/attendance convert/`
