<?php

namespace App\Listeners;

use App\Events\OwnerPickupUpdated;
use App\Models\MoneyAccount;
use App\Models\OwnerPickup;

class UpdateMoneyAccount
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
    public function handle(OwnerPickupUpdated $event)
    {

        $owner_pickup = OwnerPickup::find($event->ownerPickup->money_account_id);
        $money_account = MoneyAccount::find($event->ownerPickup->money_account_id);


        if($event->ownerPickup->money_account_id != $owner_pickup->money_account_id){

            MoneyAccount::find($owner_pickup->money_account_id)->decrement('amount',$owner_pickup->amount);
            MoneyAccount::find($event->ownerPickup->money_account_id)->increment('amount',$event->ownerPickup->amount);
            


        }

        else{

   
            if($owner_pickup->amount > $event->ownerPickup->amount){
             
             $money_account->decrement('amount', $owner_pickup->amount - $event->ownerPickup->amount);
             
     
         }
         else if($owner_pickup->amount < $event->ownerPickup->amount){
     
            
             $money_account->increment('amount', $event->ownerPickup->amount - $owner_pickup->amount);
             
         }
        }
        
    }
}
