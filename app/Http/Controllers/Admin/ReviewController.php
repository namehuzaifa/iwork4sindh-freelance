<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Review;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Feedback left when contracts end. A review that breaks the rules can be hidden from profiles. */
class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $rating = (string) $request->query('rating');
        $state = (string) $request->query('state');

        return view('admin.reviews.index', [
            'reviews' => Review::with(['reviewer.clientProfile', 'reviewee.clientProfile', 'contract'])
                ->when($search !== '', function ($query) use ($search) {
                    $like = '%'.addcslashes($search, '%_\\').'%';
                    $person = fn ($user) => $user->whereAny(['email', 'first_name', 'last_name'], 'like', $like)
                        ->orWhereHas('clientProfile', fn ($p) => $p->where('display_name', 'like', $like));
                    $query->where(fn ($q) => $q->where('comment', 'like', $like)
                        ->orWhereHas('contract', fn ($c) => $c->where('title', 'like', $like))
                        ->orWhereHas('reviewer', $person)->orWhereHas('reviewee', $person));
                })
                ->when($rating === 'low', fn ($q) => $q->where('rating', '<=', 2))
                ->when(in_array($rating, ['1', '2', '3', '4', '5'], true), fn ($q) => $q->where('rating', (int) $rating))
                ->when($state === 'hidden', fn ($q) => $q->whereNotNull('hidden_at'))
                ->when($state === 'visible', fn ($q) => $q->visible())
                ->latest('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function hide(Request $request, Review $review): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        if ($review->isHidden()) {
            return back()->with('error', 'This review is already hidden.');
        }
        $reason = trim($data['reason']);
        $review->forceFill(['hidden_at' => now(), 'hidden_reason' => $reason])->save();
        $review->load(['reviewer', 'reviewee.clientProfile', 'contract']);
        AdminActivity::record('review.hidden', "Hid the review by {$review->reviewer->email} for {$review->reviewee->email}. Reason: {$reason}", $review);
        Notify::reviewHidden($review, $reason);

        return back()->with('status', 'The review is hidden from profiles and no longer counts in the rating. The reviewer was told the reason.');
    }

    public function restore(Review $review): RedirectResponse
    {
        if (! $review->isHidden()) {
            return back()->with('error', 'This review is not hidden.');
        }
        $review->forceFill(['hidden_at' => null, 'hidden_reason' => null])->save();
        $review->load(['reviewer', 'reviewee']);
        AdminActivity::record('review.restored', "Showed the review by {$review->reviewer->email} for {$review->reviewee->email} again", $review);

        return back()->with('status', 'The review is shown on the profile again.');
    }
}
