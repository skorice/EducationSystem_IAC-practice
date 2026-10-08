<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\Auditable;

class Contract extends Model
{use Auditable;
    protected $table = 'contracts';

    public $timestamps = false;

    protected $fillable = [
        'group_id',
        'organization_id',
        'person_id',
        'customer_name',
        'customer_inn',
        'customer_kpp',
        'customer_ogrn',
        'customer_address',
        'program_id',
        'cost_per_person',
        'total_cost',
        'contract_date',
        'contract_number',
        'document_path',
        'note',
        'status',
    ];

    protected $casts = [
        'cost_per_person' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'contract_date' => 'date',
    ];

    public function group()
    {
        return $this->belongsTo(Group::class, 'group_id');
    }

    public function organization()
    {
        return $this->belongsTo(
            Organization::class,
            'organization_id'
        );
    }

    public function person()
    {
        return $this->belongsTo(
            Person::class,
            'person_id'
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