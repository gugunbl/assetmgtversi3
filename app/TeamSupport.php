<?php

namespace App;

use App\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class TeamSupport extends Model
{
    use BelongsToCompany;

    protected $table = 'm_team_supports';

    protected $fillable = [
        'company_id',
        'name',
        'status',
    ];

    public function projects()
    {
        return $this->belongsToMany(Project::class, 'project_team_support', 'team_support_id', 'project_id');
    }
}
