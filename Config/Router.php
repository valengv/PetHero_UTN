<?php

namespace Config;

use Config\Request as Request;
use ReflectionMethod;

class Router
{
    public static function Route(Request $request)
    {
        $controllerName = $request->getcontroller() . 'Controller';
        $methodName = $request->getmethod();
        $methodParameters = $request->getparameters();

        $controllerClassName = "Controllers\\" . $controllerName;

        // Solo se permite invocar metodos publicos de controladores existentes.
        // Los que empiezan con "_" son internos (los usan otros controladores) y no se exponen por URL.
        if (strpos($methodName, '_') === 0 || !class_exists($controllerClassName) || !method_exists($controllerClassName, $methodName)
            || !(new ReflectionMethod($controllerClassName, $methodName))->isPublic())
        {
            http_response_code(404);
            echo "Pagina no encontrada";
            return;
        }

        $controller = new $controllerClassName;

        $arguments = self::BuildArguments($controllerClassName, $methodName, $methodParameters);

        call_user_func_array(array($controller, $methodName), $arguments);
    }

    /**
     * Los formularios (POST) llegan con claves por nombre. Se acomodan segun los
     * parametros reales del metodo, ignorando campos de mas (ej: check_password)
     * y usando el valor por defecto de los que no llegaron (ej: campos deshabilitados).
     * Los parametros de la URL (GET) llegan por posicion y se pasan tal cual.
     */
    private static function BuildArguments($class, $method, $params)
    {
        if (empty($params))
        {
            return array();
        }

        $hasNamedKeys = false;
        foreach (array_keys($params) as $key)
        {
            if (is_string($key))
            {
                $hasNamedKeys = true;
                break;
            }
        }

        if (!$hasNamedKeys)
        {
            return array_values($params);
        }

        $arguments = array();

        foreach ((new ReflectionMethod($class, $method))->getParameters() as $parameter)
        {
            $name = $parameter->getName();

            if (array_key_exists($name, $params))
            {
                $arguments[] = $params[$name];
            }
            else if ($parameter->isDefaultValueAvailable())
            {
                $arguments[] = $parameter->getDefaultValue();
            }
            else
            {
                $arguments[] = null;
            }
        }

        return $arguments;
    }
}

?>
