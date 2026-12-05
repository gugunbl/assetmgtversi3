<?php

namespace Tests\Feature;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class WarehousePerangkatViewMigrationTest extends TestCase
{
    private static ?Migration $migration = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dropWarehouseDependencies();
    }

    protected function tearDown(): void
    {
        $this->dropWarehouseDependencies();

        parent::tearDown();
    }

    public function test_view_migration_reports_all_missing_required_tables(): void
    {
        try {
            $this->runMigration();
            $this->fail('Expected the migration to report missing tables.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Cannot create v_warehouse_perangkat; required table(s) missing: m_perangkat, t_warehouse, t_warehouse_barang, m_lokasi.',
                $exception->getMessage()
            );
        }

        $this->assertFalse(Schema::hasView('v_warehouse_perangkat'));
    }

    public function test_view_migration_reports_qualified_missing_columns(): void
    {
        $this->createWarehouseDependencies(['m_perangkat.status_server', 'm_lokasi.nama_lokasi']);

        try {
            $this->runMigration();
            $this->fail('Expected the migration to report missing columns.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Cannot create v_warehouse_perangkat; required column(s) missing: m_perangkat.status_server, m_lokasi.nama_lokasi.',
                $exception->getMessage()
            );
        }

        $this->assertFalse(Schema::hasView('v_warehouse_perangkat'));
    }

    public function test_view_is_created_when_all_dependencies_are_available(): void
    {
        $this->createWarehouseDependencies();

        $this->runMigration();

        $this->assertTrue(Schema::hasView('v_warehouse_perangkat'));
    }

    private function createWarehouseDependencies(array $missingColumns = []): void
    {
        Schema::create('m_perangkat', function (Blueprint $table) use ($missingColumns) {
            foreach ([
                'serialnumber' => 'string',
                'merk' => 'string',
                'type' => 'string',
                'id_warehouse_transaksi' => 'unsignedBigInteger',
                'lantai' => 'string',
                'koordinat' => 'string',
                'id_lokasi' => 'unsignedInteger',
                'status_server' => 'string',
            ] as $column => $type) {
                if (! in_array('m_perangkat.'.$column, $missingColumns, true)) {
                    $table->{$type}($column);
                }
            }
        });

        Schema::create('t_warehouse', function (Blueprint $table) use ($missingColumns) {
            foreach ([
                'id_transaksi' => 'unsignedBigInteger',
                'no_dokumen' => 'string',
                'tgl_dokumen' => 'date',
                'lokasi_tujuan_asal' => 'string',
            ] as $column => $type) {
                if (! in_array('t_warehouse.'.$column, $missingColumns, true)) {
                    $table->{$type}($column);
                }
            }
        });

        Schema::create('t_warehouse_barang', function (Blueprint $table) use ($missingColumns) {
            foreach ([
                'no_dokumen' => 'string',
                'serialnumber' => 'string',
                'nama_barang' => 'string',
            ] as $column => $type) {
                if (! in_array('t_warehouse_barang.'.$column, $missingColumns, true)) {
                    $table->{$type}($column);
                }
            }
        });

        Schema::create('m_lokasi', function (Blueprint $table) use ($missingColumns) {
            foreach ([
                'id_lokasi' => 'unsignedInteger',
                'nama_lokasi' => 'string',
            ] as $column => $type) {
                if (! in_array('m_lokasi.'.$column, $missingColumns, true)) {
                    $table->{$type}($column);
                }
            }
        });
    }

    private function dropWarehouseDependencies(): void
    {
        if (Schema::hasView('v_warehouse_perangkat')) {
            DB::statement('DROP VIEW v_warehouse_perangkat');
        }

        Schema::dropIfExists('t_warehouse_barang');
        Schema::dropIfExists('t_warehouse');
        Schema::dropIfExists('m_lokasi');
        Schema::dropIfExists('m_perangkat');
    }

    private function runMigration(): void
    {
        if (self::$migration === null) {
            self::$migration = require database_path('migrations/2026_12_02_000001_create_warehouse_perangkat_view.php');
        }

        self::$migration->up();
    }
}
