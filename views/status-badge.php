<?php
// Helpers de presentacion compartidos por las vistas (badge de estado y de cupon)
if (!function_exists('statusBadge'))
{
    function statusBadge($status)
    {
        $colors = array(
            'Pendiente' => 'warning text-dark',
            'Aceptada' => 'info text-dark',
            'Confirmada' => 'primary',
            'En curso' => 'success',
            'Finalizada' => 'secondary',
            'Cancelada' => 'danger',
            'Rechazada' => 'danger',
            'Vencida' => 'dark'
        );

        $color = isset($colors[$status]) ? $colors[$status] : 'secondary';

        return '<span class="badge bg-' . $color . '">' . htmlspecialchars($status) . '</span>';
    }
}

if (!function_exists('unreadBadge'))
{
    function unreadBadge($n)
    {
        return ($n > 0) ? ' <span class="badge rounded-pill bg-danger">' . (int) $n . '</span>' : '';
    }
}

if (!function_exists('stars'))
{
    function stars($rating)
    {
        $full = (int) round($rating);
        return str_repeat('★', $full) . str_repeat('☆', 5 - $full);
    }
}
