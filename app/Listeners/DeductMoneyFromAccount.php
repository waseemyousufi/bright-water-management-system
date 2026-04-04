<?php

namespace App\Listeners;

use App\Events\OwnerPickupInserted;
use App\Models\MoneyAccount;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class DeductMoneyFromAccount
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param  object  $event
     * @return void
     */
    public function handle(OwnerPickupInserted $event)
    {
        //
        $ownerPickup = $event->ownerPickup;
        MoneyAccount::find($ownerPickup->money_account_id)->decrement('amount', $ownerPickup->amount);
    }
}
