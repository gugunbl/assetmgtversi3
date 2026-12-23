<?php

namespace App\Mail;

use App\Project;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ProjectMentionNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $project;
    public $commentText;
    public $authorName;
    public $mentionedUser;
    public $projectUrl;

    public function __construct(
        Project $project,
        string $commentText,
        string $authorName,
        $mentionedUser,
        string $projectUrl
    ) {
        $this->project = $project;
        $this->commentText = $commentText;
        $this->authorName = $authorName;
        $this->mentionedUser = $mentionedUser;
        $this->projectUrl = $projectUrl;
    }

    public function build()
    {
        return $this->subject('Anda dimention pada Project ' . $this->project->nama_project)
            ->view('emails.projects.mention');
    }
}
