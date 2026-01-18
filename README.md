# Vehicle Fleet Management System

A comprehensive, scalable Vehicle Fleet Management System built with Laravel 11 and Vue.js 3.

## Tech Stack

- **Backend**: Laravel 11 (compatible with Laravel 12)
- **Frontend**: Vue.js 3 + TailwindCSS
- **Database**: MySQL 8
- **Authentication**: Laravel Sanctum
- **Mapping**: Google Maps API (Geocoding + Directions + Distance Matrix)
- **Version Control**: GitHub

## Features

### Core Modules
- Vehicle Management
- Driver Management
- Trip Management
- Maintenance Tracking
- Expense Management
- Fuel Logging
- Reporting & Analytics
- Real-time Tracking (Google Maps)

### User Roles
- **Admin**: Full system access
- **Fleet Manager**: Manage vehicles, trips, expenses, maintenance
- **Driver**: View trips, update status, submit fuel logs
- **Accountant**: Manage expenses, view reports
- **Viewer/Client**: Read-only access to reports

## Installation

### Backend Setup
```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

### Frontend Setup
```bash
cd frontend
npm install
npm run dev
```

## Configuration

1. Set up database credentials in `.env`
2. Add Google Maps API key in `.env`:
   ```
   GOOGLE_MAPS_API_KEY=your_api_key_here
   ```
3. Configure CORS for API access

## API Documentation

API endpoints are available at `/api`

## License

MIT License

