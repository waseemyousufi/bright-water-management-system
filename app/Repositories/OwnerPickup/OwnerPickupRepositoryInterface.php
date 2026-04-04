<?php
namespace App\Repositories\OwnerPickup;

use App\Models\OwnerPickup;

interface OwnerPickupRepositoryInterface {

    public function getAllOwnerPickups();
    public function storeOwnerPickups($OwnerPickup);
    public function updateOwnerPickups($upComingRequest, OwnerPickup $OwnerPickup);
    public function destroyOwnerPickups(OwnerPickup $OwnerPickup);
    public function destroyOwnerPickupsBySelection(array $array);


}