<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GroupResource;
use App\Models\Group;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GroupController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $groups = Group::with("owner","members")->get();
        return GroupResource::collection($groups);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            "title" => "required|string|min:3",
            "color" => "required|string|max:7|min:4",
        ]);
        $data['user_id'] = Auth::id();
        $group = Group::create($data);

        return new GroupResource($group);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $group = Group::with("owner","members")->findOrFail($id);

        return new GroupResource($group);
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $data = $request->validate([
            "title" => "required|string|min:3",
            "color" => "required|string|max:7|min:4",
        ]);

        $group = Group::findOrFail($id);
        $data['user_id'] = Auth::id();
        $group->update($data);

        return new GroupResource($group);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $group = Group::findOrFail($id);

        $group->delete();

        return new GroupResource($group);
    }
}
