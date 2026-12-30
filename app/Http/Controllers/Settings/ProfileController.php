<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Account\DeleteAccount;
use App\Actions\Account\UpdateProfile;
use App\Data\Account\ApiTokenData;
use App\Data\Account\TokenAbilityData;
use App\Enums\TokenAbility;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\DeleteAccountRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
            'tokens' => ApiTokenData::collect($request->user()->tokens()->latest('id')->get()),
            'abilities' => TokenAbilityData::collect(TokenAbility::forUsers()),
            'apiToken' => $request->session()->get('apiToken'),
            'apiUrl' => url('api'),
        ]);
    }

    public function update(ProfileUpdateRequest $request, UpdateProfile $update): RedirectResponse
    {
        $update->handle($request->user(), $request->validated());

        return to_route('profile.edit');
    }

    public function destroy(DeleteAccountRequest $request, DeleteAccount $delete): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();
        $delete->handle($user);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
