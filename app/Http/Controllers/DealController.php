<?php

namespace App\Http\Controllers;

use App\Models\Deal;
use App\Models\Document;
use App\Models\InboxNotification;
use App\Models\Lead;
use App\Models\Payment;
use App\Models\Property;
use App\Models\User;
use App\Services\AutomationEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DealController extends Controller
{
    public function index(Request $request)
    {
        $u = $this->user();
        $deals = Deal::with(['property', 'payments', 'partner'])
            ->when(! $u->isOwner(), fn ($q) => $q->where('staff_id', $u->id))
            ->when($request->stage, fn ($q, $v) => $q->where('stage', $v))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('client_name', 'like', "%$s%")->orWhere('client_phone', 'like', "%$s%")))
            ->latest()->paginate(25)->withQueryString();
        $stats = $u->isOwner() ? [
            'value' => Deal::where('stage', '!=', 'cancelled')->whereYear('created_at', now()->year)->sum('deal_value'),
            'commission' => Deal::where('stage', '!=', 'cancelled')->sum('commission_amount'),
            'received' => Deal::sum('commission_received'),
            'due' => Payment::whereNull('paid_date')->sum('amount'),
        ] : null;
        return view('deals.index', compact('deals', 'stats') + ['title' => __('Clients & payments'), 'active' => 'deals']);
    }

    public function create(Request $request)
    {
        $lead = $request->lead ? Lead::find($request->lead) : null;
        $deal = new Deal(['stage' => 'token', 'client_name' => $lead?->name, 'client_phone' => $lead?->phone, 'lead_id' => $lead?->id,
            'property_id' => $request->property ?? $lead?->property_id, 'partner_id' => $lead?->partner_id, 'staff_id' => $lead?->assigned_to ?? auth()->id(),
            'commission_pct' => \App\Models\Setting::get('default_commission_pct', 1), 'token_date' => today()]);
        return view('deals.form', $this->formData($deal, __('New deal')));
    }

    private function formData(Deal $deal, string $title): array
    {
        return ['deal' => $deal, 'title' => $title, 'active' => 'deals',
            'leads' => Lead::orderBy('name')->limit(500)->get(['id', 'name', 'phone']),
            'properties' => Property::orderBy('title')->get(['id', 'title', 'code', 'total_price']),
            'staff' => User::whereIn('role', ['owner', 'staff', 'telecaller'])->get(), 'partners' => User::where('role', 'partner')->get()];
    }

    private function rules(): array
    {
        return ['lead_id' => 'nullable|exists:leads,id', 'property_id' => 'nullable|exists:properties,id', 'client_name' => 'required|string|max:120', 'client_phone' => 'nullable|string|max:20',
            'deal_value' => 'required|numeric|min:0', 'commission_pct' => 'nullable|numeric|min:0|max:100', 'commission_received' => 'nullable|numeric|min:0',
            'staff_id' => 'nullable|exists:users,id', 'staff_share_pct' => 'nullable|numeric|min:0|max:100', 'partner_id' => 'nullable|exists:users,id',
            'partner_share_pct' => 'nullable|numeric|min:0|max:100', 'stage' => ['required', Rule::in(Deal::STAGES)], 'token_date' => 'nullable|date', 'registry_date' => 'nullable|date', 'notes' => 'nullable|string|max:5000'];
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $deal = Deal::create($data + ['commission_received' => 0]);
        if ($deal->lead) {
            $deal->lead->update(['stage' => 'won']);
        }
        if ($deal->property && $deal->stage !== 'cancelled') {
            $deal->property->update(['status' => 'hold']);
        }
        // Default document checklist
        foreach (['brochure' => 'Property brochure', 'kyc' => 'Buyer KYC', 'title' => 'Seller title papers', 'agreement' => 'Agreement to sell', 'receipt' => 'Payment receipts', 'noc' => 'NOC / no-dues', 'registry' => 'Registry deed', 'possession' => 'Possession letter'] as $type => $name) {
            Document::create(['deal_id' => $deal->id, 'type' => $type, 'name' => $name, 'status' => 'not_started']);
        }
        return redirect()->route('deals.show', $deal)->with('ok', __('Deal created with a document checklist.'));
    }

    public function show(Deal $deal)
    {
        $this->authorizeDeal($deal);
        $deal->load(['property', 'lead', 'payments', 'documents.uploader', 'partner', 'staff']);
        return view('deals.show', ['deal' => $deal, 'title' => $deal->client_name, 'subtitle' => $deal->property?->title, 'active' => 'deals']);
    }

    public function edit(Deal $deal)
    {
        $this->authorizeDeal($deal);
        return view('deals.form', $this->formData($deal, __('Edit deal')));
    }

    public function update(Request $request, Deal $deal)
    {
        $this->authorizeDeal($deal);
        $old = $deal->stage;
        $deal->update($request->validate($this->rules()));
        if ($old !== $deal->stage) {
            app(AutomationEngine::class)->fire('deal_stage_changed', $deal);
            if (in_array($deal->stage, ['registry', 'handover', 'closed'], true) && $deal->property) {
                $deal->property->update(['status' => $deal->property->purpose === 'rent' ? 'rented' : 'sold']);
            }
        }
        return redirect()->route('deals.show', $deal)->with('ok', __('Saved.'));
    }

    public function destroy(Deal $deal)
    {
        abort_unless($this->user()->isOwner(), 403);
        $deal->payments()->delete();
        $deal->documents()->delete();
        $deal->delete();
        return redirect()->route('deals.index')->with('ok', __('Deleted.'));
    }

    public function addPayment(Request $request, Deal $deal)
    {
        $this->authorizeDeal($deal);
        $deal->payments()->create($request->validate(['label' => 'required|string|max:120', 'amount' => 'required|numeric|min:0', 'due_date' => 'nullable|date',
            'paid_date' => 'nullable|date', 'mode' => 'nullable|in:cash,cheque,upi,bank,loan', 'reference' => 'nullable|string|max:120']));
        return back()->with('ok', __('Payment added.'));
    }

    public function markPaid(Request $request, Payment $payment)
    {
        $this->authorizeDeal($payment->deal);
        $payment->update(['paid_date' => $payment->paid_date ? null : today(), 'mode' => $request->mode ?? $payment->mode, 'reference' => $request->reference ?? $payment->reference]);
        return back()->with('ok', __('Payment updated.'));
    }

    public function deletePayment(Payment $payment)
    {
        abort_unless($this->user()->isOwner(), 403);
        $payment->delete();
        return back()->with('ok', __('Deleted.'));
    }

    public function addDocument(Request $request, Deal $deal)
    {
        $this->authorizeDeal($deal);
        $data = $request->validate(['document_id' => 'nullable|exists:documents,id', 'type' => ['required', Rule::in(Document::TYPES)], 'name' => 'required|string|max:120',
            'file' => 'nullable|file|max:20480|mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'needs_approval' => 'nullable|boolean', 'status' => 'nullable|string']);
        $doc = ! empty($data['document_id']) ? Document::where('deal_id', $deal->id)->findOrFail($data['document_id']) : new Document(['deal_id' => $deal->id]);
        $path = $request->hasFile('file') ? $request->file('file')->store('documents/'.$deal->id, 'local') : $doc->path;
        $status = $request->boolean('needs_approval') ? 'needs_approval' : ($request->hasFile('file') ? 'received' : ($data['status'] ?? $doc->status ?? 'pending'));
        $doc->fill(['type' => $data['type'], 'name' => $data['name'], 'path' => $path, 'status' => $status, 'uploaded_by' => auth()->id(),
            'version' => $doc->exists && $request->hasFile('file') && $doc->path ? $doc->version + 1 : ($doc->version ?: 1)])->save();
        if ($status === 'needs_approval') {
            InboxNotification::toOwners(__('Approval needed: :doc', ['doc' => $doc->name]), $deal->client_name, route('deals.show', $deal));
        }
        return back()->with('ok', __('Document saved.'));
    }

    public function reviewDocument(Request $request, Document $document)
    {
        $data = $request->validate(['decision' => 'required|in:approved,changes_requested,verified,sent,pending', 'note' => 'nullable|string|max:500']);
        if (in_array($data['decision'], ['approved', 'changes_requested'], true)) {
            abort_unless($this->user()->isOwner(), 403);
        }
        $document->update(['status' => $data['decision'], 'note' => $data['note'] ?? $document->note, 'approved_by' => auth()->id(), 'approved_at' => now()]);
        if ($document->uploaded_by && $document->uploaded_by !== auth()->id()) {
            InboxNotification::send($document->uploaded_by, __(':doc: :status', ['doc' => $document->name, 'status' => __(str_replace('_', ' ', $data['decision']))]), $data['note'] ?? null, route('deals.show', $document->deal_id));
        }
        return back()->with('ok', __('Saved.'));
    }

    public function downloadDocument(Document $document)
    {
        $this->authorizeDeal($document->deal);
        abort_unless($document->path && Storage::disk('local')->exists($document->path), 404);
        return Storage::disk('local')->download($document->path, \Illuminate\Support\Str::slug($document->name).'.'.pathinfo($document->path, PATHINFO_EXTENSION));
    }

    private function authorizeDeal(?Deal $deal): void
    {
        abort_unless($deal && ($this->user()->isOwner() || $deal->staff_id === $this->user()->id), 403);
    }
}
