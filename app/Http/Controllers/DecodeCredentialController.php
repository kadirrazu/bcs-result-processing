<?php

namespace App\Http\Controllers;

use App\Enums\DecodeCredentialDesignation;
use App\Enums\DecodeCredentialRole;
use App\Models\DecodeCredential;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class DecodeCredentialController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', \App\Models\User::class);

        return view('decode.credentials', [
            'credentials' => DecodeCredential::query()->orderBy('name')->paginate(25),
        ]);
    }

    public function create(): View
    {
        $this->authorize('viewAny', \App\Models\User::class);

        return view('decode.credential-form', ['credential' => new DecodeCredential()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', \App\Models\User::class);
        $credential = new DecodeCredential();
        $credential->fill($this->validated($request, $credential))->save();

        return redirect()->route('decode-credentials.index')->with('success', 'Decode credential created.');
    }

    public function edit(DecodeCredential $decodeCredential): View
    {
        $this->authorize('viewAny', \App\Models\User::class);

        return view('decode.credential-form', ['credential' => $decodeCredential]);
    }

    public function update(Request $request, DecodeCredential $decodeCredential): RedirectResponse
    {
        $this->authorize('viewAny', \App\Models\User::class);
        $decodeCredential->fill($this->validated($request, $decodeCredential))->save();

        return redirect()->route('decode-credentials.index')->with('success', 'Decode credential updated.');
    }

    public function destroy(DecodeCredential $decodeCredential): RedirectResponse
    {
        $this->authorize('viewAny', \App\Models\User::class);
        $decodeCredential->delete();

        return redirect()->route('decode-credentials.index')->with('success', 'Decode credential removed.');
    }

    private function validated(Request $request, DecodeCredential $credential): array
    {
        $input = $request->input('username');
        if (is_string($input)) {
            $request->merge(['username' => strtolower($input)]);
        }
        $username = Rule::unique('decode_credentials', 'username');

        $values = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255'],
            'username' => ['required', 'string', 'regex:/^[a-z0-9._-]+$/D', 'max:100', $username->ignore($credential)],
            'password' => [$credential->exists ? 'nullable' : 'required', 'bail', 'string', 'min:8', 'max:72', 'confirmed',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail('The password must fit within 72 bytes and contain no null character.');
                    }
                }],
            'designation' => [$credential->exists ? 'nullable' : 'required', Rule::enum(DecodeCredentialDesignation::class)],
            'role' => ['required', Rule::enum(DecodeCredentialRole::class)],
        ]);

        if (isset($values['password'])) {
            $values['password'] = Hash::make($values['password']);
        } else {
            unset($values['password']);
        }

        return $values;
    }
}
