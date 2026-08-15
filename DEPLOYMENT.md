# Panduan Deployment MAXPORT

> **Maximize Your Export, Minimize The Risk**

Stack: Laravel 13 · PHP 8.4 · MySQL 8.4 · Tailwind CSS 3 (Vite) · nginx + php-fpm.

| Skenario                             | Status         | Bagian |
| ------------------------------------ | -------------- | ------ |
| Lokal tanpa Docker                   | pengembangan   | §3     |
| Docker lokal / staging               | pengembangan   | §4     |
| **VPS + Traefik**                    | **plan utama** | §5     |
| **Railway**                          | **plan B**     | §6     |

---

## 1. Arsitektur Container

Satu image, beberapa peran. Peran dipilih lewat argumen `command`:

| Perintah    | Fungsi                                                             |
| ----------- | ------------------------------------------------------------------ |
| `web`       | nginx + php-fpm (supervisord), melayani HTTP di `$PORT` (default 8080) |
| `worker`    | `php artisan queue:work`                                            |
| `scheduler` | `php artisan schedule:work`                                         |
| `setup`     | Tunggu DB → migrasi → `storage:link` → cache config/route/view      |
| `artisan …` | Menjalankan perintah artisan apa pun                                |

Pada Docker Compose, `setup` berjalan sekali sampai selesai; `app`, `worker`,
dan `scheduler` menunggunya lewat `depends_on: service_completed_successfully`.
Pada Railway tidak ada service `setup` terpisah, jadi migrasi dijalankan saat
start dengan `RUN_MIGRATIONS_ON_START=true`.

Build image bertahap:

```
node:22-alpine      →  npm ci + vite build        (public/build)
composer:2          →  composer install --no-dev  (vendor)
php:8.4-fpm-alpine  →  runtime: nginx + php-fpm + supervisord
```

`.env` **tidak** ikut masuk ke image. Konfigurasi disuntikkan lewat environment
saat container dijalankan, dan `config:cache` dibangun ulang tiap kali start.

---

## 2. Variabel Wajib

Di lingkungan mana pun, minimal ini harus terisi:

| Variabel                              | Catatan                                              |
| ------------------------------------- | ---------------------------------------------------- |
| `APP_KEY`                             | Container **menolak start** tanpa ini                |
| `APP_URL`                             | Harus `https://…` di produksi                        |
| `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Koneksi MySQL                       |
| `APP_ENV=production`, `APP_DEBUG=false` | Default image, jangan diubah di produksi           |

Membuat `APP_KEY`:

```bash
php artisan key:generate --show
# atau, tanpa PHP lokal:
docker run --rm maxport-app artisan key:generate --show
```

---

## 3. Menjalankan Lokal (tanpa Docker)

Prasyarat: PHP ≥ 8.3 (ekstensi `pdo_mysql`, `mbstring`, `fileinfo`, `zip`, `curl`,
`openssl`, `bcmath`), Composer, Node 20+, MySQL 8.

```bash
composer install
npm install

cp .env.example .env
php artisan key:generate

mysql -u root -p -e "CREATE DATABASE maxport_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate

npm run dev          # terminal 1
php artisan serve    # terminal 2  → http://localhost:8000
```

Test: `php artisan test` (memakai SQLite in-memory, jadi `pdo_sqlite` perlu aktif).

---

## 4. Docker — Lokal / Staging

```bash
cp .env.docker.example .env.docker
docker compose run --rm --entrypoint php app artisan key:generate --show   # tempel ke .env.docker
docker compose up -d --build
docker compose logs -f app
```

Aplikasi tersedia di `http://localhost:8080` (ubah lewat `APP_PORT`).

```bash
docker compose exec app php artisan migrate:status
docker compose run --rm app artisan tinker
docker compose down       # hentikan
docker compose down -v    # hentikan + hapus volume database
```

---

## 5. Plan A — VPS + Traefik

Rencana produksi utama. Spesifikasi minimum: 2 vCPU, 2 GB RAM, 20 GB disk,
Ubuntu 22.04/24.04.

### 5.1 Menyiapkan Server

```bash
# Docker Engine + Compose plugin
curl -fsSL https://get.docker.com | sh
sudo usermod -aG docker "$USER" && newgrp docker

# Firewall — hanya SSH dan HTTP/HTTPS
sudo ufw allow OpenSSH
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw enable
```

Arahkan DNS `A` (dan `AAAA` bila ada IPv6) untuk domain Anda ke IP server,
lalu pastikan sudah propagasi: `dig +short maxport.example.com`.

### 5.2 Menjalankan Traefik (sekali per server)

Stack referensi tersedia di [deploy/traefik/docker-compose.yml](deploy/traefik/docker-compose.yml):

```bash
docker network create traefik-network

cd deploy/traefik
mkdir -p letsencrypt && touch letsencrypt/acme.json && chmod 600 letsencrypt/acme.json
ACME_EMAIL=you@example.com docker compose up -d
docker compose logs -f traefik
```

Stack ini sudah mengaktifkan redirect global HTTP → HTTPS pada entrypoint `web`,
dan certresolver ACME bernama `letsencrypt`.

> Sudah punya Traefik sendiri? Lewati langkah ini, dan sesuaikan
> `TRAEFIK_NETWORK`, `TRAEFIK_ENTRYPOINTS`, `TRAEFIK_CERT_RESOLVER` di
> `.env.production`. Kalau Traefik Anda **tidak** melakukan redirect global,
> aktifkan router HTTP yang dikomentari di `docker-compose.prod.yml`.

### 5.3 Deploy MAXPORT

```bash
sudo mkdir -p /opt/maxport && sudo chown "$USER" /opt/maxport
git clone <repo-url> /opt/maxport && cd /opt/maxport

cp .env.production.example .env.production
chmod 600 .env.production
```

Isi di `.env.production`:

| Variabel                                   | Contoh                          |
| ------------------------------------------ | ------------------------------- |
| `APP_KEY`                                  | hasil `key:generate --show`     |
| `APP_URL`                                  | `https://maxport.example.com`   |
| `APP_DOMAIN`                               | `maxport.example.com`           |
| `DB_PASSWORD`, `MYSQL_ROOT_PASSWORD`       | password kuat, bukan default    |
| `SESSION_DOMAIN`                           | `.example.com`                  |
| `SESSION_SECURE_COOKIE`                    | `true`                          |

Lalu jalankan:

```bash
docker compose -f docker-compose.prod.yml up -d --build
docker compose -f docker-compose.prod.yml logs -f setup app
```

### 5.4 Verifikasi

```bash
# Health check dari dalam container
docker compose -f docker-compose.prod.yml exec app curl -fsS http://127.0.0.1:8080/up

# Dari luar — harus 200 dan sertifikat valid
curl -I https://maxport.example.com

# HTTP harus redirect 301 ke HTTPS
curl -I http://maxport.example.com
```

### 5.5 Label Traefik yang Dipakai

Pada service `app` di `docker-compose.prod.yml`:

* `maxport-app` — router HTTPS pada entrypoint `websecure`, TLS via certresolver.
* `maxport-secure-headers` — HSTS, `nosniff`, `frameDeny`, referrer policy.
* `traefik.http.services.maxport-app.loadbalancer.server.port: "8080"` — port
  **internal** container. Compose produksi tidak mempublikasikan port apa pun ke host.

Laravel mempercayai header `X-Forwarded-*` lewat `trustProxies` di
[bootstrap/app.php](bootstrap/app.php) sehingga URL yang dihasilkan tetap `https`.
Perketat dengan `TRUSTED_PROXIES=<subnet-docker>` bila tidak ingin memakai `*`.

### 5.6 Update Versi

```bash
cd /opt/maxport
git pull
docker compose -f docker-compose.prod.yml up -d --build
```

`setup` otomatis menjalankan migrasi dan membangun ulang cache sebelum `app`
versi baru dijalankan.

Rollback:

```bash
git checkout <commit-sebelumnya>
docker compose -f docker-compose.prod.yml up -d --build
```

> Migrasi tidak ikut di-rollback. Untuk turun versi skema:
> `docker compose -f docker-compose.prod.yml run --rm app artisan migrate:rollback --step=1`

### 5.7 Backup Database

```bash
# Backup
docker compose -f docker-compose.prod.yml exec -T mysql \
    mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" --single-transaction maxport_db \
    | gzip > backup-$(date +%F).sql.gz

# Restore
gunzip < backup-2026-08-15.sql.gz | docker compose -f docker-compose.prod.yml exec -T mysql \
    mysql -u root -p"$MYSQL_ROOT_PASSWORD" maxport_db
```

Otomatiskan lewat cron:

```bash
0 2 * * * cd /opt/maxport && docker compose -f docker-compose.prod.yml exec -T mysql mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" --single-transaction maxport_db | gzip > /opt/backups/maxport-$(date +\%F).sql.gz
```

### 5.8 MySQL di Luar Stack

Kalau database dikelola stack lain: hapus service `mysql` dari
`docker-compose.prod.yml`, set `DB_HOST` ke host database di `.env.production`,
hapus baris `environment: DB_HOST: mysql` pada service `app`/`worker`/`scheduler`/`setup`,
lalu gabungkan ke network database tersebut:

```yaml
networks:
  internal:
    external: true
    name: ${EXTERNAL_DB_NETWORK:-mysql-stack_default}
```

---

## 6. Plan B — Railway

Dipakai bila VPS belum siap atau untuk demo cepat. Railway membangun dari
`Dockerfile` yang sama, jadi tidak ada image terpisah yang perlu dirawat.

Berkas konfigurasi: [railway.json](railway.json) (service web) dan
[railway.worker.json](railway.worker.json) (service worker, opsional).

### 6.1 Menyiapkan Project

1. Buat project baru di Railway, pilih **Deploy from GitHub repo**.
2. Railway membaca `railway.json` → builder `DOCKERFILE`, start command `web`,
   healthcheck `/up`.
3. Tambahkan **MySQL** dari menu *+ New → Database → MySQL*.

### 6.2 Variabel Environment

Pada service web, isi variabel berikut. Nilai database memakai *variable
reference* Railway agar otomatis mengikuti service MySQL:

```
APP_NAME=MAXPORT
APP_ENV=production
APP_KEY=base64:…            # hasil `php artisan key:generate --show`
APP_DEBUG=false
APP_URL=https://${{RAILWAY_PUBLIC_DOMAIN}}

APP_LOCALE=id
APP_FALLBACK_LOCALE=en

DB_CONNECTION=mysql
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_DATABASE=${{MySQL.MYSQLDATABASE}}
DB_USERNAME=${{MySQL.MYSQLUSER}}
DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=warning

TRUSTED_PROXIES=*
RUN_MIGRATIONS_ON_START=true
```

Catatan penting:

* **`RUN_MIGRATIONS_ON_START=true`** — Railway tidak punya service `setup`
  terpisah, jadi migrasi dijalankan saat container start.
* **`PORT`** diisi Railway secara otomatis; entrypoint menyesuaikan port
  nginx dari variabel itu. Jangan set manual.
* **`SESSION_DOMAIN` dikosongkan** pada domain `*.up.railway.app`.

### 6.3 Deploy

```bash
npm i -g @railway/cli
railway login
railway link
railway up
railway logs
```

Atau cukup `git push` bila repo sudah tersambung — Railway build otomatis.

Setelah deploy, buka **Settings → Networking → Generate Domain**, lalu perbarui
`APP_URL` bila memakai custom domain.

### 6.4 Worker (opsional)

Antrean baru diperlukan kalau ada job berat (mis. analisis dokumen). Bila belum,
service web saja sudah cukup.

1. *+ New → GitHub Repo* (repo yang sama) → beri nama `maxport-worker`.
2. **Settings → Config-as-code**: isi `railway.worker.json`.
3. Salin variabel environment dari service web, kecuali
   `RUN_MIGRATIONS_ON_START` (biarkan `false`/kosong agar migrasi tidak
   berjalan dua kali).

### 6.5 Batasan Railway

* Filesystem container **ephemeral** — file di `storage/app` hilang tiap
  redeploy. Pakai Railway Volume (mount ke `/app/storage/app`) atau S3
  bila nanti ada unggahan dokumen.
* Biaya mengikuti pemakaian; database MySQL Railway tidak punya backup otomatis
  di paket dasar — jadwalkan `mysqldump` sendiri.
* Untuk produksi jangka panjang, tetap pindah ke VPS (§5).

---

## 7. Login Google (opsional)

Tombol "Google" pada halaman login/daftar **hanya muncul** kalau
`GOOGLE_CLIENT_ID` terisi.

1. Buat OAuth Client ID (tipe *Web application*) di Google Cloud Console.
2. Authorized redirect URI: `https://<domain-anda>/auth/google/callback`
3. Isi `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`.
4. Restart service.

Akun yang dibuat lewat Google tidak punya kata sandi lokal; halaman pengaturan
mengarahkan pengguna ke alur "Lupa kata sandi" untuk membuatnya.

---

## 8. Troubleshooting

| Gejala                                       | Penyebab & solusi                                                                                    |
| -------------------------------------------- | ---------------------------------------------------------------------------------------------------- |
| `FATAL: APP_KEY belum diisi`                 | Generate lalu isi `APP_KEY`.                                                                           |
| `FATAL: database tidak merespons`            | Service MySQL belum sehat atau `DB_HOST` salah. Cek log MySQL.                                         |
| Traefik 404                                  | `APP_DOMAIN` tidak cocok, atau container tidak di network Traefik. Cek `traefik.docker.network`.        |
| Sertifikat TLS tidak terbit                  | DNS belum mengarah ke server, port 80 tertutup, atau nama certresolver salah.                           |
| Halaman tampil tanpa CSS                     | Stage `assets` gagal build. Pastikan `public/build/manifest.json` ada di image.                          |
| Redirect loop / URL jadi `http://`           | Header proxy tidak dipercaya. Cek `TRUSTED_PROXIES` dan `APP_URL` (`https://`).                          |
| `419 Page Expired` setelah login             | `SESSION_DOMAIN` salah, atau `SESSION_SECURE_COOKIE=true` diakses lewat HTTP.                             |
| Railway healthcheck gagal                    | Umumnya migrasi gagal saat start. Cek `railway logs`; pastikan variabel `DB_*` benar.                     |

Melihat log:

```bash
# VPS
docker compose -f docker-compose.prod.yml logs -f app
docker compose -f docker-compose.prod.yml exec app tail -f storage/logs/laravel.log

# Railway
railway logs
```

---

## 9. Catatan Keamanan

* `APP_DEBUG=false` dan `APP_ENV=production` — sudah default di image.
* `.env.production` dan `.env.docker` masuk `.gitignore`; jangan pernah di-commit.
* Ganti semua password contoh (`change-me`, `root-change-me`) sebelum deploy.
* Compose produksi tidak mempublikasikan port apa pun ke host — semua trafik lewat Traefik.
* Socket Docker di-mount **read-only** pada stack Traefik.
