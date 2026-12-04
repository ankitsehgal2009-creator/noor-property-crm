<?php

namespace Database\Seeders;

use App\Models\Contact;
use App\Models\Deal;
use App\Models\Document;
use App\Models\Lead;
use App\Models\Payment;
use App\Models\Property;
use App\Models\SiteVisit;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Sample data for demos and testing. Not for a live broker. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        User::withoutGlobalScope('tenant')->firstOrCreate(['email' => 'admin@noor.test'], ['name' => 'Er. Ankit Sehgal', 'password' => 'password', 'role' => 'super_admin']);
        $tenant = \App\Models\Tenant::where('slug', 'noor-property')->first();
        if (! $tenant) {
            [$tenant] = app(\App\Services\TenantProvisioner::class)->create(['business_name' => 'NOOR Property', 'slug' => 'noor-property', 'owner_name' => 'Rahul Sharma',
                'email' => 'owner@noor.test', 'password' => 'password', 'phone' => '9800000001', 'city' => 'New Chandigarh',
                'plan_id' => \App\Models\Plan::where('slug', 'pro')->value('id'), 'trial_days' => 0, 'subscription_ends_at' => now()->addYear()]);
        }
        \App\Support\Tenancy::run($tenant, fn () => $this->demo());
    }

    private function demo(): void
    {
        $owner = User::where('email', 'owner@noor.test')->first();
        $owner->update(['phone' => '9800000001']);
        $s1 = User::firstOrCreate(['email' => 'gurpreet@noor.test'], ['name' => 'Gurpreet Kaur', 'password' => 'password', 'role' => 'staff']);
        $s2 = User::firstOrCreate(['email' => 'simran@noor.test'], ['name' => 'Simran Gill', 'password' => 'password', 'role' => 'staff']);
        $partner = User::firstOrCreate(['email' => 'partner@noor.test'], ['name' => 'Sandeep Kumar', 'company' => 'Kharar Realty', 'area' => 'Kharar', 'commission_pct' => 1, 'password' => 'password', 'role' => 'partner']);

        if (Property::count()) {
            return;
        }
        $c = Contact::create(['type' => 'owner', 'name' => 'Harjit Singh', 'phone' => '9811111111']);
        $props = [
            ['250 sq yd corner plot, Sector 5', 'plot', 'Sector 5', 250, 'sqyd', 42000, true, true],
            ['300 sq yd park facing plot, Sector 3', 'plot', 'Sector 3', 300, 'sqyd', 39500, false, true],
            ['200 sq yd plot, Sector 6', 'plot', 'Sector 6', 200, 'sqyd', 36000, false, false],
            ['3 BHK independent floor, Sector 4', 'floor', 'Sector 4', 1650, 'sqft', 5200, false, false],
            ['3 BHK flat, Tower B 7th floor', 'flat', 'Mullanpur', 1450, 'sqft', 5800, false, false],
            ['Commercial booth, Main road', 'booth', 'Sector 2', 120, 'sqyd', 95000, true, false],
        ];
        foreach ($props as $i => [$t, $type, $sector, $area, $unit, $rate, $corner, $park]) {
            Property::create(['title' => $t, 'type' => $type, 'sector' => $sector, 'city' => 'New Chandigarh', 'area' => $area, 'area_unit' => $unit, 'rate' => $rate,
                'plc_pct' => $corner ? 5 : 0, 'corner' => $corner, 'park_facing' => $park, 'status' => 'available', 'featured' => $i < 3, 'contact_id' => $c->id,
                'facing' => ['East', 'North', 'West'][$i % 3], 'road_width' => '40 ft', 'description' => 'Sample listing for demonstration.', 'seo_approved' => true]);
        }

        $leads = [
            ['Amit Verma', '9876500001', 'plot', 'Sector 3, Sector 5', 9000000, 12500000, 'negotiation', 'hot', 'walk_in', $s1],
            ['Simran Kaur', '9876500002', 'floor', 'Sector 4', 7000000, 9000000, 'visit', 'warm', 'website', $s2],
            ['Harpreet Singh', '9876500003', 'booth', 'Sector 2', null, 12000000, 'contacted', 'warm', 'phone', $s1],
            ['Neha Gupta', '9876500004', 'flat', 'Mullanpur', 6000000, 9000000, 'new', 'warm', 'instagram', null],
            ['Rohit Mehra', '9876500005', 'plot', 'Sector 5, Sector 6', 7000000, 11000000, 'new', 'cold', 'meta_ad', $s2],
            ['Pooja Jain', '9876500006', 'plot', 'Sector 6', 6500000, 8000000, 'contacted', 'hot', 'partner', null],
        ];
        foreach ($leads as [$n, $ph, $type, $sec, $min, $max, $stage, $temp, $src, $staff]) {
            $l = Lead::create(['name' => $n, 'phone' => $ph, 'property_type' => $type, 'preferred_sectors' => $sec, 'budget_min' => $min, 'budget_max' => $max, 'stage' => $stage,
                'temperature' => $temp, 'source' => $src, 'assigned_to' => $staff?->id, 'partner_id' => $src === 'partner' ? $partner->id : null, 'whatsapp_opt_in' => true, 'opt_in_source' => 'demo']);
            Task::create(['kind' => 'follow_up', 'title' => 'Follow up with '.$n, 'lead_id' => $l->id, 'assigned_to' => $staff?->id ?? $owner->id, 'due_at' => now()->setTime(10 + count($leads) % 7, 30)]);
        }
        Task::create(['kind' => 'todo', 'title' => 'Update rate sheet for Sector 5', 'assigned_to' => $owner->id]);
        SiteVisit::create(['lead_id' => Lead::first()->id, 'property_id' => Property::first()->id, 'staff_id' => $s1->id, 'scheduled_at' => now()->setTime(16, 30)]);

        $deal = Deal::create(['lead_id' => Lead::first()->id, 'property_id' => Property::skip(1)->first()->id, 'client_name' => 'Amit Verma', 'client_phone' => '9876500001',
            'deal_value' => 11850000, 'commission_pct' => 1, 'staff_id' => $s1->id, 'stage' => 'agreement', 'token_date' => now()->subDays(5)]);
        Payment::create(['deal_id' => $deal->id, 'label' => 'Token', 'amount' => 500000, 'due_date' => now()->subDays(5), 'paid_date' => now()->subDays(5), 'mode' => 'upi']);
        Payment::create(['deal_id' => $deal->id, 'label' => '40% second installment', 'amount' => 4740000, 'due_date' => now()->addDays(5)]);
        foreach (['brochure' => ['Property brochure', 'sent'], 'kyc' => ['Buyer KYC', 'verified'], 'agreement' => ['Agreement to sell', 'needs_approval'], 'registry' => ['Registry deed', 'not_started']] as $type => [$name, $status]) {
            Document::create(['deal_id' => $deal->id, 'type' => $type, 'name' => $name, 'status' => $status]);
        }
    }
}
