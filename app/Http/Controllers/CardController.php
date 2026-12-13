<?php

namespace App\Http\Controllers;

use App\Models\BoardList;
use App\Models\Card;
use App\Models\Workspace;
use App\Services\BoardStateService;
use App\Services\HtmlSanitizer;
use App\Services\RbacService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CardController extends Controller
{
    public function __construct(
        private readonly BoardStateService $state,
        private readonly RbacService $rbac,
        private readonly HtmlSanitizer $sanitizer,
    ) {
    }

    public function store(Request $request): JsonResponse
    {
        $actor = $this->state->resolveActor($request);
        if (! $this->rbac->canCreateCard($actor)) {
            return response()->json(['message' => 'Your role cannot create cards.'], 403);
        }

        $validated = $request->validate([
            'workspace_id' => ['required', 'integer', 'exists:workspaces,id'],
            'board_list_id' => ['required', 'integer', 'exists:board_lists,id'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'priority' => ['required', Rule::in(Card::PRIORITIES)],
            'due_date' => ['nullable', 'date'],
            'labels' => ['nullable', 'array'],
            'labels.*' => ['string', 'max:40'],
            'assignee_ids' => ['nullable', 'array'],
            'assignee_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $workspace = Workspace::findOrFail($validated['workspace_id']);
        if (! $this->rbac->canAccessWorkspace($actor, $workspace)) {
            return response()->json(['message' => 'You do not have access to this workspace.'], 403);
        }

        $list = BoardList::where('id', $validated['board_list_id'])
            ->where('workspace_id', $workspace->id)
            ->firstOrFail();

        if (! empty($validated['assignee_ids']) && ! $this->rbac->canAssignCardMembers($actor)) {
            return response()->json(['message' => 'Only Admin or Manager can assign team members to cards.'], 403);
        }

        $maxPosition = (int) $list->cards()->max('position');
        $labels = collect($validated['labels'] ?? [])
            ->map(fn ($tag) => trim((string) $tag))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $card = Card::create([
            'workspace_id' => $workspace->id,
            'board_list_id' => $list->id,
            'title' => trim($validated['title']),
            'description' => $this->sanitizer->sanitize($validated['description'] ?? ''),
            'priority' => $validated['priority'],
            'due_date' => $validated['due_date'] ?? null,
            'labels' => $labels,
            'position' => $maxPosition + 1,
        ]);

        if (! empty($validated['assignee_ids'])) {
            $card->assignees()->sync($validated['assignee_ids']);
        }

        return response()->json([
            'created_card_id' => $card->id,
            'state' => $this->state->buildBootstrap($actor),
        ], 201);
    }

    public function update(Request $request, Card $card): JsonResponse
    {
        $actor = $this->state->resolveActor($request);
        $workspace = $card->workspace;

        if (! $this->rbac->canAccessWorkspace($actor, $workspace) || ! $this->rbac->canEditCard($actor)) {
            return response()->json(['message' => 'Your role cannot edit cards.'], 403);
        }

        $validated = $request->validate([
            'board_list_id' => ['required', 'integer', 'exists:board_lists,id'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'priority' => ['required', Rule::in(Card::PRIORITIES)],
            'due_date' => ['nullable', 'date'],
            'labels' => ['nullable', 'array'],
            'labels.*' => ['string', 'max:40'],
            'assignee_ids' => ['nullable', 'array'],
            'assignee_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $targetList = BoardList::where('id', $validated['board_list_id'])
            ->where('workspace_id', $workspace->id)
            ->firstOrFail();

        if (array_key_exists('assignee_ids', $validated)) {
            $existingIds = $card->assignees()->pluck('users.id')->sort()->values()->all();
            $requestedIds = collect($validated['assignee_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();
            if ($existingIds !== $requestedIds && ! $this->rbac->canAssignCardMembers($actor)) {
                return response()->json(['message' => 'Only Admin or Manager can modify card assignees.'], 403);
            }
        }

        $labels = collect($validated['labels'] ?? [])
            ->map(fn ($tag) => trim((string) $tag))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $card->update([
            'board_list_id' => $targetList->id,
            'title' => trim($validated['title']),
            'description' => $this->sanitizer->sanitize($validated['description'] ?? ''),
            'priority' => $validated['priority'],
            'due_date' => $validated['due_date'] ?? null,
            'labels' => $labels,
        ]);

        if (array_key_exists('assignee_ids', $validated) && $this->rbac->canAssignCardMembers($actor)) {
            $card->assignees()->sync($validated['assignee_ids'] ?? []);
        }

        return response()->json([
            'state' => $this->state->buildBootstrap($actor),
        ]);
    }

    public function move(Request $request, Card $card): JsonResponse
    {
        $actor = $this->state->resolveActor($request);
        $workspace = $card->workspace;

        if (! $this->rbac->canAccessWorkspace($actor, $workspace) || ! $this->rbac->canMoveCard($actor)) {
            return response()->json(['message' => 'Your role cannot move cards.'], 403);
        }

        $validated = $request->validate([
            'board_list_id' => ['required', 'integer', 'exists:board_lists,id'],
            'position' => ['nullable', 'integer', 'min:0'],
        ]);

        $targetList = BoardList::where('id', $validated['board_list_id'])
            ->where('workspace_id', $workspace->id)
            ->firstOrFail();

        DB::transaction(function () use ($card, $targetList, $validated): void {
            $targetPosition = $validated['position'] ?? null;

            $siblings = Card::where('board_list_id', $targetList->id)
                ->where('id', '!=', $card->id)
                ->orderBy('position')
                ->orderBy('id')
                ->get()
                ->values();

            $insertAt = $targetPosition !== null
                ? max(0, min($targetPosition, $siblings->count()))
                : $siblings->count();

            $card->update([
                'board_list_id' => $targetList->id,
                'position' => $insertAt + 1,
            ]);

            $ordered = $siblings->splice($insertAt, 0, [$card]);
            foreach ($siblings as $idx => $item) {
                if ((int) $item->position !== $idx + 1) {
                    $item->update(['position' => $idx + 1]);
                }
            }
        });

        return response()->json([
            'state' => $this->state->buildBootstrap($actor),
        ]);
    }

    public function destroy(Request $request, Card $card): JsonResponse
    {
        $actor = $this->state->resolveActor($request);
        $workspace = $card->workspace;

        if (! $this->rbac->canAccessWorkspace($actor, $workspace) || ! $this->rbac->canDeleteCard($actor)) {
            return response()->json(['message' => 'Only Admin or Manager can delete cards.'], 403);
        }

        $card->delete();

        return response()->json([
            'state' => $this->state->buildBootstrap($actor),
        ]);
    }
}
