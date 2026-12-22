<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GroupResource;
use App\Models\Group;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class GroupController extends Controller
{
    public function index()
    {
        $userId = Auth::id();
        $groupIds = Member::where("user_id", $userId)->select("group_id");

        $groups = Group::with("owner", "members")
            ->where("owner_id", $userId)
            ->orWhereIn("id", $groupIds)
            ->get();

        if ($groups->isEmpty()) {
            return response()->json(["data" => []]);
        }

        return GroupResource::collection($groups);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            "name" => "required|string|max:255",
            "color" => "required|string|hex_color|size:7",
        ]);
        $data["owner_id"] = Auth::id();

        $group = DB::transaction(function () use ($data) {
            $group = Group::create($data);
            Member::create([
                "group_id" => $group->id,
                "user_id" => $group->owner_id,
            ]);

            return $group;
        });

        return (new GroupResource($group->load("owner", "members")))
            ->response()->setStatusCode(201);
    }

    public function show($id)
    {
        $group = Group::with("owner", "members")->findOrFail($id);
        if (!$group->hasMember(Auth::id())) {
            return response()->json(["message" => "Ты не состоишь в этой группе"], 403);
        }

        return new GroupResource($group);
    }

    public function update(Request $request, $id)
    {
        $group = Group::findOrFail($id);
        if ($group->owner_id != Auth::id()) {
            return response()->json(["message" => "Только владелец может изменить группу"], 403);
        }

        $data = $request->validate([
            "name" => "required|string|max:255",
            "color" => "required|string|hex_color|size:7",
        ]);
        $group->update($data);

        return new GroupResource($group->load("owner", "members"));
    }

    public function destroy($id)
    {
        return DB::transaction(function () use ($id) {
            $group = Group::lockForUpdate()->findOrFail($id);
            if ($group->owner_id != Auth::id()) {
                return response()->json(["message" => "Только владелец может удалить группу"], 403);
            }

            Member::where("group_id", $id)->delete();
            $group->delete();

            return response()->noContent();
        });
    }

    public function summary($id)
    {
        $group = Group::findOrFail($id);
        if (!$group->hasMember(Auth::id())) {
            return response()->json(["message" => "Ты не состоишь в этой группе"], 403);
        }

        $users = $group->members()->orderBy("users.id")->get();
        $expenses = $group->expenses()->get(["user_id", "amount"]);
        $paid = [];
        $total = 0;

        foreach ($expenses as $expense) {
            $amount = (int) str_replace(".", "", $expense->amount);
            $userId = $expense->user_id;
            $paid[$userId] = ($paid[$userId] ?? 0) + $amount;
            $total += $amount;
        }

        $count = $users->count();
        $share = $count ? intdiv($total, $count) : 0;
        $remainder = $count ? $total % $count : 0;
        $members = [];

        foreach ($users as $index => $user) {
            $payment = $paid[$user->id] ?? 0;
            $part = $share;
            if ($index < $remainder) {
                $part++;
            }

            $members[] = [
                "id" => $user->id,
                "name" => $user->name,
                "paid" => number_format($payment / 100, 2, ".", ""),
                "share" => number_format($part / 100, 2, ".", ""),
                "balance" => number_format(($payment - $part) / 100, 2, ".", ""),
            ];
        }

        return response()->json([
            "total_amount" => number_format($total / 100, 2, ".", ""),
            "expense_count" => $expenses->count(),
            "member_count" => $count,
            "members" => $members,
        ]);
    }

    public function debts($id)
    {
        $group = Group::findOrFail($id);
        if (!$group->hasMember(Auth::id())) {
            return response()->json(["message" => "Ты не состоишь в этой группе"], 403);
        }

        $users = $group->members()->orderBy("users.id")->get();
        $count = $users->count();
        $paid = [];

        foreach ($users as $user) {
            $paid[$user->id] = 0;
        }

        $expenses = $group->expenses()->get(["user_id", "amount"]);
        foreach ($expenses as $expense) {
            $paid[$expense->user_id] += (int) round($expense->amount * 100);
        }

        $debts = [];
        for ($i = 0; $i < $count; $i++) {
            $first = $users[$i];

            for ($j = $i + 1; $j < $count; $j++) {
                $second = $users[$j];
                $diff = $paid[$first->id] - $paid[$second->id];
                $amount = (int) round($diff / $count);

                if ($amount == 0) {
                    continue;
                }

                $from = $amount < 0 ? $first : $second;
                $to = $amount < 0 ? $second : $first;

                $debts[] = [
                    "from" => ["id" => $from->id, "name" => $from->name],
                    "to" => ["id" => $to->id, "name" => $to->name],
                    "amount" => number_format(abs($amount) / 100, 2, ".", ""),
                ];
            }
        }

        return response()->json($debts);
    }
}
