# 🍹 Max & Mix — Full-Stack Drink & Custom Blend Platform

A complete full-stack mobile ordering and custom beverage mixing application built with **Flutter** (Frontend) and **Laravel 12 / 13** (REST API Backend).

---

## 📁 Project Structure

```
max_mix/
├── app/                  # 📱 Flutter Mobile Application
│   ├── lib/
│   │   ├── models/       # Category, Product, Ingredient, CartItem, Order
│   │   ├── providers/    # AppProvider & CartProvider (State Management)
│   │   ├── screens/      # Discover, Mix Studio, Cart, Detail, Tracking
│   │   ├── services/     # ApiService with live endpoints & offline fallbacks
│   │   └── widgets/      # ProductCard, CategoryChips, MixWidgets
│   └── pubspec.yaml
│
├── backend/              # ⚡ Laravel REST API Backend
│   ├── app/
│   │   ├── Http/Controllers/Api/  # Category, Product, Ingredient, Order
│   │   └── Models/                # Category, Product, Ingredient, Order, OrderItem
│   ├── database/
│   │   ├── migrations/            # SQLite/MySQL tables schema
│   │   └── seeders/               # Rich seed data (20+ ingredients & blends)
│   ├── routes/
│   │   └── api.php                # RESTful API endpoints
│   └── composer.json
│
└── README.md
```

---

## ✨ Features

### 📱 Flutter Mobile App:
* **Discover & Explore**: Browse curated categories (Signature Blends, High Protein, Sparkling Mocktails, Superfood Bowls).
* **Max & Mix Studio (Custom Creator)**:
  * Step 1: Select Liquid Base (Almond milk, coconut water, oat milk, soda, etc.)
  * Step 2: Choose Mixers & Purees (Mango, wild strawberry, Belgian cocoa, matcha)
  * Step 3: Energy & Protein Boosters (Whey isolate, chia seeds, BCAA, peanut butter)
  * Step 4: Crunchy & Chewy Toppings (Granola, boba pearls, toasted coconut)
  * Step 5: Sweetness & Ice levels
  * Live interactive price calculation!
* **Cart & Checkout**: Item breakdown, quantities, address input, and direct order placement.
* **Live Order Tracking**: Visual progress stepper (Received ➔ Blending ➔ On the Way ➔ Delivered).
* **Offline Resilience**: Seamless fallback to bundled catalog if backend server is not reachable.

### ⚡ Laravel REST API:
* **JSON API Endpoints**:
  * `GET  /api/health` — API health check
  * `GET  /api/categories` — List all product categories
  * `GET  /api/products` — Filter products by category, search, or featured
  * `GET  /api/ingredients` — Grouped by base, mixer, booster, topping, sweetness
  * `GET  /api/orders` — List active orders
  * `POST /api/orders` — Create new order with item customizations
  * `GET  /api/orders/{id}` — Order details
  * `PATCH /api/orders/{id}/status` — Update order status
* **Pre-seeded Database**: Includes signature drinks, popular combos, and studio ingredients out of the box with zero external configuration.

---

## 🚀 Getting Started

### 1. Start the Laravel Backend
```bash
cd backend

# Install dependencies (already prepared)
composer install

# Run database migrations and seeders (SQLite ready)
php artisan migrate --seed

# Start the local development server
php artisan serve
```
The backend will be running at `http://127.0.0.1:8000`.

### 2. Run the Flutter App
```bash
cd app

# Get dependencies
flutter pub get

# Run on macOS / Chrome / Simulator / Connected Device
flutter run
```

---

## 🛠️ Tech Stack
* **Frontend**: Flutter 3.x, Dart 3.x, Material 3, Provider State Management, Http
* **Backend**: Laravel 12+, PHP 8.3+, Eloquent ORM, SQLite / MySQL, Laravel Sanctum
