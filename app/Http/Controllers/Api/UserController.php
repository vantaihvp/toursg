<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Admin-only management of CMS users (admins, editors). Guarded per action.
 */
class UserController extends Controller
{
    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->isAdmin() ?? false, 403, 'Only administrators can manage users.');
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorizeAdmin($request);

        $users = User::query()
            ->when($request->input('search'), fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")))
            ->latest()
            ->paginate((int) $request->integer('per_page', 15))
            ->withQueryString();

        return UserResource::collection($users);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = User::query()->create($request->validated());

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        $data = $request->validated();
        if (empty($data['password'])) {
            unset($data['password']); // keep existing password
        }
        $user->update($data);

        return new UserResource($user);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->authorizeAdmin($request);

        // Guard: an admin can't delete their own account or the last admin.
        abort_if($user->id === $request->user()->id, 422, 'You cannot delete your own account.');
        if ($user->isAdmin() && User::query()->where('role', 'admin')->count() <= 1) {
            abort(422, 'Cannot delete the last administrator.');
        }

        $user->delete();

        return response()->json(status: 204);
    }
}
