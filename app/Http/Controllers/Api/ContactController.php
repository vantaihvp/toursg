<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Contact\StoreContactRequest;
use App\Http\Resources\ContactResource;
use App\Models\Contact;
use App\Services\RecaptchaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Public contact form (store) + CMS inbox (guarded).
 */
class ContactController extends Controller
{
    private function authorizeCms(Request $request): void
    {
        abort_unless($request->user()?->role->canManageContent() ?? false, 403);
    }

    public function store(StoreContactRequest $request, RecaptchaService $recaptcha): JsonResponse
    {
        if (! $recaptcha->verify($request->input('recaptcha_token'), $request->ip())) {
            return response()->json(['message' => 'Spam verification failed. Please reload and try again.'], 422);
        }

        $contact = Contact::query()->create($request->safe()->except('recaptcha_token'));

        return (new ContactResource($contact))->response()->setStatusCode(201);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorizeCms($request);

        $contacts = Contact::query()
            ->when($request->input('search'), fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")->orWhere('subject', 'like', "%{$s}%")))
            ->when($request->input('filter') === 'unread', fn ($q) => $q->where('is_read', false))
            ->latest()
            ->paginate((int) $request->integer('per_page', 15))
            ->withQueryString();

        return ContactResource::collection($contacts)->additional(['counts' => [
            'all' => Contact::query()->count(),
            'unread' => Contact::query()->where('is_read', false)->count(),
        ]]);
    }

    public function show(Request $request, Contact $contact): ContactResource
    {
        $this->authorizeCms($request);

        if (! $contact->is_read) {
            $contact->update(['is_read' => true]); // opening marks it read
        }

        return new ContactResource($contact);
    }

    public function update(Request $request, Contact $contact): ContactResource
    {
        $this->authorizeCms($request);
        $data = $request->validate(['is_read' => ['required', 'boolean']]);
        $contact->update($data);

        return new ContactResource($contact);
    }

    public function destroy(Request $request, Contact $contact): JsonResponse
    {
        $this->authorizeCms($request);
        $contact->delete();

        return response()->json(status: 204);
    }
}
