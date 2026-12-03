<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasView('v_warehouse_perangkat')) {
            return;
        }

        if (Schema::hasTable('v_warehouse_perangkat')) {
            throw new RuntimeException('A table already exists with the name v_warehouse_perangkat.');
        }

        $requiredTables = [
            'm_perangkat',
            't_warehouse',
            't_warehouse_barang',
            'm_lokasi',
        ];
        $missingTables = array_filter($requiredTables, fn (string $table): bool => ! Schema::hasTable($table));

        if ($missingTables !== []) {
            throw new RuntimeException(
                'Cannot create v_warehouse_perangkat; required table(s) missing: '.implode(', ', $missingTables).'.'
            );
        }

        $requiredColumns = [
            'm_perangkat' => [
                'serialnumber',
                'merk',
                'type',
                'id_warehouse_transaksi',
                'lantai',
                'koordinat',
                'id_lokasi',
                'status_server',
            ],
            't_warehouse' => [
                'id_transaksi',
                'no_dokumen',
                'tgl_dokumen',
                'lokasi_tujuan_asal',
            ],
            't_warehouse_barang' => [
                'no_dokumen',
                'serialnumber',
                'nama_barang',
            ],
            'm_lokasi' => [
                'id_lokasi',
                'nama_lokasi',
            ],
        ];
        $missingColumns = [];

        foreach ($requiredColumns as $table => $columns) {
            foreach ($columns as $column) {
                if (! Schema::hasColumn($table, $column)) {
                    $missingColumns[] = $table.'.'.$column;
                }
            }
        }

        if ($missingColumns !== []) {
            throw new RuntimeException(
                'Cannot create v_warehouse_perangkat; required column(s) missing: '.implode(', ', $missingColumns).'.'
            );
        }

        DB::statement(<<<'SQL'
            CREATE VIEW v_warehouse_perangkat AS
            SELECT
                perangkat.serialnumber,
                perangkat.merk,
                perangkat.type,
                barang.nama_barang,
                warehouse.no_dokumen,
                warehouse.tgl_dokumen,
                lokasi.nama_lokasi,
                warehouse.lokasi_tujuan_asal,
                perangkat.lantai,
                perangkat.koordinat
            FROM m_perangkat AS perangkat
            INNER JOIN t_warehouse AS warehouse
                ON warehouse.id_transaksi = perangkat.id_warehouse_transaksi
            INNER JOIN t_warehouse_barang AS barang
                ON barang.no_dokumen = warehouse.no_dokumen
                AND barang.serialnumber = perangkat.serialnumber
            LEFT JOIN m_lokasi AS lokasi
                ON lokasi.id_lokasi = perangkat.id_lokasi
            WHERE perangkat.status_server = 'In Warehouse'
        SQL);
    }

    public function down(): void
    {
        // Do not remove a view that may have existed before this migration.
    }
};
