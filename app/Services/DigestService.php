<?php

namespace App\Services;

use App\Models\Deal;
use App\Models\Document;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\SiteVisit;
use App\Models\SocialPost;
use App\Models\Task;
use App\Models\User;
use App\Models\WhatsappTemplate;
use App\Support\Money;
use Illuminate\Support\Facades\Mail;

/** The owner's 8 am daily digest, by email and/or WhatsApp. */
class DigestService
{
    public function build(): array
    {
        $y = [now()->subDay()->startOfDay(), now()->subDay()->endOfDay()];
        $newLeads = Lead::whereBetween('created_at', $y);
        $best = User::whereIn('role', ['staff', 'telecaller'])->get()->map(fn ($u) => [$u, LeadActivity::where('user_id', $u->id)->where('type', 'call')->whereBetween('created_at', $y)->count()])->sortByDesc(1)->first();
        $bySource = (clone $newLeads)->selectRaw('source, count(*) n')->groupBy('source')->pluck('n', 'source')->map(fn ($n, $s) => $n.' '.__($s))->implode(', ');
        return [
            'yesterday' => array_filter([
                __(':n new leads', ['n' => (clone $newLeads)->count()]).($bySource ? ' · '.$bySource : ''),
                __(':n site visits done', ['n' => SiteVisit::whereBetween('scheduled_at', $y)->where('status', 'done')->count()]),
                ($d = Deal::whereBetween('created_at', $y)->count()) ? __(':n new bookings', ['n' => $d]) : null,
                $best && $best[1] ? __('Best staff: :name · :n calls', ['name' => $best[0]->name, 'n' => $best[1]]) : null,
            ]),
            'needs_you' => array_filter([
                ($a = Document::where('status', 'needs_approval')->count()) ? __(':n documents waiting for approval', ['n' => $a]) : null,
                ($o = Task::pending()->where('due_at', '<', now()->startOfDay())->count()) ? __(':n follow-ups overdue', ['n' => $o]) : null,
                ($p = SocialPost::where('status', 'needs_approval')->count()) ? __(':n posts waiting for approval', ['n' => $p]) : null,
                ($c = \App\Models\Campaign::where('status', 'pending_approval')->count()) ? __(':n campaigns waiting for approval', ['n' => $c]) : null,
            ]),
            'today' => array_filter([
                __(':n site visits', ['n' => SiteVisit::whereDate('scheduled_at', today())->count()]).(($f = SiteVisit::whereDate('scheduled_at', today())->orderBy('scheduled_at')->first()) ? ' · '.__('first at :t', ['t' => $f->scheduled_at->format('h:i A')]) : ''),
                ($pd = Payment::whereNull('paid_date')->whereDate('due_date', today())->sum('amount')) ? __('Payments due today: :a', ['a' => Money::inr($pd)]) : null,
                __(':n follow-ups due', ['n' => Task::pending()->whereDate('due_at', today())->count()]),
            ]),
        ];
    }

    public function text(): string
    {
        $d = $this->build();
        $out = __('Good morning').' – '.Setting::get('business_name', 'NOOR Property')."\n";
        foreach (['yesterday' => __('Yesterday'), 'needs_you' => __('Needs you'), 'today' => __('Today')] as $k => $label) {
            if ($d[$k]) {
                $out .= "\n*{$label}*\n• ".implode("\n• ", $d[$k])."\n";
            }
        }
        return $out."\n".route('dashboard');
    }

    public function send(): string
    {
        $text = $this->text();
        $done = [];
        foreach (User::where('role', 'owner')->where('active', true)->get() as $owner) {
            if (Setting::get('digest_email', true) && $owner->email) {
                try {
                    Mail::raw($text, fn ($m) => $m->to($owner->email)->subject(__('Daily digest').' · '.now()->format('d M')));
                    $done[] = 'email';
                } catch (\Throwable) {
                }
            }
            if (Setting::get('digest_whatsapp', false) && $owner->phone && ($tpl = WhatsappTemplate::where('name', Setting::get('digest_template', 'daily_digest'))->first())) {
                app(WhatsAppService::class)->sendTemplate($owner->phone, $tpl, [mb_substr(str_replace("\n", ' | ', $text), 0, 900)]);
                $done[] = 'whatsapp';
            }
        }
        return $done ? implode(', ', array_unique($done)) : __('nothing to send (check digest settings)');
    }
}
