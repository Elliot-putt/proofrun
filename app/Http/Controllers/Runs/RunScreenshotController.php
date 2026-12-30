<?php

namespace App\Http\Controllers\Runs;

use App\Http\Controllers\Controller;
use App\Models\TestRun;
use App\Services\Runs\ScreenshotStore;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RunScreenshotController extends Controller
{
    public function __invoke(TestRun $run, string $name, ScreenshotStore $screenshots): StreamedResponse
    {
        return $screenshots->response($run, $name);
    }
}
