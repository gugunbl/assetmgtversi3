<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class CompanyNextcloudIntegration extends Model
{
    protected $table = 'company_nextcloud_integrations';

    protected $fillable = [
        'company_id',
        'webdav_url',
        'browser_url',
        'username',
        'password',
    ];

    protected $hidden = [
        'password',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function getPasswordAttribute($value)
    {
        return $value === null || $value === ''
            ? ''
            : Crypt::decryptString($value);
    }

    public function setPasswordAttribute($value)
    {
        $this->attributes['password'] = $value === null || $value === ''
            ? null
            : Crypt::encryptString((string) $value);
    }
}
