<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table("groups", function (Blueprint $table) {
            $table->renameColumn("title", "name");
            $table->renameColumn("user_id", "owner_id");
        });
        Schema::rename("members", "group_members");

        // Оставляем первую запись для каждой пары группы и пользователя.
        $members = DB::table("group_members")->orderBy("id")->get();
        $seen = [];
        foreach ($members as $member) {
            if (isset($seen[$member->group_id][$member->user_id])) {
                DB::table("group_members")->where("id", $member->id)->delete();
            }
            $seen[$member->group_id][$member->user_id] = true;
        }

        Schema::table("group_members", function (Blueprint $table) {
            $table->unique(["group_id", "user_id"], "group_members_group_user_unique");
        });

        $groups = DB::table("groups")->get();
        foreach ($groups as $group) {
            if (!isset($seen[$group->id][$group->owner_id])) {
                DB::table("group_members")->insert([
                    "group_id" => $group->id,
                    "user_id" => $group->owner_id,
                    "created_at" => now(),
                    "updated_at" => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table("group_members", function (Blueprint $table) {
            $table->dropUnique("group_members_group_user_unique");
        });
        Schema::rename("group_members", "members");
        Schema::table("groups", function (Blueprint $table) {
            $table->renameColumn("name", "title");
            $table->renameColumn("owner_id", "user_id");
        });
    }
};
