# TEST REPORTS - Laravel Sembako (China-toko) | Kelompok 1

Dokumen ini menjelaskan proses pembuatan, pengumpulan, dan publikasi hasil testing pada project **Sistem Informasi Penjualan Toko Sembako berbasis Laravel** yang dibangun menggunakan pendekatan **DevOps CI/CD**. Pada project ini, testing dijalankan secara otomatis melalui **Jenkins Pipeline**, menggunakan testing framework bawaan Laravel yaitu **PHPUnit / Laravel Artisan Test**, dan menghasilkan output dalam bentuk:

1. **JUnit XML Report** (untuk integrasi dengan Jenkins Test Result)
2. **Code Coverage Report** dalam format:
   - Clover XML (`clover.xml`)
   - HTML Report (folder `coverage/html`)

Dokumen ini bertujuan untuk memberikan gambaran jelas mengenai bagaimana hasil pengujian dapat diakses, dibaca, dan digunakan sebagai bukti bahwa fitur utama aplikasi berjalan baik sebelum proses deployment ke staging maupun production.

---

## 1. Tujuan Pengujian pada CI/CD Project

Dalam praktik DevOps, testing merupakan bagian penting dari Continuous Integration (CI). Tujuan utama testing di pipeline ini adalah:

- Memastikan fitur dan logic aplikasi Laravel tidak error setelah ada perubahan kode (push/commit)
- Mencegah deployment aplikasi yang memiliki bug atau error fatal
- Memvalidasi integrasi database saat migrasi dan seeding berjalan
- Menjadi bukti bahwa sistem sudah memenuhi standar kualitas minimum sebelum dipublish
- Mendukung proses quality assurance sebelum tahap staging dan production

Testing dilakukan secara otomatis agar konsisten dan mengurangi human error. Dengan demikian, setiap perubahan kode akan langsung diuji tanpa harus dijalankan manual.

---

## 2. Tools dan Komponen yang Digunakan

Pada project ini, testing berjalan di lingkungan container (Docker) agar environment CI lebih konsisten dengan server deployment. Tools dan komponen yang digunakan antara lain:

- **Jenkins Pipeline** sebagai automation engine
- **Docker Compose CI** (`docker-compose.ci.yml`)
- **Laravel Artisan Test** (`php artisan test`)
- **PostgreSQL** sebagai database (testing dan staging)
- **Xdebug Mode Coverage** untuk menghitung coverage
- **JUnit XML** untuk menghasilkan hasil testing yang dapat dibaca Jenkins
- **HTML Coverage Report** untuk menampilkan detail coverage dalam bentuk web

---

## 3. Tahapan Test dalam Jenkins Pipeline

Berikut tahapan utama dalam pipeline CI terkait testing:

### A. Build and Run Containers (CI)
Sebelum test dijalankan, pipeline akan membangun dan menyalakan container CI:

- Container `app` (Laravel)
- Container `db` (PostgreSQL)

Tujuannya agar testing berjalan dalam environment yang sama setiap kali build.

### B. Wait DB Ready (CI)
Karena database membutuhkan waktu untuk startup, pipeline melakukan pengecekan readiness database menggunakan:

- `pg_isready`

Ini mencegah test dijalankan saat database belum siap.

### C. Database Migration & Seeder (Testing)
Agar test berjalan di kondisi database bersih, pipeline menjalankan:

- `php artisan migrate:fresh --env=testing --force`
- `php artisan db:seed --env=testing --class=UserSeeder --force`

Langkah ini penting agar test dapat mengakses tabel, data, dan struktur yang valid.

### D. Unit Test + Coverage (CI)
Testing dijalankan menggunakan Laravel test runner:

- `php artisan test --env=testing`

Pipeline juga menghasilkan laporan:

- JUnit report: `storage/test-results/junit.xml`
- Coverage clover: `storage/coverage/clover.xml`
- Coverage HTML: `storage/coverage/html`

Karena project ini menggunakan coverage, pipeline mengaktifkan:

- `XDEBUG_MODE=coverage`

---

## 4. Hasil Testing yang Dihasilkan

### A. Test Result (JUnit XML)
JUnit report berformat XML digunakan agar Jenkins dapat menampilkan:

- jumlah test yang berhasil
- jumlah test yang gagal
- durasi test
- detail error bila ada failure

File hasil test disimpan di container app, lalu pipeline menyalin file tersebut ke workspace Jenkins agar dapat dipublish.

Lokasi file:
- container: `/var/www/storage/test-results/junit.xml`
- workspace Jenkins: `test-results/junit.xml`

Jenkins kemudian membaca file ini dengan perintah:
- `junit 'test-results/junit.xml'`

Dengan begitu, halaman Jenkins build akan menampilkan section **Test Result** secara otomatis.

### B. Coverage Report (HTML + Clover)
Coverage report menunjukkan seberapa banyak kode aplikasi yang tercakup oleh test. Coverage report dibuat dalam dua format:

1. **Clover XML** (`coverage/clover.xml`)
   - digunakan untuk integrasi dengan SonarQube
   - membantu analisis kualitas kode berbasis coverage

2. **HTML Coverage Report**
   - dapat dibuka dalam bentuk tampilan web (lebih mudah dipahami)
   - menunjukkan file mana yang sudah teruji dan yang belum teruji

File coverage diambil dari container menggunakan `docker cp`, lalu disimpan ke folder `coverage/` pada workspace Jenkins.

Untuk menampilkan HTML report di Jenkins, pipeline menggunakan `publishHTML()` sehingga di build Jenkins akan muncul menu:
- **Coverage Report**

---

## 5. Pengelolaan Artefak Testing

Agar hasil test tidak hilang setelah build selesai, pipeline melakukan:

- `archiveArtifacts artifacts: 'coverage/**, test-results/**', fingerprint: true`

Fungsi ini akan menyimpan artefak penting seperti:
- hasil JUnit XML test
- hasil coverage HTML
- clover.xml

Dengan archive artifacts, dosen maupun anggota tim dapat membuktikan bahwa pipeline benar-benar menjalankan test dan menghasilkan laporan.

---

## 6. Kesimpulan

Pada project Laravel Sembako (China-toko) ini, sistem testing sudah terintegrasi dalam Jenkins Pipeline dan berjalan otomatis setiap pipeline dijalankan. Hasil testing tersedia dalam bentuk:

- **JUnit Report** yang dapat dibaca Jenkins
- **Coverage Report** untuk mengukur kualitas test
- **Artifacts** sebagai bukti hasil testing

Dengan implementasi ini, project sudah memenuhi praktik DevOps dasar pada bagian Continuous Integration (CI), karena setiap perubahan kode akan diverifikasi melalui testing otomatis sebelum tahap deployment ke staging dan production dijalankan.
