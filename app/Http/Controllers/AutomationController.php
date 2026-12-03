<?php

namespace App\Http\Controllers;

use App\Models\AutomationRule;
use App\Models\AutomationRun;
use App\Models\WhatsappTemplate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AutomationController extends Controller
{
    public function index()
    {
        return view('automations.index', ['rules' => AutomationRule::orderBy('id')->get(), 'runs' => AutomationRun::with('rule')->latest()->limit(15)->get(),
            'week' => AutomationRun::where('created_at', '>=', now()->subWeek())->count(), 'title' => __('Automations'), 'active' => 'automations']);
    }

    public function create()
    {
        return view('automations.form', ['rule' => new AutomationRule(['trigger' => 'lead_created', 'active' => true, 'actions' => [['type' => 'create_task']], 'conditions' => []]),
            'templates' => WhatsappTemplate::orderBy('name')->get(), 'title' => __('New rule'), 'active' => 'automations']);
    }

    public function store(Request $request)
    {
        AutomationRule::create($this->data($request));
        return redirect()->route('automations.index')->with('ok', __('Rule saved.'));
    }

    public function edit(AutomationRule $automation)
    {
        return view('automations.form', ['rule' => $automation, 'templates' => WhatsappTemplate::orderBy('name')->get(), 'title' => __('Edit rule'), 'active' => 'automations']);
    }

    public function update(Request $request, AutomationRule $automation)
    {
        $automation->update($this->data($request));
        return redirect()->route('automations.index')->with('ok', __('Rule saved.'));
    }

    public function destroy(AutomationRule $automation)
    {
        $automation->delete();
        return redirect()->route('automations.index')->with('ok', __('Deleted.'));
    }

    public function toggle(AutomationRule $automation)
    {
        $automation->update(['active' => ! $automation->active]);
        return back();
    }

    private function data(Request $request): array
    {
        $actions = array_values(array_filter((array) $request->input('actions', []), fn ($a) => ! empty($a['type'])));
        foreach ($actions as &$a) {
            if (($a['type'] ?? '') === 'set_temperature' && ! empty($a['message'])) {
                $a['value'] = strtolower($a['message']);
                unset($a['message']);
            }
        }
        $request->merge(['actions' => $actions]);
        $d = $request->validate([
            'name' => 'required|string|max:120', 'trigger' => ['required', Rule::in(array_keys(AutomationRule::TRIGGERS))],
            'conditions' => 'nullable|array', 'conditions.*.field' => 'nullable|string|max:40', 'conditions.*.op' => 'nullable|in:is,not,contains,gte,lte', 'conditions.*.value' => 'nullable|string|max:120',
            'actions' => 'required|array|min:1', 'actions.*.type' => ['required', Rule::in(array_keys(AutomationRule::ACTIONS))],
            'actions.*.template_id' => 'nullable|integer', 'actions.*.in_hours' => 'nullable|integer|min:0|max:720', 'actions.*.value' => 'nullable|string|max:20',
            'actions.*.message' => 'nullable|string|max:200', 'actions.*.title' => 'nullable|string|max:200',
        ]);
        $d['conditions'] = array_values(array_filter($d['conditions'] ?? [], fn ($c) => ! empty($c['field'])));
        $d['actions'] = array_values(array_map(fn ($a) => array_filter($a, fn ($v) => $v !== null && $v !== ''), $d['actions']));
        $d['active'] = $request->boolean('active', true);
        return $d;
    }
}
