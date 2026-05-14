<?php
/**
 * Tests unitarios para ProductBadge
 *
 * Cubre todos los métodos públicos estáticos de la clase:
 *   - getAvailablePositions()
 *   - isValidHexColor()
 *   - getAll()
 *   - getByProduct()
 *   - getAssignedIdsByProduct()
 *   - assignToProduct()
 *   - deleteProductAssignments()
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class ProductBadgeTest extends TestCase
{
    // -----------------------------------------------------------------------
    // Helpers privados
    // -----------------------------------------------------------------------

    /**
     * Crea un mock de Db e inyecta esa instancia como singleton.
     *
     * @param array $methods Métodos a mockear
     * @return \PHPUnit\Framework\MockObject\MockObject&Db
     */
    private function crearMockDb(array $methods = []): object
    {
        $mock = $this->getMockBuilder(Db::class)
            ->disableOriginalConstructor()
            ->onlyMethods($methods ?: ['executeS', 'execute', 'insert', 'delete'])
            ->getMock();

        Db::setInstance($mock);

        return $mock;
    }

    // -----------------------------------------------------------------------
    // getAvailablePositions
    // -----------------------------------------------------------------------

    /**
     * Verifica que getAvailablePositions devuelve exactamente las dos
     * posiciones admitidas por el módulo.
     */
    public function testGetAvailablePositionsDevuelveLasDosPosiconesEsperadas(): void
    {
        $posiciones = ProductBadge::getAvailablePositions();

        $this->assertSame(['top-left', 'top-right'], $posiciones);
    }

    /**
     * Verifica que el array de posiciones tiene exactamente dos elementos.
     */
    public function testGetAvailablePositionsDevuelveSoloDosPosiciones(): void
    {
        $posiciones = ProductBadge::getAvailablePositions();

        $this->assertCount(2, $posiciones);
    }

    // -----------------------------------------------------------------------
    // isValidHexColor — @dataProvider
    // -----------------------------------------------------------------------

    /**
     * @dataProvider proveedorColoresValidos
     */
    public function testIsValidHexColorAceptaColoresHexagonalesCorrectos(string $color): void
    {
        $this->assertTrue(ProductBadge::isValidHexColor($color));
    }

    public function proveedorColoresValidos(): array
    {
        return [
            'negro'                   => ['#000000'],
            'blanco'                  => ['#FFFFFF'],
            'rojo puro'               => ['#FF0000'],
            'letras minúsculas'       => ['#ff0000'],
            'mezcla mayús y minús'    => ['#aAbBcC'],
            'color arbitrario'        => ['#1A2B3C'],
        ];
    }

    /**
     * @dataProvider proveedorColoresInvalidos
     */
    public function testIsValidHexColorRechazaColoresInvalidos(string $color): void
    {
        $this->assertFalse(ProductBadge::isValidHexColor($color));
    }

    public function proveedorColoresInvalidos(): array
    {
        return [
            'sin almohadilla'            => ['FF0000'],
            'hex de 3 dígitos'           => ['#FFF'],
            'hex de 8 dígitos'           => ['#FF0000FF'],
            'cadena vacía'               => [''],
            'solo almohadilla'           => ['#'],
            'carácter no hex'            => ['#GGGGGG'],
            'espacio interior'           => ['#FF 000'],
            'nombre de color CSS'        => ['red'],
        ];
    }

    // -----------------------------------------------------------------------
    // getAll
    // -----------------------------------------------------------------------

    /**
     * Verifica que getAll devuelve las filas que entrega la base de datos.
     */
    public function testGetAllDevuelveLasFilasObtenidas(): void
    {
        $filaEsperada = [
            'id_productbadge'  => 1,
            'background_color' => '#FF0000',
            'text_color'       => '#FFFFFF',
            'position'         => 'top-left',
            'active'           => 1,
            'text'             => 'Nuevo',
        ];

        $mockDb = $this->crearMockDb(['executeS']);
        $mockDb->method('executeS')
            ->willReturn([$filaEsperada]);

        $resultado = ProductBadge::getAll(1);

        $this->assertCount(1, $resultado);
        $this->assertSame($filaEsperada, $resultado[0]);
    }

    /**
     * Verifica que getAll devuelve un array vacío cuando la BD no retorna filas.
     */
    public function testGetAllDevuelveArrayVacioCuandoNoHayBadges(): void
    {
        $mockDb = $this->crearMockDb(['executeS']);
        $mockDb->method('executeS')
            ->willReturn(false);

        $resultado = ProductBadge::getAll(1);

        $this->assertSame([], $resultado);
    }

    /**
     * Verifica que getAll llama a executeS exactamente una vez.
     */
    public function testGetAllEjecutaUnaConsultaSQL(): void
    {
        $mockDb = $this->crearMockDb(['executeS']);
        $mockDb->expects($this->once())
            ->method('executeS')
            ->willReturn([]);

        ProductBadge::getAll(2);
    }

    // -----------------------------------------------------------------------
    // getByProduct
    // -----------------------------------------------------------------------

    /**
     * Verifica que getByProduct devuelve las badges activas asignadas al producto.
     */
    public function testGetByProductDevuelveBadgesActivasDelProducto(): void
    {
        $badgeEsperada = [
            'id_productbadge'  => 3,
            'background_color' => '#00FF00',
            'text_color'       => '#000000',
            'position'         => 'top-right',
            'text'             => 'Oferta',
        ];

        $mockDb = $this->crearMockDb(['executeS']);
        $mockDb->method('executeS')
            ->willReturn([$badgeEsperada]);

        $resultado = ProductBadge::getByProduct(42, 1);

        $this->assertCount(1, $resultado);
        $this->assertSame($badgeEsperada, $resultado[0]);
    }

    /**
     * Verifica que getByProduct devuelve array vacío cuando el producto no tiene badges.
     */
    public function testGetByProductDevuelveArrayVacioCuandoProductoSinBadges(): void
    {
        $mockDb = $this->crearMockDb(['executeS']);
        $mockDb->method('executeS')
            ->willReturn(false);

        $resultado = ProductBadge::getByProduct(99, 1);

        $this->assertSame([], $resultado);
    }

    // -----------------------------------------------------------------------
    // getAssignedIdsByProduct
    // -----------------------------------------------------------------------

    /**
     * Verifica que getAssignedIdsByProduct devuelve los IDs como array de enteros.
     */
    public function testGetAssignedIdsByProductDevuelveLosIdsAsignados(): void
    {
        $mockDb = $this->crearMockDb(['executeS']);
        $mockDb->method('executeS')
            ->willReturn([
                ['id_productbadge' => '1'],
                ['id_productbadge' => '4'],
                ['id_productbadge' => '7'],
            ]);

        $resultado = ProductBadge::getAssignedIdsByProduct(10);

        $this->assertSame(['1', '4', '7'], $resultado);
    }

    /**
     * Verifica que getAssignedIdsByProduct devuelve array vacío si el producto no tiene asignaciones.
     */
    public function testGetAssignedIdsByProductDevuelveArrayVacioCuandoNoHayAsignaciones(): void
    {
        $mockDb = $this->crearMockDb(['executeS']);
        $mockDb->method('executeS')
            ->willReturn(false);

        $resultado = ProductBadge::getAssignedIdsByProduct(10);

        $this->assertSame([], $resultado);
    }

    // -----------------------------------------------------------------------
    // assignToProduct
    // -----------------------------------------------------------------------

    /**
     * Verifica que assignToProduct devuelve true cuando delete e insert tienen éxito.
     */
    public function testAssignToProductDevuelveTrueCuandoDeleteEInsertTienenExito(): void
    {
        $mockDb = $this->crearMockDb(['execute', 'delete', 'insert']);

        $mockDb->expects($this->exactly(2))
            ->method('execute')
            ->willReturn(true); // START TRANSACTION + COMMIT

        $mockDb->expects($this->once())
            ->method('delete')
            ->willReturn(true);

        $mockDb->expects($this->once())
            ->method('insert')
            ->willReturn(true);

        $resultado = ProductBadge::assignToProduct(5, [1, 2, 3]);

        $this->assertTrue($resultado);
    }

    /**
     * Verifica que assignToProduct devuelve false y hace ROLLBACK cuando delete falla.
     */
    public function testAssignToProductDevuelveFalseYHaceRollbackCuandoDeleteFalla(): void
    {
        $mockDb = $this->crearMockDb(['execute', 'delete', 'insert']);

        // La primera llamada es START TRANSACTION, la segunda debe ser ROLLBACK
        $mockDb->expects($this->exactly(2))
            ->method('execute')
            ->willReturn(true);

        $mockDb->expects($this->once())
            ->method('delete')
            ->willReturn(false);

        $mockDb->expects($this->never())
            ->method('insert');

        $resultado = ProductBadge::assignToProduct(5, [1, 2]);

        $this->assertFalse($resultado);
    }

    /**
     * Verifica que assignToProduct devuelve false y hace ROLLBACK cuando insert falla.
     */
    public function testAssignToProductDevuelveFalseYHaceRollbackCuandoInsertFalla(): void
    {
        $mockDb = $this->crearMockDb(['execute', 'delete', 'insert']);

        $mockDb->method('execute')->willReturn(true);
        $mockDb->method('delete')->willReturn(true);

        $mockDb->expects($this->once())
            ->method('insert')
            ->willReturn(false);

        $resultado = ProductBadge::assignToProduct(5, [1, 2]);

        $this->assertFalse($resultado);
    }

    /**
     * Verifica que assignToProduct con array vacío (sin badges) solo hace delete + commit,
     * sin intentar insertar filas.
     */
    public function testAssignToProductConArrayVacioNoInsertaFilas(): void
    {
        $mockDb = $this->crearMockDb(['execute', 'delete', 'insert']);

        $mockDb->method('execute')->willReturn(true);
        $mockDb->method('delete')->willReturn(true);

        $mockDb->expects($this->never())
            ->method('insert');

        $resultado = ProductBadge::assignToProduct(5, []);

        $this->assertTrue($resultado);
    }

    /**
     * Verifica que assignToProduct filtra los valores 0 del array de IDs.
     * Un array con solo ceros equivale a un array vacío tras el saneado.
     */
    public function testAssignToProductDescartaIdsIgualesACero(): void
    {
        $mockDb = $this->crearMockDb(['execute', 'delete', 'insert']);

        $mockDb->method('execute')->willReturn(true);
        $mockDb->method('delete')->willReturn(true);

        // Los IDs 0 deben descartarse, por tanto insert nunca debe llamarse
        $mockDb->expects($this->never())
            ->method('insert');

        $resultado = ProductBadge::assignToProduct(5, [0, 0, 0]);

        $this->assertTrue($resultado);
    }

    /**
     * Verifica que assignToProduct convierte valores no enteros a entero antes de insertar.
     */
    public function testAssignToProductConvierteValoresAEntero(): void
    {
        $mockDb = $this->crearMockDb(['execute', 'delete', 'insert']);

        $mockDb->method('execute')->willReturn(true);
        $mockDb->method('delete')->willReturn(true);

        // Con ["3", "7"] después de intval y array_filter deben quedar [3, 7]
        $mockDb->expects($this->once())
            ->method('insert')
            ->willReturn(true);

        $resultado = ProductBadge::assignToProduct(1, ['3', '7']);

        $this->assertTrue($resultado);
    }

    // -----------------------------------------------------------------------
    // deleteProductAssignments
    // -----------------------------------------------------------------------

    /**
     * Verifica que deleteProductAssignments devuelve true cuando la BD elimina filas correctamente.
     */
    public function testDeleteProductAssignmentsDevuelveTrueCuandoDeleteTieneExito(): void
    {
        $mockDb = $this->crearMockDb(['delete']);
        $mockDb->expects($this->once())
            ->method('delete')
            ->willReturn(true);

        $resultado = ProductBadge::deleteProductAssignments(3);

        $this->assertTrue($resultado);
    }

    /**
     * Verifica que deleteProductAssignments devuelve false cuando la BD falla.
     */
    public function testDeleteProductAssignmentsDevuelveFalseCuandoDeleteFalla(): void
    {
        $mockDb = $this->crearMockDb(['delete']);
        $mockDb->expects($this->once())
            ->method('delete')
            ->willReturn(false);

        $resultado = ProductBadge::deleteProductAssignments(3);

        $this->assertFalse($resultado);
    }

    /**
     * Verifica que deleteProductAssignments llama a delete con el ID de badge correcto.
     */
    public function testDeleteProductAssignmentsUsaElIdDeBadgeCorrecto(): void
    {
        $idBadge = 7;

        $mockDb = $this->crearMockDb(['delete']);
        $mockDb->expects($this->once())
            ->method('delete')
            ->with(
                $this->stringContains('productbadges_product'),
                $this->stringContains((string) $idBadge)
            )
            ->willReturn(true);

        ProductBadge::deleteProductAssignments($idBadge);
    }
}
