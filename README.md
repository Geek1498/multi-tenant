# BizCore API

A multi-tenant business management REST API built with Laravel 12. BizCore enables organizations to manage customers, products, inventory, and invoicing with complete data isolation between tenants.

## Purpose

BizCore API is designed for SaaS applications that need to serve multiple organizations (tenants) from a single codebase while maintaining strict data isolation. Each organization gets their own isolated workspace for managing:

- **Customers** - Client/customer database management
- **Products** - Product catalog with inventory tracking
- **Invoices** - Full invoicing workflow with PDF generation
- **Team Members** - Invite and manage team members with role-based permissions

## How It Works

### Multi-Tenancy Architecture

BizCore uses a **single-database, shared-schema** multi-tenancy approach powered by [Spatie Laravel Multitenancy](https://spatie.be/docs/laravel-multitenancy). This means:

1. All tenants share the same database
2. Data isolation is enforced at the application level via `organization_id` foreign keys
3. A global scope automatically filters queries to the current tenant
4. Users can belong to multiple organizations and switch between them

### Authentication Flow

```
┌─────────────┐     ┌─────────────┐     ┌─────────────────┐
│   Register  │────▶│ Create Org  │────▶│  Issue Token    │
│   /Login    │     │  (if new)   │     │  (Sanctum)      │
└─────────────┘     └─────────────┘     └─────────────────┘
                                                │
                                                ▼
                           ┌─────────────────────────────────┐
                           │  Token includes org context     │
                           │  All requests scoped to tenant  │
                           └─────────────────────────────────┘
```

1. Users register with an organization name (creates user + org)
2. Users receive a Sanctum token for API authentication
3. The token carries the user's current organization context
4. All subsequent requests are automatically scoped to that organization

### API Structure

```
/api/v1
├── /health                    # Health check endpoint
├── /auth
│   ├── POST /register         # Create account + organization
│   ├── POST /login            # Authenticate user
│   ├── POST /logout           # Revoke token
│   ├── POST /refresh          # Rotate token
│   └── GET  /me               # Current user info
├── /organizations
│   ├── GET  /                 # List user's organizations
│   ├── POST /                 # Create new organization
│   └── POST /switch           # Switch active organization
├── /invitations               # (Tenant-scoped)
│   ├── GET  /                 # List pending invitations
│   ├── POST /send             # Invite team member
│   └── POST /accept           # Accept invitation
├── /customers                 # (Tenant-scoped) CRUD operations
├── /products                  # (Tenant-scoped) CRUD operations
│   ├── GET  /low-stock/alert  # Low stock alerts
│   └── POST /{id}/adjust-stock # Stock adjustments
└── /invoices                  # (Tenant-scoped) CRUD operations
    ├── POST /{id}/send        # Send invoice to customer
    ├── POST /{id}/mark-paid   # Mark as paid
    ├── POST /{id}/cancel      # Cancel invoice
    └── GET  /{id}/pdf         # Download PDF
```

### Role-Based Access Control

BizCore implements RBAC using [Spatie Laravel Permission](https://spatie.be/docs/laravel-permission):

| Role    | Description                                    |
|---------|------------------------------------------------|
| Owner   | Full access, can manage organization settings  |
| Admin   | Can manage team members and all resources      |
| Member  | Standard access to customers, products, invoices |

## Tech Stack

### Core Framework
- **[Laravel 12](https://laravel.com/)** - PHP web application framework
- **PHP 8.2+** - Minimum PHP version required

### Authentication & Authorization
- **[Laravel Sanctum](https://laravel.com/docs/sanctum)** - Token-based API authentication
- **[Spatie Laravel Permission](https://spatie.be/docs/laravel-permission)** - Role and permission management

### Multi-Tenancy
- **[Spatie Laravel Multitenancy](https://spatie.be/docs/laravel-multitenancy)** - Multi-tenant architecture support

### Logging & Auditing
- **[Spatie Laravel Activitylog](https://spatie.be/docs/laravel-activitylog)** - Model activity logging for audit trails

### Development & Testing
- **[PestPHP](https://pestphp.com/)** - Elegant testing framework
- **[Laravel Pint](https://laravel.com/docs/pint)** - Code style fixer
- **[Scribe](https://scribe.knuckles.wtf/)** - API documentation generator
- **[Laravel Sail](https://laravel.com/docs/sail)** - Docker development environment
- **[Laravel Pail](https://laravel.com/docs/pail)** - Real-time log viewer

### Frontend Build Tools
- **[Vite](https://vitejs.dev/)** - Frontend build tool
- **[Tailwind CSS 4](https://tailwindcss.com/)** - Utility-first CSS framework

## Installation

### Prerequisites
- PHP 8.2 or higher
- Composer
- Node.js & NPM
- MySQL/PostgreSQL/SQLite

### Quick Setup

```bash
# Clone the repository
git clone <repository-url>
cd multi-tenant

# Install dependencies and setup
composer setup
```

The `composer setup` script will:
1. Install PHP dependencies
2. Create `.env` file from `.env.example`
3. Generate application key
4. Run database migrations
5. Install NPM dependencies
6. Build frontend assets

### Manual Setup

```bash
# Install PHP dependencies
composer install

# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Run migrations
php artisan migrate

# Install and build frontend
npm install
npm run build
```

### Development Server

```bash
# Start all development services concurrently
composer dev
```

This starts:
- Laravel development server
- Queue worker
- Vite dev server

## Testing

```bash
# Run the test suite
composer test

# Or directly with Pest
php artisan test
```

## API Documentation

API documentation is generated using Scribe. After installation:

```bash
php artisan scribe:generate
```

Documentation will be available at `/docs`.

## Environment Variables

Key environment variables to configure:

```env
APP_NAME=BizCore
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bizcore
DB_USERNAME=root
DB_PASSWORD=

SANCTUM_STATEFUL_DOMAINS=localhost
```

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
