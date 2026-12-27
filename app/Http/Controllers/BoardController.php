<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\BoardStateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BoardController extends Controller
{
    public function __construct(private readonly BoardStateService $state) {}

    public function index(Request $request): View
    {
        $realUser = $request->user();
        if ($realUser && ! $realUser->is_approved) {
            return view('auth.pending-approval', [
                'user' => $realUser,
            ]);
        }

        $actor = $this->state->resolveActor($request);
        $bootstrap = $this->state->buildBootstrap($actor, $realUser);

        return view('gtask', [
            'bootstrap' => $bootstrap,
        ]);
    }

    public function bootstrap(Request $request): JsonResponse
    {
        $actor = $this->state->resolveActor($request);

        return response()->json($this->state->buildBootstrap($actor, $request->user()));
    }

    public function switchUser(Request $request): JsonResponse
    {
        /** @var User $realUser */
        $realUser = $request->user();

        if (! $this->state->canSwitchSession($realUser)) {
            return response()->json([
                'message' => 'Role preview is restricted to Super Admin in production mode.',
            ], 403);
        }

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $target = User::where('is_active', true)->findOrFail($validated['user_id']);

        if ($target->id === $realUser->id) {
            $request->session()->forget('preview_user_id');
        } else {
            $request->session()->put('preview_user_id', $target->id);
        }

        return response()->json($this->state->buildBootstrap($target, $realUser));
    }

    public function exitPreview(Request $request): JsonResponse
    {
        $request->session()->forget('preview_user_id');
        $realUser = $request->user();

        return response()->json($this->state->buildBootstrap($realUser, $realUser));
    }
}
