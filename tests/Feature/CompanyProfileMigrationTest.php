<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CompanyProfileMigrationTest extends TestCase
{
    public function test_legacy_company_settings_are_moved_to_the_default_company_profile(): void
    {
        config([
            'settings.table' => 'settings',
            'settings.keyColumn' => 'key',
            'settings.valueColumn' => 'value',
        ]);

        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->string('slug')->unique();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('logo')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('settings')->nullable();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->index();
            $table->text('value');
        });

        DB::table('companies')->insert([
            'name' => 'Info Solusindo Data Utama',
            'code' => 'ISDU',
            'slug' => 'isdu',
            'email' => 'admin@idsolusi.com',
            'address' => 'Jakarta, Indonesia',
            'is_active' => true,
        ]);

        DB::table('settings')->insert([
            ['key' => 'company_email', 'value' => 'office@example.com'],
            ['key' => 'company_phone', 'value' => '+62123456789'],
            ['key' => 'company_address', 'value' => 'Jalan Merdeka'],
            ['key' => 'company_city', 'value' => 'Jakarta'],
            ['key' => 'company_logo', 'value' => 'uploads/logo.png'],
        ]);

        $migration = require database_path('migrations/2026_11_26_000001_add_city_to_companies_table.php');
        $migration->up();

        $company = DB::table('companies')->where('code', 'ISDU')->first();

        $this->assertSame('office@example.com', $company->email);
        $this->assertSame('+62123456789', $company->phone);
        $this->assertSame('Jalan Merdeka', $company->address);
        $this->assertSame('Jakarta', $company->city);
        $this->assertSame('uploads/logo.png', $company->logo);
    }
}
