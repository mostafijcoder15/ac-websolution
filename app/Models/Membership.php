<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Membership extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'membership_no',
        'division_id',
        'district_id',
        'thana_id',
        'address',
        'photo',
        'status',
        'slug',
    ];

    public function division() {
        return $this->belongsTo(Division::class);
    }

    public function district() {
        return $this->belongsTo(District::class);
    }

    public function thana() {
        return $this->belongsTo(Thana::class);
    }

}
