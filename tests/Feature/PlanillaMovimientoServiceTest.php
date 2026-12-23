<?php

namespace Tests\Feature;

use App\Models\Bienes\categorias;
use App\Models\Bienes\estados;
use App\Models\Bienes\items;
use App\Models\Bienes\movimientos;
use App\Models\dependencias;
use App\Models\funcionarios;
use App\Models\rol;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Borders;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PlanillaMovimientoServiceTest extends TestCase
{
    use DatabaseTransactions;

    public static function tamanosDeLote(): array
    {
        return [
            'lote_de_3_articulos' => [3],
            'lote_de_5_articulos' => [5],
            'lote_de_10_articulos' => [10],
        ];
    }

    #[DataProvider('tamanosDeLote')]
    public function test_planilla_de_lote_mantiene_estilos_y_alineacion_uniformes_hasta_10_articulos(int $cantidadArticulos): void
    {
        $admin = $this->crearAdmin();
        $categoria = $this->crearCategoria();
        $funcionario = $this->crearFuncionario();
        $sufijo = uniqid();

        $articulos = [];
        $itemIds = [];
        $cantidades = [];

        for ($i = 1; $i <= $cantidadArticulos; $i++) {
            $serializado = $i % 2 === 0;
            $codigo = $serializado ? sprintf('12001.23.%02d.%s', $i, $sufijo) : null;
            $cantidad = $serializado ? 1 : ($i % 3) + 1;
            $descripcion = sprintf('Articulo Lote %02d %s', $i, $sufijo);

            $item = items::withoutEvents(fn (): items => items::create([
                'categoria_id' => $categoria->id,
                'descripcion' => $descripcion,
                'codigo_patrimonial' => $codigo,
                'stock_total' => $serializado ? 1 : 10,
                'stock_disponible' => $serializado ? 1 : 10,
                'estado_id' => $serializado ? estados::DISPONIBLE : estados::NO_APLICA,
            ]));

            $articulos[] = [
                'serie' => $codigo ?? 'S/N',
                'cantidad' => $cantidad,
                'descripcion' => $descripcion,
            ];
            $itemIds[] = $item->id;
            $cantidades[] = $cantidad;
        }

        $observaciones = 'Obs de prueba lote '.$cantidadArticulos;

        $this->actingAs($admin)
            ->post(route('movimientos.store'), [
                'tipo_movimiento' => movimientos::TRANSFERENCIA,
                'item_id' => $itemIds,
                'cantidad' => $cantidades,
                'funcionario_id' => $funcionario->id,
                'fecha_movimiento' => '2026-11-16',
                'observaciones' => $observaciones,
            ])
            ->assertSessionHas('success', 'Movimiento(s) registrado(s) correctamente.');

        $primerMovimiento = movimientos::whereIn('item_id', $itemIds)
            ->where('tipo_movimiento', movimientos::TRANSFERENCIA)
            ->orderBy('id')
            ->firstOrFail();

        $response = $this->actingAs($admin)
            ->get(route('movimientos.planilla', $primerMovimiento));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $spreadsheet = $this->cargarXlsxDesdeContenido($response->streamedContent());
        $hoja = $spreadsheet->getSheet(0);

        $this->assertSame('LOTE '.substr($primerMovimiento->lote_id, 0, 6), $hoja->getCell('J5')->getValue());
        $this->assertSame('Departamento de Informática y TIC', $hoja->getCell('B12')->getValue());
        $this->assertSame($funcionario->dependencia->nombre, $hoja->getCell('G12')->getValue());

        foreach ($articulos as $indice => $esperado) {
            $fila = 15 + $indice;

            $this->assertSame($esperado['serie'], $hoja->getCell('B'.$fila)->getValue(), "Serie incorrecta en fila {$fila}");
            $this->assertSame($esperado['cantidad'], $hoja->getCell('C'.$fila)->getValue(), "Cantidad incorrecta en fila {$fila}");
            $this->assertSame($esperado['descripcion'], $hoja->getCell('D'.$fila)->getValue(), "Descripción incorrecta en fila {$fila}");
            $this->assertSame('X', $hoja->getCell('M'.$fila)->getValue(), "Marca de motivo incorrecta en fila {$fila}");

            $estiloSerie = $hoja->getStyle('B'.$fila);
            $this->assertSame(Alignment::HORIZONTAL_CENTER, $estiloSerie->getAlignment()->getHorizontal(), "Serie mal alineada en fila {$fila}");
            $this->assertSame(Alignment::VERTICAL_CENTER, $estiloSerie->getAlignment()->getVertical(), "Serie mal centrada verticalmente en fila {$fila}");
            $this->assertFalse($estiloSerie->getFont()->getBold(), "Serie en negrita en fila {$fila}");
            $this->assertSame(Font::UNDERLINE_NONE, $estiloSerie->getFont()->getUnderline(), "Serie subrayada en fila {$fila}");

            $estiloCantidad = $hoja->getStyle('C'.$fila);
            $this->assertSame(Alignment::HORIZONTAL_CENTER, $estiloCantidad->getAlignment()->getHorizontal(), "Cantidad mal alineada en fila {$fila}");
            $this->assertSame(Alignment::VERTICAL_CENTER, $estiloCantidad->getAlignment()->getVertical(), "Cantidad mal centrada verticalmente en fila {$fila}");
            $this->assertFalse($estiloCantidad->getFont()->getBold(), "Cantidad en negrita en fila {$fila}");
            $this->assertSame(Font::UNDERLINE_NONE, $estiloCantidad->getFont()->getUnderline(), "Cantidad subrayada en fila {$fila}");

            $estiloDescripcion = $hoja->getStyle('D'.$fila);
            $this->assertSame(Alignment::HORIZONTAL_LEFT, $estiloDescripcion->getAlignment()->getHorizontal(), "Descripción mal alineada en fila {$fila}");
            $this->assertSame(Alignment::VERTICAL_CENTER, $estiloDescripcion->getAlignment()->getVertical(), "Descripción mal centrada verticalmente en fila {$fila}");
            $this->assertFalse($estiloDescripcion->getFont()->getBold(), "Descripción en negrita en fila {$fila}");
            $this->assertSame(Font::UNDERLINE_NONE, $estiloDescripcion->getFont()->getUnderline(), "Descripción subrayada en fila {$fila}");
            $this->assertSame(12.0, $estiloDescripcion->getFont()->getSize(), "Tamaño de fuente incorrecto en fila {$fila}");

            $estiloMotivo = $hoja->getStyle('M'.$fila);
            $this->assertSame(Alignment::HORIZONTAL_CENTER, $estiloMotivo->getAlignment()->getHorizontal(), "Motivo mal alineado en fila {$fila}");
            $this->assertFalse($estiloMotivo->getFont()->getBold(), "Motivo en negrita en fila {$fila}");
            $this->assertSame(Font::UNDERLINE_NONE, $estiloMotivo->getFont()->getUnderline(), "Motivo subrayado en fila {$fila}");
            $this->assertSame(Border::BORDER_NONE, $estiloDescripcion->getBorders()->getDiagonal()->getBorderStyle(), "Fila ocupada {$fila} no debe tener tachado diagonal");
        }

        $filaUsuario = 15 + $cantidadArticulos;
        $filaObs = $filaUsuario + 1;

        foreach ([$filaUsuario => 'Usuario: '.$funcionario->nombre, $filaObs => 'Obs. general: '.$observaciones] as $filaNota => $textoEsperado) {
            $this->assertSame($textoEsperado, $hoja->getCell('D'.$filaNota)->getValue());
            $this->assertNull($hoja->getCell('B'.$filaNota)->getValue());
            $this->assertNull($hoja->getCell('C'.$filaNota)->getValue());

            $estiloNota = $hoja->getStyle('D'.$filaNota);
            $this->assertSame(Alignment::HORIZONTAL_LEFT, $estiloNota->getAlignment()->getHorizontal(), "Nota mal alineada en fila {$filaNota}");
            $this->assertSame(Alignment::VERTICAL_CENTER, $estiloNota->getAlignment()->getVertical(), "Nota mal centrada verticalmente en fila {$filaNota}");
            $this->assertTrue($estiloNota->getFont()->getBold(), "Nota debe ir en negrita en fila {$filaNota}");
            $this->assertSame(Font::UNDERLINE_SINGLE, $estiloNota->getFont()->getUnderline(), "Nota debe ir subrayada en fila {$filaNota}");
            $this->assertSame(Border::BORDER_NONE, $estiloNota->getBorders()->getDiagonal()->getBorderStyle(), "Fila de nota {$filaNota} no debe tener tachado diagonal");
        }

        $primeraFilaVacia = $filaObs + 1;
        $this->assertNull($hoja->getCell('D'.$primeraFilaVacia)->getValue());
        $this->assertSame(Border::BORDER_THIN, $hoja->getStyle('D'.$primeraFilaVacia)->getBorders()->getDiagonal()->getBorderStyle());
        $this->assertSame(Borders::DIAGONAL_DOWN, $hoja->getStyle('D'.$primeraFilaVacia)->getBorders()->getDiagonalDirection());
        $this->assertSame(Border::BORDER_THIN, $hoja->getStyle('D45')->getBorders()->getDiagonal()->getBorderStyle());

        $spreadsheet->disconnectWorksheets();
    }

    public function test_planilla_de_baja_en_lote_centra_marca_en_columna_n_y_resalta_motivo_y_observaciones(): void
    {
        $admin = $this->crearAdmin();
        $categoria = $this->crearCategoria();
        $sufijo = uniqid();

        $itemIds = [];
        for ($i = 1; $i <= 4; $i++) {
            $item = items::withoutEvents(fn (): items => items::create([
                'categoria_id' => $categoria->id,
                'descripcion' => sprintf('Equipo Baja %02d %s', $i, $sufijo),
                'stock_total' => 2,
                'stock_disponible' => 2,
                'estado_id' => estados::NO_APLICA,
            ]));
            $itemIds[] = $item->id;
        }

        $this->actingAs($admin)
            ->post(route('movimientos.store'), [
                'tipo_movimiento' => movimientos::BAJA,
                'item_id' => $itemIds,
                'cantidad' => [1, 1, 1, 1],
                'fecha_movimiento' => '2026-11-16',
                'motivo' => 'Equipos obsoletos',
                'observaciones' => 'Retirados del depósito central',
            ])
            ->assertSessionHas('success', 'Movimiento(s) registrado(s) correctamente.');

        $primerMovimiento = movimientos::whereIn('item_id', $itemIds)
            ->where('tipo_movimiento', movimientos::BAJA)
            ->orderBy('id')
            ->firstOrFail();

        $response = $this->actingAs($admin)
            ->get(route('movimientos.planilla', $primerMovimiento));

        $response->assertOk();

        $spreadsheet = $this->cargarXlsxDesdeContenido($response->streamedContent());
        $hoja = $spreadsheet->getSheet(0);

        for ($fila = 15; $fila <= 18; $fila++) {
            $this->assertSame('X', $hoja->getCell('N'.$fila)->getValue());
            $this->assertSame(Alignment::HORIZONTAL_CENTER, $hoja->getStyle('N'.$fila)->getAlignment()->getHorizontal());
            $this->assertSame(Alignment::HORIZONTAL_LEFT, $hoja->getStyle('D'.$fila)->getAlignment()->getHorizontal());
            $this->assertFalse($hoja->getStyle('D'.$fila)->getFont()->getBold());
            $this->assertSame(Font::UNDERLINE_NONE, $hoja->getStyle('D'.$fila)->getFont()->getUnderline());
        }

        $this->assertSame('Motivo general: Equipos obsoletos', $hoja->getCell('D19')->getValue());
        $this->assertTrue($hoja->getStyle('D19')->getFont()->getBold());
        $this->assertSame(Font::UNDERLINE_SINGLE, $hoja->getStyle('D19')->getFont()->getUnderline());

        $this->assertSame('Obs. general: Retirados del depósito central', $hoja->getCell('D20')->getValue());
        $this->assertTrue($hoja->getStyle('D20')->getFont()->getBold());
        $this->assertSame(Font::UNDERLINE_SINGLE, $hoja->getStyle('D20')->getFont()->getUnderline());

        $spreadsheet->disconnectWorksheets();
    }

    private function cargarXlsxDesdeContenido(string $contenido): Spreadsheet
    {
        $archivoTemporal = tempnam(sys_get_temp_dir(), 'fc11_test_');
        $this->assertNotFalse($archivoTemporal);

        try {
            file_put_contents($archivoTemporal, $contenido);

            return IOFactory::createReader('Xlsx')->load($archivoTemporal);
        } finally {
            if (is_file($archivoTemporal)) {
                unlink($archivoTemporal);
            }
        }
    }

    private function crearAdmin(): User
    {
        return User::withoutEvents(fn (): User => User::factory()->create([
            'rol_id' => rol::ADMIN,
            'estado_user' => 1,
        ]));
    }

    private function crearCategoria(): categorias
    {
        return categorias::withoutEvents(
            fn (): categorias => categorias::create(['nombre' => 'Categoria Planilla Qa '.uniqid()])
        );
    }

    private function crearFuncionario(): funcionarios
    {
        $dependencia = dependencias::withoutEvents(
            fn (): dependencias => dependencias::create(['nombre' => 'Dep Planilla Qa '.uniqid()])
        );

        return funcionarios::withoutEvents(fn (): funcionarios => funcionarios::create([
            'nombre' => 'Funcionario Planilla Qa '.uniqid(),
            'dependencia_id' => $dependencia->id,
            'estado_funcionario' => 1,
        ]))->load('dependencia');
    }
}
