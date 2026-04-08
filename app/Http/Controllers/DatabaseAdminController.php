<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseAdminController extends Controller
{
    private array $managedTables = [
        'users', 'habits', 'habit_logs', 'streaks', 'achievements', 'user_achievements', 'reminder_logs',
    ];

    private array $hiddenColumns = ['password', 'remember_token'];

    public function index(Request $request)
    {
        $table = $request->get('table', 'users');

        if (!in_array($table, $this->managedTables)) {
            $table = 'users';
        }

        $columns = Schema::getColumnListing($table);
        $rows = DB::table($table)->orderByDesc('id')->paginate(20)->appends(['table' => $table]);

        $tables = $this->managedTables;
        $tableCounts = [];
        foreach ($tables as $t) {
            $tableCounts[$t] = DB::table($t)->count();
        }

        $hiddenColumns = $this->hiddenColumns;
        return view('admin.database', compact('table', 'tables', 'tableCounts', 'columns', 'rows', 'hiddenColumns'));
    }

    public function edit(Request $request, string $table, int $id)
    {
        if (!in_array($table, $this->managedTables)) {
            abort(404);
        }

        $columns = Schema::getColumnListing($table);
        $row = DB::table($table)->where('id', $id)->first();

        if (!$row) {
            return redirect()->route('admin.database', ['table' => $table])
                ->with('error', 'Record tidak ditemukan.');
        }

        $readonlyColumns = ['id', 'created_at', 'updated_at', 'email_verified_at', 'remember_token'];

        return view('admin.database-edit', compact('table', 'columns', 'row', 'id', 'readonlyColumns'));
    }

    public function update(Request $request, string $table, int $id)
    {
        if (!in_array($table, $this->managedTables)) {
            abort(404);
        }

        $columns = Schema::getColumnListing($table);
        $readonlyColumns = ['id', 'created_at', 'updated_at', 'email_verified_at', 'remember_token', 'password'];

        $data = [];
        foreach ($columns as $col) {
            if (in_array($col, $readonlyColumns)) {
                continue;
            }
            if ($request->has("field_{$col}")) {
                $value = $request->input("field_{$col}");
                $data[$col] = $value === '' ? null : $value;
            }
        }

        if (!empty($data)) {
            if (isset($data['updated_at']) || in_array('updated_at', $columns)) {
                $data['updated_at'] = now();
            }
            DB::table($table)->where('id', $id)->update($data);
        }

        return redirect()->route('admin.database', ['table' => $table])
            ->with('success', "Record #{$id} di tabel '{$table}' berhasil diupdate.");
    }

    public function destroy(Request $request, string $table, int $id)
    {
        if (!in_array($table, $this->managedTables)) {
            abort(404);
        }

        DB::table($table)->where('id', $id)->delete();

        return redirect()->route('admin.database', ['table' => $table])
            ->with('success', "Record #{$id} di tabel '{$table}' berhasil dihapus.");
    }
}
