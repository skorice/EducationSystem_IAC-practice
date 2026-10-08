<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use App\Traits\Auditable;

class Organization extends Model
{
    use Auditable;
    protected $table = 'organizations';

    public $timestamps = false;

    protected $fillable = [
        'full_name',
        'short_name',
        'inn',
        'kpp',
        'ogrn',
        'legal_address',
        'actual_address',
        'phone',
        'email',
        'contact_person',
        'contact_position',
        'note',
        'deleted_at',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
    ];

    public function people()
    {
        return $this->hasMany(Person::class, 'organization_id');
    }
}