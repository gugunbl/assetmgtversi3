<?php

namespace App;

use App\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class Perangkat extends Model
{
    use BelongsToCompany;

    protected $table = 'm_perangkat';
    protected $primaryKey = 'id_perangkat'; 

    protected $fillable = [
        'company_id',
        'id_perangkat',
        'id_project',
        'jenis',
        'merk',
        'type',
        'serialnumber',
        'sik',
        'hostname',
        'status',
        'site',
        'lantai',
        'dimensi',
        'koordinat',
        'id_lokasi',
        'status_server',
        'id_warehouse_transaksi',
        'start_warranty',    
        'end_warranty',
        'keterangan',
        'upload_do',
        'type_lisensi',
        'tgl_online',
        'foto_1',
        'foto_2',
        'foto_3',
        'user_id',
        'created_at',
        'updated_at',
        ];

     /**
     * Relasi ke Lokasi
     */
    public function lokasi()
    {
        return $this->belongsTo(Lokasi::class, 'id_lokasi', 'id_lokasi');
    }

    /**
     * Relasi ke Jenis Perangkat
     */
    public function jenisPerangkat()
    {
        return $this->belongsTo(Jenisperangkat::class, 'jenis', 'id_jenis');
    }

     /**
     * Relasi ke Project
     */
    public function project()
    {
        // Asumsi foreign key: id_project, local key: id_project di tabel m_project
        return $this->belongsTo(Project::class, 'id_project', 'id_project');
    }

    /**
     * Relasi ke ApFloor
     */
    public function apFloors()
    {
        return $this->belongsToMany(ApFloor::class, 'ap_floor_perangkat', 'id_perangkat', 'ap_floor_id')
                    ->withTimestamps();
    }
}
