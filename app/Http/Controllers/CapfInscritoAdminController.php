<?php

namespace App\Http\Controllers;

use App\Exports\CapfParticipantesExport;
use App\Models\CapfParticipante;
use App\Models\Estado;
use App\Models\Evento;
use App\Services\CapfImportacaoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Normalizer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CapfInscritoAdminController extends Controller
{
    private const ACCENT_FROM = 'ÁÀÂÃÄÅáàâãäåÉÈÊËéèêëÍÌÎÏíìîïÓÒÔÕÖóòôõöÚÙÛÜúùûüÇçÑñÝŸýÿ';

    private const ACCENT_TO = 'aaaaaaaaaaaaeeeeeeeeiiiiiiiioooooooooouuuuuuuuccnnyyyy';

    public function index(Request $request): View|JsonResponse
    {
        $filtros = $this->extrairFiltros($request);
        $baseQuery = $this->buildFilteredQuery($filtros);

        $totalFiltrado = (clone $baseQuery)->count();
        $totalImportados = (clone $baseQuery)->where('importado', true)->count();
        $totalNaoImportados = (clone $baseQuery)->where('importado', false)->count();
        $totalInterativa = (clone $baseQuery)
            ->where('modalidade', CapfParticipante::MODALIDADE_INTERATIVA)
            ->count();
        $totalAutoformacao = (clone $baseQuery)
            ->where('modalidade', CapfParticipante::MODALIDADE_AUTOFORMACAO)
            ->count();

        $perPage = (int) $request->query('per_page', 15);
        if (! in_array($perPage, [10, 15, 25, 50, 100], true)) {
            $perPage = 15;
        }

        $queryFiltrosAtivos = array_filter($filtros, static fn (string $valor): bool => $valor !== '');
        $queryPaginacao = $queryFiltrosAtivos;
        if ($perPage !== 15) {
            $queryPaginacao['per_page'] = $perPage;
        }

        $inscritos = $baseQuery
            ->with(['estado:id,nome,sigla', 'municipio:id,nome', 'importadoEvento:id,nome'])
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withPath(route('capf.inscritos.index'))
            ->appends($queryPaginacao);

        $rows = $inscritos
            ->getCollection()
            ->map(fn (CapfParticipante $inscrito): array => $this->formatarLinhaTabela($inscrito))
            ->values();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'rows' => $rows,
                'filtros' => $filtros,
                'per_page' => $perPage,
                'totais' => [
                    'filtrado' => $totalFiltrado,
                    'importados' => $totalImportados,
                    'nao_importados' => $totalNaoImportados,
                    'interativa' => $totalInterativa,
                    'autoformacao' => $totalAutoformacao,
                ],
                'paginacao' => [
                    'total' => $inscritos->total(),
                    'first_item' => $inscritos->firstItem(),
                    'last_item' => $inscritos->lastItem(),
                    'current_page' => $inscritos->currentPage(),
                    'last_page' => $inscritos->lastPage(),
                    'has_pages' => $inscritos->hasPages(),
                    'links_html' => $inscritos->hasPages() ? $inscritos->links()->toHtml() : '',
                ],
                'export_urls' => [
                    'xlsx' => route('capf.inscritos.export', array_merge($queryFiltrosAtivos, ['formato' => 'xlsx'])),
                    'csv' => route('capf.inscritos.export', array_merge($queryFiltrosAtivos, ['formato' => 'csv'])),
                ],
            ]);
        }

        $estados = Estado::query()
            ->orderBy('nome')
            ->get(['id', 'nome', 'sigla']);

        $eventos = Evento::query()
            ->withCount('atividades')
            ->orderByDesc('data_inicio')
            ->orderBy('nome')
            ->get(['id', 'nome', 'data_inicio']);

        return view('capf.inscritos.index', [
            'inscritos' => $inscritos,
            'rows' => $rows,
            'perPage' => $perPage,
            'filtros' => $filtros,
            'queryFiltrosAtivos' => $queryFiltrosAtivos,
            'estados' => $estados,
            'eventos' => $eventos,
            'tiposOrganizacao' => config('engaja.organizacoes'),
            'modalidades' => config('capf.modalidades'),
            'tagCapf' => config('capf.participante_tag'),
            'totalFiltrado' => $totalFiltrado,
            'totalImportados' => $totalImportados,
            'totalNaoImportados' => $totalNaoImportados,
            'totalInterativa' => $totalInterativa,
            'totalAutoformacao' => $totalAutoformacao,
            'iframeUrl' => route('capf.inscricao.create'),
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $filtros = $this->extrairFiltros($request);
        $formato = strtolower((string) $request->query('formato', 'xlsx'));
        $isCsv = $formato === 'csv';

        $extensao = $isCsv ? 'csv' : 'xlsx';
        $writerType = $isCsv ? ExcelWriter::CSV : ExcelWriter::XLSX;
        $arquivo = 'capf_inscritos_'.now()->format('Ymd_His').'.'.$extensao;

        return Excel::download(
            new CapfParticipantesExport($this->buildFilteredQuery($filtros)),
            $arquivo,
            $writerType
        );
    }

    public function importar(Request $request, CapfImportacaoService $importacaoService): RedirectResponse
    {
        $validated = $request->validate([
            'evento_id' => [
                'required',
                'integer',
                Rule::exists('eventos', 'id')->whereNull('deleted_at'),
            ],
            'escopo' => ['required', 'string', Rule::in(['selecionados', 'todos'])],
            'ids' => ['required_if:escopo,selecionados', 'array'],
            'ids.*' => ['integer', 'exists:capf_participantes,id'],
        ], [
            'evento_id.required' => 'Selecione a ação pedagógica de destino.',
            'evento_id.exists' => 'A ação pedagógica selecionada não foi encontrada.',
            'escopo.required' => 'Escolha se deseja importar os selecionados ou todos os pendentes.',
            'escopo.in' => 'Escopo de importação inválido.',
            'ids.required_if' => 'Selecione ao menos um inscrito não importado na tabela.',
        ]);

        $evento = Evento::query()->findOrFail((int) $validated['evento_id']);
        $filtros = $this->extrairFiltros($request);

        if ($validated['escopo'] === 'selecionados') {
            $ids = array_values(array_unique(array_map('intval', $validated['ids'] ?? [])));

            $registros = CapfParticipante::query()
                ->whereIn('id', $ids)
                ->where('importado', false)
                ->orderBy('id')
                ->get();
        } else {
            $registros = $this->buildFilteredQuery($filtros)
                ->where('importado', false)
                ->orderBy('id')
                ->get();
        }

        $stats = $importacaoService->importarParaEvento($registros, $evento, $request->user());

        $mensagem = sprintf(
            'Importação concluída para "%s": %d inscrito(s) importado(s) (%d usuário(s) novo(s), %d existente(s)), %d inscrição(ões) adicionada(s) em %d momento(s).',
            $evento->nome,
            $stats['participantes_importados'],
            $stats['usuarios_criados'],
            $stats['usuarios_existentes'],
            $stats['inscricoes_criadas'],
            $stats['momentos_total'],
        );

        if ($stats['inscricoes_ignoradas'] > 0) {
            $mensagem .= sprintf(' %d inscrição(ões) já existente(s) foram mantidas.', $stats['inscricoes_ignoradas']);
        }

        $queryFiltros = array_filter($filtros, fn (string $valor): bool => $valor !== '');
        $perPage = (int) $request->input('per_page', 0);
        if (in_array($perPage, [10, 15, 25, 50, 100], true)) {
            $queryFiltros['per_page'] = $perPage;
        }

        return redirect()
            ->route('capf.inscritos.index', $queryFiltros)
            ->with('success', $mensagem);
    }

    /**
     * @return array{
     *     search: string,
     *     modalidade: string,
     *     estado_id: string,
     *     tipo_organizacao: string,
     *     importado: string,
     *     de: string,
     *     ate: string
     * }
     */
    private function extrairFiltros(Request $request): array
    {
        $importado = trim((string) $request->input('importado', ''));
        if (! in_array($importado, ['', '0', '1'], true)) {
            $importado = '';
        }

        $estadoId = trim((string) $request->input('estado_id', ''));
        if ($estadoId !== '' && ! ctype_digit($estadoId)) {
            $estadoId = '';
        }

        return [
            'search' => trim((string) $request->input('search', '')),
            'modalidade' => trim((string) $request->input('modalidade', '')),
            'estado_id' => $estadoId,
            'tipo_organizacao' => trim((string) $request->input('tipo_organizacao', '')),
            'importado' => $importado,
            'de' => $this->sanitizarData((string) $request->input('de', '')),
            'ate' => $this->sanitizarData((string) $request->input('ate', '')),
        ];
    }

    /**
     * @param  array{
     *     search: string,
     *     modalidade: string,
     *     estado_id: string,
     *     tipo_organizacao: string,
     *     importado: string,
     *     de: string,
     *     ate: string
     * }  $filtros
     * @return Builder<CapfParticipante>
     */
    private function buildFilteredQuery(array $filtros): Builder
    {
        return CapfParticipante::query()
            ->when($filtros['search'] !== '', function (Builder $query) use ($filtros): void {
                $termoNormalizado = $this->normalizarTextoBusca($filtros['search']);
                $tokens = array_values(array_filter(
                    preg_split('/\s+/u', $termoNormalizado) ?: [],
                    static fn (string $token): bool => $token !== ''
                ));
                $digitos = preg_replace('/\D+/', '', $filtros['search']) ?? '';
                $temLetras = preg_match('/\p{L}/u', $filtros['search']) === 1;
                $isPgsql = $query->getConnection()->getDriverName() === 'pgsql';

                $expressaoNormalizada = static function (string $coluna) use ($isPgsql): string {
                    if ($isPgsql) {
                        return sprintf(
                            "LOWER(translate(COALESCE(%s, ''), '%s', '%s'))",
                            $coluna,
                            self::ACCENT_FROM,
                            self::ACCENT_TO
                        );
                    }

                    return sprintf("LOWER(COALESCE(%s, ''))", $coluna);
                };

                $query->where(function (Builder $sub) use ($termoNormalizado, $tokens, $digitos, $temLetras, $expressaoNormalizada): void {
                    if ($tokens !== []) {
                        $sub->where(function (Builder $nomeQuery) use ($tokens, $expressaoNormalizada): void {
                            foreach ($tokens as $token) {
                                $nomeQuery->whereRaw(
                                    $expressaoNormalizada('nome_completo')." LIKE ? ESCAPE '\\'",
                                    ['%'.$this->escaparLike($token).'%']
                                );
                            }
                        })
                            ->orWhere(function (Builder $orgQuery) use ($tokens, $expressaoNormalizada): void {
                                foreach ($tokens as $token) {
                                    $orgQuery->whereRaw(
                                        $expressaoNormalizada('organizacao')." LIKE ? ESCAPE '\\'",
                                        ['%'.$this->escaparLike($token).'%']
                                    );
                                }
                            })
                            ->orWhereRaw(
                                $expressaoNormalizada('email')." LIKE ? ESCAPE '\\'",
                                ['%'.$this->escaparLike($termoNormalizado).'%']
                            );
                    }

                    if ($digitos !== '' && ! $temLetras) {
                        $method = $tokens !== [] ? 'orWhere' : 'where';
                        $sub->{$method}(function (Builder $digitsQuery) use ($digitos): void {
                            $likeDigitos = '%'.$this->escaparLike($digitos).'%';
                            $digitsQuery->where('cpf', 'like', $likeDigitos)
                                ->orWhere('whatsapp', 'like', $likeDigitos);
                        });
                    }
                });
            })
            ->when(
                $filtros['modalidade'] !== '',
                fn (Builder $query) => $query->where('modalidade', $filtros['modalidade'])
            )
            ->when(
                $filtros['estado_id'] !== '' && ctype_digit($filtros['estado_id']),
                fn (Builder $query) => $query->where('estado_id', (int) $filtros['estado_id'])
            )
            ->when(
                $filtros['tipo_organizacao'] !== '',
                fn (Builder $query) => $query->where('tipo_organizacao', $filtros['tipo_organizacao'])
            )
            ->when(
                $filtros['importado'] !== '',
                fn (Builder $query) => $query->where('importado', $filtros['importado'] === '1')
            )
            ->when(
                $filtros['de'] !== '',
                fn (Builder $query) => $query->whereDate('created_at', '>=', $filtros['de'])
            )
            ->when(
                $filtros['ate'] !== '',
                fn (Builder $query) => $query->whereDate('created_at', '<=', $filtros['ate'])
            );
    }

    /**
     * @return array<string, mixed>
     */
    private function formatarLinhaTabela(CapfParticipante $inscrito): array
    {
        $municipio = $inscrito->municipio?->nome;
        $sigla = $inscrito->estado?->sigla;
        $localidade = $municipio && $sigla ? "{$municipio} - {$sigla}" : ($municipio ?? $sigla ?? '-');
        $isInterativa = $inscrito->modalidade === CapfParticipante::MODALIDADE_INTERATIVA;
        $badgeClass = $isInterativa
            ? 'bg-primary-subtle text-primary border border-primary-subtle'
            : 'bg-secondary-subtle text-secondary border border-secondary-subtle';

        if ($inscrito->importado) {
            $detalhes = collect([
                $inscrito->importado_em ? 'Importado em '.$inscrito->importado_em->format('d/m/Y H:i') : null,
                $inscrito->importadoEvento?->nome ? 'Ação: '.$inscrito->importadoEvento->nome : null,
            ])->filter()->implode(' · ');

            $importadoHtml = '<span class="badge bg-success-subtle text-success border border-success-subtle" title="'.e($detalhes).'">Importado</span>';
        } else {
            $importadoHtml = '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Não importado</span>';
        }

        return [
            'id' => $inscrito->id,
            '_selectable' => ! $inscrito->importado,
            'importado_badge' => $importadoHtml,
            'nome_completo' => $inscrito->nome_completo,
            'cpf' => $inscrito->cpf_formatado,
            'data_nascimento' => $inscrito->data_nascimento_formatada,
            'email' => $inscrito->email,
            'whatsapp' => $inscrito->whatsapp_formatado,
            'localidade' => $localidade,
            'tipo_organizacao' => $inscrito->tipo_organizacao,
            'organizacao' => $inscrito->organizacao,
            'modalidade_badge' => '<span class="badge '.$badgeClass.'">'.e($inscrito->modalidade_label).'</span>',
            'created_at' => $inscrito->created_at?->format('d/m/Y H:i') ?? '-',
        ];
    }

    private function sanitizarData(string $valor): string
    {
        $valor = trim($valor);
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $valor, $match)) {
            return '';
        }

        return checkdate((int) $match[2], (int) $match[3], (int) $match[1]) ? $valor : '';
    }

    private function normalizarTextoBusca(string $valor): string
    {
        $valor = trim($valor);
        if ($valor === '') {
            return '';
        }

        if (class_exists(Normalizer::class)) {
            $normalizado = Normalizer::normalize($valor, Normalizer::FORM_C);
            if ($normalizado !== false) {
                $valor = $normalizado;
            }
        }

        $valor = mb_strtolower($valor, 'UTF-8');
        $valor = strtr($valor, [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c',
            'ñ' => 'n',
            'ý' => 'y', 'ÿ' => 'y',
        ]);

        return trim((string) preg_replace('/\s+/u', ' ', $valor));
    }

    private function escaparLike(string $valor): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $valor);
    }
}
