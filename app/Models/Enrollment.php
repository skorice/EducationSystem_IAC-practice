<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\Auditable;
class Enrollment extends Model
{use Auditable;
    protected $table = 'enrollments';

    public $timestamps = false;

    protected $fillable = [
        'person_id',
        'group_id',
        'program_id',
        'status',
        'completion_date',
        'next_training_date',
        'certificate_number',
        'note',
    ];

    protected $casts = [
        'completion_date' => 'date',
        'next_training_date' => 'date',
    ];

    public function person()
    {
        return $this->belongsTo(
            Person::class,
            'person_id'
        );
    }

    public function group()
    {
        return $this->belongsTo(
            Group::class,
            'group_id'
        );
    }

    public function program()
    {
        return $this->belongsTo(
            Program::class,
            'program_id'
        );
    }
}