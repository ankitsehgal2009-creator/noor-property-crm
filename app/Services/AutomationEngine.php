<?php

namespace App\Services;

use App\Models\AutomationRule;
use App\Models\AutomationRun;
use App\Models\InboxNotification;
use App\Models\Lead;
use App\Models\Property;
use App\Models\Setting;
use App\Models\Task;
use App\Models\User;
use App\Models\WhatsappTemplate;
use Illuminate\Database\Eloquent\Model;

/**
 * Runs Admin-defined "when X, then Y" rules. Events fire from controllers/observers; time-based
 * triggers (stale leads, upcoming visits, payments due) run from the scheduler every 15 minutes.
 */
class AutomationEngine
{
    public function fire(string $trigger, Model $subject, array $context = []): void
    {
        foreach (AutomationRule::where('active', true)->where('trigger', $trigger)->get() as $rule) {
            if (! $this->conditionsPass($rule, $subject)) {
                continue;
            }
            $done = [];
            foreach ($rule->actions ?? [] as $action) {
                try {
                    $r = $this->run($action, $subject, $context);
                    if ($r) {
                        $done[] = $r;
                    }
                } catch (\Throwable $e) {
                    $done[] = 'error: '.mb_substr($e->getMessage(), 0, 80);
                }
            }
            $rule->increment('run_count');
            $rule->update(['last_run_at' => now()]);
            AutomationRun::create(['rule_id' => $rule->id, 'subject_type' => class_basename($subject), 'subject_id' => $subject->getKey(),
                'summary' => mb_substr($this->label($subject).' · '.(implode(', ', $done) ?: 'no action needed'), 0, 250)]);
        }
    }

    private function conditionsPass(AutomationRule $rule, Model $s): bool
    {
        foreach ($rule->conditions ?? [] as $c) {
            $field = $c['field'] ?? null;
            if (! $field || $field === 'days') {
                continue;
            }
            $actual = $s->{$field} ?? null;
            $value = $c['value'] ?? null;
            $ok = match ($c['op'] ?? 'is') {
                'is' => (string) $actual === (string) $value,
                'not' => (string) $actual !== (string) $value,
                'contains' => str_contains(strtolower((string) $actual), strtolower((string) $value)),
                'gte' => (float) $actual >= (float) $value,
                'lte' => (float) $actual <= (float) $value,
                default => true,
            };
            if (! $ok) {
                return false;
            }
        }
        return true;
    }

    private function run(array $action, Model $s, array $ctx): ?string
    {
        $lead = $s instanceof Lead ? $s : ($s->lead ?? null);
        $type = $action['type'] ?? '';
        switch ($type) {
            case 'create_task':
                if (! $lead) return null;
                Task::create(['kind' => 'follow_up', 'title' => $action['title'] ?? __('Follow up with :name', ['name' => $lead->name]),
                    'lead_id' => $lead->id, 'assigned_to' => $lead->assigned_to, 'due_at' => now()->addHours((int) ($action['in_hours'] ?? 0)), 'priority' => $action['priority'] ?? 'normal']);
                return 'task created';
            case 'assign_round_robin':
                if (! $lead || $lead->assigned_to) return null;
                $staff = User::whereIn('role', ['staff', 'telecaller'])->where('active', true)->orderBy('id')->get();
                if ($staff->isEmpty()) return null;
                $last = (int) Setting::get('rr_last_user', 0);
                $next = $staff->first(fn ($u) => $u->id > $last) ?? $staff->first();
                $lead->update(['assigned_to' => $next->id]);
                Setting::put('rr_last_user', $next->id);
                InboxNotification::send($next, __('New lead assigned: :name', ['name' => $lead->name]), $lead->phone, route('leads.show', $lead));
                return 'assigned to '.$next->name;
            case 'send_whatsapp':
                if (! $lead) return null;
                $tpl = WhatsappTemplate::find($action['template_id'] ?? 0);
                if (! $tpl) return null;
                $params = [$lead->name, $s instanceof Property ? $s->title : ($lead->property?->title ?? ''), Setting::get('business_name', '')];
                $msg = app(WhatsAppService::class)->sendTemplate($lead, $tpl, array_slice($params, 0, substr_count($tpl->body, '{{')));
                return 'WhatsApp '.$msg->status;
            case 'notify_owner':
                InboxNotification::toOwners($action['message'] ?? __('Automation: :what', ['what' => $this->label($s)]), null, $lead ? route('leads.show', $lead) : null);
                return 'owner notified';
            case 'notify_assignee':
                if ($lead?->assigned_to) {
                    InboxNotification::send($lead->assigned_to, $action['message'] ?? __('Reminder: :name', ['name' => $lead->name]), null, route('leads.show', $lead));
                    return 'staff notified';
                }
                return null;
            case 'set_temperature':
                if (! $lead) return null;
                $lead->update(['temperature' => $action['value'] ?? 'hot']);
                return 'marked '.$lead->temperature;
            case 'whatsapp_matched_buyers':
                if (! $s instanceof Property) return null;
                $tpl = WhatsappTemplate::find($action['template_id'] ?? 0);
                if (! $tpl) return null;
                $n = 0;
                foreach ($s->matchingLeads()->where('whatsapp_opt_in', true)->limit((int) ($action['limit'] ?? 50))->get() as $buyer) {
                    app(WhatsAppService::class)->sendTemplate($buyer, $tpl, array_slice([$buyer->name, $s->title, route('public.property', $s->slug)], 0, substr_count($tpl->body, '{{')));
                    $n++;
                }
                return $n.' buyers messaged';
            case 'pause_ads':
                if (! $s instanceof Property) return null;
                return app(MetaAdsService::class)->pauseForProperty($s).' ads paused';
            case 'hide_from_site':
                if (! $s instanceof Property) return null;
                $s->updateQuietly(['is_public' => false]);
                return 'hidden from site';
        }
        return null;
    }

    private function label(Model $s): string
    {
        return match (true) {
            $s instanceof Lead => $s->name,
            $s instanceof Property => $s->title,
            default => class_basename($s).' #'.$s->getKey(),
        };
    }

    /** Called by the scheduler. */
    public function runScheduled(): void
    {
        foreach (AutomationRule::where('active', true)->where('trigger', 'lead_stale')->get() as $rule) {
            $days = (int) (collect($rule->conditions ?? [])->firstWhere('field', 'days')['value'] ?? 2);
            Lead::open()->where(fn ($q) => $q->where(fn ($w) => $w->whereNull('last_contacted_at')->where('created_at', '<=', now()->subDays($days)))
                ->orWhere('last_contacted_at', '<=', now()->subDays($days)))
                ->whereNotExists(fn ($q) => $q->selectRaw(1)->from('automation_runs')->where('rule_id', $rule->id)->where('subject_type', 'Lead')
                    ->whereColumn('subject_id', 'leads.id')->where('created_at', '>=', now()->subDays($days)))
                ->limit(100)->get()->each(fn ($lead) => $this->fireOne($rule, $lead));
        }

        foreach (\App\Models\SiteVisit::with('lead')->where('status', 'scheduled')->where('reminder_sent', false)
            ->whereBetween('scheduled_at', [now(), now()->addHour()])->get() as $visit) {
            $visit->update(['reminder_sent' => true]);
            if ($visit->lead) {
                $this->fire('visit_upcoming', $visit->lead, ['visit' => $visit]);
            }
            if ($visit->staff_id) {
                InboxNotification::send($visit->staff_id, __('Site visit in 1 hour: :name', ['name' => $visit->lead?->name]), $visit->property?->title, route('visits.index'));
            }
        }

        $days = (int) Setting::get('payment_reminder_days', 3);
        foreach (\App\Models\Payment::with('deal.lead')->whereNull('paid_date')->where('reminder_sent', false)
            ->whereDate('due_date', '<=', now()->addDays($days))->get() as $pay) {
            $pay->update(['reminder_sent' => true]);
            if ($pay->deal?->lead) {
                $this->fire('payment_due', $pay->deal->lead, ['payment' => $pay]);
            }
            InboxNotification::toOwners(__('Payment due :date: :client', ['date' => $pay->due_date?->format('d M'), 'client' => $pay->deal?->client_name]), \App\Support\Money::inr($pay->amount), route('deals.show', $pay->deal_id));
        }

        // Follow-up reminders
        foreach (Task::pending()->where('notified', false)->whereNotNull('assigned_to')->where('due_at', '<=', now()->addMinutes(15))->limit(200)->get() as $task) {
            $task->update(['notified' => true]);
            InboxNotification::send($task->assigned_to, __('Due now: :title', ['title' => $task->title]), $task->lead?->phone, $task->lead_id ? route('leads.show', $task->lead_id) : route('tasks.index'));
        }
    }

    private function fireOne(AutomationRule $rule, Model $s): void
    {
        $done = [];
        foreach ($rule->actions ?? [] as $action) {
            try {
                if ($r = $this->run($action, $s, [])) {
                    $done[] = $r;
                }
            } catch (\Throwable $e) {
                $done[] = 'error';
            }
        }
        $rule->increment('run_count');
        $rule->update(['last_run_at' => now()]);
        AutomationRun::create(['rule_id' => $rule->id, 'subject_type' => class_basename($s), 'subject_id' => $s->getKey(), 'summary' => mb_substr($this->label($s).' · '.implode(', ', $done), 0, 250)]);
    }
}
