<?php
declare(strict_types=1);

/**
 * Sécurisation affichage HTML
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Formatage d'heures décimales vers format h/min
 * Exemple :
 * 1.5  -> 1h30
 * 2    -> 2h00
 */
function formatHours($hours): string
{
    if ($hours === null || $hours === '') {
        return '—';
    }

    $minutes = (int) round(((float)$hours) * 60);

    return formatMinutesToHoursMinutes($minutes);
}

/**
 * Formatage minutes vers h/min
 * Exemple :
 * 90  -> 1h30
 * 120 -> 2h00
 * 45  -> 45min
 */
function formatMinutesToHoursMinutes(?int $minutes): string
{
    if ($minutes === null || $minutes <= 0) {
        return '—';
    }

    $hours = intdiv($minutes, 60);
    $remainingMinutes = $minutes % 60;

    if ($hours > 0) {
        return $hours . 'h' . str_pad((string)$remainingMinutes, 2, '0', STR_PAD_LEFT);
    }

    return $remainingMinutes . 'min';
}

/**
 * ===== STATUT =====
 */

function getStatusLabel(string $status): string
{
    return match ($status) {
        'nouveau' => 'Nouveau',
        'encours' => 'En cours',
        'attente_client' => 'En attente client',
        'a_valider' => 'À valider',
        'valide' => 'Validé',
        'refuse' => 'Refusé',
        'termine' => 'Terminé',
        default => $status
    };
}

function getStatusBadgeClass(string $status): string
{
    return match ($status) {
        'nouveau' => 'badge-info',
        'encours' => 'badge-info',
        'attente_client' => 'badge-warn',
        'a_valider' => 'badge-warn',
        'valide' => 'badge-ok',
        'termine' => 'badge-ok',
        'refuse' => 'badge-bill',
        default => 'badge-info'
    };
}

/**
 * ===== TYPE =====
 */

function getTypeLabel(string $type): string
{
    return match ($type) {
        'inclus' => 'Inclus',
        'facturable' => 'Facturable',
        default => $type
    };
}

function getTypeBadgeClass(string $type): string
{
    return match ($type) {
        'inclus' => 'badge-ok',
        'facturable' => 'badge-bill',
        default => 'badge-info'
    };
}

/**
 * ===== PRIORITÉ =====
 */

function getPriorityLabel(?string $priority): string
{
    return match ($priority) {
        'basse' => 'Basse',
        'moyenne' => 'Moyenne',
        'haute' => 'Haute',
        'urgente' => 'Urgente',
        default => '—'
    };
}

function getPriorityBadgeClass(?string $priority): string
{
    return match ($priority) {
        'basse' => 'badge-ok',
        'moyenne' => 'badge-info',
        'haute' => 'badge-warn',
        'urgente' => 'badge-bill',
        default => 'badge-info'
    };
}