# Deploy SKRIPSWEET ke Render

Proyek ini sudah disiapkan untuk deploy ke Render memakai Docker.

## Yang dipakai

- Web service: Docker runtime
- Database: Render PostgreSQL
- Build frontend: Vite
- Backend: Laravel 13 + PHP 8.3
- Python: untuk prediksi model lokal dan proses batch lokal

## Langkah deploy

1. Push proyek ini ke GitHub.
2. Buka Render.
3. Pilih **New +** lalu **Blueprint**.
4. Hubungkan repository GitHub Anda.
5. Render akan membaca file [render.yaml](./render.yaml).
6. Tunggu sampai Render membuat:
   - web service `skripsweet-web`
   - database `skripsweet-db`
7. Setelah service jadi, buka menu environment web service dan isi:
   - `APP_URL` = URL aplikasi Render Anda, misalnya `https://skripsweet-web.onrender.com`
8. Deploy ulang jika perlu.

## Catatan penting

- `APP_KEY` dan `COLAB_SHARED_TOKEN` akan digenerate otomatis oleh Render.
- Koneksi database akan memakai `DATABASE_URL` dari Render PostgreSQL.
- Startup script otomatis menjalankan migrasi dengan `php artisan migrate --force`.
- Fitur `Proses dengan Model Lokal` tetap bisa berjalan karena image Docker ini memasang Python dan dependency `scikit-learn`.
- Folder `storage` di Render bersifat ephemeral. Untuk demo ini masih cukup, tetapi file yang Anda upload tidak dirancang untuk penyimpanan permanen jangka panjang.

## Variabel environment yang penting

- `APP_URL`
- `APP_KEY`
- `APP_ENV=production`
- `APP_DEBUG=false`
- `DB_CONNECTION=pgsql`
- `DATABASE_URL` (otomatis dari Render)
- `COLAB_SHARED_TOKEN`
- `PYTHON_BIN=python3`

## Nilai notebook setelah deploy

Jika nanti aplikasi sudah hidup di Render, isi notebook seperti ini:

```python
BASE_URL = 'https://nama-app-anda.onrender.com'
COLAB_TOKEN = 'nilai-COLAB_SHARED_TOKEN-dari-Render'
BATCH_ID = 17
```

## Jika deploy gagal

Cek log Render untuk:

- kegagalan install dependency Python
- migrasi database
- APP_URL belum diisi
- file model belum ikut ter-push ke repository
