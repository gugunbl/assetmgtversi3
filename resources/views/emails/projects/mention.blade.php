<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Project Mention Notification</title>
</head>
<body style="font-family: Arial, sans-serif; color: #333333; line-height: 1.5;">
    <p>Halo {{ $mentionedUser->name }},</p>

    <p>
        {{ $authorName }} mention Anda pada project
        <strong>{{ $project->nama_project }}</strong>
        @if(!empty($project->nomor_spk))
            - {{ $project->nomor_spk }}
        @endif
    </p>

    <div style="margin: 16px 0; padding: 14px 16px; border-left: 4px solid #da251d; background: #f8f9fa;">
        {!! nl2br(e($commentText)) !!}
    </div>

    <p>
        <a href="{{ $projectUrl }}" style="display: inline-block; padding: 10px 16px; background: #da251d; color: #ffffff; text-decoration: none; border-radius: 4px;">
            Buka Project di System
        </a>
    </p>

    <p style="font-size: 12px; color: #777777;">
        Jika tombol tidak bisa dibuka, salin link berikut ke browser:<br>
        <a href="{{ $projectUrl }}">{{ $projectUrl }}</a>
    </p>
</body>
</html>
