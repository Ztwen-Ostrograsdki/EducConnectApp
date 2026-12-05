<?php

use App\Console\Commands\CreateTenantTestCommand;
use App\Console\Commands\DropAllTenantsCommand;
use App\Console\Commands\InitAdminCentralCommand;
use App\Console\Commands\RefreshEducCommand;
use App\Console\Commands\SyncTenantStatistics;
use App\Http\Middleware\CheckIfTeacherHasValidAccessForActiveSchoolYear;
use App\Http\Middleware\CheckIfTenantDomainNotBlocked;
use App\Http\Middleware\CheckIfTenantDomainNotOpenOnlyForTenant;
use App\Http\Middleware\CheckSuperAdmin;
use App\Http\Middleware\EnsureAllTenantModulesAreEnabledMiddleware;
use App\Http\Middleware\EnsureTenantModuleIsEnabledMiddleware;
use App\Http\Middleware\EnsureTenantNotDeletedAt;
use App\Http\Middleware\EnsureThatClasseIsActiveOrNotLockedMiddleware;
use App\Http\Middleware\EnsureThatTeacherIsPrincipalOfClasseMiddleware;
use App\Http\Middleware\EnsureThatTeacherNotBlockedAndCanAccessToTeacherSpace;
use App\Http\Middleware\EnsureThatTenantHasValidNotExpiredSubscriptionMiddleware;
use App\Http\Middleware\EnsureThatTutorIsActiveMiddleware;
use App\Http\Middleware\EnsureThatUserAccountNotBlockedMiddleware;
use App\Http\Middleware\InitializeTenancyByDomainForLivewire;
use App\Http\Middleware\LogoutUserWhenInactivityIsTakeLongTimeMiddleware;
use App\Http\Middleware\OnlyForDirecteurOrTeachersMiddleware;
use App\Http\Middleware\RedirectIfAuthenticated;
use App\Http\Middleware\RedirectIfHasntCurrentActiveSchoolYearMiddleware;
use App\Http\Middleware\SecureTenantMaintenancePageToAccessOnlyWhenSiteIsInMaintenance;
use App\Http\Middleware\TenantAuthenticate;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Stancl\Tenancy\Exceptions\TenantCouldNotBeIdentifiedOnDomainException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',

        then: function () {
            $domains = config('tenancy.central_domains');
            if(count($domains)){
                foreach ($domains as $domain) {

                Route::middleware('web')
                    ->domain($domain)
                    ->group(base_path('routes/web.php'));
            }
            }

            Route::middleware('web')
                ->group(base_path('routes/tenant.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {

        $middleware->prependToGroup('web',
            InitializeTenancyByDomainForLivewire::class
        );

        $middleware->web(
            remove: [
                PreventRequestForgery::class,
            ]);
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'check.super.admin' => CheckSuperAdmin::class,
            'tenant.init' => InitializeTenancyByDomainForLivewire::class,
            'tenant.domain.open' => CheckIfTenantDomainNotBlocked::class,
            'tenant.has.active.subscription' => EnsureThatTenantHasValidNotExpiredSubscriptionMiddleware::class,
            'tenant.module'     => EnsureTenantModuleIsEnabledMiddleware::class,
            'tenant.module.all' => EnsureAllTenantModulesAreEnabledMiddleware::class,
            'tenant.domain.open.for.others.too' => CheckIfTenantDomainNotOpenOnlyForTenant::class,
            'tenant.maintaining' => SecureTenantMaintenancePageToAccessOnlyWhenSiteIsInMaintenance::class,
            'tenant.domain.not.deleted.at' => EnsureTenantNotDeletedAt::class,
            'tenant.has.active.schoolYear' => RedirectIfHasntCurrentActiveSchoolYearMiddleware::class,
            'user.not.blocked' => EnsureThatUserAccountNotBlockedMiddleware::class,
            'teacher.not.blocked' => EnsureThatTeacherNotBlockedAndCanAccessToTeacherSpace::class,
            'teacher.is.classe.principal' => EnsureThatTeacherIsPrincipalOfClasseMiddleware::class,
            'tenant.auth' => TenantAuthenticate::class,
            'guest' => RedirectIfAuthenticated::class,
            'tenant.classe.is.active.and.not.locked' => EnsureThatClasseIsActiveOrNotLockedMiddleware::class,
            'has.valid.access' => CheckIfTeacherHasValidAccessForActiveSchoolYear::class,
            'parent.is.active' => EnsureThatTutorIsActiveMiddleware::class,
            'logout.when.inactivity.too.long' => LogoutUserWhenInactivityIsTakeLongTimeMiddleware::class,
            'roles.director.and.teachers' => OnlyForDirecteurOrTeachersMiddleware::class,
        ]);

    })
    ->withCommands([
        SyncTenantStatistics::class,
        RefreshEducCommand::class,
        CreateTenantTestCommand::class,
        InitAdminCentralCommand::class,
        DropAllTenantsCommand::class,
    ])
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function(TenantCouldNotBeIdentifiedOnDomainException $e, $request){
            abort(404);
        });
    })->create();
