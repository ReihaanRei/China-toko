# MONITORING GUIDE - Laravel Sembako (China-toko) | Kelompok 1

Dokumen ini menjelaskan implementasi monitoring pada project **Sistem Informasi Penjualan Toko Sembako (Laravel)** yang dikerjakan oleh **Kelompok 1**. Monitoring diperlukan untuk memastikan aplikasi yang telah dideploy dapat berjalan stabil, dapat diakses dengan baik, dan jika terjadi error atau downtime maka tim dapat mengetahui lebih cepat.

Monitoring pada project ini menggunakan pendekatan sederhana namun efektif dengan kombinasi:
1. **Health Endpoint Laravel** (`/health`)
2. **Uptime Kuma** sebagai tools monitoring uptime dan notifikasi
3. (Opsional) Notifikasi tambahan dari **Jenkins pipeline** (email) untuk status build/deploy

Monitoring ini fokus pada aspek DevOps yaitu pengawasan sistem setelah rilis (post-deployment). Dengan monitoring ini, hasil implementasi CI/CD yang sudah dibuat dapat dinilai lebih lengkap karena sistem yang sudah berjalan dapat dipantau secara real-time.

---

## 1. Tujuan Monitoring

Monitoring dibuat untuk mencapai beberapa tujuan utama:

- Mengetahui apakah aplikasi **staging** dan **production** dalam keadaan `UP` atau `DOWN`
- Mendeteksi downtime lebih cepat tanpa harus mengecek manual
- Memastikan hasil deploy dari Jenkins benar-benar dapat diakses
- Menyediakan dashboard visual yang mudah dipahami untuk demo tugas akhir
- Menjadi bukti implementasi praktik DevOps tahap akhir setelah pipeline selesai

Dengan monitoring, tim dapat mengurangi risiko aplikasi tidak berjalan tanpa diketahui.

---

## 2. Health Check Endpoint Laravel

Untuk mendukung monitoring, project ini memiliki endpoint health check Laravel:

- Endpoint: `/health`
- Method: `GET`
- Response: JSON status aplikasi

Contoh response:

```json
{
  "status": "ok",
  "app": "laravel-sembako",
  "time": "2026-01-25T10:00:00Z"
}
