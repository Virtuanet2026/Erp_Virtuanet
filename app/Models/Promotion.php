<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class Promotion extends Model
{
    use SoftDeletes;

    protected $table = 'promotions';
    
    // Campos asignables masivamente
    protected $fillable = [
        'nombre',
        'descripcion',
        'tipo',
        'descuento',
        'fecha_inicio',
        'fecha_fin',
        'activa',
    ];

    // Casts automáticos de atributos
    protected $casts = [
        'activa' => 'boolean',
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'descuento' => 'decimal:2',
    ];

    /* ======= SCOPES ======= */

    // Promociones activas y vigentes para las ventas
    public function scopeVigentes(Builder $query): Builder
    {
        $hoy = Carbon::today();

        return $query->where('activa', true)
                     ->whereDate('fecha_inicio', '<=', $hoy)
                     ->whereDate('fecha_fin', '>=', $hoy);
    }

    // Filtra promociones por tipo
    public function scopeTipo(Builder $query, string $tipo): Builder
    {
        return $query->where('tipo', $tipo);
    }

    // Filtra promociones por rango de fechas
    public function scopeEntreFechas(Builder $query, ?string $desde = null, ?string $hasta = null): Builder
    {
        if ($desde) {
            $query->whereDate('fecha_fin', '>=', $desde);
        }

        if ($hasta) {
            $query->whereDate('fecha_inicio', '<=', $hasta);
        }

        return $query;
    }

    // Alias para compatibilidad con el controlador
    public function scopeRangoFechas(Builder $query, ?string $desde = null, ?string $hasta = null): Builder
    {
        return $this->scopeEntreFechas($query, $desde, $hasta);
    }

    /* ======= MÉTODOS DE NEGOCIO ======= */

    // Verifica si la promoción está vigente hoy
    public function estaVigente(): bool
    {
        $hoy = Carbon::today();

        return $this->activa &&
               $this->fecha_inicio->lte($hoy) &&
               $this->fecha_fin->gte($hoy);
    }

    /**  Calcula el monto del descuento según el tipo de promoción
     * @param int $precio Precio unitario del producto
     * @param int $cantidad Cantidad comprada (usado en el 2x1)
     * @return int Monto total del descuento
     */
    public function calcularDescuento(int $precio, int $cantidad = 1): int
    {
        if (!$this->estaVigente()) {
            return 0;
        }

        return match ($this->tipo) {
            'porcentaje' => $this->calcularPorcentaje($precio, $cantidad),
            'monto_fijo' => $this->calcularMontoFijo($cantidad),
            '2x1' => $this->calcularDosPorUno($precio, $cantidad),
            default => 0,
        };
    }

    /* ========= MÉTODOS PRIVADOS ======== */

    // Calcula descuento porcentual
    private function calcularPorcentaje(int $precio, int $cantidad): int
    {
        $descuento = (int) round(($precio * $cantidad) * ($this->descuento / 100));

        return max(0, $descuento);
    }

    // Calcula descuento de monto fijo
    private function calcularMontoFijo(int $cantidad): int
    {
        $monto = (int) round($this->descuento) * $cantidad;

        return max(0, $monto);
    }

    // Calcula descuento para promoción 2x1
    private function calcularDosPorUno(int $precio, int $cantidad): int
    {
        if ($cantidad < 2) {
            return 0;
        }

        $unidadesGratis = intdiv($cantidad, 2);

        return max(0, $unidadesGratis * $precio);
    }
}
