<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Property;
use App\Models\PropertyInquiry;
use App\Models\PropertyRequirement;
use App\Models\PropertySubmission;
use App\Models\PropertyType;
use App\Models\Setting;
use App\Services\PhoneOtp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

/**
 * Public lead forms that don't need an account:
 *  - Post your Property (owners, brokers, builders)
 *  - Post your Requirement (buyers, tenants)
 *  - the quick "Enquire" form in the Call / WhatsApp / Enquire bar
 * Everything is saved for the admin team and emailed to the site's contact address.
 */
class LeadFormController extends Controller
{
    public const PHONE_RULE = ['required', 'string', 'min:10', 'max:20', 'regex:/^[0-9+\-\s()]{10,20}$/'];

    public function createProperty()
    {
        return view('leads.post-property', [
            'cities' => $this->cities(),
            'types' => PropertyType::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function storeProperty(Request $request)
    {
        if ($request->filled('website')) { // honeypot
            return redirect()->route('leads.property.thanks');
        }

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'phone' => self::PHONE_RULE,
            'email' => 'nullable|email|max:120',
            'user_type' => ['required', Rule::in(array_keys(PropertySubmission::USER_TYPES))],
            'purpose' => ['required', Rule::in(array_keys(PropertySubmission::PURPOSES))],
            'category' => ['required', Rule::in(array_keys(PropertySubmission::CATEGORIES))],
            'property_type_id' => 'nullable|integer|exists:property_types,id',
            'city_id' => 'required|integer|exists:cities,id',
            'locality' => 'required|string|max:160',
            'address' => 'nullable|string|max:255',
            'expected_price' => 'required|integer|min:1000|max:50000000000',
            'area_sqft' => 'nullable|integer|min:1|max:100000000',
            'bedrooms' => 'nullable|integer|min:0|max:20',
            'description' => 'nullable|string|max:3000',
            'photos' => 'nullable|array|max:8',
            'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:5120',
            'consent' => 'accepted',
        ], [
            'phone.regex' => 'Enter a valid mobile number.',
            'phone.min' => 'Enter a valid 10-digit mobile number.',
            'city_id.required' => 'Choose the city the property is in.',
            'expected_price.required' => 'Enter the expected price or monthly rent.',
            'photos.*.max' => 'Each photo must be under 5 MB.',
            'photos.*.image' => 'Photos must be JPG, PNG or WebP images.',
            'consent.accepted' => 'Please agree to be contacted so we can verify your listing.',
        ]);

        $verifiedAt = $this->requireVerifiedPhone($request);

        $photos = [];
        foreach ($request->file('photos', []) as $file) {
            $photos[] = $file->store('submissions/' . now()->format('Y/m'), 'public');
        }

        $submission = PropertySubmission::create(array_merge(
            collect($data)->except(['photos', 'consent'])->all(),
            ['photos' => $photos ?: null, 'user_id' => auth()->id(), 'ip' => $request->ip(), 'phone_verified_at' => $verifiedAt]
        ));

        $submission->load('city', 'propertyType');
        $this->notify('New property posted: ' . PropertySubmission::PURPOSES[$submission->purpose] . ' in ' . ($submission->city?->name ?? $submission->locality), [
            'Name' => $submission->name,
            'Mobile' => $submission->phone . ($submission->phone_verified_at ? ' (verified by OTP)' : ''),
            'Email' => $submission->email ?: '-',
            'I am' => PropertySubmission::USER_TYPES[$submission->user_type],
            'Want to' => PropertySubmission::PURPOSES[$submission->purpose],
            'Category' => PropertySubmission::CATEGORIES[$submission->category],
            'Type' => $submission->propertyType?->name ?? '-',
            'City' => $submission->city?->name ?? '-',
            'Locality' => $submission->locality,
            'Expected price' => '₹' . Property::indianNumber($submission->expected_price),
            'Area' => $submission->area_sqft ? $submission->area_sqft . ' sq ft' : '-',
            'Photos' => count($photos),
            'Details' => $submission->description ?: '-',
        ], url('/admin/property-submissions/' . $submission->id . '/edit'));

        Cache::forget('lead_badges');

        return redirect()->route('leads.property.thanks')->with('lead_name', $submission->name);
    }

    public function createRequirement()
    {
        return view('leads.post-requirement', [
            'cities' => $this->cities(),
        ]);
    }

    public function storeRequirement(Request $request)
    {
        if ($request->filled('website')) {
            return redirect()->route('leads.requirement.thanks');
        }

        $budgetKeys = collect(PropertyRequirement::budgetOptions())->flatMap(fn ($g) => array_keys($g))->all();

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'phone' => self::PHONE_RULE,
            'email' => 'nullable|email|max:120',
            'looking_to' => ['required', Rule::in(array_keys(PropertyRequirement::LOOKING_TO))],
            'property_kind' => ['required', Rule::in(array_keys(PropertyRequirement::KINDS))],
            'city_id' => 'required|integer|exists:cities,id',
            'locality' => 'nullable|string|max:160',
            'budget' => ['nullable', Rule::in($budgetKeys)],
            'timeline' => ['nullable', Rule::in(array_keys(PropertyRequirement::TIMELINES))],
            'details' => 'nullable|string|max:2000',
            'consent' => 'accepted',
        ], [
            'phone.regex' => 'Enter a valid mobile number.',
            'phone.min' => 'Enter a valid 10-digit mobile number.',
            'city_id.required' => 'Choose the city you want the property in.',
            'consent.accepted' => 'Please agree to be contacted so we can send you matching properties.',
        ]);

        $verifiedAt = $this->requireVerifiedPhone($request);

        $req = PropertyRequirement::create(array_merge(
            collect($data)->except('consent')->all(),
            ['user_id' => auth()->id(), 'ip' => $request->ip(), 'phone_verified_at' => $verifiedAt]
        ));

        $req->load('city');
        $this->notify('New requirement: ' . PropertyRequirement::LOOKING_TO[$req->looking_to] . ' ' . PropertyRequirement::KINDS[$req->property_kind] . ' in ' . ($req->city?->name ?? '-'), [
            'Name' => $req->name,
            'Mobile' => $req->phone . ($req->phone_verified_at ? ' (verified by OTP)' : ''),
            'Email' => $req->email ?: '-',
            'Looking to' => PropertyRequirement::LOOKING_TO[$req->looking_to],
            'Property' => PropertyRequirement::KINDS[$req->property_kind],
            'City' => $req->city?->name ?? '-',
            'Preferred area' => $req->locality ?: '-',
            'Budget' => PropertyRequirement::budgetLabel($req->budget) ?: '-',
            'Planning to move' => $req->timeline ? PropertyRequirement::TIMELINES[$req->timeline] : '-',
            'Details' => $req->details ?: '-',
        ], url('/admin/property-requirements/' . $req->id . '/edit'));

        Cache::forget('lead_badges');

        return redirect()->route('leads.requirement.thanks')->with('lead_name', $req->name);
    }

    public function thanks(string $kind)
    {
        return view('leads.thanks', ['kind' => $kind]);
    }

    /** Quick enquiry from the Call / WhatsApp / Enquire bar. */
    public function storeEnquiry(Request $request)
    {
        if ($request->filled('website')) {
            return back()->with('success', "Thanks! We'll call you back shortly.");
        }

        $data = $request->validateWithBag('enquiry', [
            'name' => 'required|string|max:100',
            'phone' => self::PHONE_RULE,
            'message' => 'nullable|string|max:1000',
            'property_id' => 'nullable|integer|exists:properties,id',
            'project_id' => 'nullable|integer|exists:builder_projects,id',
            'page' => 'nullable|string|max:255',
        ], ['phone.regex' => 'Enter a valid mobile number.', 'phone.min' => 'Enter a valid 10-digit mobile number.']);

        if (PhoneOtp::enabled()) {
            if (!PhoneOtp::isVerified($data['phone'])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'phone' => 'Please verify your mobile number with the OTP first.',
                ])->errorBag('enquiry');
            }
            PhoneOtp::forget($data['phone']);
        }

        $property = !empty($data['property_id']) ? Property::find($data['property_id']) : null;
        $project = !$property && !empty($data['project_id']) ? \App\Models\BuilderProject::with('builder')->find($data['project_id']) : null;

        PropertyInquiry::create([
            'property_id' => $property?->id,
            'builder_project_id' => $project?->id ?? $property?->builder_project_id,
            'agent_id' => $property?->agent_id,
            'subject' => $property ? 'Quick enquiry' : ($project ? 'Project: ' . $project->name . ' (' . $project->builder?->name . ')' : 'Quick enquiry (website)'),
            'name' => $data['name'],
            'email' => null,
            'phone' => $data['phone'],
            'message' => trim(($data['message'] ?? '') . (empty($data['page']) ? '' : "\n\nSent from: " . $data['page'])) ?: 'Please call me back.',
        ]);

        $this->notify('Quick enquiry' . ($property ? ': ' . $property->title : ($project ? ': ' . $project->name : '')), [
            'Name' => $data['name'],
            'Mobile' => $data['phone'],
            'Property' => $property ? $property->title . ' (' . route('properties.show', $property->slug) . ')' : '-',
            'Project' => $project ? $project->name . ' by ' . $project->builder?->name . ' (' . route('projects.show', $project->slug) . ')' : '-',
            'Message' => $data['message'] ?? '-',
            'Page' => $data['page'] ?? '-',
        ], url('/admin/property-inquiries'));

        return back()->with('success', "Thanks, {$data['name']}! Our team will call you back shortly.");
    }

    /**
     * With OTP switched on, the mobile number must have been verified in this session.
     * Returns the verification time to store, or null when OTP is off.
     */
    private function requireVerifiedPhone(Request $request): ?\Illuminate\Support\Carbon
    {
        if (!PhoneOtp::enabled()) {
            return null;
        }
        if (!PhoneOtp::isVerified($request->input('phone'))) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'phone' => 'Please verify your mobile number with the OTP before submitting.',
            ]);
        }
        PhoneOtp::forget($request->input('phone'));
        return now();
    }

    private function cities()
    {
        // Cities that already have listings first, then the rest alphabetically
        return Cache::remember('lead_form_cities', 3600, function () {
            return City::query()
                ->withCount(['properties' => fn ($q) => $q->where('published', true)])
                ->orderByDesc('properties_count')
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'popular' => $c->properties_count > 0]);
        });
    }

    public function notify(string $subject, array $rows, string $adminUrl): void
    {
        try {
            $to = Setting::current()?->contact_email;
            if (!$to) {
                return;
            }
            $html = '<h3>' . e($subject) . '</h3><table cellpadding="6" style="border-collapse:collapse">';
            foreach ($rows as $k => $v) {
                $html .= '<tr><td style="color:#667189">' . e($k) . '</td><td><strong>' . nl2br(e((string) $v)) . '</strong></td></tr>';
            }
            $html .= '</table><p><a href="' . e($adminUrl) . '">Open in admin</a></p>';
            app(\App\Services\NotificationService::class)->sendEmail($to, $subject, $html);
        } catch (\Throwable $e) {
            Log::warning('Lead email notification failed: ' . $e->getMessage());
        }
    }
}
