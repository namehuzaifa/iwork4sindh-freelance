<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Category;
use App\Models\Service;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = (string) $request->query('status');

        return view('admin.services.index', [
            'categories' => Category::orderBy('sort_order')->get(['id', 'name']),
            'services' => Service::withStats()->with(Service::CARD)
                ->when($search !== '', function ($query) use ($search) {
                    $like = '%'.addcslashes($search, '%_\\').'%';
                    $query->where(fn ($q) => $q->whereAny(['title', 'description'], 'like', $like)
                        ->orWhereHas('user', fn ($user) => $user->where('email', 'like', $like)->orWhereRaw("concat(first_name, ' ', last_name) like ?", [$like])));
                })
                ->when(array_key_exists($status, Service::STATUSES), fn ($q) => $q->where('status', $status))
                ->when((int) $request->query('category'), fn ($q, $id) => $q->where('category_id', $id))
                ->when((int) $request->query('freelancer'), fn ($q, $id) => $q->where('user_id', $id))
                ->latest('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function show(int $service): View
    {
        $service = Service::withStats()->with(Service::CARD)->findOrFail($service);

        return view('admin.services.show', [
            'service' => $service,
            'history' => AdminActivity::with('admin')->whereMorphedTo('subject', $service)->latest('id')->limit(20)->get(),
        ]);
    }

    /** Takes a service that breaks the rules off the website. The freelancer sees the reason; orders already sent go on. */
    public function remove(Request $request, Service $service): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        if ($service->isRemoved()) {
            return back()->with('error', 'This service is already removed.');
        }
        $service->forceFill(['status' => Service::REMOVED, 'removed_reason' => $data['reason'], 'removed_at' => now()])->save();
        AdminActivity::record('service.removed', "Removed service “{$service->title}”. Reason: {$data['reason']}", $service);
        Notify::serviceRemoved($service, $data['reason']);

        return back()->with('status', 'The service is removed from the website. The freelancer can see the reason.');
    }

    public function restore(Service $service): RedirectResponse
    {
        if (! $service->isRemoved()) {
            return back()->with('error', 'This service is not removed.');
        }
        $service->forceFill(['status' => Service::ACTIVE, 'removed_reason' => null, 'removed_at' => null])->save();
        AdminActivity::record('service.restored', "Restored service “{$service->title}”", $service);

        return back()->with('status', 'The service is back on the website.');
    }
}
