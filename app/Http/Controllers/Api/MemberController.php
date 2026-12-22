<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GroupResource;
use App\Models\Group;
use App\Models\Member;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MemberController extends Controller
{
    public function store(Request $request, $id)
    {
        $group = Group::findOrFail($id);
        if ($group->owner_id != Auth::id()) {
            return response()->json(["message" => "Только владелец может добавить участника"], 403);
        }

        if ($request->has("email") && $request->has("user_id")) {
            return response()->json(["message" => "Укажи либо email, либо user_id"], 422);
        }

        if ($request->has("email")) {
            $data = $request->validate(["email" => "required|email|exists:users,email"]);
            $userId = User::where("email", $data["email"])->value("id");
        } else {
            $data = $request->validate(["user_id" => "required|integer|exists:users,id"]);
            $userId = $data["user_id"];
        }

        $check = Member::where("user_id", $userId)
            ->where("group_id", $group->id)
            ->exists();

        if ($check) {
            return response()->json(["message" => "Пользователь уже в этой группе"], 409);
        }

        Member::create([
            "user_id" => $userId,
            "group_id" => $group->id,
        ]);

        return (new GroupResource($group->load("owner", "members")))
            ->response()->setStatusCode(201);
    }

    public function destroy($id, $userId)
    {
        $group = Group::findOrFail($id);
        if ($group->owner_id != Auth::id()) {
            return response()->json(["message" => "Только владелец может удалить участника"], 403);
        }
        if ($group->owner_id == $userId) {
            return response()->json(["message" => "Владельца нельзя удалить из группы"], 422);
        }

        Member::where("group_id", $group->id)->where("user_id", $userId)->firstOrFail()->delete();

        return new GroupResource($group->load("owner", "members"));
    }
}
