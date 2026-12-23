<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PropertyInquiry extends Model
{
    use HasFactory;

    protected $fillable = [
        'property_id',
        'builder_project_id',
        'agent_id',
        'subject',
        'name',
        'email',
        'phone',
        'message',
    ];

    public function builderProject()
    {
        return $this->belongsTo(BuilderProject::class);
    }

    public function property()
    {
        return $this->belongsTo(Property::class, 'property_id');
    }
}
