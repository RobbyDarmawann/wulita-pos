# Runbook Deployment Produksi ke Azure VM — Wulita POS

Panduan ini adalah **satu jalur linear tanpa percabangan** yang dijalankan langsung oleh developer untuk menerbitkan **Sistem Informasi Penjualan (Kasir/POS) UMKM Wulita Handmade** ke server produksi Azure Virtual Machine sampai aplikasi hidup di atas HTTPS.

> **Aturan Keselamatan Wajib (`P10`, `K7`, `K18`):**
> - Seluruh nama pengguna database, kata sandi database, dan kata sandi pemilik produksi dibuat langsung di server dan **tidak boleh ditulis** di berkas repositori, log, percakapan, ataupun laporan.
> - **Dilarang keras** menjalankan `migrate:fresh`, `migrate:refresh`, `db:wipe`, `StafSeeder`, `DemoSeeder`, atau `DemoOperationalSeeder` di server produksi.

---

## Langkah 1 — Buat Virtual Machine di Portal Azure

1. Masuk ke **Azure Portal** (`https://portal.azure.com`) -> buka **Virtual machines** -> klik **Create** -> **Azure virtual machine**.
2. Isi konfigurasi VM berikut:
   - **Image:** `Ubuntu Server 24.04 LTS - x64 Gen2`
   - **Size:** `Standard_B1s` (`1 vCPU, 1 GiB memory`)
   - **Authentication type:** `SSH public key` (username misalnya `azureuser`, simpan berkas `.pem` di komputer lokal)
   - **OS disk type:** `Standard SSD (locally-redundant storage)`
   - **Public inbound ports:** pilih `Allow selected ports` dan centang **`SSH (22)`**, **`HTTP (80)`**, serta **`HTTPS (443)`**.
3. Klik **Review + create** -> **Create**, unduh kunci privat SSH bila diminta, lalu buka halaman *Overview* VM sesudah status *Deployment is complete*.
4. Catat alamat **Public IP address** (`<IP_PUBLIK_VM>`). Buka sumber daya IP publik tersebut -> menu **Configuration** -> isi **DNS name label** unik (misalnya `wulita-pos`) lalu klik **Save** sehingga terbentuk nama host publik `<HOST_PUBLIK>` (misalnya `wulita-pos.<region>.cloudapp.azure.com`, atau arahkan *A record* domain milik toko ke `<IP_PUBLIK_VM>`).

---

## Langkah 2 — SSH ke VM, Aktifkan Swap, dan Pasang Paket Server

1. Dari terminal komputer lokal, atur izin kunci dan masuk ke VM:
   ```bash
   chmod 400 ~/Downloads/<NAMA_KUNCI>.pem
   ssh -i ~/Downloads/<NAMA_KUNCI>.pem azureuser@<IP_PUBLIK_VM>
   ```
2. Aktifkan berkas swap `2 GiB` agar ukuran `B1s` (`1 GiB` RAM) stabil saat menjalankan MySQL 8, Composer, dan Vite:
   ```bash
   sudo fallocate -l 2G /swapfile
   sudo chmod 600 /swapfile
   sudo mkswap /swapfile
   sudo swapon /swapfile
   echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
   ```
3. Pasang **Nginx**, **MySQL 8**, **PHP 8.4** beserta seluruh ekstensi wajib Laravel (`mbstring`, `xml`, `curl`, `zip`, `mysql`, `gd`, `intl`, `bcmath`), **Composer**, **Node.js 22 LTS**, dan **Certbot untuk Nginx**:
   ```bash
   sudo apt update && sudo apt upgrade -y
   sudo apt install -y software-properties-common ca-certificates curl gnupg git unzip
   sudo add-apt-repository -y ppa:ondrej/php
   curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
   sudo apt install -y nginx mysql-server nodejs certbot python3-certbot-nginx \
       php8.4-fpm php8.4-cli php8.4-common php8.4-mbstring php8.4-xml \
       php8.4-curl php8.4-zip php8.4-mysql php8.4-gd php8.4-intl php8.4-bcmath
   curl -sS https://getcomposer.org/installer | sudo php -- --install-dir=/usr/local/bin --filename=composer
   ```
4. Sesuaikan batas ukuran unggahan PHP-FPM agar foto produk/kategori `<= 2 MB` (`K11`) tidak terpotong batas bawaan `2M`:
   ```bash
   sudo sed -i 's/^upload_max_filesize = .*/upload_max_filesize = 4M/' /etc/php/8.4/fpm/php.ini
   sudo sed -i 's/^post_max_size = .*/post_max_size = 8M/' /etc/php/8.4/fpm/php.ini
   sudo systemctl restart php8.4-fpm
   sudo systemctl enable --now nginx mysql php8.4-fpm
   ```
5. Verifikasi versi layanan yang terpasang:
   ```bash
   php -v && composer --version && node -v && npm -v && sudo mysql --version
   ```

---

## Langkah 3 — Buat Database dan Pengguna MySQL Khusus Produksi

1. Masuk ke konsol MySQL sebagai `root` sistem:
   ```bash
   sudo mysql
   ```
2. Di dalam prompt `mysql>`, buat database dan akun pengguna khusus produksi (ganti `<DB_PROD>`, `<USER_DB_PROD>`, dan ketik kata sandi acak yang kuat langsung di server tanpa menyimpannya di berkas dokumentasi mana pun):
   ```sql
   CREATE DATABASE <DB_PROD> CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER '<USER_DB_PROD>'@'localhost' IDENTIFIED BY '<SANDI_DB_KUAT_DI_SERVER>';
   GRANT ALL PRIVILEGES ON <DB_PROD>.* TO '<USER_DB_PROD>'@'localhost';
   FLUSH PRIVILEGES;
   EXIT;
   ```

---

## Langkah 4 — Kloning Proyek dan Isi `.env` Produksi

1. Siapkan direktori `/var/www/wulita-pos` dan kloning repositori GitHub proyek:
   ```bash
   sudo mkdir -p /var/www/wulita-pos
   sudo chown -R $USER:$USER /var/www/wulita-pos
   git clone <URL_REPO_GITHUB_WULITA_POS> /var/www/wulita-pos
   cd /var/www/wulita-pos
   ```
2. Salin `.env.example` menjadi `.env` dan batasi izin bacanya:
   ```bash
   cp .env.example .env
   chmod 640 .env
   sudo chgrp www-data .env
   nano .env
   ```
3. Di dalam `nano .env`, pastikan nilai produksi berikut terisi dengan benar:
   ```dotenv
   APP_NAME="Wulita POS"
   APP_ENV=production
   APP_KEY=
   APP_DEBUG=false
   APP_URL=https://<HOST_PUBLIK>

   APP_LOCALE=id
   APP_FALLBACK_LOCALE=id
   APP_FAKER_LOCALE=id_ID

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=<DB_PROD>
   DB_USERNAME=<USER_DB_PROD>
   DB_PASSWORD=<SANDI_DB_KUAT_DI_SERVER>

   SESSION_DRIVER=database
   SESSION_LIFETIME=120
   SESSION_SECURE_COOKIE=false
   SESSION_HTTP_ONLY=true
   ```
   > **Catatan Urutan Wajib (`K18`):** Biarkan `SESSION_HTTP_ONLY=true` aktif sejak awal, tetapi setel **`SESSION_SECURE_COOKIE=false` sementara** pada langkah ini agar login tidak terkunci sebelum sertifikat TLS terpasang. Ubah menjadi **`SESSION_SECURE_COOKIE=true` pada Langkah 8** segera sesudah HTTPS hidup.

---

## Langkah 5 — Pasang Dependensi, Build Aset, Izin Tulis, dan Migrasi Aman (`P10`)

1. Jalankan instalasi paket produksi, build Vite, pembangkitan `APP_KEY`, dan pembuatan tautan penyimpanan publik:
   ```bash
   cd /var/www/wulita-pos
   composer install --no-dev --optimize-autoloader
   npm ci
   npm run build
   php artisan key:generate --force
   php artisan storage:link
   ```
2. Berikan hak akses tulis pada `storage/` dan `bootstrap/cache/` untuk user web server (`www-data`):
   ```bash
   sudo chown -R $USER:www-data /var/www/wulita-pos/storage /var/www/wulita-pos/bootstrap/cache
   sudo chmod -R ug+rwx /var/www/wulita-pos/storage /var/www/wulita-pos/bootstrap/cache
   ```
3. Buat direktori cadangan database dan rekam cadangan awal sebelum migrasi dijalankan (`P10`):
   ```bash
   mkdir -p ~/backups
   chmod 700 ~/backups
   mysqldump --no-tablespaces --single-transaction -u <USER_DB_PROD> -p <DB_PROD> > ~/backups/pra-migrasi-$(date +%F-%H%M).sql
   ```
4. Jalankan migrasi skema produksi secara non-destruktif (**bukan** `migrate:fresh` atau `migrate:refresh`):
   ```bash
   php artisan migrate --force
   ```

---

## Langkah 6 — Buat Akun Pemilik Produksi via `php artisan tinker` (`K7`)

> **Penting:** Jangan menjalankan `php artisan db:seed` (`StafSeeder`, `DemoSeeder`, dan `DemoOperationalSeeder` terkunci hanya untuk `APP_ENV=local` dan otomatis menolak berjalan di produksi).

1. Buka konsol interaktif Tinker di server:
   ```bash
   cd /var/www/wulita-pos
   php artisan tinker
   ```
2. Di dalam prompt Tinker, buat akun pemilik produksi dengan membaca kata sandi secara interaktif dari terminal (kata sandi dipilih sendiri oleh developer di server dan tidak tersimpan di berkas mana pun):
   ```php
   $sandi = readline('Masukkan kata sandi kuat pemilik: ');
   $owner = new \App\Models\User();
   $owner->forceFill([
       'name' => 'Pemilik Wulita Handmade',
       'username' => '<USERNAME_PEMILIK_PRODUKSI>',
       'email' => '<EMAIL_PEMILIK_PRODUKSI>',
       'password' => $sandi,
       'role' => \App\Enums\Role::Pemilik,
       'is_active' => true,
   ])->save();
   unset($sandi);
   exit
   ```

---

## Langkah 7 — Konfigurasi Nginx dan Muat Ulang Web Server

1. Buat berkas konfigurasi blok server Nginx `/etc/nginx/sites-available/wulita-pos`:
   ```bash
   sudo tee /etc/nginx/sites-available/wulita-pos > /dev/null <<'EOF'
   server {
       listen 80;
       listen [::]:80;
       server_name <HOST_PUBLIK>;
       root /var/www/wulita-pos/public;

       add_header X-Frame-Options "SAMEORIGIN";
       add_header X-Content-Type-Options "nosniff";

       index index.php;
       charset utf-8;
       client_max_body_size 4M;

       gzip on;
       gzip_types text/css application/javascript application/json image/svg+xml;
       gzip_min_length 256;

       location /build/ {
           expires 1y;
           add_header Cache-Control "public, immutable";
           try_files $uri =404;
       }

       location / {
           try_files $uri $uri/ /index.php?$query_string;
       }

       location = /favicon.ico { access_log off; log_not_found off; }
       location = /robots.txt  { access_log off; log_not_found off; }

       error_page 404 /index.php;

       location ~ ^/index\.php(/|$) {
           fastcgi_pass unix:/run/php/php8.4-fpm.sock;
           fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
           include fastcgi_params;
           fastcgi_hide_header X-Powered-By;
       }

       location ~ /\.(?!well-known).* {
           deny all;
       }
   }
   EOF
   ```
2. Ganti placeholder `<HOST_PUBLIK>` dengan nama host sebenarnya, aktifkan situs, uji sintaks Nginx, dan muat ulang layanan:
   ```bash
   sudo sed -i 's/<HOST_PUBLIK>/NAMA_HOST_SEBENARNYA/g' /etc/nginx/sites-available/wulita-pos
   sudo ln -sf /etc/nginx/sites-available/wulita-pos /etc/nginx/sites-enabled/wulita-pos
   sudo rm -f /etc/nginx/sites-enabled/default
   sudo nginx -t
   sudo systemctl reload nginx
   ```

---

## Langkah 8 — Aktifkan HTTPS (Certbot) dan Kunci Cookie Sesi Produksi (`K18`)

1. Jalankan Certbot untuk menerbitkan sertifikat TLS Let's Encrypt sekaligus mengaktifkan pengalihan otomatis HTTP ke HTTPS:
   ```bash
   sudo certbot --nginx -d <HOST_PUBLIK> --redirect
   ```
2. **Sesudah HTTPS berhasil aktif**, ubah `SESSION_SECURE_COOKIE=true` di `.env` dan bangun cache konfigurasi Laravel:
   ```bash
   cd /var/www/wulita-pos
   sed -i 's/^SESSION_SECURE_COOKIE=.*/SESSION_SECURE_COOKIE=true/' .env
   php artisan optimize:clear
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

---

## Langkah 9 — Daftar Verifikasi Akhir di Server Produksi

Lakukan keenam pemeriksaan berikut secara berurutan sebelum menyatakan rilis selesai:

1. **Halaman awal publik (`/`):** Buka `https://<HOST_PUBLIK>/` di peramban -> halaman katalog publik tampil rapi dengan gembok HTTPS aktif (dan `http://<HOST_PUBLIK>/` otomatis dialihkan ke `https://`).
2. **Login pemilik produksi (`/login`):** Masuk memakai `<USERNAME_PEMILIK_PRODUKSI>` dan kata sandi yang dibuat pada Langkah 6 -> berhasil masuk ke `/pemilik` serta cookie sesi di DevTools bertanda `Secure` dan `HttpOnly`.
3. **Dashboard & grafik (`/pemilik`):** Pastikan keempat kartu ringkasan dan grafik batang `"Omzet 7 Hari Terakhir"` tampil wajar tanpa galat konsol (label sumbu Y menampilkan nominal Rupiah utuh, bukan `"Rp1"` berulang).
4. **Ekspor laporan Excel (`/pemilik/laporan`):** Klik tombol **Ekspor ke Excel** -> berkas `.xlsx` terunduh valid dan dapat dibuka dengan tabel bergaris ber-header amber `#B45309`.
5. **Halaman galat berbahasa Indonesia (`404`):** Buka `https://<HOST_PUBLIK>/halaman-tidak-ada` -> tampil halaman `404` kustom berbahasa Indonesia tanpa membocorkan jejak stack, kueri SQL, atau path server (`K14`).
6. **Ketiadaan akun demo di produksi (`K7`):** Pastikan tidak ada satu pun akun staf demo maupun member demo yang terdaftar dengan menjalankan:
   ```bash
   cd /var/www/wulita-pos
   php artisan tinker --execute="echo 'Staf demo: ' . \App\Models\User::whereIn('username', ['kasir1', 'kasir2'])->count() . PHP_EOL . 'Member demo: ' . \App\Models\Member::whereIn('phone', ['081200000001', '081200000002', '081200000003'])->count() . PHP_EOL;"
   ```
   Hasil keduanya wajib mencetak **`0`**, dan percobaan login dengan kredensial demo lokal pada `/login` wajib ditolak.

---

## Langkah 10 — Catatan Prosedur Rollback Aman (`P10`)

Apabila pembaruan rilis berikutnya mengalami kendala di server produksi, jalankan urutan pemulihan berikut:

1. Aktifkan mode pemeliharaan agar tidak ada transaksi setengah jalan:
   ```bash
   cd /var/www/wulita-pos
   php artisan down
   ```
2. Rekam cadangan darurat kondisi database saat itu sebelum melakukan perubahan balik:
   ```bash
   mysqldump --no-tablespaces --single-transaction -u <USER_DB_PROD> -p <DB_PROD> > ~/backups/darurat-sebelum-rollback-$(date +%F-%H%M).sql
   ```
3. Bila rilis gagal akibat migrasi baru dan belum ada data produksi pada skema baru tersebut, batalkan satu langkah migrasi terakhir:
   ```bash
   php artisan migrate:rollback --step=1 --force
   ```
   *(Jaring pengaman terakhir: bila skema/data sudah terlanjur terdampak, pulihkan berkas cadangan pra-rilis melalui `mysql -u <USER_DB_PROD> -p <DB_PROD> < ~/backups/<BERKAS_CADANGAN_PRA_RILIS>.sql`.)*
4. Kembalikan kode aplikasi ke commit stabil sebelumnya, pasang ulang dependensi yang cocok, bangun aset, dan segarkan cache:
   ```bash
   git log -5 --oneline
   git checkout <COMMIT_STABIL_SEBELUMNYA>
   composer install --no-dev --optimize-autoloader
   npm ci
   npm run build
   php artisan optimize:clear
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
5. Buka kembali akses aplikasi dan jalankan ulang verifikasi Langkah 9:
   ```bash
   php artisan up
   ```
