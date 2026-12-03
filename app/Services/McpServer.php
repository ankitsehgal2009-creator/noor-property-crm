<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\McpToken;
use App\Models\Property;
use App\Models\SiteVisit;
use App\Models\Task;
use App\Support\Money;

/**
 * Model Context Protocol server (JSON-RPC 2.0 over HTTP POST at /mcp).
 * Lets Claude, ChatGPT or Gemini read and update the CRM with a scoped, revocable token.
 * Phone numbers are masked unless the token is allowed to see contacts.
 */
class McpServer
{
    public const PROTOCOL = '2025-06-18';

    public function __construct(private McpToken $token) {}

    public function handle(array $req): ?array
    {
        $id = $req['id'] ?? null;
        $method = $req['method'] ?? '';
        if ($id === null && str_starts_with($method, 'notifications/')) {
            return null;
        }
        try {
            $result = match ($method) {
                'initialize' => ['protocolVersion' => self::PROTOCOL, 'capabilities' => ['tools' => ['listChanged' => false]],
                    'serverInfo' => ['name' => 'noor-property-crm', 'version' => \App\Support\Version::current()],
                    'instructions' => 'Property broker CRM for '.\App\Models\Setting::get('business_name', 'NOOR Property').'. Amounts are INR. Use find_properties to match buyers.'],
                'ping' => (object) [],
                'tools/list' => ['tools' => $this->tools()],
                'tools/call' => $this->call($req['params']['name'] ?? '', $req['params']['arguments'] ?? []),
                default => throw new \InvalidArgumentException('Method not found: '.$method),
            };
            return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $result];
        } catch (\InvalidArgumentException $e) {
            return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => -32601, 'message' => $e->getMessage()]];
        } catch (\Throwable $e) {
            return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => -32603, 'message' => $e->getMessage()]];
        }
    }

    private function tools(): array
    {
        $s = fn (array $props, array $req = []) => ['type' => 'object', 'properties' => (object) $props, 'required' => $req];
        $tools = [
            ['name' => 'today_summary', 'description' => "Today's follow-ups, overdue tasks, site visits and new leads.", 'inputSchema' => $s([])],
            ['name' => 'search_leads', 'description' => 'Search leads by name, phone, stage, temperature or source.', 'inputSchema' => $s([
                'query' => ['type' => 'string'], 'stage' => ['type' => 'string', 'enum' => Lead::STAGES], 'temperature' => ['type' => 'string', 'enum' => Lead::TEMPS],
                'limit' => ['type' => 'integer', 'default' => 20]])],
            ['name' => 'get_lead', 'description' => 'Full details of one lead with recent activity and matching properties.', 'inputSchema' => $s(['id' => ['type' => 'integer']], ['id'])],
            ['name' => 'find_properties', 'description' => 'Find available properties by type, sector, budget (INR) and area.', 'inputSchema' => $s([
                'type' => ['type' => 'string', 'enum' => Property::TYPES], 'sector' => ['type' => 'string'], 'max_price' => ['type' => 'number'],
                'min_price' => ['type' => 'number'], 'purpose' => ['type' => 'string', 'enum' => ['sale', 'rent']], 'limit' => ['type' => 'integer', 'default' => 10]])],
            ['name' => 'pipeline_report', 'description' => 'Lead counts by stage and source, and deals this month.', 'inputSchema' => $s([])],
        ];
        if ($this->token->can_write) {
            $tools[] = ['name' => 'add_lead', 'description' => 'Create a new lead.', 'inputSchema' => $s([
                'name' => ['type' => 'string'], 'phone' => ['type' => 'string'], 'property_type' => ['type' => 'string'], 'budget_max' => ['type' => 'number'],
                'preferred_sectors' => ['type' => 'string'], 'source' => ['type' => 'string'], 'notes' => ['type' => 'string']], ['name', 'phone'])];
            $tools[] = ['name' => 'add_note', 'description' => 'Add a note or call log to a lead.', 'inputSchema' => $s(['lead_id' => ['type' => 'integer'], 'note' => ['type' => 'string']], ['lead_id', 'note'])];
            $tools[] = ['name' => 'add_followup', 'description' => 'Schedule a follow-up for a lead.', 'inputSchema' => $s([
                'lead_id' => ['type' => 'integer'], 'title' => ['type' => 'string'], 'due' => ['type' => 'string', 'description' => 'ISO date-time']], ['lead_id', 'due'])];
        }
        return $tools;
    }

    private function call(string $name, array $a): array
    {
        $user = $this->token->user;
        $data = match ($name) {
            'today_summary' => [
                'follow_ups_due' => Task::pending()->visibleTo($user)->whereDate('due_at', today())->with('lead')->get()->map(fn ($t) => ['title' => $t->title, 'lead' => $t->lead?->name, 'due' => $t->due_at?->format('H:i')]),
                'overdue' => Task::pending()->visibleTo($user)->where('due_at', '<', now()->startOfDay())->count(),
                'site_visits' => SiteVisit::with(['lead', 'property'])->whereDate('scheduled_at', today())->get()->map(fn ($v) => ['time' => $v->scheduled_at->format('H:i'), 'lead' => $v->lead?->name, 'property' => $v->property?->title]),
                'new_leads_today' => Lead::visibleTo($user)->whereDate('created_at', today())->count(),
            ],
            'search_leads' => Lead::visibleTo($user)
                ->when($a['query'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('name', 'like', "%$v%")->orWhere('phone', 'like', "%$v%")))
                ->when($a['stage'] ?? null, fn ($q, $v) => $q->where('stage', $v))
                ->when($a['temperature'] ?? null, fn ($q, $v) => $q->where('temperature', $v))
                ->latest()->limit(min(50, (int) ($a['limit'] ?? 20)))->get()->map(fn ($l) => $this->leadRow($l)),
            'get_lead' => $this->leadDetail(Lead::visibleTo($user)->findOrFail((int) $a['id'])),
            'find_properties' => Property::where('status', 'available')
                ->when($a['type'] ?? null, fn ($q, $v) => $q->where('type', $v))
                ->when($a['sector'] ?? null, fn ($q, $v) => $q->where('sector', 'like', "%$v%"))
                ->when($a['purpose'] ?? null, fn ($q, $v) => $q->where('purpose', $v))
                ->when($a['max_price'] ?? null, fn ($q, $v) => $q->where('total_price', '<=', $v))
                ->when($a['min_price'] ?? null, fn ($q, $v) => $q->where('total_price', '>=', $v))
                ->limit(min(30, (int) ($a['limit'] ?? 10)))->get()->map(fn ($p) => $this->propRow($p)),
            'pipeline_report' => [
                'by_stage' => Lead::visibleTo($user)->selectRaw('stage, count(*) n')->groupBy('stage')->pluck('n', 'stage'),
                'by_source' => Lead::visibleTo($user)->selectRaw('source, count(*) n')->groupBy('source')->pluck('n', 'source'),
                'deals_this_month' => $user->isOwner() ? \App\Models\Deal::where('created_at', '>=', now()->startOfMonth())->count() : null,
            ],
            'add_lead' => $this->write(function () use ($a, $user) {
                $lead = Lead::create(['name' => $a['name'], 'phone' => Lead::normalizePhone($a['phone']), 'property_type' => $a['property_type'] ?? null,
                    'budget_max' => $a['budget_max'] ?? null, 'preferred_sectors' => $a['preferred_sectors'] ?? null, 'source' => $a['source'] ?? 'phone',
                    'notes' => $a['notes'] ?? null, 'created_by' => $user->id, 'assigned_to' => $user->isStaff() ? $user->id : null]);
                app(AutomationEngine::class)->fire('lead_created', $lead);
                return ['created' => $this->leadRow($lead)];
            }),
            'add_note' => $this->write(function () use ($a, $user) {
                $lead = Lead::visibleTo($user)->findOrFail((int) $a['lead_id']);
                LeadActivity::create(['lead_id' => $lead->id, 'user_id' => $user->id, 'type' => 'note', 'body' => '[via AI] '.$a['note']]);
                return ['ok' => true];
            }),
            'add_followup' => $this->write(function () use ($a, $user) {
                $lead = Lead::visibleTo($user)->findOrFail((int) $a['lead_id']);
                $t = Task::create(['kind' => 'follow_up', 'title' => $a['title'] ?? 'Follow up with '.$lead->name, 'lead_id' => $lead->id,
                    'assigned_to' => $lead->assigned_to ?? $user->id, 'due_at' => \Carbon\Carbon::parse($a['due']), 'created_by' => $user->id]);
                return ['task_id' => $t->id, 'due' => $t->due_at->toDateTimeString()];
            }),
            default => throw new \InvalidArgumentException('Unknown tool: '.$name),
        };
        \App\Models\AiUsageLog::create(['user_id' => $user->id, 'feature' => 'mcp', 'provider' => 'mcp', 'model' => $name, 'success' => true]);
        return ['content' => [['type' => 'text', 'text' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)]]];
    }

    private function write(callable $fn): array
    {
        if (! $this->token->can_write) {
            throw new \RuntimeException('This token is read-only.');
        }
        return $fn();
    }

    private function phone(?string $p): ?string
    {
        if (! $p || $this->token->can_see_contacts) {
            return $p;
        }
        return substr($p, 0, 2).str_repeat('•', max(0, strlen($p) - 4)).substr($p, -2);
    }

    private function leadRow(Lead $l): array
    {
        return ['id' => $l->id, 'name' => $l->name, 'phone' => $this->phone($l->phone), 'stage' => $l->stage, 'temperature' => $l->temperature,
            'source' => $l->source, 'wants' => trim(($l->property_type ?? '').' '.($l->preferred_sectors ?? '')), 'budget' => $l->budgetLabel(),
            'next_follow_up' => $l->next_follow_up?->toDateString()];
    }

    private function leadDetail(Lead $l): array
    {
        return $this->leadRow($l) + [
            'notes' => $l->notes,
            'recent_activity' => $l->activities()->limit(10)->get()->map(fn ($a) => ['when' => $a->created_at->toDateTimeString(), 'type' => $a->type, 'text' => $a->body]),
            'matching_properties' => $l->matchingProperties()->limit(5)->get()->map(fn ($p) => $this->propRow($p)),
        ];
    }

    private function propRow(Property $p): array
    {
        return ['id' => $p->id, 'code' => $p->code, 'title' => $p->title, 'type' => $p->type, 'sector' => $p->sector, 'area' => $p->areaLabel(),
            'rate' => $p->rate ? Money::inr($p->rate).' per '.$p->area_unit : null, 'total' => Money::short($p->total_price),
            'status' => $p->status, 'link' => $p->is_public ? route('public.property', $p->slug) : null];
    }
}
