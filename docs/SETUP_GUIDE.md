# SETUP GUIDE - Project Laravel Sembako (China-toko) | Kelompok 1

Dokumen ini berisi panduan lengkap untuk melakukan setup project **Sistem Informasi Penjualan Toko Sembako** berbasis **Laravel** yang digunakan dalam tugas akhir mata kuliah **DevOps CI/CD** (Kelompok 1). Project ini dikembangkan dengan pendekatan otomasi melalui Jenkins Pipeline, Docker, Quality Scan menggunakan SonarQube, Security Scan menggunakan Trivy, Dependency Scan menggunakan Dependabot, serta monitoring uptime dengan Uptime Kuma.

Tujuan dari dokumen ini adalah supaya siapa pun yang baru pertama kali membuka repository dapat menyiapkan environment dan menjalankan sistem secara konsisten, baik untuk kebutuhan development lokal, testing otomatis, maupun deployment staging/production berbasis container.

---

## 1. Informasi Project

Repository GitHub:
- `https://github.com/ReihaanRei/China-toko.git`

Teknologi utama yang dipakai:
- Laravel (PHP Framework)
- Docker + Docker Compose
- Jenkins (CI/CD automation)
- Postgres (Database di pipeline CI)
- SonarQube (Code quality)
- Trivy (Container security scan)
- DockerHub (Image registry)
- Dependabot (Dependency scan)
- Uptime Kuma (Monitoring endpoint)

---

## 2. Prasyarat Tools di Komputer/Server

Sebelum menjalankan pipeline, pastikan perangkat telah memiliki tools berikut:

1. **Git**
   - Digunakan untuk clone repository dan mengelola branch.
   - Pastikan `git --version` bekerja.

2. **Docker Desktop**
   - Project dijalankan menggunakan container sehingga environment stabil dan seragam.
   - Pastikan Docker Desktop aktif (running) sebelum menjalankan Jenkins build.

3. **Docker Compose**
   - Digunakan untuk menjalankan multi-container, terutama pada file:
     - `docker-compose.ci.yml`
     - `docker-compose.staging.yml`
     - `docker-compose.production.yml`

4. **Jenkins**
   - Pipeline akan di-run di Jenkins, sehingga Jenkins perlu terinstall dan bisa menjalankan agent.
   - Pada project ini Jenkins berjalan di Windows dan menjalankan perintah `bat` (batch).

---

## 3. Clone Repository Project

Untuk menjalankan project secara lokal, gunakan perintah berikut:

```bash
git clone https://github.com/ReihaanRei/China-toko.git
cd China-toko
