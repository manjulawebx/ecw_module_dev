<?php

namespace App\Http\Controllers;

class ApprovalTestController extends Controller
{
    public function index()
    {
        $connection = config('database.default');
        $database = config('database.connections.' . $connection . '.database', '—');

        return view('approval-test.index', [
            'dbConnection' => $connection,
            'dbDatabase' => $database,
        ]);
    }
}
