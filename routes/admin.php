<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Admin;
use Pterodactyl\Http\Middleware\Admin\Servers\ServerInstalled;

Route::get('/', [Admin\BaseController::class, 'index'])->name('admin.index');

/*
|--------------------------------------------------------------------------
| Location Controller Routes
|--------------------------------------------------------------------------
|
| Endpoint: /admin/api
|
*/
Route::group(['prefix' => 'api'], function () {
    Route::get('/', [Admin\ApiController::class, 'index'])->name('admin.api.index');
    Route::get('/new', [Admin\ApiController::class, 'create'])->name('admin.api.new');

    Route::post('/new', [Admin\ApiController::class, 'store']);

    Route::delete('/revoke/{identifier}', [Admin\ApiController::class, 'delete'])->name('admin.api.delete');
});

/*
|--------------------------------------------------------------------------
| Location Controller Routes
|--------------------------------------------------------------------------
|
| Endpoint: /admin/locations
|
*/
Route::group(['prefix' => 'locations'], function () {
    Route::get('/', [Admin\LocationController::class, 'index'])->name('admin.locations');
    Route::get('/view/{location:id}', [Admin\LocationController::class, 'view'])->name('admin.locations.view');

    Route::post('/', [Admin\LocationController::class, 'create']);
    Route::patch('/view/{location:id}', [Admin\LocationController::class, 'update']);
});

/*
|--------------------------------------------------------------------------
| Database Controller Routes
|--------------------------------------------------------------------------
|
| Endpoint: /admin/databases
|
*/
Route::group(['prefix' => 'databases'], function () {
    Route::get('/', [Admin\DatabaseController::class, 'index'])->name('admin.databases');
    Route::get('/view/{host:id}', [Admin\DatabaseController::class, 'view'])->name('admin.databases.view');

    Route::post('/', [Admin\DatabaseController::class, 'create']);
    Route::patch('/view/{host:id}', [Admin\DatabaseController::class, 'update']);
    Route::delete('/view/{host:id}', [Admin\DatabaseController::class, 'delete']);
});

/*
|--------------------------------------------------------------------------
| Settings Controller Routes
|--------------------------------------------------------------------------
|
| Endpoint: /admin/settings
|
*/
Route::group(['prefix' => 'settings'], function () {
    Route::get('/', [Admin\Settings\IndexController::class, 'index'])->name('admin.settings');
    Route::get('/mail', [Admin\Settings\MailController::class, 'index'])->name('admin.settings.mail');
    Route::get('/advanced', [Admin\Settings\AdvancedController::class, 'index'])->name('admin.settings.advanced');

    Route::post('/mail/test', [Admin\Settings\MailController::class, 'test'])->name('admin.settings.mail.test');

    Route::patch('/', [Admin\Settings\IndexController::class, 'update']);
    Route::patch('/mail', [Admin\Settings\MailController::class, 'update']);
    Route::patch('/advanced', [Admin\Settings\AdvancedController::class, 'update']);
});

/*
|--------------------------------------------------------------------------
| User Controller Routes
|--------------------------------------------------------------------------
|
| Endpoint: /admin/users
|
*/
Route::group(['prefix' => 'users'], function () {
    Route::get('/', [Admin\UserController::class, 'index'])->name('admin.users');
    Route::get('/accounts.json', [Admin\UserController::class, 'json'])->name('admin.users.json');
    Route::get('/new', [Admin\UserController::class, 'create'])->name('admin.users.new');
    Route::get('/view/{user:id}', [Admin\UserController::class, 'view'])->name('admin.users.view');

    Route::post('/new', [Admin\UserController::class, 'store']);

    Route::patch('/view/{user:id}', [Admin\UserController::class, 'update']);
    Route::delete('/view/{user:id}', [Admin\UserController::class, 'delete'])->name('admin.users.delete');
});

/*
|--------------------------------------------------------------------------
| Server Controller Routes
|--------------------------------------------------------------------------
|
| Endpoint: /admin/servers
|
*/
Route::group(['prefix' => 'servers'], function () {
    Route::get('/', [Admin\Servers\ServerController::class, 'index'])->name('admin.servers');
    Route::get('/new', [Admin\Servers\CreateServerController::class, 'index'])->name('admin.servers.new');
    Route::get('/view/{server:id}', [Admin\Servers\ServerViewController::class, 'index'])->name('admin.servers.view');

    Route::group(['middleware' => [ServerInstalled::class]], function () {
        Route::get('/view/{server:id}/details', [Admin\Servers\ServerViewController::class, 'details'])->name('admin.servers.view.details');
        Route::get('/view/{server:id}/build', [Admin\Servers\ServerViewController::class, 'build'])->name('admin.servers.view.build');
        Route::get('/view/{server:id}/startup', [Admin\Servers\ServerViewController::class, 'startup'])->name('admin.servers.view.startup');
        Route::get('/view/{server:id}/forced-commands', [Admin\Servers\ServerForcedCommandController::class, 'index'])->name('admin.servers.view.forced-commands');
        Route::get('/view/{server:id}/ddos', [Admin\Servers\ServerDdosProfileController::class, 'index'])->name('admin.servers.view.ddos');
        Route::post('/view/{server:id}/ddos', [Admin\Servers\ServerDdosProfileController::class, 'update']);
        Route::post('/view/{server:id}/ddos/settings', [Admin\Servers\ServerDdosProfileController::class, 'settings'])->name('admin.servers.view.ddos.settings');
        Route::get('/view/{server:id}/database', [Admin\Servers\ServerViewController::class, 'database'])->name('admin.servers.view.database');
        Route::get('/view/{server:id}/database/phpmyadmin', [Admin\ServersController::class, 'phpMyAdmin'])->name('admin.servers.view.database.phpmyadmin');
        Route::get('/view/{server:id}/mounts', [Admin\Servers\ServerViewController::class, 'mounts'])->name('admin.servers.view.mounts');
        Route::get('/view/{server:id}/firewall', [Admin\Servers\ServerViewController::class, 'firewall'])->name('admin.servers.view.firewall');

        Route::post('/view/{server:id}/forced-commands/{forcedCommand:id}', [Admin\Servers\ServerForcedCommandController::class, 'update'])->name('admin.servers.view.forced-commands.update');
        Route::post('/view/{server:id}/forced-commands/{forcedCommand:id}/force', [Admin\Servers\ServerForcedCommandController::class, 'forceNow'])->name('admin.servers.view.forced-commands.force');
    });

    Route::get('/view/{server:id}/manage', [Admin\Servers\ServerViewController::class, 'manage'])->name('admin.servers.view.manage');
    Route::get('/view/{server:id}/delete', [Admin\Servers\ServerViewController::class, 'delete'])->name('admin.servers.view.delete');

    Route::post('/new', [Admin\Servers\CreateServerController::class, 'store']);
    Route::post('/view/{server:id}/build', [Admin\ServersController::class, 'updateBuild']);
    Route::post('/view/{server:id}/startup', [Admin\ServersController::class, 'saveStartup']);
    Route::post('/view/{server:id}/database', [Admin\ServersController::class, 'newDatabase']);
    Route::post('/view/{server:id}/mounts', [Admin\ServersController::class, 'addMount'])->name('admin.servers.view.mounts.store');
    Route::post('/view/{server:id}/manage/toggle', [Admin\ServersController::class, 'toggleInstall'])->name('admin.servers.view.manage.toggle');
    Route::post('/view/{server:id}/manage/suspension', [Admin\ServersController::class, 'manageSuspension'])->name('admin.servers.view.manage.suspension');
    Route::post('/view/{server:id}/manage/reinstall', [Admin\ServersController::class, 'reinstallServer'])->name('admin.servers.view.manage.reinstall');
    Route::post('/view/{server:id}/manage/fastdl', [Admin\ServersController::class, 'syncFastDl'])->name('admin.servers.view.manage.fastdl');
    Route::post('/view/{server:id}/manage/fastdl-manifest', [Admin\ServersController::class, 'generateFastDlManifest'])->name('admin.servers.view.manage.fastdl-manifest');
    Route::post('/view/{server:id}/manage/transfer', [Admin\Servers\ServerTransferController::class, 'transfer'])->name('admin.servers.view.manage.transfer');
    Route::post('/view/{server:id}/firewall', [Admin\ServersController::class, 'newFirewallRule'])->name('admin.servers.view.firewall.new');
    Route::post('/view/{server:id}/delete', [Admin\ServersController::class, 'delete']);

    Route::patch('/view/{server:id}/details', [Admin\ServersController::class, 'setDetails']);
    Route::patch('/view/{server:id}/database', [Admin\ServersController::class, 'resetDatabasePassword']);

    Route::delete('/view/{server:id}/mounts/{mount:id}', [Admin\ServersController::class, 'deleteMount'])
        ->name('admin.servers.view.mounts.delete');
    Route::delete('/view/{server:id}/firewall/{ruleId}', [Admin\ServersController::class, 'deleteFirewallRule'])->name('admin.servers.view.firewall.delete')->whereNumber('ruleId');
});

/*
|--------------------------------------------------------------------------
| Node Controller Routes
|--------------------------------------------------------------------------
|
| Endpoint: /admin/nodes
|
*/
Route::group(['prefix' => 'nodes'], function () {
    Route::get('/', [Admin\Nodes\NodeController::class, 'index'])->name('admin.nodes');
    Route::get('/new', [Admin\NodesController::class, 'create'])->name('admin.nodes.new');
    Route::get('/view/{node:id}', [Admin\Nodes\NodeViewController::class, 'index'])->name('admin.nodes.view');
    Route::get('/view/{node:id}/settings', [Admin\Nodes\NodeViewController::class, 'settings'])->name('admin.nodes.view.settings');
    Route::get('/view/{node:id}/configuration', [Admin\Nodes\NodeViewController::class, 'configuration'])->name('admin.nodes.view.configuration');
    Route::get('/view/{node:id}/allocation', [Admin\Nodes\NodeViewController::class, 'allocations'])->name('admin.nodes.view.allocation');
    Route::get('/view/{node:id}/nftables', [Admin\Nodes\NodeViewController::class, 'nftables'])->name('admin.nodes.view.nftables');
    Route::get('/view/{node:id}/xdp', [Admin\Nodes\NodeXdpController::class, 'index'])->name('admin.nodes.view.xdp');
    Route::get('/view/{node:id}/servers', [Admin\Nodes\NodeViewController::class, 'servers'])->name('admin.nodes.view.servers');
    Route::get('/view/{node:id}/system-information', Admin\Nodes\SystemInformationController::class);

    Route::post('/new', [Admin\NodesController::class, 'store']);
    Route::post('/view/{node:id}/allocation', [Admin\NodesController::class, 'createAllocation']);
    Route::post('/view/{node:id}/allocation/remove', [Admin\NodesController::class, 'allocationRemoveBlock'])->name('admin.nodes.view.allocation.removeBlock');
    Route::post('/view/{node:id}/allocation/alias', [Admin\NodesController::class, 'allocationSetAlias'])->name('admin.nodes.view.allocation.setAlias');
    Route::post('/view/{node:id}/allocation/gcore', [Admin\NodesController::class, 'allocationSetGcoreProtected'])->name('admin.nodes.view.allocation.setGcore');
    Route::post('/view/{node:id}/allocation/gcore-ip', [Admin\NodesController::class, 'allocationSetGcoreIp'])->name('admin.nodes.view.allocation.setGcoreIp');
    Route::post('/view/{node:id}/allocation/gcore-sync', [Admin\NodesController::class, 'syncGcoreFirewall'])->name('admin.nodes.view.allocation.gcoreSync');
    Route::post('/view/{node:id}/allocation/nftables', [Admin\NodesController::class, 'allocationSetNftablesManaged'])->name('admin.nodes.view.allocation.setNftables');
    Route::post('/view/{node:id}/nftables', [Admin\NodesController::class, 'setNftablesEnabled'])->name('admin.nodes.view.nftables.setEnabled');
    Route::post('/view/{node:id}/nftables/sync', [Admin\NodesController::class, 'syncNftablesFirewall'])->name('admin.nodes.view.nftables.sync');
    Route::post('/view/{node:id}/xdp', [Admin\Nodes\NodeXdpController::class, 'setEnabled'])->name('admin.nodes.view.xdp.setEnabled');
    Route::post('/view/{node:id}/xdp/sync', [Admin\Nodes\NodeXdpController::class, 'sync'])->name('admin.nodes.view.xdp.sync');
    Route::post('/view/{node:id}/settings/token', Admin\NodeAutoDeployController::class)->name('admin.nodes.view.configuration.token');

    Route::patch('/view/{node:id}/settings', [Admin\NodesController::class, 'updateSettings']);

    Route::delete('/view/{node:id}/delete', [Admin\NodesController::class, 'delete'])->name('admin.nodes.view.delete');
    Route::delete('/view/{node:id}/allocation/remove/{allocation:id}', [Admin\NodesController::class, 'allocationRemoveSingle'])->name('admin.nodes.view.allocation.removeSingle');
    Route::delete('/view/{node:id}/allocations', [Admin\NodesController::class, 'allocationRemoveMultiple'])->name('admin.nodes.view.allocation.removeMultiple');
});

/*
|--------------------------------------------------------------------------
| Workshop Controller Routes
|--------------------------------------------------------------------------
|
| Endpoint: /admin/workshop
|
*/
Route::group(['prefix' => 'workshop'], function () {
    Route::get('/', [Admin\WorkshopController::class, 'index'])->name('admin.workshop');
    Route::patch('/', [Admin\WorkshopController::class, 'update']);
});

/*
|--------------------------------------------------------------------------
| FastDL Controller Routes
|--------------------------------------------------------------------------
|
| Endpoint: /admin/fastdl
|
*/
Route::group(['prefix' => 'fastdl'], function () {
    Route::get('/', [Admin\FastDlController::class, 'index'])->name('admin.fastdl');
    Route::get('/new', [Admin\FastDlController::class, 'create'])->name('admin.fastdl.new');
    Route::get('/view/{node:id}', [Admin\FastDlController::class, 'view'])->name('admin.fastdl.view');
    Route::get('/view/{node:id}/bucket', [Admin\FastDlController::class, 'audit'])->name('admin.fastdl.audit');
    Route::post('/view/{node:id}/bucket/clean', [Admin\FastDlController::class, 'clean'])->name('admin.fastdl.clean');

    Route::post('/new', [Admin\FastDlController::class, 'store']);
    Route::patch('/view/{node:id}', [Admin\FastDlController::class, 'update']);
    Route::delete('/view/{node:id}/delete', [Admin\FastDlController::class, 'delete'])->name('admin.fastdl.delete');
});

/*
|--------------------------------------------------------------------------
| Cloudflare Controller Routes
|--------------------------------------------------------------------------
|
| Endpoint: /admin/cloudflare
|
*/
Route::group(['prefix' => 'cloudflare'], function () {
    Route::get('/', [Admin\CloudflareController::class, 'index'])->name('admin.cloudflare');
    Route::patch('/', [Admin\CloudflareController::class, 'updateAccount'])->name('admin.cloudflare.account');
    Route::get('/zones/new', [Admin\CloudflareController::class, 'createZone'])->name('admin.cloudflare.zones.new');
    Route::post('/zones/new', [Admin\CloudflareController::class, 'storeZone']);
    Route::get('/zones/view/{zone:id}', [Admin\CloudflareController::class, 'viewZone'])->name('admin.cloudflare.zones.view');
    Route::patch('/zones/view/{zone:id}', [Admin\CloudflareController::class, 'updateZone']);
    Route::delete('/zones/view/{zone:id}', [Admin\CloudflareController::class, 'deleteZone'])->name('admin.cloudflare.zones.delete');
    Route::delete('/records/{record:id}', [Admin\CloudflareController::class, 'deleteRecord'])->name('admin.cloudflare.records.delete');
});

/*
|--------------------------------------------------------------------------
| Gcore Anti-DDoS Controller Routes
|--------------------------------------------------------------------------
|
| Endpoint: /admin/gcore
|
*/
Route::group(['prefix' => 'gcore'], function () {
    Route::get('/', [Admin\GcoreDdosController::class, 'index'])->name('admin.gcore');
    Route::get('/profiles/{profile}', [Admin\GcoreDdosController::class, 'show'])->name('admin.gcore.profile');
    Route::post('/profiles/{profile}', [Admin\GcoreDdosController::class, 'update'])->name('admin.gcore.profile.update');
    // JSON for the pages' background refresh (pages render from the cached copy first).
    Route::get('/live/profiles', [Admin\GcoreDdosController::class, 'liveProfiles'])->name('admin.gcore.live.profiles');
    Route::get('/live/profiles/{profile}', [Admin\GcoreDdosController::class, 'liveProfile'])->name('admin.gcore.live.profile');
    Route::get('/live/ip-list-entries', [Admin\GcoreDdosController::class, 'ipListEntries'])->name('admin.gcore.live.ip-list-entries');
    Route::get('/live/runs', [Admin\GcoreDdosController::class, 'liveRuns'])->name('admin.gcore.live.runs');

    Route::get('/ip-lists', [Admin\GcoreIpListController::class, 'index'])->name('admin.gcore.ip-lists');
    Route::post('/ip-lists', [Admin\GcoreIpListController::class, 'store']);
    Route::get('/ip-lists/{list:id}', [Admin\GcoreIpListController::class, 'view'])->name('admin.gcore.ip-lists.view');
    Route::patch('/ip-lists/{list:id}', [Admin\GcoreIpListController::class, 'update']);
    Route::post('/ip-lists/{list:id}/refresh', [Admin\GcoreIpListController::class, 'refresh'])->name('admin.gcore.ip-lists.refresh');
    Route::delete('/ip-lists/{list:id}', [Admin\GcoreIpListController::class, 'delete'])->name('admin.gcore.ip-lists.delete');

    Route::get('/linked-rules', [Admin\GcoreLinkedRuleController::class, 'index'])->name('admin.gcore.linked-rules');
    Route::post('/linked-rules', [Admin\GcoreLinkedRuleController::class, 'store']);
    Route::patch('/linked-rules/{rule:id}', [Admin\GcoreLinkedRuleController::class, 'update'])->name('admin.gcore.linked-rules.update');
    Route::delete('/linked-rules/{rule:id}', [Admin\GcoreLinkedRuleController::class, 'delete'])->name('admin.gcore.linked-rules.delete');
});

/*
|--------------------------------------------------------------------------
| Mount Controller Routes
|--------------------------------------------------------------------------
|
| Endpoint: /admin/mounts
|
*/
Route::group(['prefix' => 'mounts'], function () {
    Route::get('/', [Admin\MountController::class, 'index'])->name('admin.mounts');
    Route::get('/view/{mount:id}', [Admin\MountController::class, 'view'])->name('admin.mounts.view');

    Route::post('/', [Admin\MountController::class, 'create']);
    Route::post('/{mount:id}/eggs', [Admin\MountController::class, 'addEggs'])->name('admin.mounts.eggs');
    Route::post('/{mount:id}/nodes', [Admin\MountController::class, 'addNodes'])->name('admin.mounts.nodes');

    Route::patch('/view/{mount:id}', [Admin\MountController::class, 'update']);

    Route::delete('/{mount:id}/eggs/{egg_id}', [Admin\MountController::class, 'deleteEgg']);
    Route::delete('/{mount:id}/nodes/{node_id}', [Admin\MountController::class, 'deleteNode']);
});

/*
|--------------------------------------------------------------------------
| Nest Controller Routes
|--------------------------------------------------------------------------
|
| Endpoint: /admin/nests
|
*/
Route::group(['prefix' => 'nests'], function () {
    Route::get('/', [Admin\Nests\NestController::class, 'index'])->name('admin.nests');
    Route::get('/new', [Admin\Nests\NestController::class, 'create'])->name('admin.nests.new');
    Route::get('/view/{nest:id}', [Admin\Nests\NestController::class, 'view'])->name('admin.nests.view');
    Route::get('/egg/new', [Admin\Nests\EggController::class, 'create'])->name('admin.nests.egg.new');
    Route::get('/egg/{egg:id}', [Admin\Nests\EggController::class, 'view'])->name('admin.nests.egg.view');
    Route::get('/egg/{egg:id}/export', [Admin\Nests\EggShareController::class, 'export'])->name('admin.nests.egg.export');
    Route::get('/egg/{egg:id}/variables', [Admin\Nests\EggVariableController::class, 'view'])->name('admin.nests.egg.variables');
    Route::get('/egg/{egg:id}/forced-commands', [Admin\Nests\EggForcedCommandController::class, 'index'])->name('admin.nests.egg.forced-commands');
    Route::get('/egg/{egg:id}/ddos', [Admin\Nests\EggDdosProfileController::class, 'index'])->name('admin.nests.egg.ddos');
    Route::get('/egg/{egg:id}/scripts', [Admin\Nests\EggScriptController::class, 'index'])->name('admin.nests.egg.scripts');

    Route::post('/new', [Admin\Nests\NestController::class, 'store']);
    Route::post('/import', [Admin\Nests\EggShareController::class, 'import'])->name('admin.nests.egg.import');
    Route::post('/egg/new', [Admin\Nests\EggController::class, 'store']);
    Route::post('/egg/{egg:id}/variables', [Admin\Nests\EggVariableController::class, 'store']);
    Route::post('/egg/{egg:id}/forced-commands', [Admin\Nests\EggForcedCommandController::class, 'store']);

    Route::put('/egg/{egg:id}', [Admin\Nests\EggShareController::class, 'update']);

    Route::patch('/view/{nest:id}', [Admin\Nests\NestController::class, 'update']);
    Route::patch('/egg/{egg:id}', [Admin\Nests\EggController::class, 'update']);
    Route::patch('/egg/{egg:id}/dns', [Admin\Nests\EggDnsProfileController::class, 'update'])->name('admin.nests.egg.dns');
    Route::patch('/egg/{egg:id}/workshop', [Admin\Nests\EggWorkshopFeatureController::class, 'update'])->name('admin.nests.egg.workshop');
    Route::patch('/egg/{egg:id}/scripts', [Admin\Nests\EggScriptController::class, 'update']);
    Route::patch('/egg/{egg:id}/ddos', [Admin\Nests\EggDdosProfileController::class, 'update']);
    Route::patch('/egg/{egg:id}/variables/{variable:id}', [Admin\Nests\EggVariableController::class, 'update'])->name('admin.nests.egg.variables.edit');
    Route::patch('/egg/{egg:id}/forced-commands/{forcedCommand:id}', [Admin\Nests\EggForcedCommandController::class, 'update'])->name('admin.nests.egg.forced-commands.update');

    Route::delete('/view/{nest:id}', [Admin\Nests\NestController::class, 'destroy']);
    Route::delete('/egg/{egg:id}', [Admin\Nests\EggController::class, 'destroy']);
    Route::delete('/egg/{egg:id}/variables/{variable:id}', [Admin\Nests\EggVariableController::class, 'destroy']);
    Route::delete('/egg/{egg:id}/forced-commands/{forcedCommand:id}', [Admin\Nests\EggForcedCommandController::class, 'destroy'])->name('admin.nests.egg.forced-commands.destroy');
});

/*
|--------------------------------------------------------------------------
| Addon Controller Routes
|--------------------------------------------------------------------------
|
| Endpoint: /admin/addons
|
*/
Route::group(['prefix' => 'addons'], function () {
    Route::get('/', [Admin\AddonsController::class, 'index'])->name('admin.addons');
    Route::get('/new', [Admin\AddonsController::class, 'create'])->name('admin.addons.new');
    Route::get('/view/{addon:id}', [Admin\AddonsController::class, 'view'])->name('admin.addons.view');

    Route::post('/new', [Admin\AddonsController::class, 'store']);
    Route::patch('/view/{addon:id}', [Admin\AddonsController::class, 'update']);
    Route::delete('/view/{addon:id}/delete', [Admin\AddonsController::class, 'delete'])->name('admin.addons.delete');
});

/*
|--------------------------------------------------------------------------
| hgHLDS Controller Routes
|--------------------------------------------------------------------------
|
| Endpoint: /admin/hghlds
|
*/
Route::group(['prefix' => 'hghlds'], function () {
    Route::get('/', [Admin\HgHldsController::class, 'index'])->name('admin.hghlds');
    Route::post('/', [Admin\HgHldsController::class, 'update']);
});

/*
|--------------------------------------------------------------------------
| Plutonium Keys Controller Routes
|--------------------------------------------------------------------------
|
| Endpoint: /admin/plutonium/keys
|
*/
Route::group(['prefix' => 'plutonium/keys'], function () {
    Route::get('/', [Admin\PlutoniumKeysController::class, 'index'])->name('admin.plutonium.keys');
    Route::post('/import', [Admin\PlutoniumKeysController::class, 'import'])->name('admin.plutonium.keys.import');
    Route::post('/{key:id}/link', [Admin\PlutoniumKeysController::class, 'linkDemo'])->name('admin.plutonium.keys.link');
    Route::post('/{key:id}/release', [Admin\PlutoniumKeysController::class, 'release'])->name('admin.plutonium.keys.release');
    Route::post('/{key:id}/disable', [Admin\PlutoniumKeysController::class, 'disable'])->name('admin.plutonium.keys.disable');
    Route::post('/{key:id}/enable', [Admin\PlutoniumKeysController::class, 'enable'])->name('admin.plutonium.keys.enable');
    Route::delete('/{key:id}', [Admin\PlutoniumKeysController::class, 'destroy'])->name('admin.plutonium.keys.delete');
});

/*
|--------------------------------------------------------------------------
| Panel Alert Controller Routes
|--------------------------------------------------------------------------
|
| Endpoint: /admin/alerts
|
*/
Route::group(['prefix' => 'alerts'], function () {
    Route::get('/', [Admin\PanelAlertsController::class, 'index'])->name('admin.alerts');
    Route::get('/new', [Admin\PanelAlertsController::class, 'create'])->name('admin.alerts.new');
    Route::get('/servers.json', [Admin\PanelAlertsController::class, 'servers'])->name('admin.alerts.servers');
    Route::get('/view/{panelAlert:id}', [Admin\PanelAlertsController::class, 'view'])->name('admin.alerts.view');

    Route::post('/new', [Admin\PanelAlertsController::class, 'store']);
    Route::patch('/view/{panelAlert:id}', [Admin\PanelAlertsController::class, 'update']);
    Route::delete('/view/{panelAlert:id}', [Admin\PanelAlertsController::class, 'delete'])->name('admin.alerts.delete');
});

/*
|--------------------------------------------------------------------------
| Addon Categories Controller Routes
|--------------------------------------------------------------------------
|
| Endpoint: /admin/addon-categories
|
*/
Route::group(['prefix' => 'addon-categories'], function () {
    Route::get('/', [Admin\AddonCategoriesController::class, 'index'])->name('admin.addon-categories');
    Route::get('/new', [Admin\AddonCategoriesController::class, 'create'])->name('admin.addon-categories.new');
    Route::get('/view/{category:id}', [Admin\AddonCategoriesController::class, 'view'])->name('admin.addon-categories.view');

    Route::post('/new', [Admin\AddonCategoriesController::class, 'store']);
    Route::patch('/view/{category:id}', [Admin\AddonCategoriesController::class, 'update']);
    Route::delete('/view/{category:id}/delete', [Admin\AddonCategoriesController::class, 'delete'])->name('admin.addon-categories.delete');
});

/*
|--------------------------------------------------------------------------
| Server Boost Controller Routes
|--------------------------------------------------------------------------
|
| Endpoint: /admin/boost
|
*/
Route::group(['prefix' => 'boost'], function () {
    Route::get('/', [Admin\ServerBoostController::class, 'index'])->name('admin.boost');
    Route::get('/live', [Admin\ServerBoostController::class, 'live'])->name('admin.boost.live');
    Route::post('/eggs', [Admin\ServerBoostController::class, 'updateEggs'])->name('admin.boost.eggs');
    Route::post('/token', [Admin\ServerBoostController::class, 'regenerateToken'])->name('admin.boost.token');
    Route::post('/client-tab', [Admin\ServerBoostController::class, 'clientTab'])->name('admin.boost.client-tab');
    Route::get('/blacklist', [Admin\BoostBlacklistController::class, 'index'])->name('admin.boost.blacklist');
    Route::post('/blacklist', [Admin\BoostBlacklistController::class, 'store'])->name('admin.boost.blacklist.store');
    Route::delete('/blacklist/{entry:id}', [Admin\BoostBlacklistController::class, 'delete'])->name('admin.boost.blacklist.delete');
    Route::post('/servers/{server:id}', [Admin\ServerBoostController::class, 'toggleServer'])->name('admin.boost.server');
});

/*
|--------------------------------------------------------------------------
| Game Monitor Controller Routes
|--------------------------------------------------------------------------
|
| Endpoint: /admin/monitor
|
*/
Route::group(['prefix' => 'monitor'], function () {
    Route::get('/', [Admin\GameMonitorController::class, 'index'])->name('admin.monitor');
    Route::get('/servers/{server:id}', [Admin\GameMonitorController::class, 'query'])->name('admin.monitor.query');
});
