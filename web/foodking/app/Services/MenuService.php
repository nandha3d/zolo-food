<?php

namespace App\Services;

use Exception;
use App\Models\Menu;
use App\Libraries\AppLibrary;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Log;
use App\Libraries\QueryExceptionLibrary;
use Spatie\Permission\Models\Permission;

class MenuService
{
    /**
     * @throws Exception
     */
    public function menu(Role $role) : array
    {
        try {
            $menus           = Menu::where('status', 1)->orderBy('id')->get()->toArray();
            $permissions     = Permission::get();
            $rolePermissions = Permission::join(
                "role_has_permissions",
                "role_has_permissions.permission_id",
                "=",
                "permissions.id"
            )->where("role_has_permissions.role_id", $role->id)->get()->pluck('name', 'id');
            $permissions     = AppLibrary::permissionWithAccess($permissions, $rolePermissions);
            $permissions     = AppLibrary::pluck($permissions, 'obj', 'url');
            $filteredMenus   = AppLibrary::menu($menus, $permissions);
            $tree            = AppLibrary::numericToAssociativeArrayBuilder($filteredMenus);

            usort($tree, function (array $a, array $b) {
                $prioCmp = ((int) ($a['priority'] ?? 100)) <=> ((int) ($b['priority'] ?? 100));
                if ($prioCmp !== 0) {
                    return $prioCmp;
                }
                return ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0));
            });

            return array_values($tree);
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }
}
