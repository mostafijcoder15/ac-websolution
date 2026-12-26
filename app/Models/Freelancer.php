<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Freelancer extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'email',
        'status',
        'project_name',
        'project_type',
    ];
}
