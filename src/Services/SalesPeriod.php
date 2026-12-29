<?php
declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;

/** Período de un informe de ventas: del primer al último día, los dos incluidos. */
final class SalesPeriod
{
    public const PRESETS = [
        'hoy' => 'Hoy',
        'semana' => 'Últimos 7 días',
        'mes' => 'Este mes',
        'mes-pasado' => 'Mes pasado',
        'anio' => 'Este año',
    ];
    private const DEFAULT = 'mes';
    private const OLDEST = '2020-01-01';
    private const MAX_DAILY_BARS = 62;
    private const MONTHS = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

    private function __construct(
        public readonly string $preset,
        public readonly DateTimeImmutable $from,
        public readonly DateTimeImmutable $to
    ) {
    }

    /** Con las dos fechas válidas usa ese rango; si no, el período elegido. */
    public static function fromInput(string $preset, string $from, string $to): self
    {
        $start = self::date($from);
        $end = self::date($to);
        if ($start && $end) {
            return $start <= $end ? new self('', $start, $end) : new self('', $end, $start);
        }
        $today = new DateTimeImmutable('today');
        $preset = isset(self::PRESETS[$preset]) ? $preset : self::DEFAULT;
        return match ($preset) {
            'hoy' => new self($preset, $today, $today),
            'semana' => new self($preset, $today->modify('-6 days'), $today),
            'mes' => new self($preset, $today->modify('first day of this month'), $today),
            'mes-pasado' => new self($preset, $today->modify('first day of last month'), $today->modify('last day of last month')),
            'anio' => new self($preset, $today->modify('first day of january'), $today),
        };
    }

    public function isMonthly(): bool
    {
        return $this->from->diff($this->to)->days >= self::MAX_DAILY_BARS;
    }

    /** Clave con la que se agrupa cada venta: el día o el mes. */
    public function sqlFormat(): string
    {
        return $this->isMonthly() ? '%Y-%m' : '%Y-%m-%d';
    }

    /** @return array<string, string> Todos los días o meses del período, también los que no tuvieron ventas. */
    public function steps(): array
    {
        $monthly = $this->isMonthly();
        $steps = [];
        $day = $monthly ? $this->from->modify('first day of this month') : $this->from;
        while ($day <= $this->to) {
            $month = self::MONTHS[(int) $day->format('n') - 1];
            $steps[$day->format($monthly ? 'Y-m' : 'Y-m-d')] = $monthly ? "$month {$day->format('Y')}" : "{$day->format('j')} $month";
            $day = $day->modify($monthly ? '+1 month' : '+1 day');
        }
        return $steps;
    }

    /** Para armar enlaces que conserven el período. */
    public function query(): array
    {
        return $this->preset !== ''
            ? ['periodo' => $this->preset]
            : ['desde' => $this->from->format('Y-m-d'), 'hasta' => $this->to->format('Y-m-d')];
    }

    private static function date(string $value): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) {
            return null;
        }
        return min(max($date, new DateTimeImmutable(self::OLDEST)), new DateTimeImmutable('today'));
    }
}
