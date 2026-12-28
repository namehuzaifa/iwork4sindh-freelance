<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Admin\Overview;
use App\Services\Admin\People;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $overview = new Overview((int) $request->query('days', 30));

        return view('admin.dashboard', [
            'days' => $overview->days,
            'labels' => $overview->labels(),
            'series' => $overview->series(),
            'now' => $overview->now(),
            'attention' => $overview->attention(),
            'funnel' => $overview->funnel(),
            'milestones' => $overview->milestones(),
            'bestProjects' => $overview->bestProjects(),
            'bestFreelancers' => $overview->best(User::FREELANCER),
            'bestClients' => $overview->best(User::CLIENT),
            'overdue' => People::overdue()->select('milestones.*')->with(['contract.client.clientProfile', 'contract.freelancer'])->orderBy('milestones.due_on')->limit(6)->get(),
            'categories' => $overview->categories(),
            'feed' => $overview->feed(),
        ]);
    }
}
