<?php

namespace App;

use App\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class EntertainmentType extends Model
{
    use BelongsToCompany;

    protected $fillable = ['company_id', 'nama'];
}
