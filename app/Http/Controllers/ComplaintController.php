<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreComplaintRequest;
use App\Models\Category;
use App\Models\Complaint;
use App\Models\User;
use App\Services\ComplaintSubmissionGuard;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ComplaintController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Complaint::class);

        $complaints = Complaint::query()->with(['user', 'category']);
        if (! $request->user()->isAdmin()) {
            $complaints->whereBelongsTo($request->user());
        }

        $search = trim($request->string('search')->toString());
        if ($search !== '') {
            $complaints->where(function ($query) use ($search): void {
                $query->where('title', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%')
                    ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', '%'.$search.'%'))
                    ->orWhereHas('category', fn ($categoryQuery) => $categoryQuery->where('name', 'like', '%'.$search.'%'));
            });
        }

        $complaints = $complaints
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('complaints.index', compact('complaints', 'search'));
    }

    public function create(): View
    {
        Gate::authorize('create', Complaint::class);
        $submissionStatus = app(ComplaintSubmissionGuard::class)
            ->submissionStatus(request()->user());

        return view('complaints.form', [
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'submissionStatus' => $submissionStatus,
            'turnstileSiteKey' => (string) config('turnstile.site_key'),
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function store(StoreComplaintRequest $request, ComplaintSubmissionGuard $guard): RedirectResponse
    {
        $validated = $request->safe()->only(['category_id', 'title', 'description', 'location']);
        $idempotencyKey = $request->header('Idempotency-Key')
            ?? $request->string('idempotency_key')->toString();
        $idempotencyKey = $idempotencyKey !== '' ? $idempotencyKey : null;
        $user = $request->user();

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

            return back()
                ->withInput()
                ->withErrors([
                    'description' => 'Pengaduan belum dapat disimpan karena sistem sedang sibuk. Silakan coba kembali.',
                ])
                ->setStatusCode(500);
        }

        return redirect()->route('complaints.show', $complaint)->with('status', 'Pengaduan berhasil dikirim.');
    }

    public function show(Complaint $complaint): View
    {
        Gate::authorize('view', $complaint);

        return view('complaints.show', [
            'complaint' => $complaint->load(['user', 'category']),
        ]);
    }

    public function edit(Complaint $complaint): View
    {
        Gate::authorize('update', $complaint);

        return view('complaints.form', [
            'complaint' => $complaint,
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Complaint $complaint): RedirectResponse
    {
        Gate::authorize('update', $complaint);
        $isAdmin = $request->user()->isAdmin();
        $validated = $request->validate([
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'title' => ['required', 'string', 'min:5', 'max:140'],
            'description' => ['required', 'string', 'min:10', 'max:3000'],
            'location' => ['nullable', 'string', 'max:180'],
            'status' => [Rule::requiredIf($isAdmin), 'nullable', Rule::in(['Menunggu', 'Diproses', 'Selesai', 'Ditolak'])],
        ]);

        $status = $isAdmin ? $validated['status'] : null;
        unset($validated['status']);

        $complaint->fill($validated);
        if (is_string($status)) {
            $complaint->status = $status;
        }
        $complaint->save();

        $routePrefix = $isAdmin ? 'admin.complaints' : 'complaints';

        return redirect()->route($routePrefix.'.show', $complaint)->with('status', 'Pengaduan berhasil diperbarui.');
    }

    public function updateStatus(Request $request, Complaint $complaint): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['Menunggu', 'Diproses', 'Selesai', 'Ditolak'])],
        ]);

        $complaint->status = $validated['status'];
        $complaint->save();

        return back()->with('status', 'Status pengaduan berhasil diperbarui.');
    }

    public function destroy(Request $request, Complaint $complaint): RedirectResponse
    {
        Gate::authorize('delete', $complaint);
        $complaint->delete();

        $routeName = $request->user()->isAdmin() ? 'admin.complaints.index' : 'complaints.index';

        return redirect()->route($routeName)->with('status', 'Pengaduan berhasil dihapus.');
    }
}
