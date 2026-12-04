<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class AutomationRule extends Model
{
    use BelongsToTenant;
    public const TRIGGERS = [
        'lead_created' => 'A new lead is added',
        'lead_stale' => 'Lead not contacted for some days',
        'visit_booked' => 'A site visit is booked',
        'visit_upcoming' => 'A site visit is about to start',
        'price_dropped' => 'A property price is reduced',
        'payment_due' => 'A payment is due soon',
        'property_sold' => 'A property is marked sold',
        'deal_stage_changed' => 'A deal moves to a new stage',
    ];

    public const ACTIONS = [
        'create_task' => 'Create a task for the assigned staff',
        'assign_round_robin' => 'Assign to staff (round-robin)',
        'send_whatsapp' => 'Send a WhatsApp template',
        'notify_owner' => 'Notify the owner',
        'notify_assignee' => 'Notify the assigned staff',
        'set_temperature' => 'Set lead temperature',
        'whatsapp_matched_buyers' => 'WhatsApp matched buyers (opted in only)',
        'pause_ads' => 'Pause ads for the property',
        'hide_from_site' => 'Hide the property from the public site',
    ];

    protected $fillable = ['name', 'trigger', 'conditions', 'actions', 'active', 'run_count', 'last_run_at'];

    protected function casts(): array { return ['conditions' => 'array', 'actions' => 'array', 'active' => 'boolean', 'last_run_at' => 'datetime']; }

    public function runs() { return $this->hasMany(AutomationRun::class, 'rule_id')->latest(); }
}
