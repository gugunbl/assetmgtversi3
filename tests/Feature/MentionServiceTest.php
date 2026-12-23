<?php

namespace Tests\Feature;

use App\Mail\ProjectMentionNotification;
use App\Project;
use App\Services\MentionService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MentionServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->timestamps();
        });

        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('company_user', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('user_id');
            $table->string('role')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        DB::table('companies')->insert([
            ['id' => 1, 'name' => 'Company A', 'is_active' => 1],
            ['id' => 2, 'name' => 'Company B', 'is_active' => 1],
        ]);

        DB::table('users')->insert([
            ['id' => 1, 'name' => 'User A', 'email' => 'usera@example.test'],
            ['id' => 2, 'name' => 'User B', 'email' => 'userb@example.test'],
        ]);

        DB::table('company_user')->insert([
            ['company_id' => 1, 'user_id' => 1, 'is_active' => 1],
            ['company_id' => 2, 'user_id' => 2, 'is_active' => 1],
        ]);
    }

    public function test_mention_users_are_filtered_by_active_company_and_sent_by_mail(): void
    {
        Mail::fake();

        $service = app(MentionService::class);
        $suggestions = $service->users(1);
        $this->assertSame(['User A'], $suggestions->pluck('name')->all());

        $mentioned = $service->mentionedUsers(
            'Mohon @User A dan @User B dicek ya.',
            1
        );
        $this->assertSame(['User A'], $mentioned->pluck('name')->all());

        $project = new Project([
            'nama_project' => 'Project A',
            'nomor_spk' => 'SPK-1',
            'company_id' => 1,
        ]);
        $project->id_project = 55;

        $count = $service->notifyProjectComment(
            $project,
            'Mohon @User A dicek ya.',
            'Tester',
            'http://example.test/project/55'
        );

        $this->assertSame(1, $count);
        Mail::assertSent(ProjectMentionNotification::class, function ($mail) {
            return $mail->mentionedUser->email === 'usera@example.test'
                && $mail->project->nama_project === 'Project A'
                && $mail->commentText === 'Mohon @User A dicek ya.';
        });
        Mail::assertNotSent(ProjectMentionNotification::class, function ($mail) {
            return $mail->mentionedUser->email === 'userb@example.test';
        });
    }
}
