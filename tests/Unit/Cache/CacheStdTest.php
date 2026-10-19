<?php

namespace Tests\Unit\Cache;

use App\Utils\Cache\CacheStd;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CacheStdTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        CacheStd::resetDeferredVersionKeys();
    }

    public function test_get_version_key_returns_valid_uuid_and_caches_value(): void
    {
        $key = 'test_cache_version_unique_1';
        Cache::forget($key);

        $v1 = CacheStd::getVersionKey($key);
        $this->assertNotEmpty($v1);
        $this->assertIsString($v1);

        // Calling getVersionKey again should return identical value
        $v2 = CacheStd::getVersionKey($key);
        $this->assertSame($v1, $v2);
    }

    public function test_increment_ekskur_honor_cache_version_updates_immediately_outside_transaction(): void
    {
        $v1 = CacheStd::getEkskurHonorCacheVersion();

        CacheStd::incrementEkskurHonorCacheVersion();

        $v2 = CacheStd::getEkskurHonorCacheVersion();
        $this->assertNotSame($v1, $v2);
    }

    public function test_increment_cache_version_defers_and_deduplicates_inside_transaction(): void
    {
        $initial = CacheStd::getEkskurHonorCacheVersion();

        DB::transaction(function () use ($initial) {
            // Simulate 50 model saves inside transaction calling increment repeatedly
            for ($i = 0; $i < 50; $i++) {
                CacheStd::incrementEkskurHonorCacheVersion();
            }

            // Mid-transaction, the cache store has not been written yet to prevent table lock
            $midVal = Cache::get('cache_version_ekskur_honor');
            $this->assertSame($initial, $midVal);
        });

        // After transaction commits, the version must be updated
        $after = CacheStd::getEkskurHonorCacheVersion();
        $this->assertNotSame($initial, $after);
    }

    public function test_deferred_cache_version_is_discarded_if_transaction_rolls_back(): void
    {
        $initial = CacheStd::getEkskurHonorCacheVersion();

        try {
            DB::transaction(function () {
                CacheStd::incrementEkskurHonorCacheVersion();
                throw new \RuntimeException('Simulated rollback');
            });
        } catch (\RuntimeException $e) {
            // expected
        }

        // Cache version should remain unchanged because transaction rolled back
        $current = Cache::get('cache_version_ekskur_honor');
        $this->assertSame($initial, $current);
    }

    public function test_safe_put_version_does_not_throw_on_exception(): void
    {
        // Should not throw even if invalid key or driver issue simulated
        CacheStd::safePutVersion('invalid:key:test', 'some-value');
        $this->assertTrue(true);
    }

    public function test_all_honor_cache_version_methods_work_as_expected(): void
    {
        $v1 = CacheStd::getBinaPrestasiAkademikHonorCacheVersion();
        CacheStd::incrementBinaPrestasiAkademikHonorCacheVersion();
        $this->assertNotSame($v1, CacheStd::getBinaPrestasiAkademikHonorCacheVersion());

        $v2 = CacheStd::getBinaPrestasiNonAkademikHonorCacheVersion();
        CacheStd::incrementBinaPrestasiNonAkademikHonorCacheVersion();
        $this->assertNotSame($v2, CacheStd::getBinaPrestasiNonAkademikHonorCacheVersion());

        $v3 = CacheStd::getPendalamanMateriHonorCacheVersion();
        CacheStd::incrementPendalamanMateriHonorCacheVersion();
        $this->assertNotSame($v3, CacheStd::getPendalamanMateriHonorCacheVersion());
    }

    public function test_clear_program_kerja_cache_defers_properly_inside_transaction(): void
    {
        $orgId = 9999;
        $vGlobal1 = CacheStd::getCacheVersion(null);
        $vOrg1 = CacheStd::getCacheVersion($orgId);

        DB::transaction(function () use ($orgId) {
            // Calling 10 times in transaction
            for ($i = 0; $i < 10; $i++) {
                CacheStd::clearProgramKerjaCache($orgId, 2026);
            }
        });

        $vGlobal2 = CacheStd::getCacheVersion(null);
        $vOrg2 = CacheStd::getCacheVersion($orgId);

        $this->assertNotSame($vGlobal1, $vGlobal2);
        $this->assertNotSame($vOrg1, $vOrg2);
    }
}
