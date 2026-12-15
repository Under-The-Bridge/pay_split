<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\GroupResource;
use App\Models\Group;
use App\Models\Member;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class MemberController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index() {}

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validate = $request->validate([
            "user_id" => "required|exists:users,id",
            "group_id" => "required|exists:groups,id",
        ]);
        $check = Member::where("user_id", $validate["user_id"])
            ->where("group_id", $validate["group_id"])
            ->exists();
        if ($check) {
            return response()->json(
                [
                    "message" => "Неа, челик уже в этой группе броу",
                ],
                409,
            );
        }
        Member::create($validate);
        $group = Group::with("owner", "members")->findOrFail(
            $validate["group_id"],
        );

        return new GroupResource($group);
    }

    /**
     * Display the specified resource.
     */
    public function show($id) {}

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id) {}

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        $validate = $request->validate([
            "user_id" => "required|exists:users,id",
            "group_id" => "required|exists:groups,id",
        ]);
        Member::where("user_id", $validate["user_id"])
            ->where("group_id", $validate["group_id"])
            ->firstOrFail()
            ->delete();
        $group = Group::with("owner", "members")->findOrFail(
            $validate["group_id"],
        );

        return new GroupResource($group);
    }
}
