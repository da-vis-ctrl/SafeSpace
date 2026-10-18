<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RecoveryCodeController extends Controller
{
    /**
     * Shown ONCE. The plain codes exist only as "flash" data in the session,
     * which Laravel deletes automatically after this one request.
     */
    public function show(Request $request): Response
    {
        $codes = $request->session()->get('recovery_codes');

        if (empty($codes)) {
            return redirect()->route('dashboard');
        }

        return response()
            ->view('auth.recovery-codes', ['codes' => $codes])
            ->header('Cache-Control', 'no-store, private'); // the browser must not keep a copy
    }
}