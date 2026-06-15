# Cache Implementation Documentation

This document logs all the changes made to implement versioned query caching for **Activities**, **Projects**, and **Class Schedules** list APIs.

If you ever need to roll back or debug these changes, this document outlines every modified file and how to revert them.

---

## 📂 List of Modified Files

If you want to completely revert these changes using Git, you can run:
```bash
git checkout -- \
  app/Utils/Cache/CacheStd.php \
  app/Models/PenjadwalanAktivitas.php \
  app/Models/TanggalFrekuensiPenjadwalanEvent.php \
  app/Models/TanggalPelaksanaanKegiatan.php \
  app/Models/TanggalFrekuensiPelaksanaanProject.php \
  app/Models/PenjadwalanKelas.php \
  app/Models/PenjadwalanEfektifKelas.php \
  app/Http/Controllers/Api/PenjadwalanApiController.php \
  app/Http/Controllers/Api/PenjadwalanProjectApiController.php \
  app/Http/Controllers/Api/PenjadwalanEfektifApiController.php
```

---

## 🛠️ Detailed Changes

### 1. Cache Version Management
* **File**: `app/Utils/Cache/CacheStd.php`
* **Changes**: Added six static helper methods to get and increment cache versions for the three domains:
  * `getActivitiesCacheVersion()` / `incrementActivitiesCacheVersion()`
  * `getProjectsCacheVersion()` / `incrementProjectsCacheVersion()`
  * `getKelasSchedulesCacheVersion()` / `incrementKelasSchedulesCacheVersion()`

### 2. Auto-Invalidation on Model Writes
We added `booted` Eloquent hooks to automatically increment the version keys whenever data changes:
* **Activities Cache Invalidation**:
  * `app/Models/PenjadwalanAktivitas.php` (increments activities version on `saved`/`deleted`)
  * `app/Models/TanggalFrekuensiPenjadwalanEvent.php` (increments activities version on `saved`/`deleted`)
* **Projects Cache Invalidation**:
  * `app/Models/TanggalPelaksanaanKegiatan.php` (adds increment project version to existing boot actions)
  * `app/Models/TanggalFrekuensiPelaksanaanProject.php` (increments projects version on `saved`/`deleted`)
* **Class Schedules Cache Invalidation**:
  * `app/Models/PenjadwalanKelas.php` (increments schedules version on `saved`/`deleted`)
  * `app/Models/PenjadwalanEfektifKelas.php` (increments schedules version on `saved`/`deleted`)

### 3. API Query Caching
We wrapped the data retrieval and mapping logic of the following listing methods in `CacheStd::remember`:
* **Activities Controller (`app/Http/Controllers/Api/PenjadwalanApiController.php`)**:
  * `getActivities`
  * `getActivitiesByUnit`
* **Project Controller (`app/Http/Controllers/Api/PenjadwalanProjectApiController.php`)**:
  * `getProject`
  * `getProjectByUnit`
* **Effective Class Schedule Controller (`app/Http/Controllers/Api/PenjadwalanEfektifApiController.php`)**:
  * `getPenjadwalanEfektifKelas`

---

## ⚡ How to Force-Clear the Cache
If you ever suspect cache desynchronization, you can run the standard Laravel artisan command to clear the cache store:
```bash
php artisan cache:clear
```

---

## 🛑 How to Disable/Bypass Cache without Reverting Code (Non-Git Rollback)

If you are testing on production and need to instantly disable caching without doing a Git revert or redeploying code, you can use these options:

### Option A: Change Cache Store in `.env` (Simplest & Safest)
You can disable cache persistence entirely by setting the cache store driver to `array` in your `.env` file. This tells Laravel to use an in-memory array cache that lives only for the duration of a single HTTP request, effectively disabling caching between requests:
```env
# Change this in your .env:
CACHE_STORE=array
```
After updating `.env`, run:
```bash
php artisan config:clear
```

### Option B: Comment Out Cache Wrappers in Controllers
If you need to keep caching active for other features but want to bypass it for these specific APIs, you can comment out the `CacheStd::remember` wrapper and return the query result directly.

For example, in `PenjadwalanApiController.php` (`getActivities`):
```php
// BEFORE:
$mapped = \App\Utils\Cache\CacheStd::remember($cacheKey, function () use ($request, $user) {
    // query logic...
    return $data;
});

// AFTER (BYPASS):
$mapped = call_user_func(function () use ($request, $user) {
    // query logic...
    return $data;
});
```
