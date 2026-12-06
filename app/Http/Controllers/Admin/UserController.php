<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Security\SecurityActivityService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Display a listing of all platform users.
     */
    public function index(Request $request): View
    {
        $query = User::withCount(['ownedBusinesses', 'businessMemberships']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($role = $request->input('role')) {
            if ($role === 'super_admin') {
                $query->where('is_super_admin', true);
            }
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $users = $query->latest()->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    /**
     * Show form for editing user.
     */
    public function edit(User $user): View
    {
        return view('admin.users.edit', compact('user'));
    }

    /**
     * Update user details with self-lockout protection, session revocation, and audit logging.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'in:active,suspended'],
            'is_super_admin' => ['boolean'],
            'password' => ['nullable', 'string', Password::defaults()],
        ]);

        $newIsSuperAdmin = (bool) ($validated['is_super_admin'] ?? false);
        $newStatus = (string) $validated['status'];
        $isSelf = (int) $user->id === (int) Auth::id();

        if ($isSelf && ($newStatus !== 'active' || ! $newIsSuperAdmin)) {
            return back()->with('error', 'You cannot suspend or revoke Super Admin privileges from your own account.');
        }

        if ($user->isSuperAdmin() && (! $newIsSuperAdmin || $newStatus !== 'active')) {
            $otherActiveAdmins = User::where('is_super_admin', true)
                ->where('status', 'active')
                ->where('id', '!=', $user->id)
                ->count();

            if ($otherActiveAdmins < 1) {
                return back()->with('error', 'Cannot suspend or demote the last active Super Administrator.');
            }
        }

        $wasSuperAdmin = (bool) $user->is_super_admin;
        $previousStatus = (string) $user->status;
        $passwordChanged = ! empty($validated['password']);

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->phone = $validated['phone'];
        $user->forceFill([
            'status' => $newStatus,
            'is_super_admin' => $newIsSuperAdmin,
        ]);

        if ($passwordChanged) {
            $user->forceFill([
                'password' => Hash::make($validated['password']),
                'remember_token' => Str::random(60),
            ]);
        } elseif ($newStatus !== 'active') {
            $user->forceFill(['remember_token' => Str::random(60)]);
        }

        $user->save();

        // Sync Spatie super_admin role cleanly
        $superAdminRole = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        if ($newIsSuperAdmin && ! $user->hasRole('super_admin')) {
            $user->assignRole($superAdminRole);
        } elseif (! $newIsSuperAdmin && $user->hasRole('super_admin')) {
            $user->removeRole($superAdminRole);
        }

        // Immediately terminate active sessions on suspension or password reset
        if (($newStatus !== 'active' || $passwordChanged) && config('session.driver') === 'database') {
            $query = DB::table(config('session.table', 'sessions'))->where('user_id', $user->id);
            if ($isSelf && $request->hasSession()) {
                $query->where('id', '!=', $request->session()->getId());
            }
            $query->delete();
        }

        app(SecurityActivityService::class)->record($user, 'admin_user_updated', $request, [
            'actor_user_id' => Auth::id(),
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
            'previous_super_admin' => $wasSuperAdmin,
            'new_super_admin' => $newIsSuperAdmin,
            'password_reset_by_admin' => $passwordChanged,
        ]);

        return redirect()->route('admin.users.index')->with('success', "User '{$user->name}' updated successfully.");
    }

    /**
     * Toggle active/suspended status for a user and immediately revoke sessions on suspension.
     */
    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ((int) $user->id === (int) Auth::id()) {
            return back()->with('error', 'You cannot change your own account status.');
        }

        $newStatus = $user->status === 'active' ? 'suspended' : 'active';

        if ($newStatus === 'suspended' && $user->isSuperAdmin()) {
            $otherActiveAdmins = User::where('is_super_admin', true)
                ->where('status', 'active')
                ->where('id', '!=', $user->id)
                ->count();

            if ($otherActiveAdmins < 1) {
                return back()->with('error', 'Cannot suspend the last active Super Administrator.');
            }
        }

        $user->forceFill([
            'status' => $newStatus,
            'remember_token' => $newStatus === 'suspended' ? Str::random(60) : $user->remember_token,
        ])->save();

        if ($newStatus === 'suspended' && config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        app(SecurityActivityService::class)->record($user, 'admin_user_status_toggled', $request, [
            'actor_user_id' => Auth::id(),
            'new_status' => $newStatus,
        ]);

        return back()->with('success', "User '{$user->name}' is now {$newStatus}.");
    }
}
