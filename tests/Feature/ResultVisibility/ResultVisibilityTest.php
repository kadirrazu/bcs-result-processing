<?php

namespace Tests\Feature\ResultVisibility;

use App\Enums\DecodeCredentialRole;
use App\Enums\ResultVisibilityModule;
use App\Models\DecodeAudit;
use App\Models\DecodeCredential;
use App\Models\Examination;
use App\Models\ReportingExportRun;
use App\Models\User;
use App\Services\ResultVisibility\ResultMask;
use App\Support\Examinations\ExaminationContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ResultVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_change_only_the_selected_examination_and_module_in_both_directions(): void
    {
        $admin = User::factory()->admin()->create();
        $exam = Examination::factory()->create();
        $otherExam = Examination::factory()->create();
        $chairman = $this->credential('chairman-one', DecodeCredentialRole::Chairman);
        $member = $this->credential('member-one', DecodeCredentialRole::Member);
        $it = $this->credential('release-it', DecodeCredentialRole::ItRepresentative);
        $written = ResultVisibilityModule::WrittenFinal;
        $allocation = ResultVisibilityModule::CadreDisposition;
        $this->assertFalse($exam->fresh()->isDecoded($written));
        $this->assertTrue(Hash::check('private-password', $it->password));

        $this->actingAs($admin)->withSession([ExaminationContext::SESSION_KEY => $exam->id]);
        $writtenUrl = route('result-visibility.update', [$exam, $written->value]);
        $allocationUrl = route('result-visibility.update', [$exam, $allocation->value]);

        $this->put($allocationUrl, [
            'decoded' => '0',
            'combination' => '1',
            'credentials' => ['member_one' => $this->entry($chairman), 'member_two' => $this->entry($member), 'it' => $this->entry($it)],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertTrue($exam->fresh()->isDecoded($allocation));
        $this->assertFalse($exam->fresh()->isDecoded($written));
        $this->assertFalse($otherExam->fresh()->isDecoded($allocation));

        $this->put($writtenUrl, [
            'decoded' => '0',
            'combination' => '2',
            'credentials' => ['member_one' => $this->entry($chairman), 'it' => $this->entry($it)],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue($exam->fresh()->isDecoded($written));

        $this->put($allocationUrl, [
            'decoded' => '1',
            'combination' => '333',
            'credentials' => ['it' => $this->entry($it)],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertFalse($exam->fresh()->isDecoded($allocation));
        $this->assertTrue($exam->fresh()->isDecoded($written));
        $this->assertDatabaseCount('decode_audits', 3);
        $audit = DecodeAudit::query()->latest('id')->firstOrFail();
        $this->assertSame('333', $audit->combination);
        $this->assertSame($admin->id, $audit->actor_id);
        $this->assertSame(['release-it'], array_column($audit->credential_accounts, 'username'));
        $this->assertStringNotContainsString('private-password', $audit->getRawOriginal('credential_accounts'));
    }

    public function test_invalid_credentials_and_non_admins_never_change_state_or_create_an_audit(): void
    {
        $admin = User::factory()->admin()->create();
        $operator = User::factory()->create();
        $exam = Examination::factory()->create();
        $member = $this->credential('member-one', DecodeCredentialRole::Member);
        $it = $this->credential('release-it', DecodeCredentialRole::ItRepresentative);
        $module = ResultVisibilityModule::CadreDisposition;
        $url = route('result-visibility.update', [$exam, $module->value]);

        $this->actingAs($operator)->withSession([ExaminationContext::SESSION_KEY => $exam->id]);
        $this->put($url, [
            'decoded' => '0',
            'combination' => '333',
            'credentials' => ['it' => $this->entry($it)],
        ])->assertForbidden();

        $this->actingAs($admin)->put($url, [
            'decoded' => '0',
            'combination' => '1',
            'credentials' => ['member_one' => $this->entry($member), 'member_two' => $this->entry($member), 'it' => $this->entry($it)],
        ])->assertSessionHasErrors('combination')->assertSessionMissing('_old_input.credentials');

        $this->put($url, [
            'decoded' => '0',
            'combination' => '333',
            'credentials' => ['it' => ['username' => $it->username, 'password' => 'incorrect']],
        ])->assertSessionHasErrors('combination')->assertSessionMissing('_old_input.credentials');

        $this->assertFalse($exam->fresh()->isDecoded($module));
        $this->assertDatabaseCount('decode_audits', 0);
    }

    public function test_a_cached_allocation_file_is_only_current_for_its_visibility(): void
    {
        $exam = Examination::factory()->create();
        $context = app(ExaminationContext::class);
        $context->select($exam->fresh());
        $mask = new ResultMask($context);

        $legacyFile = new ReportingExportRun(['source_snapshot' => []]);
        $codedFile = new ReportingExportRun(['source_snapshot' => ['result_coded' => true]]);

        $this->assertFalse($mask->allocationExportMatches($legacyFile));
        $this->assertTrue($mask->allocationExportMatches($codedFile));

        $exam->forceFill(['cadre_disposition_decoded' => true])->save();
        $context->refresh();

        $this->assertTrue($mask->allocationExportMatches($legacyFile));
        $this->assertFalse($mask->allocationExportMatches($codedFile));
    }

    public function test_it_only_change_stays_in_the_database_and_file_log_but_is_excluded_from_history(): void
    {
        $admin = User::factory()->admin()->create();
        $exam = Examination::factory()->create();
        $member = $this->credential('commission-member', DecodeCredentialRole::Member);
        $it = $this->credential('release-it', DecodeCredentialRole::ItRepresentative);
        $module = ResultVisibilityModule::WrittenFinal;
        $routeParameters = [$exam, $module->value];

        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'bcs-decode-'.Str::uuid();
        config(['logging.channels.result_visibility.path' => $directory.'/result-visibility.log']);
        Log::forgetChannel('result_visibility');

        try {
            $this->withoutVite()->actingAs($admin)->withSession([ExaminationContext::SESSION_KEY => $exam->id]);
            $this->put(route('result-visibility.update', $routeParameters), [
                'decoded' => '0',
                'combination' => '2',
                'credentials' => ['member_one' => $this->entry($member), 'it' => $this->entry($it)],
            ])->assertSessionHasNoErrors();
            $this->put(route('result-visibility.update', $routeParameters), [
                'decoded' => '1',
                'combination' => '333',
                'credentials' => ['it' => $this->entry($it)],
            ])->assertSessionHasNoErrors();

            $audit = DecodeAudit::query()->where('combination', '333')->sole();
            $this->assertFalse($audit->to_decoded);
            $logFile = collect(File::files($directory))->sole();
            $contents = File::get($logFile->getPathname());
            $this->assertStringContainsString('"audit_id":'.$audit->id, $contents);
            $this->assertStringContainsString('"combination":"333"', $contents);
            $this->assertStringNotContainsString('private-password', $contents);

            $this->get(route('result-visibility.show', $routeParameters))
                ->assertOk()
                ->assertViewHas('audits', fn ($audits) => $audits->total() === 1 && $audits->first()->combination === '2')
                ->assertSee('One Member + IT')
                ->assertDontSee('IT only');
        } finally {
            Log::forgetChannel('result_visibility');
            File::deleteDirectory($directory);
        }
    }

    public function test_decode_credential_designation_is_selected_from_the_supported_values(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $data = [
            'name' => 'Technical Representative',
            'email' => 'technical@example.test',
            'username' => 'technical',
            'role' => DecodeCredentialRole::ItRepresentative->value,
            'password' => 'private-password',
            'password_confirmation' => 'private-password',
        ];

        $this->post(route('decode-credentials.store'), $data)->assertSessionHasErrors('designation');
        $this->post(route('decode-credentials.store'), $data + ['designation' => 'Other'])->assertSessionHasErrors('designation');
        $this->post(route('decode-credentials.store'), $data + ['designation' => 'Senior System Analyst'])
            ->assertRedirect(route('decode-credentials.index'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('decode_credentials', [
            'username' => 'technical',
            'designation' => 'Senior System Analyst',
            'role' => DecodeCredentialRole::ItRepresentative->value,
        ]);
    }

    private function credential(string $username, DecodeCredentialRole $role): DecodeCredential
    {
        return DecodeCredential::query()->create([
            'name' => $username,
            'username' => $username,
            'email' => $username.'@example.test',
            'role' => $role,
            'password' => 'private-password',
        ]);
    }

    private function entry(DecodeCredential $credential): array
    {
        return ['username' => $credential->username, 'password' => 'private-password'];
    }
}
