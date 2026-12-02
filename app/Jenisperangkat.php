<?php

namespace App;

use App\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class Jenisperangkat extends Model
{
    use BelongsToCompany;

    protected $table = 'm_jenis_perangkat';
    protected $primaryKey = 'id_jenis';
    protected $fillable = ['company_id', 'id_jenis', 'jns_perangkat'];

    protected static $logFillable = true;
    protected static $logName = 'jenisperangkat';
    protected static $logOnlyDirty = true;


}
