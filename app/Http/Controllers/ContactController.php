<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function index(Request $request)
    {
        $contacts = Contact::withCount('properties')
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('phone', 'like', "%$s%")->orWhere('firm', 'like', "%$s%")))
            ->orderBy('name')->paginate(30)->withQueryString();
        return view('contacts.index', ['contacts' => $contacts, 'title' => __('Owners & brokers'), 'active' => 'contacts', 'showPhone' => $this->user()->canSeeOwnerContacts()]);
    }

    public function create()
    {
        return view('contacts.form', ['contact' => new Contact(['type' => 'owner']), 'title' => __('Add owner or broker'), 'active' => 'contacts']);
    }

    public function store(Request $request)
    {
        Contact::create($this->validated($request));
        return redirect()->route('contacts.index')->with('ok', __('Saved.'));
    }

    public function edit(Contact $contact)
    {
        abort_unless($this->user()->canSeeOwnerContacts(), 403);
        return view('contacts.form', ['contact' => $contact, 'title' => __('Edit contact'), 'active' => 'contacts']);
    }

    public function update(Request $request, Contact $contact)
    {
        abort_unless($this->user()->canSeeOwnerContacts(), 403);
        $contact->update($this->validated($request));
        return redirect()->route('contacts.index')->with('ok', __('Saved.'));
    }

    public function destroy(Contact $contact)
    {
        abort_unless($this->user()->isOwner(), 403);
        $contact->delete();
        return back()->with('ok', __('Deleted.'));
    }

    private function validated(Request $request): array
    {
        return $request->validate(['type' => 'required|in:owner,broker,developer', 'name' => 'required|string|max:120', 'phone' => 'nullable|string|max:20',
            'alt_phone' => 'nullable|string|max:20', 'email' => 'nullable|email', 'firm' => 'nullable|string|max:120', 'commission_pct' => 'nullable|numeric|min:0|max:100', 'notes' => 'nullable|string|max:3000']);
    }
}
