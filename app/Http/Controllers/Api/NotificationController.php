<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Memastikan akun memiliki role yang sesuai.
     */
    private function checkRole(Request $request, string $role)
    {
        $user = $request->user();

        if ($role === 'student' && !$user->student) {
            abort(403, 'Akun ini bukan akun siswa.');
        }

        if ($role === 'teacher' && !$user->teacher) {
            abort(403, 'Akun ini bukan akun guru.');
        }

        if ($role === 'parent' && !$user->guardian) {
            abort(403, 'Akun ini bukan akun orang tua/wali.');
        }

        return $user;
    }

    /**
     * Mengambil daftar notifikasi.
     */
    public function index(Request $request, string $role)
    {
        $user = $this->checkRole($request, $role);

        $notifications = $user->notifications()
            ->latest()
            ->paginate(20);

        $data = $notifications->getCollection()->map(function ($item) {
            return [
                'id' => $item->id,
                'type' => $item->data['type'] ?? null,
                'title' => $item->data['title'] ?? null,
                'message' => $item->data['message'] ?? null,
                'actor' => $item->data['actor'] ?? null,
                'context' => $item->data['context'] ?? null,
                'action' => $item->data['action'] ?? null,
                'is_read' => $item->read_at !== null,
                'created_at' => $item->created_at,
                'time_ago' => $item->created_at->diffForHumans(),
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil notifikasi.',
            'data' => $data,
            'meta' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total(),
            ],
        ]);
    }

    /**
     * Menghitung notifikasi belum dibaca.
     */
    public function unreadCount(Request $request, string $role)
    {
        $user = $this->checkRole($request, $role);

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil jumlah notifikasi.',
            'data' => [
                'unread_count' => $user->unreadNotifications()->count(),
            ],
        ]);
    }

    /**
     * Membaca satu notifikasi.
     */
    public function markAsRead(Request $request, string $role, string $id) 
    {
        $user = $this->checkRole($request, $role);

        $notification = $user->notifications()
            ->where('id', $id)
            ->first();

        if (!$notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notifikasi tidak ditemukan.',
            ], 404);
        }

        if (!$notification->read_at) {
            $notification->markAsRead();
        }

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi berhasil dibaca.',
        ]);
    }

    /**
     * Membaca semua notifikasi.
     */
    public function markAllAsRead(Request $request, string $role)
    {
        $user = $this->checkRole($request, $role);

        $user->unreadNotifications()->update([
            'read_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Semua notifikasi berhasil dibaca.',
        ]);
    }
}
