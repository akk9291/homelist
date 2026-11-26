<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PropertyApiResource;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PropertyApiController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $properties = Property::where('published', true)
            ->with(['type', 'status', 'city', 'state', 'agent.agent', 'amenities', 'floorPlans'])
            ->latest('published_at')
            ->paginate($request->input('per_page', 15));

        return PropertyApiResource::collection($properties);
    }

    public function show(string $slug): PropertyApiResource
    {
        $property = Property::where('slug', $slug)
            ->where('published', true)
            ->with(['type', 'status', 'city', 'state', 'agent.agent', 'amenities', 'floorPlans'])
            ->firstOrFail();

        // Increment views count safely
        $property->increment('views');

        return new PropertyApiResource($property);
    }

    public function search(Request $request): AnonymousResourceCollection
    {
        $keyword = $request->input('keyword');
        $stateId = $request->input('state_id');
        $cityId = $request->input('city_id');
        $typeId = $request->input('type_id');
        $statusId = $request->input('status_id');
        $priceMin = $request->input('price_min');
        $priceMax = $request->input('price_max');
        $bedrooms = $request->input('bedrooms');
        $bathrooms = $request->input('bathrooms');
        $amenities = $request->input('amenities'); // array

        // Keyword search runs in SQL (no external search server required)
        {
            // Standard Eloquent search
            $builder = Property::where('published', true)
                ->keyword($keyword)
                ->with(['type', 'status', 'city', 'state', 'agent.agent', 'amenities', 'floorPlans'])
                ->withCustomFieldFilters($request->input('custom_fields', []));

            if ($stateId) $builder->where('state_id', $stateId);
            if ($cityId) $builder->where('city_id', $cityId);
            if ($typeId) $builder->where('property_type_id', $typeId);
            if ($statusId) $builder->where('property_status_id', $statusId);
            
            if ($priceMin) $builder->where('price', '>=', $priceMin);
            if ($priceMax) $builder->where('price', '<=', $priceMax);
            if ($bedrooms) $builder->where('bedrooms', $bedrooms);
            if ($bathrooms) $builder->where('bathrooms', $bathrooms);

            if (!empty($amenities) && is_array($amenities)) {
                foreach ($amenities as $amenityId) {
                    $builder->whereHas('amenities', function ($q) use ($amenityId) {
                        $q->where('amenities.id', $amenityId);
                    });
                }
            }

            $properties = $builder->latest('published_at')->paginate($request->input('per_page', 15));
        }

        return PropertyApiResource::collection($properties);
    }
}
