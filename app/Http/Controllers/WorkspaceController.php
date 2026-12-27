<?php

namespace App\Http\Controllers;

use App\Models\Workspace;
use App\Services\BoardStateService;
use App\Services\RbacService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class WorkspaceController extends Controller
{
    public function __construct(
        private readonly BoardStateService $state,
        private readonly RbacService $rbac,
    ) {
    }

    public function store(Request $request): JsonResponse
    {
        $actor = $this->state->resolveActor($request);
        if (! $this->rbac->canCreateWorkspace($actor)) {
            return response()->json(['message' => 'Your role cannot create workspaces.'], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:6'],
            'description' => ['nullable', 'string', 'max:500'],
            'theme_accent' => ['required', Rule::in(array_keys(Workspace::THEME_ACCENTS))],
            'member_ids' => ['nullable', 'array'],
            'member_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $code = ! empty($validated['code']) ? strtoupper(trim($validated['code'])) : $this->deriveCode($validated['name']);
        $maxPosition = (int) Workspace::max('position');

        $workspace = Workspace::create([
            'code' => $code,
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'theme_accent' => $validated['theme_accent'],
            'position' => $maxPosition + 1,
        ]);

        $memberIds = collect($validated['member_ids'] ?? [])
            ->push($actor->id)
            ->unique()
            ->values()
            ->all();
        $workspace->members()->sync($memberIds);

        $defaultLists = ['Backlog', 'In Progress', 'Review', 'Done'];
        foreach ($defaultLists as $index => $listName) {
            $workspace->lists()->create([
                'name' => $listName,
                'position' => $index + 1,
            ]);
        }

        return response()->json([
            'created_workspace_id' => $workspace->id,
            'state' => $this->state->buildBootstrap($actor),
        ], 201);
    }

    public function update(Request $request, Workspace $workspace): JsonResponse
    {
        $actor = $this->state->resolveActor($request);
        if (! $this->rbac->canAccessWorkspace($actor, $workspace) || ! $this->rbac->canEditWorkspace($actor)) {
            return response()->json(['message' => 'Your role cannot edit this workspace.'], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:6'],
            'description' => ['nullable', 'string', 'max:500'],
            'theme_accent' => ['required', Rule::in(array_keys(Workspace::THEME_ACCENTS))],
            'member_ids' => ['nullable', 'array'],
            'member_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $workspace->update([
            'code' => ! empty($validated['code']) ? strtoupper(trim($validated['code'])) : $workspace->code,
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'theme_accent' => $validated['theme_accent'],
        ]);

        if (array_key_exists('member_ids', $validated)) {
            $memberIds = collect($validated['member_ids'] ?? []);
            if (! $actor->isAdmin()) {
                $memberIds->push($actor->id);
            }
            $workspace->members()->sync($memberIds->unique()->values()->all());
        }

        return response()->json([
            'state' => $this->state->buildBootstrap($actor),
        ]);
    }

    public function destroy(Request $request, Workspace $workspace): JsonResponse
    {
        $actor = $this->state->resolveActor($request);
        if (! $this->rbac->canDeleteWorkspace($actor)) {
            return response()->json(['message' => 'Only Super Admin can delete workspaces.'], 403);
        }

        $workspace->delete();

        return response()->json([
            'state' => $this->state->buildBootstrap($actor),
        ]);
    }

    private function deriveCode(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];
        $letters = collect($words)
            ->filter(fn ($w) => $w !== '')
            ->take(2)
            ->map(fn ($w) => Str::upper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', $w), 0, 1)))
            ->implode('');

        return $letters !== '' ? $letters : 'WS';
    }
}
