<?php

namespace App\Services;

use App\Models\InboxNotification;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Property;
use App\Models\User;

/** One place that turns a website enquiry (built-in site or WordPress) into a lead, without duplicates. */
class LeadIntake
{
    public function website(array $d, ?Property $property, string $where = 'website'): Lead
    {
        $phone = Lead::normalizePhone($d['phone']);
        $consent = ! empty($d['consent']);
        $lead = Lead::where('phone', $phone)->first();
        if (! $lead) {
            $lead = Lead::create(['name' => $d['name'], 'phone' => $phone, 'email' => $d['email'] ?? null, 'source' => 'website', 'property_id' => $property?->id,
                'property_type' => $property?->type, 'preferred_sectors' => $property?->sector, 'notes' => $d['message'] ?? null, 'whatsapp_opt_in' => $consent,
                'opt_in_source' => $consent ? 'website form consent' : null, 'opt_in_at' => $consent ? now() : null, 'campaign' => $d['campaign'] ?? null]);
            app(AutomationEngine::class)->fire('lead_created', $lead);
        } elseif ($consent && ! $lead->whatsapp_opt_in) {
            $lead->update(['whatsapp_opt_in' => true, 'opt_in_source' => 'website form consent', 'opt_in_at' => now()]);
        }
        $body = __('Website enquiry').($where !== 'website' ? ' ('.$where.')' : '').($property ? ': '.$property->title : '')
            .(! empty($d['want_visit']) ? ' · '.__('wants a site visit') : '').(! empty($d['message']) ? "\n".$d['message'] : '')
            .(! empty($d['page_url']) ? "\n".$d['page_url'] : '');
        LeadActivity::create(['lead_id' => $lead->id, 'type' => 'system', 'body' => $body]);
        InboxNotification::send($lead->assigned_to ?? User::where('role', 'owner')->value('id'), __('Website enquiry from :name', ['name' => $lead->name]), $property?->title, route('leads.show', $lead));
        return $lead;
    }
}
