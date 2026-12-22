<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** What a buyer or tenant is looking for, from the "Post your Requirement" form. */
class PropertyRequirement extends Model
{
    protected $fillable = [
        'name', 'phone', 'email', 'phone_verified_at', 'looking_to', 'property_kind', 'city_id', 'locality',
        'budget', 'timeline', 'details', 'status', 'admin_notes', 'user_id', 'ip',
    ];

    protected $casts = ['phone_verified_at' => 'datetime'];

    public const LOOKING_TO = ['buy' => 'Buy', 'rent' => 'Rent', 'lease' => 'Lease', 'invest' => 'Invest'];
    public const KINDS = [
        'apartment' => 'Apartment / Flat',
        'villa' => 'Villa / Bungalow / House',
        'plot' => 'Residential plot',
        'commercial' => 'Shop / Commercial',
        'office' => 'Office space',
        'industrial' => 'Industrial / Warehouse',
        'agricultural' => 'Agricultural land / Farm house',
        'other' => 'Other',
    ];
    public const TIMELINES = [
        'immediately' => 'Immediately',
        '1m' => 'Within 1 month',
        '1-3m' => '1 – 3 months',
        '3-6m' => '3 – 6 months',
        'exploring' => 'Just exploring',
    ];
    public const STATUSES = ['new' => 'New', 'contacted' => 'Contacted', 'closed' => 'Closed'];

    /** Budget ranges: purchase budgets for buy/invest, monthly rent for rent/lease. */
    public static function budgetOptions(): array
    {
        return [
            'buy' => [
                'u25l' => 'Under ₹25 Lakh',
                '25-50l' => '₹25 – 50 Lakh',
                '50l-1cr' => '₹50 Lakh – 1 Cr',
                '1-2cr' => '₹1 – 2 Cr',
                '2-5cr' => '₹2 – 5 Cr',
                'a5cr' => 'Above ₹5 Cr',
            ],
            'rent' => [
                'r-u10k' => 'Under ₹10,000 / month',
                'r-10-25k' => '₹10,000 – 25,000 / month',
                'r-25-50k' => '₹25,000 – 50,000 / month',
                'r-50k-1l' => '₹50,000 – 1 Lakh / month',
                'r-a1l' => 'Above ₹1 Lakh / month',
            ],
        ];
    }

    public static function budgetLabel(?string $key): ?string
    {
        foreach (self::budgetOptions() as $group) {
            if (isset($group[$key])) {
                return $group[$key];
            }
        }
        return $key;
    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }
}
