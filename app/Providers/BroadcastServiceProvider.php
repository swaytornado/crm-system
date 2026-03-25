<?php

namespace App\Providers;

use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\ServiceProvider;

class BroadcastServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Broadcast::channel('crm.notifications.{userId}', function ($user, $userId) {
            return (int) $user->id === (int) $userId;
        });

        Broadcast::channel('crm.deal.{dealId}', function ($user, $dealId) {
            $deal = \App\Models\Deal::find($dealId);
            if (!$deal) {
                return false;
            }
            // Check permission (using Spatie or custom)
            return $user->can('view', $deal);
        });

        Broadcast::channel('crm.company.{companyId}', function ($user, $companyId) {
            $company = \App\Models\Company::find($companyId);
            if (!$company) {
                return false;
            }
            return $user->can('view', $company);
        });
    }
}
