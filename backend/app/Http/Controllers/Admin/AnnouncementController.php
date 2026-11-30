<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Services\AnnouncementService;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function __construct(private AnnouncementService $announcementService)
    {
    }

    public function index()
    {
        $announcements = $this->announcementService->index();

        return view('admin.announcements.index', compact('announcements'));
    }

    public function store(Request $request)
    {
        $data = $this->announcementService->validated($request->all());
        $result = $this->announcementService->publish($data);

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', $result['flash_message']);
    }

    public function update(Request $request, Announcement $announcement)
    {
        $data = $this->announcementService->validated($request->all());
        $this->announcementService->update($announcement, $data);

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', 'Announcement updated successfully.');
    }

    public function destroy(Announcement $announcement)
    {
        $this->announcementService->destroy($announcement);

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', 'Announcement deleted successfully.');
    }
}
