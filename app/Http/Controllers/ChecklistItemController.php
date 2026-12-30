<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\ChecklistItem;
use App\Services\BoardStateService;
use App\Services\RbacService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChecklistItemController extends Controller
{
    public function __construct(
        private readonly BoardStateService $state,
        private readonly RbacService $rbac,
    ) {
    }

    public function store(Request $request, Card $card): JsonResponse
    {
        $actor = $this->state->resolveActor($request);
        if (! $this->rbac->canAccessWorkspace($actor, $card->workspace) || ! $this->rbac->canManageChecklist($actor)) {
            return response()->json(['message' => 'Your role cannot modify checklists.'], 403);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
        ]);

        $maxPosition = (int) $card->checklistItems()->max('position');
        $card->checklistItems()->create([
            'title' => trim($validated['title']),
            'is_completed' => false,
            'position' => $maxPosition + 1,
        ]);

        return response()->json([
            'state' => $this->state->buildBootstrap($actor),
        ], 201);
    }

    public function update(Request $request, ChecklistItem $checklistItem): JsonResponse
    {
        abort_if($checklistItem->ad_client_id, 403);
        $actor = $this->state->resolveActor($request);
        $workspace = $checklistItem->card->workspace;

        if (! $this->rbac->canAccessWorkspace($actor, $workspace) || ! $this->rbac->canManageChecklist($actor)) {
            return response()->json(['message' => 'Your role cannot modify checklists.'], 403);
        }

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:200'],
            'is_completed' => ['sometimes', 'required', 'boolean'],
        ]);

        $checklistItem->update($validated);

        return response()->json([
            'state' => $this->state->buildBootstrap($actor),
        ]);
    }

    public function destroy(Request $request, ChecklistItem $checklistItem): JsonResponse
    {
        abort_if($checklistItem->ad_client_id, 403);
        $actor = $this->state->resolveActor($request);
        $workspace = $checklistItem->card->workspace;

        if (! $this->rbac->canAccessWorkspace($actor, $workspace) || ! $this->rbac->canManageChecklist($actor)) {
            return response()->json(['message' => 'Your role cannot modify checklists.'], 403);
        }

        $checklistItem->delete();

        return response()->json([
            'state' => $this->state->buildBootstrap($actor),
        ]);
    }
}
