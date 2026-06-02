<?php
declare(strict_types=1);

/**
 * Recorre un arbol de premios anidados y retorna la suma total de todos los montos.
 * Caso base: array vacio retorna 0.0.
 * Sin bucles: la iteración sobre el array hermano se delega a una llamada recursiva adicional.
 */
function calcularPremioAcumulado(array $niveles): float
{
    if (empty($niveles)) {
        return 0.0;
    }

    $primero = $niveles[0];
    $resto   = array_slice($niveles, 1);

    return (float)$primero['monto']
        + calcularPremioAcumulado($primero['hijos'])
        + calcularPremioAcumulado($resto);
}