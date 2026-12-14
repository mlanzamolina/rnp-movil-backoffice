<?php

namespace App\Http\Helpers\Api;

use App\Models\ApiKey;
use Illuminate\Support\Facades\Route;

class RouteHelper
{
    /** Nombres de ruta de la API (todas las versiones), sin duplicados y ordenados. */
    public static function getApiRouteNames(): array
    {
        return array_merge(...array_values(self::getApiRouteNamesPorVersion()));
    }

    /** ['v1' => [...], 'v2' => [...]] con los nombres de ruta de cada versión. */
    public static function getApiRouteNamesPorVersion(): array
    {
        $porVersion = ['v1' => [], 'v2' => []];
        foreach (Route::getRoutes() as $route) {
            if (str_starts_with($route->uri(), 'api/') && $route->getName()) {
                $porVersion[ApiKey::versionDeRuta($route->uri())][] = $route->getName();
            }
        }
        foreach ($porVersion as &$nombres) {
            $nombres = array_values(array_unique($nombres));
            sort($nombres, SORT_FLAG_CASE | SORT_STRING);
        }

        return $porVersion;
    }
}
