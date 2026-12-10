<?php

namespace Database\Seeders;

use App\Models\CapfParticipante;
use App\Models\Estado;
use App\Models\Municipio;
use Database\Factories\CapfParticipanteFactory;
use Illuminate\Database\Seeder;

class CapfParticipanteSeeder extends Seeder
{
    /**
     * Popula inscritos fictícios do CAPF para testes locais/homologação do fluxo de importação.
     *
     * Uso: php artisan db:seed --class=CapfParticipanteSeeder
     */
    public function run(): void
    {
        $municipios = Municipio::query()
            ->inRandomOrder()
            ->limit(30)
            ->get(['id', 'estado_id']);

        if ($municipios->isEmpty()) {
            $estado = Estado::query()->first() ?? Estado::factory()->create([
                'nome' => 'São Paulo',
                'sigla' => 'SP',
            ]);
            $municipios = collect([
                Municipio::factory()->create([
                    'estado_id' => $estado->id,
                    'nome' => 'São Paulo',
                ]),
            ]);
        }

        $organizacoes = config('engaja.organizacoes');
        $tiposOrg = ! empty($organizacoes) ? $organizacoes : ['Escola da Rede Municipal', 'Outros'];

        $registros = [
            ['nome' => 'Ana Carolina da Silva', 'email' => 'capf.teste01@exemplo.org', 'modalidade' => CapfParticipante::MODALIDADE_INTERATIVA, 'importado' => false, 'org' => 'EMEF Paulo Freire'],
            ['nome' => 'Bruno Henrique de Oliveira', 'email' => 'capf.teste02@exemplo.org', 'modalidade' => CapfParticipante::MODALIDADE_INTERATIVA, 'importado' => false, 'org' => 'Escola Estadual Esperança'],
            ['nome' => 'Camila Ferreira dos Santos', 'email' => 'capf.teste03@exemplo.org', 'modalidade' => CapfParticipante::MODALIDADE_AUTOFORMACAO, 'importado' => false, 'org' => 'Secretaria Municipal de Educação'],
            ['nome' => 'Daniel Augusto Pereira', 'email' => 'capf.teste04@exemplo.org', 'modalidade' => CapfParticipante::MODALIDADE_INTERATIVA, 'importado' => false, 'org' => 'Coletivo EJA Popular'],
            ['nome' => 'Eduarda Lima Costa', 'email' => 'capf.teste05@exemplo.org', 'modalidade' => CapfParticipante::MODALIDADE_AUTOFORMACAO, 'importado' => false, 'org' => 'Biblioteca Comunitária Ler Mais'],
            ['nome' => 'Felipe Rodrigues Almeida', 'email' => 'capf.teste06@exemplo.org', 'modalidade' => CapfParticipante::MODALIDADE_INTERATIVA, 'importado' => false, 'org' => 'Universidade Federal Regional'],
            ['nome' => 'Gabriela Martins Souza', 'email' => 'capf.teste07@exemplo.org', 'modalidade' => CapfParticipante::MODALIDADE_INTERATIVA, 'importado' => false, 'org' => 'EMEF Darcy Ribeiro'],
            ['nome' => 'Henrique Nascimento Rocha', 'email' => 'capf.teste08@exemplo.org', 'modalidade' => CapfParticipante::MODALIDADE_AUTOFORMACAO, 'importado' => false, 'org' => 'Rede de Educadores Populares'],
            ['nome' => 'Isabela Cristina Barbosa', 'email' => 'capf.teste09@exemplo.org', 'modalidade' => CapfParticipante::MODALIDADE_INTERATIVA, 'importado' => false, 'org' => 'Associação Comunitária Novo Horizonte'],
            ['nome' => 'João Pedro Carvalho', 'email' => 'capf.teste10@exemplo.org', 'modalidade' => CapfParticipante::MODALIDADE_AUTOFORMACAO, 'importado' => false, 'org' => 'Escola Municipal Anísio Teixeira'],
            ['nome' => 'Larissa Gomes Teixeira', 'email' => 'capf.teste11@exemplo.org', 'modalidade' => CapfParticipante::MODALIDADE_INTERATIVA, 'importado' => false, 'org' => 'Movimento EJA em Ação'],
            ['nome' => 'Marcelo Vieira Mendes', 'email' => 'capf.teste12@exemplo.org', 'modalidade' => CapfParticipante::MODALIDADE_AUTOFORMACAO, 'importado' => false, 'org' => 'Instituto de Educação Popular'],
            ['nome' => 'Natália Ribeiro Duarte', 'email' => 'capf.teste13@exemplo.org', 'modalidade' => CapfParticipante::MODALIDADE_INTERATIVA, 'importado' => true, 'org' => 'EMEF Cora Coralina'],
            ['nome' => 'Otávio César Monteiro', 'email' => 'capf.teste14@exemplo.org', 'modalidade' => CapfParticipante::MODALIDADE_AUTOFORMACAO, 'importado' => true, 'org' => 'Conselho Municipal de Educação'],
            ['nome' => 'Patrícia Alves Nogueira', 'email' => 'capf.teste15@exemplo.org', 'modalidade' => CapfParticipante::MODALIDADE_INTERATIVA, 'importado' => true, 'org' => 'Escola Estadual Cecília Meireles'],
        ];

        $criados = 0;

        foreach ($registros as $indice => $item) {
            if (CapfParticipante::query()->where('email', $item['email'])->exists()) {
                continue;
            }

            do {
                $cpf = CapfParticipanteFactory::gerarCpfValido();
            } while (CapfParticipante::query()->where('cpf', $cpf)->exists());

            $municipio = $municipios[$indice % $municipios->count()];
            $dataInscricao = now()->subDays(15 - $indice);

            CapfParticipante::create([
                'nome_completo' => $item['nome'],
                'cpf' => $cpf,
                'data_nascimento' => now()->subYears(24 + ($indice * 2))->subMonths($indice + 1)->format('Y-m-d'),
                'email' => $item['email'],
                'whatsapp' => sprintf('119%08d', 81000000 + $indice * 12345),
                'estado_id' => $municipio->estado_id,
                'municipio_id' => $municipio->id,
                'tipo_organizacao' => $tiposOrg[$indice % count($tiposOrg)],
                'organizacao' => $item['org'],
                'modalidade' => $item['modalidade'],
                'aceite_termos' => true,
                'aceite_termos_em' => $dataInscricao,
                'importado' => $item['importado'],
                'importado_em' => $item['importado'] ? now()->subHours(2) : null,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'CapfParticipanteSeeder',
                'created_at' => $dataInscricao,
                'updated_at' => $dataInscricao,
            ]);

            $criados++;
        }

        $this->command?->info("CapfParticipanteSeeder: {$criados} inscrito(s) criado(s) (12 pendentes + 3 já importados no conjunto padrão).");
    }
}
