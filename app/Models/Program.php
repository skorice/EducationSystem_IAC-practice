<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\Auditable;

class Program extends Model
{
    use Auditable;

    protected $table = 'programs';

    public $timestamps = false;

    protected $fillable = [
        'program_name',
        'description',
        'price',
        'requirements',
        'periodicity',
        'periodicity_months',
        'notification_advance_days',
        'duration',
        'status',
    ];
    protected $casts = [
        'price' => 'decimal:2',
        'periodicity_months' => 'integer',
        'notification_advance_days' => 'integer',
        'duration' => 'integer',
    ];

    public function groups()
    {
        return $this->hasMany(Group::class, 'program_id');
    }
}