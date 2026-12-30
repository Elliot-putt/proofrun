<?php

namespace App\Http\Controllers\Runs;

use App\Actions\Fixes\RequestFix;
use App\Http\Controllers\Controller;
use App\Models\TestRun;
use Illuminate\Http\RedirectResponse;

class RunFixController extends Controller
{
    public function store(TestRun $run, RequestFix $fix): RedirectResponse
    {
        $refusal = $fix->refusal($run);

        if ($refusal !== null) {
            return back()->with('error', $refusal);
        }

        $fix->handle($run);

        return back();
    }
}
