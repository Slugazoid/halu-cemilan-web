<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        // Jalankan pemeriksaan sebelum trait tes memanggil migrate:fresh.
        if (! $app->environment('testing') || config('database.default') !== 'mysql'
            || config('database.connections.mysql.database') !== 'halu_cemilan_testing'
            || filled(config('database.connections.mysql.url'))) {
            throw new RuntimeException('Tes wajib memakai database MySQL terpisah: halu_cemilan_testing.');
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Tes tidak butuh hasil build Vite (npm run build).
        $this->withoutVite();
    }
}
