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
        $userId = Auth::id();

        $isMember = $group->members()->whereKey($userId)->exists();

        if ($group->user_id != $userId && !$isMember) {
            return response()->json([
                "message" => "Ты не состоишь в этой группе",
            ], 403);
        }

        $data = $request->validate([
            "title" => "required|string|max:255",
            "amount" => "required|numeric|gt:0|decimal:0,2|max:9999999999.99",
        ]);

        $data["group_id"] = $group->id;
        $data["user_id"] = $userId;

        $expense = Expense::create($data);

        return response()->json($expense, 201);
    }
}
