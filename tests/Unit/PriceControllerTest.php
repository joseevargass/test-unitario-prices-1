<?php

namespace Tests\Unit;

use App\Http\Controllers\PriceController;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PriceControllerTest extends TestCase
{
    private PriceController $controller;

    protected function setUp(): void
    {
        parent::setUp();

        // Tasa fija para que los tests no dependan del archivo .env.
        config(['prices.eur_to_usd' => 1.10]);

        $this->controller = new PriceController;
    }

    // Conversión de monedas

    public function test_convierte_euros_a_dolares(): void
    {
        $this->assertSame(110.0, $this->controller->convert(100, 'EUR', 'USD'));
    }

    public function test_convierte_dolares_a_euros(): void
    {
        $this->assertSame(100.0, $this->controller->convert(110, 'USD', 'EUR'));
    }

    public function test_convierte_una_cantidad_decimal_y_redondea_a_dos_decimales(): void
    {
        // 25.55 * 1.10 = 28.105
        $this->assertSame(28.11, $this->controller->convert(25.55, 'EUR', 'USD'));
    }

    public function test_convierte_cero(): void
    {
        $this->assertSame(0.0, $this->controller->convert(0, 'EUR', 'USD'));
        $this->assertSame(0.0, $this->controller->convert(0, 'USD', 'EUR'));
    }

    public function test_usa_el_tipo_de_cambio_configurado(): void
    {
        config(['prices.eur_to_usd' => 2.0]);

        $this->assertSame(20.0, $this->controller->convert(10, 'EUR', 'USD'));
    }

    #[DataProvider('cantidadesInvalidas')]
    public function test_rechaza_cantidades_invalidas(float $amount): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->controller->convert($amount, 'EUR', 'USD');
    }

    /**
     * @return array<string, array{float}>
     */
    public static function cantidadesInvalidas(): array
    {
        return [
            'negativa' => [-10],
            'no es un número' => [NAN],
            'infinita' => [INF],
        ];
    }

    public function test_rechaza_una_moneda_no_admitida(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->controller->convert(10, 'EUR', 'GBP');
    }

    public function test_rechaza_un_tipo_de_cambio_que_no_es_positivo(): void
    {
        config(['prices.eur_to_usd' => 0.0]);

        $this->expectException(InvalidArgumentException::class);

        $this->controller->convert(10, 'USD', 'EUR');
    }

    // Descuentos

    #[DataProvider('descuentosValidos')]
    public function test_calcula_el_descuento(float $price, float $percentage, float $discount, float $final): void
    {
        $this->assertSame($discount, $this->controller->discountAmount($price, $percentage));
        $this->assertSame($final, $this->controller->finalPrice($price, $percentage));
    }

    /**
     * @return array<string, array{float, float, float, float}>
     */
    public static function descuentosValidos(): array
    {
        // precio, porcentaje, importe descontado, precio final
        return [
            '20 % de 100' => [100, 20, 20, 80],
            '10 % de 50' => [50, 10, 5, 45],
            '50 % de 80' => [80, 50, 40, 40],
            '0 %' => [100, 0, 0, 100],
            '100 %' => [100, 100, 100, 0],
            'precio decimal' => [19.99, 15, 3.00, 16.99],
        ];
    }

    #[DataProvider('descuentosInvalidos')]
    public function test_rechaza_precios_y_porcentajes_invalidos(float $price, float $percentage): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->controller->finalPrice($price, $percentage);
    }

    /**
     * @return array<string, array{float, float}>
     */
    public static function descuentosInvalidos(): array
    {
        return [
            'precio negativo' => [-100, 20],
            'porcentaje negativo' => [100, -5],
            'porcentaje mayor que 100' => [100, 101],
            'porcentaje no numérico' => [100, NAN],
        ];
    }
}
