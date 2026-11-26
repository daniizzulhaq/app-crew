<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Models\OperationRun;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class OperationsController extends Controller
{
    public function __invoke(Request $request)
    {
        abort_unless($request->user()->can('settings.view'), 403);

        return view('system.operations', [
            'backup' => OperationRun::where('type', 'backup')->where('status', 'success')->latest('id')->first(),
            'reminder' => OperationRun::where('type', 'expiry-reminder')->latest('id')->first(),
            'heartbeat' => Cache::get('operations.scheduler'),
            'mailer' => config('mail.default'),
            'runs' => OperationRun::latest('id')->paginate(20),
        ]);
    }
}
