<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CandidateNotificationController extends Controller
{
    public function index(Request $request)
    {
        $unread = $request->query('filter') === 'unread';
        $notifications = $request->user()->notifications()
            ->when($unread, fn ($query) => $query->whereNull('read_at'))
            ->orderByDesc('id')->simplePaginate(20)->withQueryString()
            ->through(fn ($notice) => [
                'id' => $notice->id,
                'message' => $notice->data['message'],
                'read' => $notice->read_at !== null,
                'timestamp' => $notice->created_at->toAtomString(),
                'age' => $notice->created_at->diffForHumans(short: true),
            ]);

        return inertia('Notifications', ['notifications' => $notifications, 'unread' => $unread, 'csrf' => csrf_token()]);
    }

    public function update(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $action = $request->validate(['action' => ['required', Rule::in(['open', 'read', 'unread', 'dismiss'])]])['action'];

        match ($action) {
            'dismiss' => $notification->delete(),
            'unread' => $notification->markAsUnread(),
            default => $notification->markAsRead(),
        };

        return $action === 'open'
            ? redirect()->route('my-jobs', ['tab' => $notification->data['tab']])
            : redirect()->route('candidate.notifications', $request->input('filter') === 'unread' ? ['filter' => 'unread'] : []);
    }
}
