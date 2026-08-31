# Control Tower

Personal business operating system. Fokus harian, pisahkan waiting, dan jaga uang tetap terlihat.

## Stack

Laravel 13, Inertia, Vue 3, PostgreSQL, Redis.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run dev
```

Login seed:

- email: `robbi@controltower.test`
- password: `password`
- timezone: `Asia/Jakarta`

Landing page: `/today`
