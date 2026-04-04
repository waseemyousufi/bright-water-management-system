<?php

namespace App\Providers;

use App\Repositories\LoanPeople\LoanPeopleRepository;
use App\Repositories\LoanPeople\LoanPeopleRepositoryInterface;
use App\Repositories\MoneyAccountRepository;
use App\Repositories\MoneyAccountRepositoryInterface;
use App\Repositories\OwnerPickup\OwnerPickupRepository;
use App\Repositories\OwnerPickup\OwnerPickupRepositoryInterface;
use App\Repositories\Payments\PaymentRepository;
use App\Repositories\Payments\PaymentRepositoryInterface;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Console\ClientCommand;
use Laravel\Passport\Console\InstallCommand;
use Laravel\Passport\Console\KeysCommand;
use Laravel\Passport\Passport;
use Illuminate\Support\Facades\Schema;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->bind(MoneyAccountRepositoryInterface::class, MoneyAccountRepository::class);
        $this->app->bind(OwnerPickupRepositoryInterface::class, OwnerPickupRepository::class);
        $this->app->bind(LoanPeopleRepositoryInterface::class, LoanPeopleRepository::class);
        $this->app->bind(PaymentRepositoryInterface::class, PaymentRepository::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Schema::defaultStringLength(191);
         /*ADD THIS LINES*/
        $this->commands([
            InstallCommand::class,
            ClientCommand::class,
            KeysCommand::class,
        ]);
    }
}
