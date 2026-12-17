<?php

namespace App\Console\Commands;

use App\Enums\UserAuditAction;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AuditUser;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Makes an existing user an active administrator. This is how the first administrator is created
 * (the user signs in once, then someone with server access runs this), and how an exceptional
 * role correction is handled while there is no role-change workflow in the app.
 */
#[Signature('users:make-admin {user : The email address or ID of a user who has signed in at least once}')]
#[Description('Make an existing user an active administrator')]
class MakeUserAdmin extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $search = (string) $this->argument('user');

        $users = User::query()
            ->with('role')
            ->when(
                ctype_digit($search),
                fn ($query) => $query->whereKey((int) $search),
                fn ($query) => $query->whereRaw('lower(email) = ?', [strtolower($search)]),
            )
            ->get();

        if ($users->isEmpty()) {
            $this->error("No user found for \"{$search}\". The person must sign in once before they can be made an administrator.");

            return self::FAILURE;
        }

        if ($users->count() > 1) {
            $this->error("Several users have the email \"{$search}\" (one per sign-in provider). Run the command again with the ID of the right one:");
            $this->table(['ID', 'Name', 'Email', 'Provider', 'Status'], $users->map(fn (User $user): array => [
                $user->id, $user->name, $user->email, $user->auth_provider, $user->status->value,
            ]));

            return self::FAILURE;
        }

        /** @var User $user */
        $user = $users->first();

        if ($user->isAdmin()) {
            $this->info("{$user->displayName()} is already an active administrator.");

            return self::SUCCESS;
        }

        $previously = $user->status->value.($user->userRole() ? ' '.$user->userRole()->value : '');

        DB::transaction(function () use ($user, $previously): void {
            $user->forceFill(['status' => UserStatus::Active, 'role_id' => Role::for(UserRole::Admin)->id])->save();
            $user->shipperAgentProfile()->delete();

            AuditUser::query()->create([
                'user_id' => $user->id,
                'performed_by_user_id' => null,
                'action' => UserAuditAction::Activated,
                'remark' => "Made an administrator from the command line (previously {$previously}).",
            ]);
        });

        $this->info("{$user->displayName()} ({$user->email}) is now an active administrator.");

        return self::SUCCESS;
    }
}
