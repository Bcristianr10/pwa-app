<?php

namespace App\Http\Controllers;

use App\Models\Name;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NameController extends Controller
{
    /**
     * Every authenticated user can see, edit and delete every name.
     */
    public function index(): JsonResponse
    {
        return response()->json(Name::query()->latest('id')->get(['id', 'uuid', 'name']));
    }

    /**
     * Idempotent by uuid, so a retried offline submission is not duplicated.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'uuid' => ['required', 'uuid'],
            'user_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:255'],
        ]);

        abort_if((int) $validated['user_id'] !== $request->user()->id, 409);

        $name = Name::firstOrCreate(
            ['uuid' => $validated['uuid']],
            ['user_id' => $request->user()->id, 'name' => $validated['name']],
        );

        return response()->json($name->only('id', 'uuid', 'name'), $name->wasRecentlyCreated ? 201 : 200);
    }

    public function update(Request $request, Name $name): JsonResponse
    {
        $name->update($request->validate(['name' => ['required', 'string', 'max:255']]));

        return response()->json($name->only('id', 'uuid', 'name'));
    }

    public function destroy(Name $name): Response
    {
        $name->delete();

        return response()->noContent();
    }
}
