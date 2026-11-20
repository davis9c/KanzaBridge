# Instalasi dengan Docker Compose

Compose menjalankan satu container aplikasi Apache/PHP. Server MySQL dan
database harus sudah tersedia secara terpisah. Image proyek menyertakan
ekstensi `bcmath` untuk fitur Hashids.

## Persyaratan

- Docker Desktop pada Windows/macOS, atau Docker Engine dan Compose plugin
  pada Linux.
- File `.env` di root proyek dengan konfigurasi aplikasi dan database.
- Server MySQL/MariaDB yang bisa dijangkau dari container.

## 1. Siapkan konfigurasi

Jalankan perintah dari root proyek, di folder yang berisi `docker-compose.yml`.
Pastikan `.env` tersedia. Jangan commit atau membagikan file ini.

Apache mendengarkan port `80` di dalam container. Port host default adalah
`8091`, sehingga aplikasi dapat dibuka di `http://localhost:8091/`. Pastikan
nilai `app.baseURL` dan port host pada `.env` sesuai:

```dotenv
app.baseURL = http://localhost:8091/
APP_PORT = 8091
```

Identitas stack Docker juga diatur dari file yang sama. Variabel berikut dibaca
oleh Compose, bukan oleh CI4:

```dotenv
COMPOSE_PROJECT_NAME = kanzabridge-local
CONTAINER_NAME = kanzabridge-local-app
APP_ENV_FILE = ./.env
APP_WRITABLE_DIR = ./writable
```

`APP_ENV_FILE` adalah file yang di-mount sebagai `/var/www/html/.env` di dalam
container. `APP_WRITABLE_DIR` harus berbeda untuk setiap instance agar session,
cache, log, dan upload tidak tercampur.

Pemetaan port default adalah `0.0.0.0:8091:80` (alamat bind:host:container).
Untuk memakai port host lain, ubah `APP_PORT` dan sesuaikan `app.baseURL`.
Dari komputer lain, gunakan hostname atau IP Windows sebagai ganti
`localhost`.

### Koneksi database

Jika MySQL berjalan di host Windows yang sama, `localhost` di `.env` tidak
akan menunjuk ke host dari dalam container. Gunakan:

```dotenv
database.default.hostname = host.docker.internal
database.khanza.hostname = host.docker.internal
```

Jika database berada di server lain, gunakan hostname/IP server tersebut.
Pastikan port MySQL terbuka dan user database mengizinkan koneksi dari Docker.
Compose tidak membuat database maupun kredensialnya.

## 2. Build dan jalankan

```console
docker compose up -d --build
```

Periksa status:

```console
docker compose ps
```

Container siap saat status aplikasi `healthy`. Buka
`http://localhost:8091/` (atau URL yang Anda tetapkan di `app.baseURL`).
Saat startup, entrypoint menyiapkan `writable/`, menunggu database utama, dan
mencoba menjalankan migrasi.

## Operasi container

Lihat log:

```console
docker compose logs -f app
```

Periksa status migrasi:

```console
docker compose exec app php spark migrate:status
```

Jalankan migrasi manual:

```console
docker compose exec app php spark migrate --all
```

Hentikan container tanpa menghapus folder runtime:

```console
docker compose down
```

Rebuild image setelah mengubah kode atau Dockerfile:

```console
docker compose up -d --build
```

## Menjalankan beberapa instance

Beberapa instance dapat berjalan dari folder proyek yang sama, asalkan
project name, nama container, port, file env, dan folder writable berbeda.
Buat salinan konfigurasi untuk instance baru:

```console
cp .env .env.online
```

Lalu ubah bagian berikut di `.env.online`:

```dotenv
COMPOSE_PROJECT_NAME = kanzabridge-online
CONTAINER_NAME = kanzabridge-online-app
APP_ENV_FILE = ./.env.online
APP_WRITABLE_DIR = ./writable/online
APP_PORT = 8092
APP_BIND_IP = 127.0.0.1
IMAGE_NAME = kanzabridge-app
IMAGE_TAG = 1.0.0

app.baseURL = https://gateway.example.com/
```

`.env.online` di-mount sebagai `.env` aplikasi, jadi isinya harus lengkap:
database, kredensial, `app.baseURL`, dan secret. Jangan hanya menaruh nilai
yang berbeda dari `.env`.

Jalankan instance:

```console
docker compose up -d --build
docker compose --env-file .env.online up -d --build
```

Selalu sertakan `--env-file` yang sama saat mengelola instance tersebut:

```console
docker compose --env-file .env.online ps
docker compose --env-file .env.online logs -f app
docker compose --env-file .env.online exec app php spark migrate:status
```

Catatan:

- Gunakan `JWT_SECRET`, `HASHIDS_SALT`, dan API key UserGate yang berbeda per
  instance agar token dari instance lain tidak berlaku.
- Jika dua instance memakai database yang sama, jalankan migrasi hanya pada
  satu instance (`RUN_MIGRATIONS=false` pada instance lainnya).
- Untuk akses publik, bind ke `127.0.0.1` lalu gunakan reverse proxy
  (Nginx/Caddy/Traefik) untuk TLS dan domain.
- File `.env.*` dan folder `writable/online/` sudah diabaikan oleh Git.
- Jika container lama masih berjalan dengan nama `kanzabridge-app` (project
  `kanzabridge`), hentikan dulu sebelum memakai nama baru agar port 8091 tidak
  bentrok:

```console
docker compose -p kanzabridge down
```

Sesuaikan nama project lama jika sebelumnya berbeda.

## Pengaturan startup

Variabel berikut dapat diatur melalui environment untuk Compose:

| Variabel | Default | Fungsi |
| --- | --- | --- |
| `COMPOSE_PROJECT_NAME` | `kanzabridge` | Nama project Compose; menentukan nama container dan network |
| `CONTAINER_NAME` | `kanzabridge-app` | Nama container; harus unik per instance |
| `IMAGE_NAME` | `kanzabridge-app` | Nama image; sama untuk semua instance |
| `IMAGE_TAG` | `latest` | Tag versi image |
| `APP_BIND_IP` | `0.0.0.0` | Alamat host yang di-bind; pakai `127.0.0.1` di balik reverse proxy |
| `APP_PORT` | `8091` | Port host yang dipetakan ke port 80 container |
| `APP_ENV_FILE` | `./.env` | File env yang di-mount sebagai `.env` aplikasi |
| `APP_WRITABLE_DIR` | `./writable` | Folder runtime; harus berbeda per instance |
| `WAIT_FOR_DB` | `true` | Menunggu database utama sebelum startup |
| `DB_WAIT_TIMEOUT` | `60` | Batas waktu menunggu database, dalam detik |
| `RUN_MIGRATIONS` | `true` | Menjalankan migrasi otomatis saat startup |

Untuk diagnosis container atau koneksi database, lihat
[Troubleshooting](TROUBLESHOOTING.md).
