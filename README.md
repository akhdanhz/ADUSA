<p align="center">
    <a href="#" target="_blank">
        <img src="https://i.ibb.co.com/0ygjwLBW/logo-adusa.png" width="150" alt="ADUSA Logo">
    </a>
</p>

<p align="center">
    <img src="https://img.shields.io/badge/Laravel-Framework-red" alt="Laravel">
    <img src="https://img.shields.io/badge/Status-Development-yellow" alt="Status">
    <img src="https://img.shields.io/badge/License-MIT-blue" alt="License">
</p>

## Tentang ADUSA

**ADUSA** (Aplikasi Pengaduan dan Aspirasi Mahasiswa) adalah platform berbasis web yang dikembangkan untuk memfasilitasi mahasiswa dalam menyampaikan keluhan, saran, maupun aspirasi di lingkungan kampus. Sistem ini bertujuan untuk memodernisasi dan menyederhanakan proses penyampaian aspirasi dan pelaporan, menggantikan metode konvensional dengan solusi digital yang transparan, terpadu, dan responsif.

Dengan ADUSA, mahasiswa dapat mengirimkan pengaduan atau aspirasi (terkait akademik, fasilitas kampus, maupun layanan administrasi) secara *real-time* dan memantau status tindak lanjutnya oleh pihak fakultas maupun rektorat.

## Fitur Utama

- **📝 Pengaduan & Aspirasi Mudah:** Antarmuka yang ramah pengguna (user-friendly) untuk mempermudah mahasiswa membuat tiket laporan atau aspirasi baru.
- **🔒 Keamanan & Privasi:** Data mahasiswa dan isi laporan dijaga kerahasiaannya (mendukung fitur laporan anonim jika diperlukan).
- **📱 Responsif:** Akses mudah kapan saja melalui Desktop, Tablet, maupun Smartphone.
- **📊 Dashboard Admin:** Panel kontrol terpusat bagi pihak kampus untuk memverifikasi, mendisposisi, dan menindaklanjuti laporan yang masuk.
- **🔔 Notifikasi Status:** Pelacakan status pengaduan/aspirasi (Terkirim, Diproses, Selesai/Ditanggapi).
- **📂 Manajemen Arsip:** Penyimpanan riwayat pengaduan dan aspirasi digital yang terorganisir untuk evaluasi kampus.

## Teknologi yang Digunakan

Aplikasi ini dibangun menggunakan teknologi web modern untuk menjamin performa dan skalabilitas:

- **Backend:** [Laravel](https://laravel.com) (PHP Framework)
- **Frontend:** Tailwind CSS & Blade Templating
- **Database:** MySQL
- **Web Server:** Apache/Nginx

## Cara Instalasi (Local Development)

Ikuti langkah-langkah berikut untuk menjalankan proyek ini di komputer lokal Anda:

1.  **Clone Repositori**
    ```bash
    git clone [https://github.com/username-anda/adusa.git](https://github.com/username-anda/adusa.git)
    cd adusa
    ```

2.  **Install Dependencies**
    ```bash
    composer install
    npm install
    ```

3.  **Setup Environment**
    Duplikasi file `.env.example` menjadi `.env`:
    ```bash
    cp .env.example .env
    ```
    Buka file `.env` dan sesuaikan konfigurasi database (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).

4.  **Generate Key**
    ```bash
    php artisan key:generate
    ```

5.  **Migrasi Database**
    Pastikan database sudah dibuat di phpMyAdmin/MySQL, lalu jalankan:
    ```bash
    php artisan migrate
    ```

6.  **Jalankan Server**
    ```bash
    npm run dev
    php artisan serve
    ```
    Buka browser dan akses `http://localhost:8000`.

## Keamanan

Jika Anda menemukan celah keamanan pada sistem ini, harap segera laporkan kepada tim IT kampus atau pengembang melalui email. Mohon untuk tidak mempublikasikannya secara umum guna menjaga keamanan data mahasiswa dan universitas.
