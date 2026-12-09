<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Http\Requests\SetPasswordRequest;
use App\Http\Requests\StaffRequest;
use App\Models\User;
use App\Services\StaffService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Staff accounts. Every route here sits behind role:admin.
 */
class StaffController extends Controller
{
    public function __construct(private readonly StaffService $staff) {}

    public function index(): View
    {
        return view('staff.index', [
            'users' => User::staffList()->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('staff.create', ['user' => new User(['role' => UserRole::Staff]), 'roles' => UserRole::options()]);
    }

    public function store(StaffRequest $request): RedirectResponse
    {
        $user = $this->staff->create($request->validated());

        return redirect()->route('staff.index')
            ->with('success', "Account created for {$user->name}. Share the password with them in person.");
    }

    public function edit(User $user): View
    {
        return view('staff.edit', ['user' => $user, 'roles' => UserRole::options()]);
    }

    public function update(StaffRequest $request, User $user): RedirectResponse
    {
        return $this->attempt($request, fn () => $this->staff->update($user, $request->validated(), $request->user()), "Changes saved for {$request->validated('name')}.", route('staff.index'), $user);
    }

    public function deactivate(Request $request, User $user): RedirectResponse
    {
        return $this->attempt($request, fn () => $this->staff->deactivate($user, $request->user()), "{$user->name} can no longer sign in.", route('staff.edit', $user), $user);
    }

    public function reactivate(Request $request, User $user): RedirectResponse
    {
        return $this->attempt($request, fn () => $this->staff->reactivate($user), "{$user->name} can sign in again.", route('staff.edit', $user), $user);
    }

    public function password(SetPasswordRequest $request, User $user): RedirectResponse
    {
        $this->staff->setPassword($user, $request->validated('password'));

        return redirect()->route('staff.edit', $user)->with('success', "New password set for {$user->name}.");
    }

    private function attempt(Request $request, callable $action, string $success, string $to, User $user): RedirectResponse
    {
        try {
            $action();
        } catch (BusinessRuleException $e) {
            return redirect()->route('staff.edit', $user)->withInput($request->except('password', 'password_confirmation'))->with('error', $e->getMessage());
        }

        return redirect()->to($to)->with('success', $success);
    }
}
