<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Respond to both AJAX (JSON + toast) and classic form submissions.
     */
    protected function done(Request $request, string $message, ?string $redirect = null, bool $reload = false): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(array_filter(['message' => $message, 'redirect' => $redirect, 'reload' => $reload ?: null]));
        }

        return ($redirect ? redirect()->to($redirect) : back())->with('success', $message);
    }

    protected function fail(Request $request, string $message, int $status = 422): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message], $status)
            : back()->with('error', $message);
    }
}
