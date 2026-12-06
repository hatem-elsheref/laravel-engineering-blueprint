<?php

use Best\Blueprint\Http\Controllers\SwitchLocale;
use Best\Blueprint\Http\Middleware\InitializeTenancyOnTenantDomains;
use Illuminate\Support\Facades\Route;

// Answers on central and tenant domains; on a tenant domain the tenant is identified first.
Route::middleware(['web', InitializeTenancyOnTenantDomains::class])->get('locale/{locale}', SwitchLocale::class)->name('blueprint.locale');
