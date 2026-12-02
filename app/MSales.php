<?php

namespace App;

use App\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class MSales extends Model
{
    use BelongsToCompany;

    protected $table = 'm_sales';
    protected $fillable = ['company_id', 'name', 'status'];
}
