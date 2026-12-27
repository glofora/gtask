<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\CardComment;
use App\Services\BoardStateService;
use App\Services\RbacService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CardCommentController extends Controller
{
    public function __construct(
        private readonly BoardStateService $state,
        private readonly RbacService $rbac,
    ) {
    }

    public function store(Request $request, Card $card): JsonResponse
    {
        $actor = $this->state->resolveActor($request);
        if (! $this->rbac->canAccessWorkspace($actor, $card->workspace) || ! $this->rbac->canPostComment($actor)) {
            return response()->json(['message' => 'Your role cannot post comments.'], 403);
        }

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'parent_id' => ['nullable', 'integer', 'exists:card_comments,id'],
        ]);

        $parentId = null;
        if (! empty($validated['parent_id'])) {
            $parent = CardComment::where('id', $validated['parent_id'])
                ->where('card_id', $card->id)
                ->firstOrFail();

            $parentId = $parent->parent_id ?? $parent->id;
        }

        $card->comments()->create([
            'user_id' => $actor->id,
            'parent_id' => $parentId,
            'body' => trim($validated['body']),
        ]);

        return response()->json([
            'state' => $this->state->buildBootstrap($actor),
        ], 201);
    }

    public function destroy(Request $request, CardComment $comment): JsonResponse
    {
        $actor = $this->state->resolveActor($request);
        $workspace = $comment->card->workspace;

        if (! $this->rbac->canAccessWorkspace($actor, $workspace) || ! $this->rbac->canDeleteComment($actor, $comment)) {
            return response()->json(['message' => 'Your role cannot delete this comment.'], 403);
        }

        $comment->delete();

        return response()->json([
            'state' => $this->state->buildBootstrap($actor),
        ]);
    }
}
