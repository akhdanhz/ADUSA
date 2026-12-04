# Integration Hooks (Untuk Restore)

Ringkasan titik integrasi yang dilepas saat fitur berlangganan diarsipkan:

1. **`bootstrap/app.php`**
   - Alias middleware: `'subscription' => \App\Http\Middleware\CheckSubscription::class`
   - CSRF exception: `'webhook/midtrans'`

2. **`routes/web.php`**
   - Landing `/` mengambil `$packages = SubscriptionPackage::where('is_active', true)->where('is_trial', false)->orderBy('sort_order')->get();`
   - Route webhook: `Route::post('/webhook/midtrans', [WebhookController::class, 'handle'])->name('webhook.midtrans');`
   - Group auth memakai middleware `['auth', 'approved', 'subscription']`
   - Group `/subscriptions/*` (`SubscriptionController` & `PaymentController`)
   - Group `/admin/packages/*`, `/admin/promotions/*`, dan `PUT /admin/tenants/{tenant}/subscription`

3. **`routes/console.php`**
   - `Schedule::command('subscriptions:check-expiry')->dailyAt('09:00')`
   - `Schedule::command('subscriptions:activate-pending')->dailyAt('00:01')`

4. **`app/Models/Tenant.php`**
   - `$fillable` & `$casts`: `subscription_status`, `trial_ends_at`, `has_used_trial`, `trial_used_at`
   - Relasi `subscriptions()` + helper `isSubscriptionActive()`, `isEligibleForTrial()`, `hasUsedTrial()`, `getDaysSinceRegistration()`, `markTrialAsUsed()`, `getTrialEligibilityDaysRemaining()`.

5. **`app/Http/Controllers/TenantController.php`**
   - Pada `register()`: cari `SubscriptionPackage::where('is_trial', true)->first()`, isi `subscription_status => 'trial'`, `trial_ends_at => now()->addDays(7)`, `has_used_trial => true`, dan buat record `Subscription` trial.

6. **`app/Http/Controllers/DashboardController.php`**
   - Pada `index()`: cek `if (session('subscription_expired')) return view('dashboard.expired', ...);`.

7. **`app/Http/Controllers/AdminController.php`**
   - Statistik `active_tenants`, `trial_tenants`, `total_payments`, detail `currentSubscription` & `payments` di `tenantDetail()`, serta method `updateTenantSubscription()`.

8. **`app/Services/EmailService.php`**
   - Method `notifySubscriptionExpiring(Subscription $subscription, int $daysRemaining)` dengan `SubscriptionExpiringMail`.

9. **`database/seeders/DatabaseSeeder.php`**
   - Seeder 4 `SubscriptionPackage`: `Trial`, `Starter`, `Professional`, `Enterprise`.

10. **Views**
    - `resources/views/layouts/app.blade.php`: `$subscriptionExpired` guard + menu sidebar `Langganan` & `Paket & Promosi`.
    - `resources/views/landing.blade.php`: navbar/footer `Harga`, section `#pricing`, dan FAQ seputar pembayaran/trial.
    - `resources/views/auth/register-tenant.blade.php`: subjudul `"Mulai dengan 7 hari percobaan gratis!"`.
    - `resources/views/admin/tenants.blade.php` & `tenant-detail.blade.php`: filter/badge `subscription_status`, `Detail Langganan`, `Update Manual`, `Riwayat Pembayaran`.
    - `resources/views/admin/backup.blade.php`: baris `Total Pembayaran`.
