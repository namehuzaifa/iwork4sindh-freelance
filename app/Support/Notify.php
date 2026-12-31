<?php

namespace App\Support;

use App\Models\Admin;
use App\Models\ContactMessage;
use App\Models\Contract;
use App\Models\ContractReport;
use App\Models\Conversation;
use App\Models\IdentityCheck;
use App\Models\Invitation;
use App\Models\Message;
use App\Models\Milestone;
use App\Models\Offer;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use App\Notifications\AdminNotification;
use App\Notifications\SiteNotification;
use Illuminate\Support\Str;
use Throwable;

/**
 * Who is told about what. Every notice is saved on the site; emails follow the person's settings.
 * A failed email never stops the action that caused it.
 */
class Notify
{
    public static function proposalReceived(Proposal $proposal): void
    {
        $project = $proposal->project;
        self::send($project->client, new SiteNotification('offers', 'bi-envelope-paper', $proposal->freelancer->full_name,
            $project->isReserved() ? "can do your order “{$project->title}” for {$proposal->amount_label}. Accept it to start" : "sent a proposal for “{$project->title}”", self::path('projects.proposals', ['project' => $project, 'proposal' => $proposal->id]), 'View proposal'));
    }

    public static function invited(Invitation $invitation): void
    {
        $project = $invitation->project;
        self::send($invitation->freelancer, new SiteNotification('offers', 'bi-person-plus', $project->client->display_name,
            "invited you to apply to “{$project->title}”", self::path('proposals', ['tab' => 'invites']), 'View invitation'));
    }

    /** A client ordered a package of a service. */
    public static function serviceOrdered(Invitation $invitation): void
    {
        $project = $invitation->project;
        self::send($invitation->freelancer, new SiteNotification('offers', 'bi-bag-check', $project->client->display_name,
            "ordered “{$project->title}” for {$project->budget_label}", self::path('projects.show', $project), 'Answer the order', green: true));
    }

    public static function orderDeclined(Invitation $invitation): void
    {
        $project = $invitation->project;
        self::send($project->client, new SiteNotification('offers', 'bi-x-circle', $invitation->freelancer->full_name,
            "cannot take your order “{$project->title}”. Reason: ".Str::limit((string) $invitation->decline_reason, 160), self::path('projects.show', $project), 'See what you can do'));
    }

    public static function serviceRemoved(Service $service, string $reason): void
    {
        self::send($service->user, new SiteNotification('account', 'bi-exclamation-triangle', null,
            "Your service “{$service->title}” was removed by the ".site('name')." team. Reason: {$reason}", self::path('my-services'), 'Your services'));
    }

    public static function proposalAccepted(Contract $contract): void
    {
        self::send($contract->freelancer, new SiteNotification('offers', 'bi-check2-circle', $contract->client->display_name,
            "accepted your proposal for “{$contract->title}”. The contract has started", self::path('contracts.show', $contract->id), 'Open workspace', green: true));
    }

    public static function proposalChanged(Proposal $proposal): void
    {
        $project = $proposal->project;
        self::send($project->client, new SiteNotification('offers', 'bi-pencil-square', $proposal->freelancer->full_name,
            "changed the terms of their proposal for “{$project->title}”: {$proposal->amount_label}", self::path('projects.proposals', ['project' => $project, 'proposal' => $proposal->id]), 'Review proposal'));
    }

    public static function offerWithdrawn(Offer $offer): void
    {
        self::send($offer->freelancer, new SiteNotification('offers', 'bi-x-circle', $offer->project->client->display_name,
            "withdrew the offer for “{$offer->title}”", self::path('offers.show', $offer->id), 'View offer'));
    }

    public static function offerAccepted(Contract $contract): void
    {
        self::send($contract->client, new SiteNotification('offers', 'bi-check2-circle', $contract->freelancer->full_name,
            "accepted your offer for “{$contract->title}”. The contract has started", self::path('contracts.show', $contract->id), 'Open workspace', green: true));
    }

    public static function offerDeclined(Offer $offer): void
    {
        self::send($offer->project->client, new SiteNotification('offers', 'bi-x-circle', $offer->freelancer->full_name,
            "declined your offer for “{$offer->title}”".($offer->decline_reason ? '. Reason: '.Str::limit($offer->decline_reason, 160) : ''), self::path('offers.show', $offer->id), 'View offer'));
    }

    public static function milestoneSubmitted(Milestone $milestone): void
    {
        $contract = $milestone->contract;
        self::send($contract->client, new SiteNotification('contracts', 'bi-upload', $contract->freelancer->full_name,
            "submitted “{$milestone->title}” for your review", self::path('contracts.show', $contract->id), 'Review work'));
    }

    /** @param  string|null  $endsOn  after the last milestone: the day the contract ends by itself */
    public static function milestoneApproved(Milestone $milestone, ?string $endsOn = null): void
    {
        $contract = $milestone->contract;
        self::send($contract->freelancer, new SiteNotification('contracts', 'bi-check2-circle', $contract->client->display_name,
            "approved “{$milestone->title}”".($endsOn ? ". All the work is done: the contract ends by itself on {$endsOn}" : ''), self::path('contracts.show', $contract->id), 'Open workspace', green: true));
    }

    public static function changesRequested(Milestone $milestone): void
    {
        $contract = $milestone->contract;
        self::send($contract->freelancer, new SiteNotification('contracts', 'bi-arrow-repeat', $contract->client->display_name,
            "asked for changes to “{$milestone->title}”: “".RichText::excerpt($milestone->change_note, 140).'”', self::path('contracts.show', $contract->id), 'See the changes'));
    }

    /** @param  User|null  $by  null when it ended by itself: then both sides are told */
    public static function contractEnded(Contract $contract, ?User $by): void
    {
        if (! $by) {
            foreach ([$contract->client, $contract->freelancer] as $person) {
                self::send($person, new SiteNotification('contracts', 'bi-flag', null,
                    "The contract for “{$contract->title}” ended by itself, because all the work was approved. Please leave your feedback", self::path('contracts.show', $contract->id), 'Leave feedback'));
            }

            return;
        }
        $other = $contract->isClient($by) ? $contract->freelancer : $contract->client;
        self::send($other, new SiteNotification('contracts', 'bi-flag', $by->display_name,
            "ended the contract for “{$contract->title}”. Please leave your feedback", self::path('contracts.show', $contract->id), 'Leave feedback'));
    }

    public static function reviewReceived(Review $review): void
    {
        $stars = $review->rating === 1 ? '1-star' : "{$review->rating}-star";
        self::send($review->reviewee, new SiteNotification('contracts', 'bi-star', $review->reviewer->display_name,
            "left you a {$stars} review", self::path('contracts.show', $review->contract_id), 'See feedback'));
    }

    /** One notice per chat until it is read, so a busy chat does not fill the list or the inbox. */
    public static function newMessage(Message $message, Conversation $conversation): void
    {
        $sender = $message->sender;
        $to = $conversation->otherParty($sender);
        $key = "conversation:{$conversation->id}";
        if ($to->unreadNotifications()->where('data->key', $key)->exists()) {
            return;
        }
        self::send($to, new SiteNotification('messages', 'bi-chat-dots', $sender->display_name,
            "sent you a message about “{$conversation->project->title}”", self::path('messages.show', $conversation->id), 'Reply', key: $key));
    }

    public static function contractCancelled(Contract $contract, string $reason): void
    {
        foreach ([$contract->client, $contract->freelancer] as $party) {
            self::send($party, new SiteNotification('account', 'bi-x-octagon', null,
                'The '.site('name')." team cancelled the contract for “{$contract->title}”. Reason: {$reason}", self::path('contracts.show', $contract->id), 'Open workspace'));
        }
    }

    public static function reviewHidden(Review $review, string $reason): void
    {
        self::send($review->reviewer, new SiteNotification('account', 'bi-eye-slash', null,
            "Your review for “{$review->contract->title}” was hidden from profiles by the ".site('name')." team. Reason: {$reason}", self::path('contracts.show', $review->contract_id), 'Open workspace'));
    }

    public static function projectRemoved(Project $project, string $reason): void
    {
        self::send($project->client, new SiteNotification('account', 'bi-exclamation-triangle', null,
            "Your project “{$project->title}” was removed by the ".site('name')." team. Reason: {$reason}", self::path('projects.show', $project), 'View project'));
    }

    /** A security notice: the owner notices a change they did not make. */
    public static function passwordChanged(User $user, bool $hadPassword): void
    {
        self::send($user, new SiteNotification('account', 'bi-shield-lock', null,
            ($hadPassword ? 'Your password was changed' : 'A password was set on your account').'. If this was not you, contact support right away', self::path('contact'), 'Contact support'));
    }

    /** The person who reported a problem gets the team's answer. Always emailed: it is about their account. */
    public static function reportResolved(ContractReport $report): void
    {
        self::send($report->reporter, new SiteNotification('account', 'bi-shield-check', null,
            'The '.site('name')." team answered your report on “{$report->contract->title}”: ".Str::limit((string) $report->admin_note, 200), self::path('contracts.show', $report->contract_id), 'Read the answer', green: true));
    }

    /** Every active admin: on the bell and by email, so a report is seen quickly. */
    public static function reportReceived(ContractReport $report): void
    {
        self::admins(new AdminNotification('bi-flag', $report->reporter->display_name,
            "reported {$report->reported->display_name} on “{$report->contract->title}”: {$report->reason_label}", self::path('admin.reports.show', $report->id), 'Open report', email: true));
    }

    /** On the bell of the admins who may open identity documents. */
    public static function identityReceived(IdentityCheck $check): void
    {
        self::admins(new AdminNotification('bi-person-vcard', $check->user->display_name, 'sent documents to verify the identity', self::path('admin.identity.show', $check->id), 'Check the documents'),
            fn (Admin $admin) => $admin->checksIdentity());
    }

    public static function identityApproved(User $user): void
    {
        self::send($user, new SiteNotification('account', 'bi-patch-check', null,
            'Your identity is verified. The “Identity verified” badge is on your profile now', self::path('dashboard'), 'Open dashboard', green: true));
    }

    /** What to correct. No detail of the document is in it: emails are not a safe place. */
    public static function identityRejected(IdentityCheck $check, bool $takenBack): void
    {
        $why = implode(' ', array_filter([...array_map(fn ($reason) => IdentityCheck::REASONS[$reason][1] ?? null, $check->reasons ?? []), $check->note]));
        self::send($check->user, new SiteNotification('account', 'bi-x-circle', null,
            ($takenBack ? 'Your identity is no longer verified. ' : 'We could not verify your identity. ').Str::limit($why, 600), self::path('identity'), 'See what to do'));
    }

    /** A client wants to hire someone whose identity is not verified yet. One notice until it is read. */
    public static function identityNeeded(Proposal $proposal): void
    {
        $key = "identity:{$proposal->id}";
        if ($proposal->freelancer->unreadNotifications()->where('data->key', $key)->exists()) {
            return;
        }
        self::send($proposal->freelancer, new SiteNotification('offers', 'bi-person-vcard', $proposal->project->client->display_name,
            "wants to accept your proposal for “{$proposal->project->title}”. Verify your identity so that the contract can start", self::path('identity'), 'Verify identity', key: $key));
    }

    /** On the admin bell only. */
    public static function contactMessage(ContactMessage $message): void
    {
        self::admins(new AdminNotification('bi-envelope', $message->name, "sent a message: “{$message->subject}”", self::path('admin.messages.show', $message->id), 'Read message'));
    }

    public static function welcome(User $user): void
    {
        self::send($user, new SiteNotification(null, 'bi-stars', null, 'Welcome to '.site('full_name').'!', self::path('guide'), 'How it works', green: true));
    }

    private static function send(User $user, SiteNotification $notification): void
    {
        if ($user->isSuspended()) {
            return;
        }
        try {
            $user->notify($notification);
        } catch (Throwable $e) {
            report($e); // e.g. the mail server is down: the notice is saved, the action goes on
        }
    }

    /** @param  (callable(Admin): bool)|null  $who  null: every active admin */
    private static function admins(AdminNotification $notification, ?callable $who = null): void
    {
        foreach (Admin::where('is_active', true)->get()->filter($who ?? fn () => true) as $admin) {
            try {
                $admin->notify($notification);
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    private static function path(string $route, mixed $parameters = []): string
    {
        return route($route, $parameters, false);
    }
}
