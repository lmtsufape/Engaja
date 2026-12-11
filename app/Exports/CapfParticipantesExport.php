<?php

namespace App\Exports;

use App\Models\CapfParticipante;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class CapfParticipantesExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    /**
     * @param  Builder<CapfParticipante>  $query
     */
    public function __construct(
        private readonly Builder $query,
    ) {}

    /**
     * @return Builder<CapfParticipante>
     */
    public function query(): Builder
    {
        return (clone $this->query)
            ->with(['estado:id,nome,sigla', 'municipio:id,nome', 'importadoEvento:id,nome'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'Nome completo',
            'CPF',
            'Data de nascimento',
            'E-mail',
            'WhatsApp',
            'Estado',
            'UF',
            'Cidade',
            'Tipo de organização',
            'Organização',
            'Modalidade',
            'Aceite dos termos',
            'Importado',
            'Importado em',
            'Ação pedagógica',
            'Data da inscrição',
        ];
    }

    /**
     * @param  CapfParticipante  $participante
     * @return array<int, string>
     */
    public function map($participante): array
    {
        return [
            $participante->nome_completo,
            $participante->cpf_formatado,
            $participante->data_nascimento?->format('d/m/Y') ?? '',
            $participante->email,
            $participante->whatsapp_formatado,
            $participante->estado?->nome ?? '',
            $participante->estado?->sigla ?? '',
            $participante->municipio?->nome ?? '',
            $participante->tipo_organizacao,
            $participante->organizacao,
            $participante->modalidade_label,
            $participante->aceite_termos ? 'Sim' : 'Não',
            $participante->importado ? 'Sim' : 'Não',
            $participante->importado_em?->format('d/m/Y H:i') ?? '',
            $participante->importadoEvento?->nome ?? '',
            $participante->created_at?->format('d/m/Y H:i') ?? '',
        ];
    }
}
