<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** A property posted from the public "Post your Property" form. */
class PropertySubmission extends Model
{
    protected $fillable = [
        'name', 'phone', 'email', 'phone_verified_at', 'user_type', 'purpose', 'category', 'property_type_id', 'city_id',
        'locality', 'address', 'expected_price', 'area_sqft', 'bedrooms', 'description', 'photos',
        'status', 'admin_notes', 'property_id', 'user_id', 'ip',
    ];

    protected $casts = [
        'phone_verified_at' => 'datetime',
        'photos' => 'array',
        'expected_price' => 'integer',
        'area_sqft' => 'integer',
        'bedrooms' => 'integer',
    ];

    public const USER_TYPES = ['owner' => 'Owner', 'broker' => 'Broker / Agent', 'builder' => 'Builder / Developer'];
    public const PURPOSES = ['sell' => 'Sell', 'rent' => 'Rent out', 'lease' => 'Lease'];
    public const CATEGORIES = [
        'residential' => 'Residential',
        'commercial' => 'Commercial',
        'industrial' => 'Industrial',
        'agricultural' => 'Agricultural land',
        'other' => 'Other',
    ];
    public const STATUSES = ['new' => 'New', 'contacted' => 'Contacted', 'listed' => 'Listed on website', 'rejected' => 'Not suitable'];

    public function propertyType()
    {
        return $this->belongsTo(PropertyType::class);
    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function property()
    {
        return $this->belongsTo(Property::class);
    }

    public function photoUrls(): array
    {
        return collect($this->photos ?? [])->map(fn ($p) => Storage::disk('public')->url($p))->all();
    }
}
