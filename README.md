WebPageTest Lokal di Docker
===========================

Project ini menjalankan WebPageTest (WPT) secara lokal menggunakan Docker Compose: satu container server WPT + satu container agent (Chrome + Lighthouse).

Ringkas
------
- Server WPT: http://localhost:4000
- Agent: otomatis register ke server dan mengambil job dari lokasi `Docker-Local`.
- Mendukung Lighthouse (skor performance) dan perekaman video.

Arsitektur
----------
- `wpt-server` (PHP+Apache)
  - Mengambil source upstream WebPageTest, memakai docroot `*/opt/wptsrc/www`.
  - `locations.ini` sudah disiapkan untuk lokasi `Docker-Local` (browser: Chrome).
  - `allowNonFQDN=1` agar bisa test URL internal seperti `http://wpt-server/blank.html`.
  - Volume hasil di-mount ke `results/` agar persisten.
- `wpt-agent` (Python 3 + Chrome + Lighthouse)
  - Menjalankan `wptagent.py` dengan `xvfb-run` (headless) dan Node Lighthouse 12.
  - Dependensi runtime (ffmpeg, imagemagick, x11-utils, traceroute, dll) sudah terpasang.

Prasyarat
---------
- Docker Desktop/Engine + Docker Compose v2
- Internet untuk build image pertama kali (unduh dependency)
- macOS Apple Silicon: project ini memaksa image `linux/amd64` agar Chrome stabil.

Cara Menjalankan
----------------
1) Build image
```
docker compose build
```
2) Jalankan container
```
docker compose up -d
```
3) Cek server siap
```
curl -I http://localhost:4000
```
Respon harus `HTTP/1.1 200 OK`.

4) (Opsional) Cek tester
```
curl 'http://localhost:4000/getTesters.php?f=json'
```
Jika agent sudah register, status lokasi `Docker-Local` akan `OK`/memuat daftar tester.

Menjalankan Tes
---------------
- Via UI: buka `http://localhost:4000`, pilih Location `Docker-Local`, masukkan URL, centang Lighthouse bila perlu.
- Via API (contoh lokal tanpa akses internet):
```
# Jalankan 1 run, dengan Lighthouse
curl 'http://localhost:4000/runtest.php?f=json&location=Docker-Local&lighthouse=1&video=1&runs=1&url=http://wpt-server/blank.html'

# Poll status
curl 'http://localhost:4000/testStatus.php?f=json&test=<TEST_ID>'

# Hasil ringkas JSON
curl 'http://localhost:4000/jsonResult.php?test=<TEST_ID>'
```
Perhatikan field `data.lighthouseVersion` dan skor `data.lighthousePerfScore` untuk memastikan Lighthouse berjalan.

Hentikan / Hidupkan Ulang
-------------------------
- Stop (graceful) dan hapus container + network:
```
docker compose down
```
- Start kembali:
```
docker compose up -d
```
- Restart cepat tanpa rebuild:
```
docker compose restart
```

Semua skenario di atas telah diuji: down → build → up kembali tanpa error; server merespons 200 dan agent kembali register.

Rebuild Bersih
--------------
Jika ingin rebuild semua layer dan recreate container:
```
docker compose down
docker compose build --no-cache
docker compose up -d --force-recreate
```
Lalu verifikasi:
```
curl -I http://localhost:4000
curl 'http://localhost:4000/getTesters.php?f=json'
```

Struktur Repo
-------------
- `docker-compose.yml` — definisi service `wpt-server` dan `wpt-agent` + volume `wpt_results`.
- `wpt-server/Dockerfile` — build server dari source upstream + setelan lokasi.
- `wpt-server/locations.ini` — lokasi `Docker-Local` (browser Chrome).
- `wpt-server/entrypoint-10-fix-perms.sh` — perbaikan permission `results/` saat start.
- `wpt-agent/Dockerfile` — agent Python 3 + Chrome + Lighthouse + dependensi.

Volume Hasil
------------
- Volume `wpt_results` di-mount ke `wpt-server` pada `opt/wptsrc/www/results`. Hasil tes akan tetap ada walaupun container dihentikan.

Catatan Platform (Apple Silicon)
--------------------------------
- Compose menspesifikkan `platform: linux/amd64` untuk agent agar Chrome stabil. Pastikan Docker dapat menjalankan arsitektur x86_64 (QEMU/virtualization aktif).

Troubleshooting
---------------
- Server sempat memberi `Empty reply` tepat setelah start: tunggu 2–3 detik lalu coba lagi; normal saat PHP-FPM/Apache warmup.
- Tester `OFFLINE`: beri waktu ±10–20 detik untuk agent register. Cek: `curl 'http://localhost:4000/getTesters.php?f=json'`.
- Port 4000 bentrok: ubah mapping di `docker-compose.yml` (mis. `8080:80`) lalu akses `http://localhost:8080`.
- Akses internet diblok saat test: gunakan URL internal `http://wpt-server/blank.html` untuk smoke test tanpa internet.

Selamat mencoba!

Halaman Hasil & URL Penting
----------------------------
Gunakan `<TEST_ID>` dan `<RUN>` sesuai keluaran API/URL hasil. Contoh: `251016_DH_1` dan `1`.

- Ringkasan hasil (UI utama)
  - `http://localhost:4000/result/<TEST_ID>/`
  - Alternatif langsung: `http://localhost:4000/results.php?test=<TEST_ID>`

- Data JSON hasil (machine‑readable)
  - `http://localhost:4000/jsonResult.php?test=<TEST_ID>`

- CSV ringkasan & request detail
  - Ringkasan: `http://localhost:4000/result/<TEST_ID>/page_data.csv`
  - Detail request: `http://localhost:4000/result/<TEST_ID>/requests.csv`

- Filmstrip & video
  - Filmstrip: `http://localhost:4000/video/filmstrip.php?tests=<TEST_ID>-r:<RUN>-c:0-l:+&bg=2a3c64&text=ffffff&thumbSize=56&ival=100`
  - Komparasi (multi tes): `http://localhost:4000/video/compare.php` (isi parameter di UI)

- DevTools timeline & trace
  - Timeline (Perf UI WPT): `http://localhost:4000/chrome/timeline.php?test=<TEST_ID>&run=<RUN>`
  - Raw trace (gzip): `http://localhost:4000/getgzip.php?test=<TEST_ID>&file=1_trace.json.gz` (ganti nama file bila perlu)

- Console log, metrics, user timing (raw)
  - Console: `http://localhost:4000/getgzip.php?test=<TEST_ID>&file=1_console_log.json.gz`
  - Metrics: `http://localhost:4000/getgzip.php?test=<TEST_ID>&file=1_metrics.json.gz`
  - User timing: `http://localhost:4000/getgzip.php?test=<TEST_ID>&file=1_user_timing.json.gz`

- Halaman Experiments (Web Vitals & insight lanjutan)
  - Canonical: `http://localhost:4000/experiments.php?test=<TEST_ID>&run=<RUN>`
  - Anchor bagian: tambahkan `#Quick`, `#Usable`, `#Resilient`
    - Contoh: `http://localhost:4000/experiments.php?test=<TEST_ID>&run=<RUN>#Quick`
  - Catatan: Pretty URL `.../result/<TEST_ID>/<RUN>/experiments/` dapat 404 pada setup lokal (rewrite). Gunakan canonical di atas.

- Lighthouse
  - Viewer mentah (paling stabil):
    - `http://localhost:4000/lighthouse.php?test=<TEST_ID>&run=<RUN>&f=lh-viewer`
    - Menyajikan report yang dihasilkan LH (HTML) tanpa render template kompleks.
  - Halaman Lighthouse default:
    - `http://localhost:4000/lighthouse.php?test=<TEST_ID>&run=<RUN>`
    - Pada beberapa versi WPT + PHP 8 dapat 500 bila template Blade menemui struktur data tidak terduga. Jika 500, gunakan `&f=lh-viewer` di atas.
  - Artefak terkait LH di folder hasil:
    - `lighthouse.html.gz`, `lighthouse.json.gz`, `lighthouse_trace.json.gz`, `lighthouse_audits.json.gz`, `lighthouse.log.gz`

Tips Menemukan `<RUN>` dan Struktur Folder Hasil
-----------------------------------------------
- Folder hasil di server: `/opt/wptsrc/www/results/YY/MM/DD/<ID_Part>/<RUN>/`
  - Contoh: `results/25/10/16/DH/1/`
- Keluarga file `1_*` adalah artefak run pertama; `2_*` untuk run kedua, dst.
- `testinfo.json.gz` memuat metadata tes (termasuk flag `lighthouse`, `connectivity`, dsb.).

Mendapatkan `<TEST_ID>`
-----------------------
- Dari UI (halaman hasil), atau via API `runtest.php` (field `data.testId`).
- Contoh API:
```
curl 'http://localhost:4000/runtest.php?f=json&location=Docker-Local&lighthouse=1&video=1&runs=1&url=http://wpt-server/blank.html'
```
Response JSON berisi `data.testId`, `userUrl`, `jsonUrl`.

Endpoint Utilitas
-----------------
- Lokasi yang tersedia: `http://localhost:4000/getLocations.php?f=json`
- Tester yang online: `http://localhost:4000/getTesters.php?f=json`

Troubleshooting Hasil & Lighthouse
----------------------------------
- Hasil kosong: periksa `test.log` di folder hasil (lihat error seperti "Error configuring traffic-shaping" atau dependency yang hilang di agent). Pastikan `connectivity=Native` untuk lokasi lokal.
- Lighthouse 500 di halaman default: gunakan `&f=lh-viewer` (raw). Jika tetap 500, periksa log server:
  - `docker logs --since 60s wpt-server | sed -n '1,160p'`
  - Cek errors di Blade seperti `count()` pada `stdClass` atau `htmlspecialchars()` pada objek; report masih tersedia via `&f=lh-viewer`.
