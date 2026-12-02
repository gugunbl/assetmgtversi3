<?php

namespace App;

use App\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class MCustomer extends Model
{
    use BelongsToCompany;

    protected $table = 'm_customers';
    protected $fillable = ['company_id', 'name', 'status'];
}
