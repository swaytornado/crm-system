<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

// Private channel example for real-time notifications
Broadcast::channel('crm.notifications.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});

// Deal updates channel (only for users with access to the deal)
Broadcast::channel('crm.deal.{dealId}', function ($user, $dealId) {
    $deal = \App\Domain\Deals\Models\Deal::find($dealId);
    if (!$deal) {
        return false;
    }
    return $user->can('view', $deal);
});

// Company channel
Broadcast::channel('crm.company.{companyId}', function ($user, $companyId) {
    $company = \App\Domain\Companies\Models\Company::find($companyId);
    if (!$company) {
        return false;
    }
    return $user->can('view', $company);
});
