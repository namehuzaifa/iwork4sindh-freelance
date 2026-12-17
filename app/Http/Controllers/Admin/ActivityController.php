<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminActivity;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.activity', [
            'admins' => Admin::orderBy('name')->pluck('name', 'id'),
            'activities' => AdminActivity::with(['admin', 'subject'])
                ->when((int) $request->query('admin'), fn ($q, $id) => $q->where('admin_id', $id))
                ->latest('id')->paginate(40)->withQueryString(),
        ]);
    }
}
