<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Contract;
use App\Models\ContractReport;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const DAYS = 30;

    public function __invoke(): View
    {
        $roles = User::selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role');
        $signups = $this->signups();
        $previous = User::where('created_at', '>=', today()->subDays(self::DAYS * 2 - 1))
            ->where('created_at', '<', today()->subDays(self::DAYS - 1))->count();

        return view('admin.dashboard', [
            'total' => $roles->sum(),
            'freelancers' => (int) $roles->get(User::FREELANCER, 0),
            'clients' => (int) $roles->get(User::CLIENT, 0),
            'signups' => $signups,
            'recent' => $signups->sum('freelancers') + $signups->sum('clients'),
            'previous' => $previous,
            'openProjects' => Project::open()->count(),
            'newProjects' => Project::where('created_at', '>=', today()->subDays(self::DAYS - 1))->count(),
            'allProjects' => Project::count(),
            'activeContracts' => Contract::where('status', Contract::ACTIVE)->count(),
            'endedContracts' => Contract::where('status', '!=', Contract::ACTIVE)->count(),
            'newProposals' => Proposal::where('created_at', '>=', today()->subDays(self::DAYS - 1))->count(),
            'latestProjects' => Project::with('client.clientProfile')->latest('id')->limit(5)->get(),
            'todo' => [
                ['New reports on contracts', ContractReport::where('status', ContractReport::NEW)->count(), 'bi-shield-exclamation', route('admin.reports.index', ['status' => ContractReport::NEW])],
                ['Reports under review', ContractReport::where('status', ContractReport::REVIEWING)->count(), 'bi-hourglass-split', route('admin.reports.index', ['status' => ContractReport::REVIEWING])],
                ['New messages', ContactMessage::where('status', 'new')->count(), 'bi-envelope', route('admin.messages.index', ['status' => 'new'])],
                ['Skills to review', Skill::where('is_approved', false)->count(), 'bi-stars', route('admin.skills.index')],
                ['Emails not verified', User::whereNull('email_verified_at')->count(), 'bi-envelope-exclamation', route('admin.users.index', ['status' => 'unverified'])],
                ['Suspended accounts', User::where('status', 'suspended')->count(), 'bi-slash-circle', route('admin.users.index', ['status' => 'suspended'])],
                ['1–2 star reviews in 30 days', Review::visible()->where('rating', '<=', 2)->where('created_at', '>=', today()->subDays(self::DAYS - 1))->count(), 'bi-star-half', route('admin.reviews.index', ['rating' => 'low', 'state' => 'visible'])],
            ],
            'categories' => Category::withCount('freelancers')->orderByDesc('freelancers_count')->orderBy('name')->get(),
            'latestUsers' => User::with(['freelancerProfile', 'clientProfile'])->latest('id')->limit(6)->get(),
            'latestMessages' => ContactMessage::latest('id')->limit(5)->get(),
        ]);
    }

    /** One row per day for the last 30 days, including days without sign-ups. */
    private function signups(): Collection
    {
        $from = today()->subDays(self::DAYS - 1);
        $counts = User::where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as day, role, count(*) as total')
            ->groupBy('day', 'role')->get()->groupBy('day');

        return collect(range(0, self::DAYS - 1))->map(function (int $offset) use ($from, $counts) {
            $date = $from->copy()->addDays($offset);
            $rows = $counts->get($date->toDateString(), collect());

            return [
                'date' => $date,
                'freelancers' => (int) $rows->firstWhere('role', User::FREELANCER)?->total,
                'clients' => (int) $rows->firstWhere('role', User::CLIENT)?->total,
            ];
        });
    }
}
