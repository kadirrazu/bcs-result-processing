<?php

namespace App\Services\ResultVisibility;

use App\Enums\DecodeCredentialRole;
use App\Enums\ResultVisibilityModule;
use App\Models\DecodeAudit;
use App\Models\DecodeCredential;
use App\Models\Examination;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

final class ChangeResultVisibility
{
    public const IT_ONLY_COMBINATION = '333';

    private const COMBINATIONS = [
        '1' => ['member_one', 'member_two', 'it'],
        '2' => ['member_one', 'it'],
        self::IT_ONLY_COMBINATION => ['it'],
    ];

    public function combinations(): array
    {
        return self::COMBINATIONS;
    }

    public function slots(string $combination): array
    {
        return self::COMBINATIONS[$combination] ?? [];
    }

    /**
     * @param array<string, array{username: string, password: string}> $entries
     */
    public function execute(
        Examination $examination,
        ResultVisibilityModule $module,
        User $actor,
        bool $expectedDecoded,
        string $combination,
        array $entries,
    ): void {
        abort_unless($actor->is_active && $actor->isAdmin(), 403);

        $slots = $this->slots($combination);
        if ($slots === [] || array_keys($entries) !== $slots) {
            throw ValidationException::withMessages(['combination' => 'Select a valid credential combination.']);
        }

        $audit = DB::transaction(function () use ($examination, $module, $actor, $expectedDecoded, $combination, $entries): DecodeAudit {
            $current = Examination::query()->lockForUpdate()->findOrFail($examination->getKey());

            if ($current->isDecoded($module) !== $expectedDecoded) {
                throw ValidationException::withMessages([
                    'combination' => 'The result status has changed. Check the current status and try again.',
                ]);
            }

            $usernames = array_column($entries, 'username');
            $credentials = DecodeCredential::query()
                ->whereIn('username', $usernames)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('username');

            $accounts = [];
            foreach ($entries as $slot => $entry) {
                $credential = $credentials->get($entry['username']);
                $isIt = $credential?->role === DecodeCredentialRole::ItRepresentative;

                if ($credential === null || $isIt !== ($slot === 'it')
                    || isset($accounts[$credential->id])
                    || strlen($entry['password']) > 72 || str_contains($entry['password'], "\0")
                    || ! Hash::check($entry['password'], $credential->password)) {
                    throw ValidationException::withMessages([
                        'combination' => 'The supplied Decode credentials do not match the selected combination.',
                    ]);
                }

                $accounts[$credential->id] = [
                    'id' => $credential->id,
                    'username' => $credential->username,
                    'name' => $credential->name,
                    'role' => $credential->role->label(),
                ];
            }

            $current->setAttribute($module->column(), ! $expectedDecoded)->save();

            return DecodeAudit::query()->create([
                'examination_id' => $current->getKey(),
                'actor_id' => $actor->getKey(),
                'module' => $module->value,
                'from_decoded' => $expectedDecoded,
                'to_decoded' => ! $expectedDecoded,
                'combination' => $combination,
                'credential_accounts' => array_values($accounts),
            ]);
        });

        Log::channel('result_visibility')->info('Result visibility changed.', [
            'audit_id' => $audit->getKey(),
            'examination_id' => $audit->examination_id,
            'actor_id' => $audit->actor_id,
            'module' => $audit->module,
            'from_decoded' => $audit->from_decoded,
            'to_decoded' => $audit->to_decoded,
            'combination' => $audit->combination,
            'credential_accounts' => $audit->credential_accounts,
        ]);
    }
}
