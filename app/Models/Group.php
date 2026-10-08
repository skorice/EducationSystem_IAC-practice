<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\Auditable;
class Group extends Model
{    use Auditable;
    protected $table = 'groups';

    public $timestamps = false;

    protected $fillable = [
        'group_name',
        'program_id',
        'start_date',
        'end_date',
        'status',
        'note',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function program()
    {
        return $this->belongsTo(
            Program::class,
            'program_id'
        );
    }

    public function enrollments()
    {
        return $this->hasMany(
            Enrollment::class,
            'group_id'
        );
    }
}