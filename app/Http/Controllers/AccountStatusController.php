<?php

namespace App\Http\Controllers;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Information pages for signed-in users who cannot use the application yet (pending)
 * or anymore (blocked). Users with any other status are sent to their own landing page.
 */
class AccountStatusController extends Controller
{
    /**
     * Show the "waiting for an administrator" page.
     */
    public function pending(Request $request): View|RedirectResponse
    {
        return $this->showFor($request, UserStatus::Pending, 'pages.account.pending');
    }

    /**
     * Show the "access blocked" page.
     */
    public function blocked(Request $request): View|RedirectResponse
    {
        return $this->showFor($request, UserStatus::Blocked, 'pages.account.blocked');
    }

    /**
     * Render the view when the user has the given status, otherwise redirect to their landing page.
     *
     * @param  view-string  $view
     */
    private function showFor(Request $request, UserStatus $status, string $view): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->status !== $status) {
            return redirect()->route($user->status->homeRouteName());
        }

        return view($view);
    }
}
