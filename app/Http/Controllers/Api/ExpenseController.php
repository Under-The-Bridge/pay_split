<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Group;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExpenseController extends Controller
{
    public function store(Request $request, $id)
    {
        $group = Group::findOrFail($id);
        if (!$group->hasMember(Auth::id())) {
            return response()->json(["message" => "Ты не состоишь в этой группе"], 403);
        }

        $data = $request->validate([
            "title" => "required|string|max:255",
            "amount" => "required|numeric|gt:0|decimal:0,2|max:9999999999.99",
        ]);

        $data["group_id"] = $group->id;
        $data["user_id"] = Auth::id();

        $expense = Expense::create($data);

        return response()->json($expense->load("user:id,name"), 201);
    }

    public function index(Request $request, $id)
    {
        $group = Group::findOrFail($id);
        if (!$group->hasMember(Auth::id())) {
            return response()->json(["message" => "Ты не состоишь в этой группе"], 403);
        }

        $data = $request->validate([
            "user_id" => "integer|min:1",
            "min_amount" => "numeric|min:0",
            "max_amount" => "numeric|min:0",
            "search" => "nullable|string|max:255",
            "sort" => "in:created_at,amount,title",
            "direction" => "in:asc,desc",
            "per_page" => "integer|min:1|max:100",
            "page" => "integer|min:1",
        ]);

        if (isset($data["min_amount"], $data["max_amount"]) && $data["min_amount"] > $data["max_amount"]) {
            return response()->json(["message" => "Минимальная сумма больше максимальной"], 422);
        }

        $expenses = $group->expenses()
            ->select("id", "title", "amount", "created_at", "user_id")
            ->with("user:id,name");

        if (isset($data["user_id"])) {
            $expenses->where("user_id", $data["user_id"]);
        }
        if (isset($data["min_amount"])) {
            $expenses->where("amount", ">=", $data["min_amount"]);
        }
        if (isset($data["max_amount"])) {
            $expenses->where("amount", "<=", $data["max_amount"]);
        }
        if (isset($data["search"])) {
            $expenses->where("title", "like", "%".$data["search"]."%");
        }

        $items = $expenses->orderBy($data["sort"] ?? "created_at", $data["direction"] ?? "desc")
            ->orderBy("id")
            ->paginate($data["per_page"] ?? 15)
            ->withQueryString();

        $items->getCollection()->makeHidden("user_id");

        return $items;
    }

    public function show($id, $expenseId)
    {
        $group = Group::findOrFail($id);
        if (!$group->hasMember(Auth::id())) {
            return response()->json(["message" => "Ты не состоишь в этой группе"], 403);
        }

        return $group->expenses()->with("user:id,name")->findOrFail($expenseId);
    }

    public function update(Request $request, $id, $expenseId)
    {
        $group = Group::findOrFail($id);
        $expense = $group->expenses()->findOrFail($expenseId);
        if ($expense->user_id != Auth::id()) {
            return response()->json(["message" => "Только автор может изменить трату"], 403);
        }

        $data = $request->validate([
            "title" => "required|string|max:255",
            "amount" => "required|numeric|gt:0|decimal:0,2|max:9999999999.99",
        ]);
        $expense->update($data);

        return $expense->load("user:id,name");
    }

    public function destroy($id, $expenseId)
    {
        $group = Group::findOrFail($id);
        $expense = $group->expenses()->findOrFail($expenseId);
        if ($expense->user_id != Auth::id() && $group->owner_id != Auth::id()) {
            return response()->json(["message" => "Удалить трату может автор или владелец группы"], 403);
        }

        $expense->delete();

        return response()->noContent();
    }
}
