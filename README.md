# Laravel 12 REST API — E-Commerce

REST API sederhana untuk sistem e-commerce menggunakan **Laravel 12** dan **Laravel Sanctum**.

---

## Requirements

| Tool | Versi Minimum |
|---|---|
| PHP | 8.2+ |
| Composer | 2.x |
| MySQL / MariaDB | 8.0+ / 10.4+ |
| Git | any |

> Cek versi: `php -v`, `composer -V`, `mysql --version`

---

## Instalasi & Menjalankan Project

### 1. Clone Repository

```bash
git clone <url-repo-ini>
cd laravel12-rest-api
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Buat File Environment

```bash
cp .env.example .env
php artisan key:generate
```

### 4. Konfigurasi Database

Edit file `.env`, sesuaikan bagian database:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel12_rest_api
DB_USERNAME=root
DB_PASSWORD=        # isi password MySQL
```

### 5. Buat Database

Project ini menggunakan **2 database terpisah**:

| Database | Kegunaan |
|---|---|
| `laravel12_rest_api` | Development & Postman testing |
| `laravel12_rest_api_testing` | Feature test (`php artisan test`) |

Buat keduanya di MySQL:

```sql
CREATE DATABASE laravel12_rest_api CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE laravel12_rest_api_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Atau via terminal:

```bash
mysql -u root -p -e "CREATE DATABASE laravel12_rest_api CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p -e "CREATE DATABASE laravel12_rest_api_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```


### 6. Jalankan Migrasi & Seeder

```bash
php artisan migrate
php artisan db:seed
```

Seeder akan membuat akun default:

| Email | Password | Role |
|---|---|---|
| `admin@example.com` | `password` | admin |
| `user@example.com` | `password` | user |

Dan juga 5 produk contoh secara otomatis.

### 7. Jalankan Server

```bash
php artisan serve
```

API tersedia di: **`http://127.0.0.1:8000`**

---

## Menjalankan Feature Tests

Project ini menggunakan **2 environment file** yang terpisah:

| File | Kegunaan |
|---|---|
| `.env` | Development — `php artisan serve` |
| `.env.testing` | Testing — `php artisan test` (auto-loaded Laravel) |

### 1. Setup Environment Testing

Copy dari file contoh yang sudah disediakan:

```bash
cp .env.testing.example .env.testing
```

Lalu sesuaikan isinya (terutama `DB_USERNAME` dan `DB_PASSWORD`):

```env
APP_ENV=testing
APP_KEY=          # akan di-generate otomatis saat test

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel12_rest_api_testing
DB_USERNAME=root
DB_PASSWORD=      # isi password MySQL 
```

### 2. Buat Database Testing

```sql
CREATE DATABASE laravel12_rest_api_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Atau via terminal:

```bash
mysql -u root -p -e "CREATE DATABASE laravel12_rest_api_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 3. Jalankan Test

```bash
php artisan test
```

Output yang diharapkan:

```
Tests:    35 passed (142 assertions)
Duration: ~4s
```

### Jalankan Test dengan Detail

```bash
php artisan test --testdox
```

---

## Penggunaan API

Base URL: `http://127.0.0.1:8000/api`

Semua request harus menyertakan header:
```
Accept: application/json
```

---

### Authentication

#### POST `/api/login`

```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@example.com","password":"password"}'
```

Response sukses:
```json
{
    "data": {
        "user": {
            "id": 1,
            "name": "Admin User",
            "email": "admin@example.com",
            "role": "admin"
        },
        "token": "1|abcdef123456..."
    }
}
```

> Simpan `token` untuk request yang membutuhkan autentikasi.

#### POST `/api/logout`

```bash
curl -X POST http://127.0.0.1:8000/api/logout \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>"
```

---

### Products

#### GET `/api/products` - Public

```bash
curl http://127.0.0.1:8000/api/products \
  -H "Accept: application/json"
```

#### GET `/api/products/{id}` - Public

```bash
curl http://127.0.0.1:8000/api/products/1 \
  -H "Accept: application/json"
```

#### POST `/api/products` — Admin Only

```bash
curl -X POST http://127.0.0.1:8000/api/products \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{"name":"Laptop Gaming","description":"Spek tinggi","price":15000000,"status":"active"}'
```

#### PUT `/api/products/{id}` - Admin Only

```bash
curl -X PUT http://127.0.0.1:8000/api/products/1 \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{"name":"Laptop Gaming Pro","price":17000000}'
```

#### DELETE `/api/products/{id}` - Admin Only

```bash
curl -X DELETE http://127.0.0.1:8000/api/products/1 \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>"
```

---

### Orders

#### POST `/api/orders` — Public

```bash
curl -X POST http://127.0.0.1:8000/api/orders \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "customer_name": "Budi",
    "customer_email": "budi@mail.com",
    "items": [
        {"product_id": 1, "qty": 2},
        {"product_id": 2, "qty": 1}
    ]
  }'
```

Response sukses `201`:
```json
{
    "data": {
        "id": 1,
        "customer_name": "Budi",
        "customer_email": "budi@mail.com",
        "status": "pending",
        "total_price": "350000.00",
        "items": [
            {
                "id": 1,
                "product_id": 1,
                "qty": 2,
                "price": "150000.00",
                "subtotal": "300000.00"
            },
            {
                "id": 2,
                "product_id": 2,
                "qty": 1,
                "price": "50000.00",
                "subtotal": "50000.00"
            }
        ]
    }
}
```

#### GET `/api/orders` - Admin Only

```bash
curl http://127.0.0.1:8000/api/orders \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>"
```

#### GET `/api/orders/{id}` — Admin Only

```bash
curl http://127.0.0.1:8000/api/orders/1 \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>"
```

---

## Response Format

### Sukses
```json
{
    "data": { ... }
}
```

### Validasi Gagal `422`
```json
{
    "message": "The name field is required.",
    "errors": {
        "name": ["The name field is required."]
    }
}
```

### Unauthorized `401`
```json
{
    "message": "Unauthenticated."
}
```

### Forbidden `403`
```json
{
    "message": "Forbidden. Admin access required."
}
```

---

## Postman Collection

Tersedia 2 file di root project:

| File | Keterangan |
|---|---|
| `postman_collection.json` | Semua endpoint beserta contoh request |
| `postman_environment.json` | Environment variable (base_url & token) |

**Cara import:**
1. Buka Postman
2. Klik **Import** → pilih `postman_collection.json` → **Import**
3. Klik **Import** lagi → pilih `postman_environment.json` → **Import**
4. Di pojok kanan atas Postman, pilih environment **"Laravel 12 REST API - Local"**

**Urutan penggunaan:**
1. Jalankan **Auth → Login** → token otomatis tersimpan ke variable `{{token}}`
2. Gunakan endpoint lain yang membutuhkan token

---

## Struktur Endpoint

| Method | Endpoint | Auth | Keterangan |
|---|---|---|---|
| POST | `/api/login` | — | Login |
| POST | `/api/logout` | Bearer | Logout |
| GET | `/api/products` | — | List produk |
| GET | `/api/products/{id}` | — | Detail produk |
| POST | `/api/products` | Admin | Buat produk |
| PUT | `/api/products/{id}` | Admin | Update produk |
| DELETE | `/api/products/{id}` | Admin | Hapus produk |
| POST | `/api/orders` | — | Buat order |
| GET | `/api/orders` | Admin | List order |
| GET | `/api/orders/{id}` | Admin | Detail order |

---

## Struktur Project

```
app/
├── Http/
│   ├── Controllers/Api/
│   │   ├── AuthController.php
│   │   ├── ProductController.php
│   │   └── OrderController.php
│   ├── Middleware/
│   │   └── AdminMiddleware.php
│   ├── Requests/
│   │   ├── LoginRequest.php
│   │   ├── StoreProductRequest.php
│   │   ├── UpdateProductRequest.php
│   │   └── StoreOrderRequest.php
│   └── Resources/
│       ├── UserResource.php
│       ├── ProductResource.php
│       ├── OrderResource.php
│       └── OrderItemResource.php
├── Models/
│   ├── User.php
│   ├── Product.php
│   ├── Order.php
│   └── OrderItem.php
database/
├── migrations/
├── factories/
└── seeders/
routes/
└── api.php
tests/
└── Feature/
    ├── AuthTest.php
    ├── ProductTest.php
    └── OrderTest.php
postman_collection.json
postman_environment.json
```
