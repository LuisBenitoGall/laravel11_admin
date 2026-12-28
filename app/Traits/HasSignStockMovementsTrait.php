<?php

namespace App\Traits;

trait HasSignStockMovementsTrait{
    protected const STORED_SIGNS = ['s' => '+', 'r' => '-', 'x' => 'T'];

    protected static function storedSignLabel(?string $value): string
    {
        $code = array_search($value, self::STORED_SIGNS, true);

        return $code === false ? '' : self::signStockMovements($code);
    }

    protected static function matchingStoredSigns(string $filter): array
    {
        $filter = mb_strtolower(trim($filter));
        if (isset(self::STORED_SIGNS[$filter])) {
            return [self::STORED_SIGNS[$filter]];
        }
        if (in_array(strtoupper($filter), self::STORED_SIGNS, true)) {
            return [strtoupper($filter)];
        }

        return array_filter(self::STORED_SIGNS, fn ($sign) =>
            $filter !== '' && str_contains(mb_strtolower(self::storedSignLabel($sign)), $filter)
        );
    }

    /**
     * 1. Signo movimientos de stock.
     */
    public static function signStockMovements($sign = false){
        $data = [
            's' => __('sumar'),
            'r' => __('restar'),
            'x' => __('traspaso'),
            'y' => __('devolucion_interna')
        ];
        if($sign){
            return $data[$sign];
        }else{
            return $data;
        }
    }
}
