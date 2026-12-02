<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('m_project')) {
            Schema::create('m_project', function (Blueprint $table) {
                $table->charset = 'utf8mb3';
                $table->collation = 'utf8mb3_bin';
                $table->increments('id_project');
                $table->string('tahun', 5);
                $table->string('nomor_spk');
                $table->string('nama_project');
                $table->date('tanggal_spk');
                $table->integer('status_implementation')->nullable()->default(0);
                $table->string('customer', 100)->nullable();
                $table->string('divisi', 100)->nullable();
                $table->date('tanggal_kom')->nullable();
                $table->date('tanggal_akhir_implementasi')->nullable();
                $table->integer('status_maintenance')->nullable()->default(0);
                $table->date('tanggal_mulai_maintenance')->nullable();
                $table->date('tanggal_akhir_maintenance')->nullable();
                $table->string('link_dokumen')->nullable();
                $table->string('pm_implementasi')->nullable()->default('1');
                $table->string('pm_maintenance')->nullable()->default('1');
                $table->string('technical_writer')->nullable();
                $table->string('category')->nullable();
                $table->string('sales')->nullable();
                $table->string('team')->nullable();
                $table->text('keterangan')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->timestamps();
                $table->integer('top_impl_total')->nullable();
                $table->integer('top_maintenance_total')->nullable();
            });
        }

        if (! Schema::hasTable('m_status')) {
            Schema::create('m_status', function (Blueprint $table) {
                $table->charset = 'utf8mb3';
                $table->collation = 'utf8mb3_bin';
                $table->unsignedInteger('id_status');
                $table->string('nama_status');
                $table->integer('is_type');
                $table->primary('id_status');
            });
        }

        if (! Schema::hasTable('m_jenis_perangkat')) {
            Schema::create('m_jenis_perangkat', function (Blueprint $table) {
                $table->charset = 'utf8mb3';
                $table->collation = 'utf8mb3_bin';
                $table->unsignedInteger('id_jenis');
                $table->string('jns_perangkat');
                $table->primary('id_jenis');
                $table->comment('Bookmarks');
            });
        }

        if (! Schema::hasTable('m_project_manager')) {
            Schema::create('m_project_manager', function (Blueprint $table) {
                $table->bigIncrements('id_pm');
                $table->string('nama_pm');
                $table->boolean('status')->default(false);
                $table->unsignedBigInteger('user_id');
                $table->timestamps();
                $table->index('user_id', 'categories_user_id_foreign');
            });
        }

        if (! Schema::hasTable('m_perangkat')) {
            Schema::create('m_perangkat', function (Blueprint $table) {
                $table->charset = 'utf8mb3';
                $table->collation = 'utf8mb3_bin';
                $table->integer('id_perangkat', true);
                $table->integer('id_project');
                $table->string('jenis');
                $table->string('merk');
                $table->string('type');
                $table->string('serialnumber');
                $table->integer('status');
                $table->string('site');
                $table->string('lantai')->nullable();
                $table->string('start_warranty')->nullable();
                $table->string('end_warranty')->nullable();
                $table->text('keterangan')->nullable();
                $table->date('tgl_online')->nullable();
                $table->bigInteger('user_id')->nullable();
                $table->timestamps();
                $table->primary('id_perangkat');
            });
        }

        if (! Schema::hasTable('project_top_maintenance')) {
            Schema::create('project_top_maintenance', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('project_id');
                $table->integer('top_ke')->nullable();
                $table->date('periode_start')->nullable();
                $table->date('periode_end')->nullable();
                $table->enum('status', ['planned', 'submitted', 'paid'])->nullable()->default('planned');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('project_top_implementasi')) {
            Schema::create('project_top_implementasi', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('project_id');
                $table->integer('top_ke');
                $table->date('tanggal_top')->nullable();
                $table->enum('status', ['planned', 'submitted', 'paid'])->nullable()->default('planned');
                $table->string('berita_acara')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('daily_task_reports')) {
            Schema::create('daily_task_reports', function (Blueprint $table) {
                $table->integer('id', true);
                $table->string('employee_name', 100);
                $table->date('report_date');
                $table->string('day_name', 20)->nullable();
                $table->string('total_productive_time', 20)->nullable();
                $table->decimal('work_utilization_percentage', 5, 2)->nullable();
                $table->integer('effective_work_hours')->default(8);
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
                $table->primary('id');
                $table->index('report_date', 'idx_report_date');
                $table->index('employee_name', 'idx_employee_name');
            });
        }

        if (! Schema::hasTable('task_activities')) {
            Schema::create('task_activities', function (Blueprint $table) {
                $table->integer('id', true);
                $table->integer('report_id');
                $table->time('start_time');
                $table->time('end_time');
                $table->text('activity_description');
                $table->integer('duration_minutes')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->primary('id');
                $table->index('report_id', 'idx_task_report_id');
                $table->foreign('report_id', 'task_activities_ibfk_1')
                    ->references('id')
                    ->on('daily_task_reports')
                    ->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('t_warehouse')) {
            Schema::create('t_warehouse', function (Blueprint $table) {
                $table->bigIncrements('id_transaksi');
                $table->string('no_dokumen', 20);
                $table->integer('id_project');
                $table->integer('jenis_dokumen');
                $table->date('tgl_dokumen')->nullable();
                $table->string('nama_pemohon');
                $table->string('nama_perusahaan');
                $table->string('departemen')->nullable();
                $table->string('jabatan')->nullable();
                $table->integer('po_do')->nullable();
                $table->string('nomor_po_do')->nullable();
                $table->string('lokasi_tujuan_asal')->nullable();
                $table->date('tgl_masuk_keluar')->nullable();
                $table->string('jam_masuk_keluar')->nullable();
                $table->integer('sesuai_project')->nullable();
                $table->string('catatan')->nullable();
                $table->string('upload_po')->nullable();
                $table->string('upload_do')->nullable();
                $table->string('upload_st')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->timestamps();
                $table->unique('no_dokumen', 'uniq_no_dokumen');
            });
        }

        if (! Schema::hasTable('t_warehouse_barang')) {
            Schema::create('t_warehouse_barang', function (Blueprint $table) {
                $table->bigIncrements('id_tbarang_warehouse');
                $table->string('no_dokumen', 20);
                $table->integer('id_project');
                $table->string('serialnumber', 100);
                $table->string('nama_barang');
                $table->string('quantity')->nullable();
                $table->string('deskripsi')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('t_pergantian_perangkat')) {
            Schema::create('t_pergantian_perangkat', function (Blueprint $table) {
                $table->bigInteger('id_pergantian', true);
                $table->integer('id_perangkat_lama');
                $table->integer('id_perangkat_baru')->nullable();
                $table->enum('jenis_penggantian', ['stock', 'rma_principal']);
                $table->text('alasan_penggantian');
                $table->date('tanggal_pergantian');
                $table->bigInteger('user_pelapor_id');
                $table->string('user_pelapor_nama');
                $table->string('user_pelapor_jabatan');
                $table->bigInteger('user_approval_id')->nullable();
                $table->string('user_approval_nama')->nullable();
                $table->string('user_approval_jabatan')->nullable();
                $table->enum('status', ['draft', 'waiting_rma', 'approved', 'done', 'rejected'])
                    ->default('draft');
                $table->timestamp('created_at')->nullable()->useCurrent();
                $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
                $table->primary('id_pergantian');
                $table->index('id_perangkat_lama', 'fk_perangkat_lama');
                $table->index('id_perangkat_baru', 'fk_perangkat_baru');
                $table->index('status', 'idx_status');
                $table->index('tanggal_pergantian', 'idx_tanggal');
                $table->foreign('id_perangkat_lama', 'fk_perangkat_lama')
                    ->references('id_perangkat')
                    ->on('m_perangkat')
                    ->cascadeOnUpdate();
                $table->foreign('id_perangkat_baru', 'fk_perangkat_baru')
                    ->references('id_perangkat')
                    ->on('m_perangkat')
                    ->cascadeOnUpdate();
            });
        }
    }

    public function down(): void
    {
        // Existing legacy tables may have been adopted by this baseline.
    }
};
