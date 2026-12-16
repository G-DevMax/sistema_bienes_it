<?php

namespace Database\Seeders;

use App\Models\funcionarios;
use Illuminate\Database\Seeder;

class FuncionariosSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $funcionario = new funcionarios;
        $funcionario->nombre = 'Carlitos Bierdemann';
        $funcionario->cedula = '1000001';
        $funcionario->cedula = "1000001";
        $funcionario->dependencia_id = 1;
        $funcionario->save();

        $funcionario = new funcionarios;
        $funcionario->nombre = 'Juan Perez';
        $funcionario->cedula = '1000002';
        $funcionario->cedula = "1000002";
        $funcionario->dependencia_id = 2;
        $funcionario->save();

        $funcionario = new funcionarios;
        $funcionario->nombre = 'Nacho Bogarin';
        $funcionario->cedula = '1000003';
        $funcionario->cedula = "1000003";
        $funcionario->dependencia_id = 3;
        $funcionario->save();
    }
}
