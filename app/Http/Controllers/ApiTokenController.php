<?php

namespace App\Http\Controllers;

use App\Models\ApiToken;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ApiTokenController extends Controller
{
    public function index()
    {
        $tokens = ApiToken::latest()->get();

        if (view()->exists('api-tokens.index')) {
            return view('api-tokens.index', compact('tokens'));
        }

        return redirect()->route('shopee.index');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        // Generate token asli (ditampilkan sekali ke user setelah submit)
        $plainToken = 'sk_live_' . Str::random(40);
        $hash = hash('sha256', $plainToken);
        $preview = substr($plainToken, 0, 12) . '...' . substr($plainToken, -4);

        ApiToken::create([
            'name' => $validated['name'],
            'token_hash' => $hash,
            'token_preview' => $preview,
            'expires_at' => $validated['expires_at'] ?? null,
            'is_active' => true,
        ]);

        return back()
            ->with('generated_token', $plainToken)
            ->with('success', 'Token API berhasil dibuat. Salin sekarang karena tidak akan ditampilkan lagi.');
    }

    public function toggle(ApiToken $apiToken)
    {
        if ($apiToken->expires_at && $apiToken->expires_at->isPast()) {
            return back()->with('error', 'Token sudah kedaluwarsa dan tidak dapat diubah statusnya.');
        }

        $apiToken->update(['is_active' => !$apiToken->is_active]);

        return back()->with('success', 'Status token diperbarui.');
    }

    public function destroy(ApiToken $apiToken)
    {
        $apiToken->delete();

        return back()->with('success', 'Token berhasil dihapus.');
    }
}