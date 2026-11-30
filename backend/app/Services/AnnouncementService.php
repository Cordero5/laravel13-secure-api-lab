<?php

namespace App\Services;

use App\Models\Announcement;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AnnouncementService
{
    public function __construct(private FcmService $fcm)
    {
    }

    public function index(): Collection
    {
        return Announcement::latest('published_at')->latest('id')->get();
    }

    /**
     * Announcements already due, newest first. A future published_at is treated
     * as scheduled and stays hidden from the mobile app.
     */
    public function due(): Collection
    {
        return Announcement::whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->orderByDesc('published_at')
            ->get();
    }

    /**
     * Publish an announcement and push it to tenant devices. A blank date means
     * "publish now". Returns the announcement plus the exact flash message, so
     * the controller keeps no push logic.
     *
     * @return array{announcement: Announcement, flash_message: string}
     */
    public function publish(array $data): array
    {
        $data['published_at'] ??= now();

        $announcement = Announcement::create($data);

        $push = $this->fcm->broadcast($announcement->title, Str::limit($announcement->content, 180));

        $message = 'Announcement published successfully.';

        if ($push['status'] === 'attempted') {
            $message .= " Push sent to {$push['sent']} device(s).";
        } elseif ($push['status'] === 'skipped') {
            $message .= $push['reason'] === 'no_tokens'
                ? ' No tenant devices are registered for push yet.'
                : ' Push is not configured yet (see config/fcm.php).';
        } elseif ($push['status'] === 'failed') {
            $message .= ' The announcement saved, but the push failed - check the logs.';
        }

        return ['announcement' => $announcement, 'flash_message' => $message];
    }

    public function create(array $data): Announcement
    {
        return Announcement::create($data);
    }

    public function update(Announcement $announcement, array $data): Announcement
    {
        $announcement->update($data);

        return $announcement;
    }

    public function destroy(Announcement $announcement): void
    {
        $announcement->delete();
    }

    public function validated(array $input, bool $update = false): array
    {
        $rules = [
            'title'        => ['required', 'string', 'max:150'],
            'content'      => ['required', 'string', 'max:5000'],
            'published_at' => ['nullable', 'date'],
        ];

        if ($update) {
            $rules = [
                'title'        => ['sometimes', 'string', 'max:150'],
                'content'      => ['sometimes', 'string', 'max:5000'],
                'published_at' => ['sometimes', 'nullable', 'date'],
            ];
        }

        return Validator::make($input, $rules)->validate();
    }
}
