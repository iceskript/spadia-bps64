<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_reads_writes_and_groups_settings(): void
    {
        Setting::set('app.locale', 'id', 'app');
        Setting::set('app.timezone', 'Asia/Jakarta', 'app');

        $this->assertSame('id', Setting::get('app.locale'));
        $this->assertSame('fallback', Setting::get('missing', 'fallback'));
        $this->assertSame([
            'app.locale' => 'id',
            'app.timezone' => 'Asia/Jakarta',
        ], Setting::group('app')->all());

        Setting::set('app.locale', 'en', 'app');

        $this->assertSame('en', Setting::get('app.locale'));
        $this->assertDatabaseCount('settings', 2);
    }
}
