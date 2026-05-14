# POS System - Point of Sale Application

A comprehensive Point of Sale (POS) system built with Laravel 13 and Filament 5 for complete retail management including inventory, transactions, reporting, and WhatsApp notifications.

## Features

- **User Management** - Role-based access control with 6 roles (Super Admin, Owner, Admin, Kasir, Gudang, Manager)
- **Product Management** - Complete CRUD with categories, SKU generation, barcode support
- **Customer Management** - Member system with points and rewards
- **Supplier Management** - Vendor database and purchase order management
- **POS Transactions** - Full transaction processing with multiple payment methods
- **Inventory Management** - Stock tracking with movements and adjustments
- **Purchase Orders** - Purchase management and goods receiving
- **Cross-Matching Documents** - Document reconciliation and audit compliance
- **WhatsApp Notifications** - Multi-provider notification system (Fonnte, Wablas, Meta)
- **Reporting** - Sales, stock, and profit reports with export capabilities

## Tech Stack

- **Backend:** Laravel 13 (PHP 8.3+)
- **Frontend:** Filament 5 Admin Panel
- **Database:** SQLite (MySQL compatible)
- **Auth:** Spatie Permission (Role-based access)
- **Queue:** Database Queue for async operations
- **Styling:** Tailwind CSS 4.0

## Installation

```bash
# Install dependencies
composer install
npm install

# Setup environment
cp .env.example .env
php artisan key:generate

# Run migrations
php artisan migrate --force

# Seed database with sample data
php artisan db:seed --force

# Create storage link
php artisan storage:link

# Start development server
npm run dev
```

## Default Credentials

After seeding, you can login with these credentials:

- **Super Admin:** superadmin@example.com / password
- **Owner:** owner@example.com / password
- **Admin:** admin@example.com / password
- **Kasir:** kasir@example.com / password
- **Gudang:** gudang@example.com / password
- **Manager:** manager@example.com / password

## Access

- **Admin Panel:** http://localhost:8000/admin
- **API:** Available for POS integration

## Documentation

Additional documentation is available in the `/docs` folder (not included in git repository).

## License

This project is proprietary and confidential.

## Support

For support and questions, please contact the development team.
