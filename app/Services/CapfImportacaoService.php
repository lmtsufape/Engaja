<?php

namespace App\Services;

use App\Models\Atividade;
use App\Models\CapfParticipante;
use App\Models\Evento;
use App\Models\Inscricao;
use App\Models\Participante;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CapfImportacaoService
{
    public function __construct(
        private readonly InscricaoImportValidator $validator,
        private readonly ParticipanteImportIdentityResolver $resolver,
    ) {}

    /**
     * Importa inscritos do CAPF para o Engaja (User + Participante) com a tag CAPF
     * e inscreve cada participante em todos os momentos da ação pedagógica selecionada.
     *
     * @param  Collection<int, CapfParticipante>  $inscritosCapf
     * @return array{
     *     participantes_importados: int,
     *     usuarios_criados: int,
     *     usuarios_existentes: int,
     *     momentos_total: int,
     *     inscricoes_criadas: int,
     *     inscricoes_ignoradas: int
     * }
     */
    public function importarParaEvento(Collection $inscritosCapf, Evento $evento, User $responsavel): array
    {
        $pendentes = $inscritosCapf
            ->filter(fn (CapfParticipante $item): bool => ! $item->importado)
            ->values();

        if ($pendentes->isEmpty()) {
            throw ValidationException::withMessages([
                'ids' => 'Nenhum inscrito pendente de importação foi encontrado para a seleção informada.',
            ]);
        }

        $atividades = $evento->atividades()
            ->orderBy('dia')
            ->orderBy('hora_inicio')
            ->get();

        if ($atividades->isEmpty()) {
            throw ValidationException::withMessages([
                'evento_id' => 'A ação pedagógica selecionada não possui momentos cadastrados.',
            ]);
        }

        $rows = $pendentes->values()->map(fn (CapfParticipante $item, int $index): array => [
            'linha_original' => $index + 1,
            'capf_id' => $item->id,
            'nome' => $item->nome_completo,
            'email' => $item->email,
            'cpf' => $item->cpf,
            'telefone' => $item->whatsapp,
            'municipio_id' => $item->municipio_id,
            'tipo_organizacao' => $item->tipo_organizacao,
            'escola_unidade' => $item->organizacao,
            'data_nascimento' => $item->data_nascimento?->format('Y-m-d'),
            'sexo' => null,
            'data_entrada' => $item->created_at?->toDateString(),
        ])->all();

        $validatedRows = $this->validator->validate($rows);
        $tagCapf = (string) config('capf.participante_tag');

        return DB::transaction(function () use ($pendentes, $validatedRows, $evento, $atividades, $responsavel, $tagCapf): array {
            $this->resolver->lock();

            // Revalida dentro da transação para evitar importação duplicada em concorrência.
            $idsElegiveis = CapfParticipante::query()
                ->whereIn('id', $pendentes->pluck('id')->all())
                ->where('importado', false)
                ->lockForUpdate()
                ->pluck('id')
                ->all();

            $elegiveisSet = array_flip($idsElegiveis);
            $rowsElegiveis = array_values(array_filter(
                $validatedRows,
                fn (array $row): bool => isset($elegiveisSet[$row['capf_id']])
            ));

            if ($rowsElegiveis === []) {
                throw ValidationException::withMessages([
                    'ids' => 'Os inscritos selecionados já foram importados anteriormente.',
                ]);
            }

            $this->validator->validateProfiles($rowsElegiveis, $this->resolver);

            $pendentesById = $pendentes->keyBy('id');
            $agora = now();

            $usuariosCriados = 0;
            $usuariosExistentes = 0;
            $inscricoesCriadas = 0;
            $inscricoesIgnoradas = 0;
            $participantesImportados = 0;

            foreach ($rowsElegiveis as $row) {
                $jaExistia = $this->resolver->findUser($row) !== null;
                $participante = $this->resolver->resolve($row);

                if ($jaExistia) {
                    $usuariosExistentes++;
                } else {
                    $usuariosCriados++;
                }

                $dadosParticipante = [
                    'municipio_id' => $row['municipio_id'],
                    'cpf' => $row['cpf'],
                    'telefone' => $row['telefone'],
                    'escola_unidade' => $row['escola_unidade'],
                    'tipo_organizacao' => $row['tipo_organizacao'],
                    'tag' => $tagCapf,
                    'data_nascimento' => $row['data_nascimento'],
                    'data_entrada' => $row['data_entrada'],
                ];

                // Segue a regra de negócio existente: campos vazios não apagam dados cadastrados.
                $participante->fill(array_filter($dadosParticipante, fn ($value): bool => $value !== null && $value !== ''));
                if ($participante->isDirty()) {
                    $participante->save();
                }

                $this->resolver->remember($participante);

                foreach ($atividades as $atividade) {
                    $resultado = $this->inscreverParticipanteNoMomento($evento, $atividade, $participante);
                    if ($resultado === 'adicionado') {
                        $inscricoesCriadas++;
                    } else {
                        $inscricoesIgnoradas++;
                    }
                }

                /** @var CapfParticipante|null $capf */
                $capf = $pendentesById->get($row['capf_id']);
                if ($capf) {
                    $capf->update([
                        'importado' => true,
                        'importado_em' => $agora,
                        'importado_por_user_id' => $responsavel->id,
                        'importado_evento_id' => $evento->id,
                        'participante_id' => $participante->id,
                    ]);
                    $participantesImportados++;
                }
            }

            return [
                'participantes_importados' => $participantesImportados,
                'usuarios_criados' => $usuariosCriados,
                'usuarios_existentes' => $usuariosExistentes,
                'momentos_total' => $atividades->count(),
                'inscricoes_criadas' => $inscricoesCriadas,
                'inscricoes_ignoradas' => $inscricoesIgnoradas,
            ];
        });
    }

    /**
     * Mesma regra de negócio de InscricaoController::inscreverParticipanteNoMomento.
     *
     * @return 'adicionado'|'ignorado'
     */
    private function inscreverParticipanteNoMomento(Evento $evento, Atividade $atividade, Participante $participante): string
    {
        $inscricao = Inscricao::withTrashed()
            ->where('participante_id', $participante->id)
            ->where('atividade_id', $atividade->id)
            ->where('evento_id', $evento->id)
            ->first();

        if ($inscricao && $inscricao->deleted_at === null) {
            return 'ignorado';
        }

        if (! $inscricao) {
            $inscricao = Inscricao::withTrashed()
                ->where('participante_id', $participante->id)
                ->where('evento_id', $evento->id)
                ->whereNull('atividade_id')
                ->first();
        }

        if ($inscricao) {
            $inscricao->fill([
                'evento_id' => $evento->id,
                'atividade_id' => $atividade->id,
                'participante_id' => $participante->id,
                'ouvinte' => false,
            ]);
            $inscricao->deleted_at = null;
            $inscricao->save();
        } else {
            Inscricao::create([
                'evento_id' => $evento->id,
                'atividade_id' => $atividade->id,
                'participante_id' => $participante->id,
                'ouvinte' => false,
            ]);
        }

        return 'adicionado';
    }
}
