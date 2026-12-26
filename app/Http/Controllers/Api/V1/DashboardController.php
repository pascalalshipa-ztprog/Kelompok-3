<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ComplaintResource;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    private const STATUSES = ['Menunggu', 'Diproses', 'Selesai', 'Ditolak'];

    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $complaints = Complaint::query();

        if (! $user->isAdmin()) {
            $complaints->whereBelongsTo($user);
        }

        $statusTotals = (clone $complaints)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $statusCounts = [];

        foreach (self::STATUSES as $status) {
            $statusCounts[$status] = (int) $statusTotals->get($status, 0);
        }

        $data = [
            'total_count' => (clone $complaints)->count(),
            'status_counts' => $statusCounts,
            'recent_complaints' => ComplaintResource::collection(
                (clone $complaints)
                    ->with(['user', 'category'])
                    ->latest('created_at')
                    ->latest('id')
                    ->limit(5)
                    ->get(),
            ),
        ];

        if ($user->isAdmin()) {
            $userTotals = User::query()
                ->selectRaw('role, COUNT(*) as total')
                ->groupBy('role')
                ->pluck('total', 'role');
            $data['user_counts'] = [
                'student' => (int) $userTotals->get('student', 0),
                'admin' => (int) $userTotals->get('admin', 0),
            ];
        }

        return response()->json(['data' => $data]);
    }
}
