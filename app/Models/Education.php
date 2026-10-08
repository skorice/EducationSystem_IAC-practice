<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class Education extends Model
{
    use Auditable;

    protected $table = 'educations';

    public $timestamps = false;

    protected $fillable = [
        'person_id',
        'education_level',
        'institution_name',
        'graduation_year',
        'profession',
        'document_path',
    ];

    public function person()
    {
        return $this->belongsTo(Person::class, 'person_id');
    }
}