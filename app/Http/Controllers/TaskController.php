<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $u = $this->user();
        $tab = $request->query('tab', 'today');
        $q = Task::pending()->visibleTo($u)->with(['lead', 'assignee']);
        $tasks = match ($tab) {
            'overdue' => $q->where('due_at', '<', now()->startOfDay())->orderBy('due_at'),
            'upcoming' => $q->where('due_at', '>', now()->endOfDay())->orderBy('due_at'),
            'todo' => $q->where('kind', 'todo')->latest(),
            'done' => Task::visibleTo($u)->with(['lead', 'assignee'])->whereNotNull('done_at')->latest('done_at'),
            default => $q->where(fn ($w) => $w->whereNull('due_at')->orWhere('due_at', '<=', now()->endOfDay()))->orderBy('due_at'),
        };
        $counts = [
            'today' => Task::pending()->visibleTo($u)->where(fn ($w) => $w->whereNull('due_at')->orWhere('due_at', '<=', now()->endOfDay()))->count(),
            'overdue' => Task::pending()->visibleTo($u)->where('due_at', '<', now()->startOfDay())->count(),
            'upcoming' => Task::pending()->visibleTo($u)->where('due_at', '>', now()->endOfDay())->count(),
        ];
        return view('tasks.index', ['tasks' => $tasks->paginate(40)->withQueryString(), 'tab' => $tab, 'counts' => $counts,
            'title' => __('Follow-ups & to-do'), 'active' => 'tasks', 'staff' => User::whereIn('role', ['owner', 'staff', 'telecaller'])->where('active', true)->get(),
            'leads' => Lead::visibleTo($u)->open()->orderBy('name')->limit(300)->get(['id', 'name', 'phone'])]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['title' => 'required|string|max:200', 'kind' => 'required|in:follow_up,todo,reminder', 'lead_id' => 'nullable|exists:leads,id',
            'due_at' => 'nullable|date', 'assigned_to' => 'nullable|exists:users,id', 'priority' => 'nullable|in:low,normal,high', 'notes' => 'nullable|string|max:2000']);
        if (! $this->user()->isOwner()) {
            $data['assigned_to'] = $this->user()->id;
        }
        $data['assigned_to'] ??= $this->user()->id;
        $data['created_by'] = $this->user()->id;
        Task::create($data);
        return back()->with('ok', __('Task added.'));
    }

    public function done(Task $task)
    {
        abort_unless($this->user()->isOwner() || $task->assigned_to === $this->user()->id, 403);
        $task->update(['done_at' => $task->done_at ? null : now()]);
        return back();
    }

    public function destroy(Task $task)
    {
        abort_unless($this->user()->isOwner() || $task->created_by === $this->user()->id, 403);
        $task->delete();
        return back()->with('ok', __('Deleted.'));
    }
}
