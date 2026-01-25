# DEPLOYMENT GUIDE - Laravel Sembako (China-toko) | Kelompok 1

Dokumen ini menjelaskan proses deployment (implementasi CD) pada project **Sistem Informasi Penjualan Toko Sembako** berbasis Laravel yang dikerjakan oleh Kelompok 1. Deployment pada project ini telah dibuat otomatis menggunakan **Jenkins Pipeline**, **Docker Image**, dan **Docker Compose** untuk environment staging maupun production. Dengan deployment berbasis container, proses rilis aplikasi menjadi lebih konsisten, lebih cepat, dan mengurangi risiko perbedaan konfigurasi antar perangkat.

Deployment pada project ini memiliki 2 target utama:
1. **Staging Environment** (untuk memastikan aplikasi berjalan sebelum ke production)
2. **Production Environment** (rilis final setelah disetujui manual)

---

## 1. Arsitektur Deployment yang Digunakan

Project ini menggunakan pendekatan deployment berbasis Docker:

- Laravel App berjalan dalam container `app`
- Webserver (contoh Nginx) berjalan dalam container `webserver`
- Database (Postgres) digunakan pada pipeline CI, sedangkan untuk staging/production menyesuaikan konfigurasi `.env` pada masing-masing environment
- Docker image disimpan di DockerHub sebagai registry

Alur deployment secara ringkas:
1. Jenkins melakukan build image dan memberi tag `BUILD_NUMBER`
2. Jenkins push image ke DockerHub (`:BUILD_NUMBER` dan `:latest`)
3. Jenkins menarik image terbaru sesuai tag lalu menjalankan deploy ke staging
4. Jenkins melakukan health check endpoint `/health`
5. Jika staging berhasil, Jenkins meminta approval manual untuk deploy production
6. Deploy production dilakukan dengan image tag yang sama (build number)

Dengan alur ini, versi image yang diuji di staging adalah versi yang sama yang masuk ke production, sehingga lebih aman dan terkontrol.

---

## 2. Konfigurasi Docker Image dan Registry

Di dalam Jenkins Pipeline project ini digunakan environment variable berikut:

- `DOCKER_IMAGE = reihanananta/laravel-app`
- Tag build: `${BUILD_NUMBER}`
- Tag tambahan: `latest`

Pada stage build image, pipeline menjalankan:

- `docker build -t DOCKER_IMAGE:BUILD_NUMBER .`
- `docker tag DOCKER_IMAGE:BUILD_NUMBER DOCKER_IMAGE:latest`

Setelah itu pipeline melakukan push ke DockerHub menggunakan Jenkins credentials (contoh ID: `dockerhub-creds`).

Tujuan dari tagging ini:
- `BUILD_NUMBER` sebagai versi unik setiap build
- `latest` sebagai versi terbaru (opsional untuk kebutuhan cepat)

---

## 3. Deployment Staging Menggunakan Docker Compose

Deployment ke staging dilakukan menggunakan file:

- `docker-compose.staging.yml`

Pada stage deployment, Jenkins membuat file `.env.compose` untuk memasukkan tag image:

```bash
echo IMAGE_TAG=%BUILD_NUMBER% > .env.compose
