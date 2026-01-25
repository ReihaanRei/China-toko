Inisiasi

Composer install
Npm install
Php artisan migrate
php artisan key:generate
php artsian db:seed
php artisan storage:link

Run

php artisan serve
npm run dev

Login (admin only)
email :admin@toko.com
password : password123

# Sistem Informasi Penjualan Toko Sembako (China-toko) | Kelompok 1

Project ini merupakan aplikasi **Sistem Informasi Penjualan Toko Sembako berbasis Laravel** yang dikembangkan untuk memenuhi tugas akhir mata kuliah **DevOps / CI-CD**. Aplikasi ini bertujuan untuk membantu proses pengelolaan data produk, inventory, transaksi pembelian, serta akses pengguna berdasarkan role (admin dan user). Project ini juga menerapkan konsep DevOps modern dengan implementasi **CI/CD menggunakan Jenkins**, containerisasi menggunakan **Docker**, security scanning menggunakan **Dependabot + Trivy**, serta monitoring menggunakan **Uptime Kuma**.

Repository GitHub: **China-toko**  
Kelompok: **Kelompok 1**  
Framework: **Laravel**  
Database: **PostgreSQL**  
CI/CD: **Jenkins Pipeline**  
Container: **Docker & Docker Compose**

---

## 📌 Fitur Utama Aplikasi

Aplikasi ini memiliki beberapa fitur utama untuk mendukung sistem penjualan toko sembako:

### ✅ Fitur Admin
- CRUD Produk (Tambah, Edit, Hapus, Lihat)
- Manajemen Inventory (Barang Masuk & Barang Keluar)
- Statistik Inventory
- Export Inventory & Laporan Bulanan
- Manajemen User

### ✅ Fitur User / Publik
- Landing page dan katalog produk
- Detail produk
- Cart / Keranjang belanja
- Checkout dan proses pembelian

### ✅ Fitur Authentication
- Login & Logout
- Role user: **admin** dan **user biasa**
- Redirect dashboard berdasarkan role

---

## ⚙️ Teknologi yang Digunakan

Project ini menggunakan beberapa teknologi dan tools berikut:

- **Laravel** sebagai backend framework
- **Inertia.js** untuk integrasi frontend
- **PostgreSQL** untuk database utama
- **Docker & Docker Compose** untuk containerisasi
- **Jenkins** sebagai automation CI/CD
- **SonarQube** untuk analisis kualitas kode
- **Trivy** untuk scanning vulnerability pada Docker image
- **Dependabot** untuk dependency scan otomatis dari GitHub
- **Uptime Kuma** untuk monitoring endpoint aplikasi

---

## ✅ Struktur CI/CD Pipeline Jenkins

Pada project ini, proses CI/CD berjalan otomatis melalui file **Jenkinsfile**. Pipeline dijalankan dari Jenkins dan mencakup tahapan berikut:

### 1. Checkout Source
Pipeline mengambil source code dari branch `main`:

- Checkout repository GitHub
- Menyiapkan workspace Jenkins

### 2. Prepare Environment (.env & .env.testing)
Project tidak menyimpan file `.env` di repository demi keamanan, sehingga pipeline mengambil file env dari Jenkins Credentials:

- `.env` (production/staging)
- `.env.testing` (testing)

### 3. CI - Build & Test (Docker Compose CI)
Pipeline menjalankan lingkungan testing berbasis Docker menggunakan `docker-compose.ci.yml`, yang terdiri dari:
- Container `app` (Laravel)
- Container `db` (PostgreSQL)

Pipeline melakukan:
- Build dan menjalankan container CI
- Menunggu database siap menggunakan `pg_isready`
- Menjalankan migrasi dan seeding khusus testing
- Menjalankan unit test dengan PHPUnit

Perintah test yang digunakan:
- `php artisan test --env=testing`

Output testing yang dihasilkan:
- JUnit XML report (`storage/test-results/junit.xml`)
- Coverage report (`storage/coverage/clover.xml` dan HTML coverage)

Kemudian pipeline akan:
- Mengambil file report dari container (`docker cp`)
- Publish report di Jenkins:
  - Publish HTML Coverage
  - Publish JUnit Test Result

### 4. Code Quality Check (SonarQube)
Pipeline menjalankan scanning code quality menggunakan SonarQube:

- Sonar Scan
- Quality Gate

Jika Quality Gate gagal maka pipeline akan dihentikan otomatis.

### 5. Build Docker Image
Pipeline membangun image Docker dari source code:

- Tag image dengan `BUILD_NUMBER`
- Membuat tag tambahan `latest`

### 6. Security Scan (Trivy)
Setelah image berhasil dibuat, pipeline melakukan security scan menggunakan Trivy:

- Export image ke `image.tar`
- Scan vulnerability severity `HIGH` dan `CRITICAL`

Scan ini digunakan sebagai bukti penerapan security dalam pipeline.

### 7. Push Image ke DockerHub
Pipeline melakukan push image ke DockerHub registry menggunakan Jenkins Credentials:

- Push tag build number
- Push tag latest

### 8. Deploy ke Staging + Health Check
Pipeline deploy image terbaru ke staging menggunakan `docker-compose.staging.yml`.

Tahapan staging:
- Pull image terbaru
- Jalankan container staging
- Clear cache Laravel
- Fix permission folder storage
- Jalankan migrasi + seeding
- Jalankan health check otomatis

Health check dilakukan ke endpoint:
- `http://localhost:8000/health`

### 9. Manual Approval Production
Sebelum production dijalankan, pipeline meminta persetujuan manual (approval):

- `input message: 'Deploy ke PRODUCTION?'`

### 10. Deploy ke Production + Health Check
Jika approval diberikan, pipeline melanjutkan deployment ke production menggunakan `docker-compose.production.yml`.

Tahapan production:
- Pull image terbaru
- Jalankan container production
- Clear cache + migrate
- Seed database
- Health check otomatis

Health check production dilakukan ke:
- `http://localhost:8001/health`

---

## 🔔 Email Notification Jenkins

Pipeline project ini sudah mengaktifkan notifikasi email menggunakan `emailext()` Jenkins.

Jika pipeline berhasil:
- Email subject: ✅ SUCCESS

Jika pipeline gagal:
- Email subject: ❌ FAILED

Email berisi informasi:
- Nama job Jenkins
- Build number
- Branch
- URL build Jenkins
- Status pipeline

---

## 🩺 Health Endpoint (Monitoring & CI Validation)

Project ini menyediakan endpoint khusus untuk memastikan aplikasi berjalan dengan baik (digunakan Jenkins + Uptime Kuma):

**GET `/health`**

Contoh response:
```json
{
  "status": "ok",
  "app": "Laravel Sembako",
  "time": "2026-01-25T10:00:00Z"
}
