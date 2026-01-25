# TROUBLESHOOTING GUIDE - Laravel Sembako (China-toko) | Kelompok 1

Dokumen ini berisi panduan troubleshooting (pemecahan masalah) untuk project **Sistem Informasi Penjualan Toko Sembako berbasis Laravel** dengan implementasi **CI/CD menggunakan Jenkins**, containerisasi menggunakan **Docker Compose**, registry menggunakan **DockerHub**, security scanning menggunakan **Trivy**, quality check menggunakan **SonarQube**, serta monitoring menggunakan **Uptime Kuma** dan endpoint **/health**.

Tujuan dokumen ini adalah membantu tim memahami error umum yang mungkin muncul pada saat menjalankan pipeline, melakukan deployment staging/production, atau saat aplikasi berjalan, beserta solusi terbaik yang sederhana dan mudah diterapkan.

---

## 1. Pipeline Jenkins gagal saat Checkout Source

### Gejala
- Jenkins error pada stage `Checkout Source`
- Log menampilkan pesan seperti:
  - `No credentials specified`
  - `Repository not found`
  - `Authentication failed`

### Penyebab Umum
- Repository GitHub bersifat private, tetapi Jenkins belum diberikan credentials GitHub.
- URL repo salah.
- Branch yang diminta tidak tersedia.

### Solusi
1. Pastikan URL benar:
   - `https://github.com/ReihaanRei/China-toko.git`
2. Pastikan branch yang digunakan benar, contoh:
   - `main`
3. Jika repo private:
   - buat GitHub Personal Access Token (PAT)
   - simpan di Jenkins Credentials
   - lalu checkout menggunakan credentials tersebut

---

## 2. Docker Compose tidak berjalan / container tidak naik

### Gejala
- Stage `Build and Run Containers (CI)` gagal
- Log error seperti:
  - `docker-compose not found`
  - `Cannot connect to the Docker daemon`
  - `Bind for 0.0.0.0:xxxx failed: port is already allocated`

### Penyebab Umum
- Docker belum berjalan di Windows.
- Jenkins user tidak memiliki akses docker daemon.
- Port bentrok karena service lain memakai port yang sama.

### Solusi
1. Pastikan Docker Desktop sudah running.
2. Cek docker command dari Jenkins node:
   ```bash
   docker ps
