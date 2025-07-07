<?php

namespace App\HotelManagement;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;

class HotelManagementServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Register routes
        $this->loadRoutesFrom(__DIR__.'/routes/api.php');
    }
} 