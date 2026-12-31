<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreComplaintRequest;
use App\Http\Resources\ComplaintResource;
use App\Models\Complaint;
use App\Models\User;
use App\Services\ComplaintSubmissionGuard;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ComplaintController extends Controller
{
    private const STATUSES = ['Menunggu', 'Diproses', 'Selesai', 'Ditolak'];

    public function submissionStatus(Request $request, ComplaintSubmissionGuard $guard): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return response()->json(['data' => $guard->submissionStatus($user)]);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Complaint::class);
        $validated = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);

        $complaints = Complaint::query()->with(['category', 'user']);
        if (! $request->user()->isAdmin()) {
            $complaints->whereBelongsTo($request->user());
        }

        $search = trim($validated['search'] ?? '');
        if ($search !== '') {
            $complaints->where(function ($query) use ($search): void {
                $query->where('title', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%')
                    ->orWhereHas('category', fn ($categoryQuery) => $categoryQuery->where('name', 'like', '%'.$search.'%'))
                    ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', '%'.$search.'%'));
            });
        }

        return ComplaintResource::collection(
            $complaints->orderBy('id')->paginate($validated['per_page'] ?? 10)->withQueryString(),
        );
    }

    public function store(StoreComplaintRequest $request, ComplaintSubmissionGuard $guard): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $validated = $request->safe()->only(['category_id', 'title', 'description', 'location']);
        $idempotencyKey = $request->header('Idempotency-Key')
            ?? $request->string('idempotency_key')->toString();
        $idempotencyKey = $idempotencyKey !== '' ? $idempotencyKey : null;

        try {
            $complaint = DB::transaction(function () use ($request, $validated, $idempotencyKey, $guard, $user): Complaint {
                User::query()->whereKey($user->id)->lockForUpdate()->first();
                $existing = $guard->ensureCanSubmit(
                    $user,
                    (string) $validated['title'],
                    (string) $validated['description'],
                    $idempotencyKey,
                );
                if ($existing) {
                    return $existing;
                }

                $complaint = $user->complaints()->create($validated);
                $complaint->content_hash = $guard->contentHash(
                    (string) $validated['title'],
                    (string) $validated['description'],
                );
                $complaint->idempotency_key = $idempotencyKey;
                $complaint->save();

                foreach ((array) $request->file('attachments', []) as $file) {
                    $storedName = (string) Str::uuid().'.'.$file->getClientOriginalExtension();
                    $path = $file->storeAs('complaint-attachments', $storedName, 'local');
                    $complaint->attachments()->create([
                        'disk' => 'local',
                        'path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                        'size' => $file->getSize() ?: 0,
                    ]);
                }

                return $complaint;
            }, 3);
        } catch (QueryException $exception) {
            report($exception);

            return response()->json([
                'message' => 'Pengaduan belum dapat disimpan karena sistem sedang sibuk.',
            ], 500);
        }
        $complaint->refresh()->load(['category', 'user']);

        return (new ComplaintResource($complaint))->response()->setStatusCode(201);
    }

    public function show(Complaint $complaint): ComplaintResource
    {
        Gate::authorize('view', $complaint);

        return new ComplaintResource($complaint->load(['category', 'user']));
    }

    public function update(Request $request, Complaint $complaint): ComplaintResource
    {
        Gate::authorize('update', $complaint);
        $validated = $request->validate([
            'category_id' => ['sometimes', 'required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'title' => ['sometimes', 'required', 'string', 'min:5', 'max:140'],
            'description' => ['sometimes', 'required', 'string', 'min:10', 'max:3000'],
            'location' => ['sometimes', 'nullable', 'string', 'max:180'],
        ]);

        $complaint->fill($validated)->save();

        return new ComplaintResource($complaint->load(['category', 'user']));
    }

    public function updateStatus(Request $request, Complaint $complaint): ComplaintResource
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(self::STATUSES)],
        ]);

        $complaint->status = $validated['status'];
        $complaint->save();

        return new ComplaintResource($complaint->load(['category', 'user']));
    }

    public function destroy(Complaint $complaint): Response
    {
        Gate::authorize('delete', $complaint);
        $complaint->delete();

        return response()->noContent();
    }
}
