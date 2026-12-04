# Memperbaiki gambar produk, kategori, dan profil

## Penyebab

Gambar disimpan di `storage/app/public`, lalu diakses browser melalui `public/storage`.
Folder `public/storage` adalah symbolic link (symlink) yang sebelumnya menunjuk ke
folder proyek lama yang sudah tidak ada:

```text
public/storage -> /home/gshark/Projects/server/ai-laravel-web/laravel-ecommerce-mobile-gem/storage/app/public
```

File gambar di proyek ini masih ada; tautan publiknya yang salah.

## Solusi

Dari root proyek Laravel, buat ulang symlink agar menunjuk ke storage proyek saat ini:

```bash
php artisan storage:link --force --no-interaction
```

Target yang benar:

```text
public/storage -> storage/app/public
```

## Verifikasi

Pastikan symlink menunjuk ke folder storage proyek ini:

```bash
ls -l public/storage
readlink -f public/storage
```

Gambar dapat diuji dengan membuka URL seperti:

```text
http://localhost:8000/storage/products/nama-file.webp
```

Respons `200` berarti gambar berhasil disajikan. Jika gambar tertentu tetap tidak muncul,
pastikan file tersebut memang ada di `storage/app/public` dan nama file pada database cocok.
