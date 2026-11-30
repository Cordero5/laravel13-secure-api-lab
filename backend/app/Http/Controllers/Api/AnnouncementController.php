<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Services\AnnouncementService;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function __construct(private AnnouncementService $announcementService)
    {
    }

    /**
     * Announcements already due, newest first. A future published_at is
     * treated as scheduled and stays hidden from the mobile app.
     */
    public function index()
    {
        return response()->json($this->announcementService->due(), 200);
    }

    public function store(Request $request)
    {
        $data = $this->announcementService->validated($request->all());
        $announcement = $this->announcementService->create($data);

        return response()->json([
            'message'      => 'Announcement created successfully',
            'announcement' => $announcement,
        ], 201);
    }

    public function show(Announcement $announcement)
    {
        return response()->json($announcement, 200);
    }

    public function update(Request $request, Announcement $announcement)
    {
        $data = $this->announcementService->validated($request->all(), true);
        $this->announcementService->update($announcement, $data);

        return response()->json([
            'message'      => 'Announcement updated successfully',
            'announcement' => $announcement,
        ], 200);
    }

    public function destroy(Announcement $announcement)
    {
        $this->announcementService->destroy($announcement);

        return response()->json(['message' => 'Announcement deleted successfully'], 200);
    }
}
