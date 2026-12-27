<?php

namespace App\Http\Controllers;

use App\Models\BoardList;
use App\Models\Workspace;
use App\Services\BoardStateService;
use App\Services\RbacService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BoardListController extends Controller
{
    public function __construct(
        private readonly BoardStateService $state,
        private readonly RbacService $rbac,
    ) {
    }

    public function store(Request $request, Workspace $workspace): JsonResponse
    {
        $actor = $this->state->resolveActor($request);
        if (! $this->rbac->canAccessWorkspace($actor, $workspace) || ! $this->rbac->canManageLists($actor)) {
            return response()->json(['message' => 'Your role cannot manage board lists.'], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
        ]);

        $maxPosition = (int) $workspace->lists()->max('position');
        $list = $workspace->lists()->create([
            'name' => trim($validated['name']),
            'position' => $maxPosition + 1,
        ]);

        return response()->json([
            'created_list_id' => $list->id,
            'state' => $this->state->buildBootstrap($actor),
        ], 201);
    }

    public function update(Request $request, BoardList $boardList): JsonResponse
    {
        $actor = $this->state->resolveActor($request);
        $workspace = $boardList->workspace;

        if (! $this->rbac->canAccessWorkspace($actor, $workspace) || ! $this->rbac->canManageLists($actor)) {
            return response()->json(['message' => 'Your role cannot rename board lists.'], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
        ]);

        $boardList->update([
            'name' => trim($validated['name']),
        ]);

        return response()->json([
            'state' => $this->state->buildBootstrap($actor),
        ]);
    }

    public function destroy(Request $request, BoardList $boardList): JsonResponse
    {
        $actor = $this->state->resolveActor($request);
        $workspace = $boardList->workspace;

        if (! $this->rbac->canAccessWorkspace($actor, $workspace) || ! $this->rbac->canManageLists($actor)) {
            return response()->json(['message' => 'Your role cannot delete board lists.'], 403);
        }

        $boardList->delete();

        return response()->json([
            'state' => $this->state->buildBootstrap($actor),
        ]);
    }

    public function reorder(Request $request, Workspace $workspace): JsonResponse
    {
        $actor = $this->state->resolveActor($request);
        if (! $this->rbac->canAccessWorkspace($actor, $workspace) || ! $this->rbac->canManageLists($actor)) {
            return response()->json(['message' => 'Your role cannot reorder board lists.'], 403);
        }

        $validated = $request->validate([
            'list_ids' => ['required', 'array'],
            'list_ids.*' => ['integer'],
        ]);

        foreach ($validated['list_ids'] as $index => $listId) {
            BoardList::where('id', $listId)
                ->where('workspace_id', $workspace->id)
                ->update(['position' => $index + 1]);
        }

        return response()->json([
            'state' => $this->state->buildBootstrap($actor),
        ]);
    }
}
