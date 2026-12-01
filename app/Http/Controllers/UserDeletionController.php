<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeleteUserRequest;
use App\Support\UserDeletionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class UserDeletionController extends Controller
{
    public function destroy(DeleteUserRequest $request, UserDeletionService $deletion): RedirectResponse
    {
        $deletion->delete($request->user());

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'account-deleted');
    }
}
