<?php

namespace App\Services;

use App\Mail\ProjectMentionNotification;
use App\Project;
use App\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class MentionService
{
    public function users(?int $companyId = null): Collection
    {
        return User::query()
            ->select('id', 'name', 'email')
            ->whereNotNull('email')
            ->where('email', '<>', '')
            ->when($companyId, function ($query) use ($companyId) {
                $query->whereHas('companies', function ($companyQuery) use ($companyId) {
                    $companyQuery->where('companies.id', $companyId)
                        ->where('companies.is_active', true);
                });
            })
            ->orderBy('name')
            ->get();
    }

    public function mentionedUsers(string $comment, ?int $companyId = null): Collection
    {
        return $this->users($companyId)
            ->filter(function ($user) use ($comment) {
                $emailName = strtok((string) $user->email, '@');

                return $this->containsMention($comment, (string) $user->name)
                    || $this->containsMention($comment, (string) $emailName);
            })
            ->values();
    }

    public function notifyProjectComment(
        Project $project,
        string $comment,
        string $authorName,
        string $projectUrl
    ): int {
        $mentionedUsers = $this->mentionedUsers($comment, $project->company_id);

        foreach ($mentionedUsers as $mentionedUser) {
            try {
                Mail::to($mentionedUser->email)->send(
                    new ProjectMentionNotification(
                        $project,
                        $comment,
                        $authorName,
                        $mentionedUser,
                        $projectUrl
                    )
                );
            } catch (\Throwable $e) {
                Log::warning('Failed to send project mention notification', [
                    'project_id' => $project->id_project,
                    'mentioned_user_id' => $mentionedUser->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $mentionedUsers->count();
    }

    private function containsMention(string $comment, string $needle): bool
    {
        $needle = trim($needle);
        if ($needle === '') {
            return false;
        }

        $pattern = '/(^|[\s(])@' . preg_quote($needle, '/') . '(?=$|[\s,.;:!?)\]])/iu';

        return preg_match($pattern, $comment) === 1;
    }
}
