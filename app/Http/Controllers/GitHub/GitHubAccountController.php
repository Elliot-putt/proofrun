<?php

namespace App\Http\Controllers\GitHub;

use App\Http\Controllers\Controller;
use App\Models\GitHubAccount;
use Illuminate\Http\RedirectResponse;

class GitHubAccountController extends Controller
{
    public function destroy(GitHubAccount $account): RedirectResponse
    {
        $account->delete();

        return back()->with('status', "Disconnected {$account->login}.");
    }
}
