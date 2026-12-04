# Panduan Restore Fitur Transaksi Berlangganan & Midtrans

Folder `_archive/billing-subscription/` menyimpan seluruh file fitur transaksi berlangganan, manajemen paket, kode promo, trial 7 hari, dan integrasi payment gateway Midtrans yang telah dilepas dari aplikasi utama.

---

## 1. Struktur File Arsip & Tujuan Restore

| Asal di Arsip | Tujuan Restore di Proyek |
| :--- | :--- |
| `config/midtrans.php` | `config/midtrans.php` |
| `controllers/PaymentController.php` | `app/Http/Controllers/PaymentController.php` |
| `controllers/SubscriptionController.php` | `app/Http/Controllers/SubscriptionController.php` |
| `controllers/WebhookController.php` | `app/Http/Controllers/WebhookController.php` |
| `controllers/Admin/PackageController.php` | `app/Http/Controllers/Admin/PackageController.php` |
| `models/*.php` (`Payment`, `Promotion`, `PromotionUsage`, `Subscription`, `SubscriptionPackage`, `Transaction`) | `app/Models/` |
| `middleware/CheckSubscription.php` | `app/Http/Middleware/CheckSubscription.php` |
| `commands/*.php` (`ActivatePendingSubscriptions`, `CheckSubscriptionExpiry`) | `app/Console/Commands/` |
| `mail/SubscriptionExpiringMail.php` | `app/Mail/SubscriptionExpiringMail.php` |
| `migrations/*.php` (4 file) | `database/migrations/` (hapus `2026_12_03_000001_remove_subscriptions_and_trial_tables.php` terlebih dahulu) |
| `views/subscriptions/*` | `resources/views/subscriptions/` |
| `views/admin/packages/*` | `resources/views/admin/packages/` |
| `views/dashboard/expired.blade.php` | `resources/views/dashboard/expired.blade.php` |
| `views/emails/subscription-expiring.blade.php` | `resources/views/emails/subscription-expiring.blade.php` |

---

## 2. Skema Tabel Database yang Dihapus

1. `subscription_packages`: `id`, `name`, `slug` (unique), `description`, `price`, `duration_days`, `max_users`, `max_reports_per_month`, `features` (json), `is_active`, `is_trial`, `sort_order`, `is_featured`, `badge_text`, `badge_color`, `timestamps`.
2. `subscriptions`: `id`, `tenant_id` (FK `tenants`), `package_id` (FK `subscription_packages`), `status` (`pending|active|expired|cancelled`), `starts_at`, `expires_at`, `amount_paid`, `payment_method`, `payment_reference`, `timestamps`.
3. `payments`: `id`, `tenant_id` (FK `tenants`), `subscription_id` (FK `subscriptions`), `invoice_number` (unique), `amount`, `status` (`pending|paid|failed|expired|refunded`), `payment_method`, `payment_gateway`, `gateway_transaction_id`, `gateway_response` (json), `paid_at`, `expires_at`, `notes`, `timestamps`.
4. `promotions`: `id`, `code` (unique), `name`, `description`, `type` (`percentage|fixed`), `value`, `max_discount`, `min_purchase`, `usage_limit`, `usage_per_user`, `used_count`, `applicable_packages` (json), `starts_at`, `expires_at`, `is_active`, `timestamps`.
5. `promotion_usages`: `id`, `promotion_id` (FK `promotions`), `tenant_id` (FK `tenants`), `subscription_id` (FK `subscriptions`), `discount_amount`, `timestamps`.
6. Kolom pada `tenants` yang dihapus: `subscription_status`, `trial_ends_at`, `has_used_trial`, `trial_used_at`.

---

## 3. Dependensi & Konfigurasi `.env`

1. Pastikan paket Composer terpasang: `midtrans/midtrans-php` (sudah ada di `composer.json` saat diarsipkan).
2. Variabel `.env` yang dibutuhkan:
   ```env
   MIDTRANS_MERCHANT_ID=
   MIDTRANS_CLIENT_KEY=
   MIDTRANS_SERVER_KEY=
   MIDTRANS_IS_PRODUCTION=false
   MIDTRANS_SANITIZE=true
   MIDTRANS_3DS=true
   ```

---

## 4. Instruksi Restore Untuk AI

Jika pengguna meminta mengembalikan fitur transaksi berlangganan:
1. Salin seluruh file dari `_archive/billing-subscription/` ke lokasi tujuan sesuai tabel Bagian 1.
2. Hapus migrasi `database/migrations/2026_12_03_000001_remove_subscriptions_and_trial_tables.php`.
3. Pulihkan kolom trial/subscription pada tabel `tenants` bila sudah di-drop (`subscription_status`, `trial_ends_at`, `has_used_trial`, `trial_used_at`).
4. Pasang kembali seluruh hook di file inti (`bootstrap/app.php`, `routes/web.php`, `routes/console.php`, `Tenant.php`, `TenantController.php`, `AdminController.php`, `DashboardController.php`, `EmailService.php`, `DatabaseSeeder.php`, `layouts/app.blade.php`, `landing.blade.php`, `admin/tenants*.blade.php`, `auth/register-tenant.blade.php`) sesuai catatan di `snippets/integration-hooks.md`.
5. Jalankan `php artisan migrate`, `php artisan db:seed` (jika perlu paket awal), `php artisan route:list`, dan `php artisan view:clear`.
