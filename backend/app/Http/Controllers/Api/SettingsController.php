<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'opening_cash' => ['sometimes', 'numeric'],
            'currency' => ['sometimes', 'string', 'max:10'],
        ]);

        $user->update($validated);

        return response()->json($user);
    }
}
