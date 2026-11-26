<?php

namespace App\Http\Controllers;

use App\Models\CrmLead;
use App\Models\CrmNote;
use App\Models\PropertyInquiry;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Handles the Contact page form and the "message this agent" form on agent
 * profiles. Both used to post to the property inquiry route without a
 * property_id, so every submission failed validation silently.
 */
class ContactController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:100',
            'phone' => 'nullable|string|max:20',
            'subject' => 'nullable|string|max:100',
            'message' => 'required|string|max:2000',
            'agent_id' => 'nullable|integer|exists:users,id',
        ]);

        $agent = !empty($validated['agent_id']) ? User::find($validated['agent_id']) : null;

        PropertyInquiry::create([
            'property_id' => null,
            'agent_id' => $agent?->id,
            'subject' => $validated['subject'] ?? ($agent ? 'Message to agent' : 'General enquiry'),
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? '',
            'message' => $validated['message'],
        ]);

        // Messages to an agent also land in that agent's CRM
        if ($agent) {
            try {
                $lead = CrmLead::create([
                    'agent_id' => $agent->id,
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'source' => 'website',
                    'status' => 'new',
                ]);
                CrmNote::create([
                    'lead_id' => $lead->id,
                    'note_type' => 'general_note',
                    'content' => $validated['message'],
                ]);
            } catch (\Throwable $e) {
                Log::warning('Could not create CRM lead from agent message: ' . $e->getMessage());
            }
        }

        try {
            $settings = Setting::current();
            $to = $agent?->email ?: $settings?->contact_email;
            if ($to) {
                $body = '<h3>New message from the website</h3>' .
                    '<p><strong>Subject:</strong> ' . e($validated['subject'] ?? 'General enquiry') . '</p>' .
                    '<p><strong>Name:</strong> ' . e($validated['name']) . '</p>' .
                    '<p><strong>Email:</strong> ' . e($validated['email']) . '</p>' .
                    '<p><strong>Phone:</strong> ' . e($validated['phone'] ?? '-') . '</p>' .
                    '<p><strong>Message:</strong><br>' . nl2br(e($validated['message'])) . '</p>';
                app(\App\Services\NotificationService::class)
                    ->sendEmail($to, 'Website message: ' . ($validated['subject'] ?? 'General enquiry'), $body);
            }
        } catch (\Throwable $e) {
            Log::warning('Contact email notification error: ' . $e->getMessage());
        }

        return back()->with('success', $agent
            ? "Message sent to {$agent->name}. They'll reply by email or phone."
            : "Message sent. We'll reply within one working day.");
    }
}
