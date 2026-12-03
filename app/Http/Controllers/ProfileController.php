<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\Theme;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function locale(Request $request, string $locale)
    {
        $request->session()->put('locale', $locale);
        $request->user()?->update(['locale' => $locale]);
        return back();
    }

    public function show()
    {
        return view('profile', ['title' => __('My profile'), 'active' => '']);
    }

    public function update(Request $request)
    {
        $u = $this->user();
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'phone' => 'nullable|string|max:20',
            'locale' => 'required|in:en,hi',
            'theme' => ['nullable', Rule::in(array_keys(Theme::enabledThemes()))],
            'accent' => ['nullable', Rule::in(array_keys(Theme::ACCENTS))],
            'nav_style' => ['nullable', Rule::in(array_keys(Theme::NAV_STYLES))],
            'password' => 'nullable|min:8|confirmed',
        ]);
        if (! Setting::get('theme_user_choice', true) || ($u->isStaff() && ! Setting::get('theme_staff_choice', false))) {
            unset($data['theme'], $data['accent'], $data['nav_style']);
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $u->update($data);
        session(['locale' => $u->locale]);
        return back()->with('ok', __('Saved.'));
    }
}
