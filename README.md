# Inventory Management System

A Laravel 12 inventory management application.

## Features

- Product name, stock quantity and price input
- Persistent JSON file storage
- AJAX product submission and updates
- Records ordered by submission datetime
- Automatic individual product value calculation
- Grand total calculation
- Product editing functionality
- Responsive Bootstrap interface
- Server-side input validation

## Technologies

PHP, Laravel, HTML, CSS, JavaScript, AJAX,
Bootstrap and JSON.

## Running the project

Requirements: PHP 8.2 or newer and Laravel PHP extensions.

For the GitHub source version:

    composer install
    cp .env.example .env
    php artisan key:generate
    php artisan serve

Use file sessions, file cache and synchronous queues.
No database is required for product storage.

For the packaged ZIP version, extract the archive
and configure the server document root to public/.
Ensure storage and bootstrap/cache are writable.

For local testing:

    php artisan serve

Open http://localhost:8000

## Developer

Sri Nikhitha
