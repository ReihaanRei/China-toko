# ARCHITECTURE (China-toko / Laravel Sembako)

## 1. Ringkasan Sistem
Project ini adalah **Sistem Informasi Penjualan Toko Sembako** berbasis **Laravel** dengan pendekatan DevOps CI/CD menggunakan **Jenkins + Docker + SonarQube + Trivy + Docker Hub + Uptime Kuma**.

Tujuan utama arsitektur ini adalah:
- Aplikasi dapat dibuild dan dites otomatis ketika ada perubahan source code
- Kualitas kode terukur lewat SonarQube + Quality Gate
- Dependency aman dengan Dependabot + Trivy scanning image
- Deployment otomatis ke staging dan approval manual ke production
- Monitoring endpoint `/health` melalui Uptime Kuma
- Notifikasi build success/fail lewat email Jenkins

---

## 2. Teknologi yang Dipakai

### Aplikasi
- Laravel (PHP Framework)
- Database: PostgreSQL (untuk CI dan environment)
- Webserver dalam container (Nginx)

### CI/CD Tools
- Jenkins (Pipeline Automation)
- Docker + Docker Compose
- SonarQube (Static Code Analysis)
- Trivy (Container Vulnerability Scanner)
- Docker Hub (Container Registry)
- Uptime Kuma (Monitoring)
- GitHub Dependabot (Dependency Scan)

---

## 3. Struktur Arsitektur Lingkungan

### 3.1 CI Environment (Testing)
Environment CI digunakan untuk build dan menjalankan test otomatis.

Komponen utama:
- `app` container (Laravel)
- `db` container (PostgreSQL)

Flow:
1. Jenkins menarik source code dari GitHub (branch `main`)
2. Jenkins menjalankan container via `docker-compose.ci.yml`
3. Database readiness check pakai `pg_isready`
4. Running:
   - migrate:fresh
   - db:seed testing
   - unit test + coverage
5. Coverage report + junit report diambil dari container dan dipublish

---

### 3.2 Staging Environment
Environment staging bertujuan untuk testing deployment sebelum production.

Komponen utama:
- `app` container (Laravel image dari Docker Hub)
- `db` container (PostgreSQL)
- `webserver` container (jika ada)

Flow:
1. Jenkins pull image baru dari Docker Hub berdasarkan `BUILD_NUMBER`
2. Jenkins menjalankan `docker-compose.staging.yml`
3. Setelah up:
   - optimize:clear
   - migrate
   - seed (UserSeeder)
4. Jenkins melakukan Health Check ke:
   - `http://localhost:8000/health`

---

### 3.3 Production Environment
Environment production adalah environment final yang butuh konfirmasi sebelum deploy.

Komponen utama mirip staging, namun memakai port berbeda.

Flow:
1. Jenkins menunggu approval manual (input)
2. Jenkins deploy image baru ke `docker-compose.production.yml`
3. Setelah up:
   - optimize:clear
   - migrate
   - seed
4. Health check ke:
   - `http://localhost:8001/health`

---

## 4. Diagram Pipeline CI/CD (Ringkas)

```text
Developer Push / Merge to main
          |
          v
Jenkins Pipeline Triggered
          |
          +--> Build CI Containers (docker-compose.ci.yml)
          |        |
          |        +--> Migrate + Seed (testing)
          |        +--> Unit Test + Coverage
          |        +--> SonarQube Scan + Quality Gate
          |
          +--> Build Docker Image
          |        |
          |        +--> Trivy Scan (image)
          |
          +--> Push Image to Docker Hub
          |
          +--> Deploy Staging
          |        |
          |        +--> Migrate + Seed
          |        +--> Health Check /health
          |
          +--> Approve Production (Manual)
          |
          +--> Deploy Production
                   |
                   +--> Health Check /health
