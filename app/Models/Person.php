<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use App\Traits\Auditable;

class Person extends Model
{
    use Auditable;
    protected $table = 'people';

    public $timestamps = false;

    protected $fillable = [
        'last_name',
        'first_name',
        'middle_name',
        'birth_date',
        'phone',
        'email',
        'organization_id',
        'proffesion',
        'status',
        'dismissal_date',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'dismissal_date' => 'date',
    ];

    public function organization()
    {
        return $this->belongsTo(
            Organization::class,
            'organization_id'
        );
    }

    public function educations()
    {
        return $this->hasMany(
            Education::class,
            'person_id'
        );
    }
}