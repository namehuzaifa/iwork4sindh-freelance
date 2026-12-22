<?php

namespace App\Support;

use App\Models\Contract;
use App\Models\Conversation;
use App\Models\Invitation;
use App\Models\Message;
use App\Models\Milestone;
use App\Models\Offer;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\User;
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
            "sent a proposal for “{$project->title}”", self::path('projects.proposals', ['project' => $project, 'proposal' => $proposal->id]), 'View proposal'));
    }

    public static function invited(Invitation $invitation): void
    {
        $project = $invitation->project;
        self::send($invitation->freelancer, new SiteNotification('offers', 'bi-person-plus', $project->client->display_name,
            "invited you to apply to “{$project->title}”", self::path('proposals', ['tab' => 'invites']), 'View invitation'));
    }

    public static function offerReceived(Offer $offer): void
    {
        self::send($offer->freelancer, new SiteNotification('offers', 'bi-envelope-open', $offer->project->client->display_name,
            "sent you an offer for “{$offer->title}”", self::path('offers.show', $offer->id), 'View offer', green: true));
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

    public static function milestoneApproved(Milestone $milestone): void
    {
        $contract = $milestone->contract;
        self::send($contract->freelancer, new SiteNotification('contracts', 'bi-check2-circle', $contract->client->display_name,
            "approved “{$milestone->title}”", self::path('contracts.show', $contract->id), 'Open workspace', green: true));
    }

    public static function changesRequested(Milestone $milestone): void
    {
        $contract = $milestone->contract;
        self::send($contract->freelancer, new SiteNotification('contracts', 'bi-arrow-repeat', $contract->client->display_name,
            "asked for changes to “{$milestone->title}”: “".RichText::excerpt($milestone->change_note, 140).'”', self::path('contracts.show', $contract->id), 'See the changes'));
    }

    public static function contractEnded(Contract $contract, User $by): void
    {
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
                "The iWork4Sindh team cancelled the contract for “{$contract->title}”. Reason: {$reason}", self::path('contracts.show', $contract->id), 'Open workspace'));
        }
    }

    public static function reviewHidden(Review $review, string $reason): void
    {
        self::send($review->reviewer, new SiteNotification('account', 'bi-eye-slash', null,
            "Your review for “{$review->contract->title}” was hidden from profiles by the iWork4Sindh team. Reason: {$reason}", self::path('contracts.show', $review->contract_id), 'Open workspace'));
    }

    public static function projectRemoved(Project $project, string $reason): void
    {
        self::send($project->client, new SiteNotification('account', 'bi-exclamation-triangle', null,
            "Your project “{$project->title}” was removed by the iWork4Sindh team. Reason: {$reason}", self::path('projects.show', $project), 'View project'));
    }

    /** A security notice: the owner notices a change they did not make. */
    public static function passwordChanged(User $user, bool $hadPassword): void
    {
        self::send($user, new SiteNotification('account', 'bi-shield-lock', null,
            ($hadPassword ? 'Your password was changed' : 'A password was set on your account').'. If this was not you, contact support right away', self::path('contact'), 'Contact support'));
    }

    public static function welcome(User $user): void
    {
        self::send($user, new SiteNotification(null, 'bi-stars', null, 'Welcome to iWork4Sindh Freelancing!', self::path('guide'), 'How it works', green: true));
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

    private static function path(string $route, mixed $parameters = []): string
    {
        return route($route, $parameters, false);
    }
}
