@extends('layouts.app')

@section('content')
<div class="mb-4">
  <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
    <div>
      <p class="text-uppercase text-muted small mb-1">Pessoas · CAPF</p>
      <h1 class="h4 fw-bold text-engaja mb-2">Inscritos — Como Alfabetizar com Paulo Freire</h1>
      <p class="text-muted mb-0">
        Cadastros recebidos diretamente pelo formulário incorporado (iframe) na Landing Page do curso.
      </p>
    </div>

    <div class="d-flex flex-wrap gap-2">
      <button
        type="button"
        class="btn btn-success"
        id="btnAbrirImportacaoCapf"
        data-bs-toggle="modal"
        data-bs-target="#capfImportarModal"
        @disabled($totalNaoImportados === 0)
      >
        <i class="bi bi-cloud-arrow-up me-1"></i>
        <span id="btnAbrirImportacaoCapfTexto">Importar para Ação Pedagógica</span>
      </button>
      <a href="{{ $iframeUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary">
        <i class="bi bi-box-arrow-up-right me-1"></i> Abrir formulário
      </a>
      <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#capfIframeModal">
        <i class="bi bi-code-slash me-1"></i> Código do Iframe
      </button>
      <a href="{{ route('capf.inscritos.export', array_merge(request()->query(), ['formato' => 'xlsx'])) }}" class="btn btn-engaja">
        <i class="bi bi-file-earmark-excel me-1"></i> Exportar XLSX
      </a>
      <a href="{{ route('capf.inscritos.export', array_merge(request()->query(), ['formato' => 'csv'])) }}" class="btn btn-outline-dark">
        <i class="bi bi-filetype-csv me-1"></i> Exportar CSV
      </a>
    </div>
  </div>

  @if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <strong>Não foi possível concluir a importação:</strong>
      <ul class="mb-0 mt-1">
        @foreach ($errors->all() as $erro)
          <li>{{ $erro }}</li>
        @endforeach
      </ul>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
    </div>
  @endif

  {{-- Resumo quantitativo --}}
  <div class="row g-3 mb-3">
    <div class="col-md-3 col-6">
      <div class="card shadow-sm h-100 border-0">
        <div class="card-body">
          <div class="text-muted small text-uppercase fw-semibold">Total de inscritos</div>
          <div class="h3 fw-bold text-engaja mb-0 mt-1">{{ number_format($totalFiltrado, 0, ',', '.') }}</div>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card shadow-sm h-100 border-0">
        <div class="card-body">
          <div class="text-muted small text-uppercase fw-semibold">Não importados</div>
          <div class="h3 fw-bold text-warning-emphasis mb-0 mt-1">{{ number_format($totalNaoImportados, 0, ',', '.') }}</div>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card shadow-sm h-100 border-0">
        <div class="card-body">
          <div class="text-muted small text-uppercase fw-semibold">Importados</div>
          <div class="h3 fw-bold text-success mb-0 mt-1">{{ number_format($totalImportados, 0, ',', '.') }}</div>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card shadow-sm h-100 border-0">
        <div class="card-body">
          <div class="text-muted small text-uppercase fw-semibold">Modalidades</div>
          <div class="mt-2 d-flex flex-wrap gap-2">
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
              Interativa: {{ number_format($totalInterativa, 0, ',', '.') }}
            </span>
            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
              Autoformação: {{ number_format($totalAutoformacao, 0, ',', '.') }}
            </span>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Filtros --}}
  <div class="card shadow-sm mb-3">
    <div class="card-body">
      <form method="GET" action="{{ route('capf.inscritos.index') }}" class="row g-3 align-items-end">
        <div class="col-lg-4 col-md-6">
          <label for="filtro_search" class="form-label small fw-semibold">Buscar</label>
          <input
            type="text"
            id="filtro_search"
            name="search"
            value="{{ $filtros['search'] }}"
            class="form-control form-control-sm"
            placeholder="Nome, CPF, e-mail, WhatsApp ou organização"
          >
        </div>

        <div class="col-lg-2 col-md-6">
          <label for="filtro_importado" class="form-label small fw-semibold">Importação</label>
          <select id="filtro_importado" name="importado" class="form-select form-select-sm">
            <option value="" @selected($filtros['importado'] === '')>Todos</option>
            <option value="0" @selected($filtros['importado'] === '0')>Não importados</option>
            <option value="1" @selected($filtros['importado'] === '1')>Apenas importados</option>
          </select>
        </div>

        <div class="col-lg-2 col-md-4">
          <label for="filtro_modalidade" class="form-label small fw-semibold">Modalidade</label>
          <select id="filtro_modalidade" name="modalidade" class="form-select form-select-sm">
            <option value="">Todas</option>
            @foreach ($modalidades as $codigo => $info)
              <option value="{{ $codigo }}" @selected($filtros['modalidade'] === $codigo)>
                {{ $info['label'] }}
              </option>
            @endforeach
          </select>
        </div>

        <div class="col-lg-2 col-md-4">
          <label for="filtro_estado" class="form-label small fw-semibold">Estado</label>
          <select id="filtro_estado" name="estado_id" class="form-select form-select-sm">
            <option value="">Todos</option>
            @foreach ($estados as $estado)
              <option value="{{ $estado->id }}" @selected((string) $filtros['estado_id'] === (string) $estado->id)>
                {{ $estado->nome }} ({{ $estado->sigla }})
              </option>
            @endforeach
          </select>
        </div>

        <div class="col-lg-2 col-md-4">
          <label for="filtro_tipo_org" class="form-label small fw-semibold">Tipo de Organização</label>
          <select id="filtro_tipo_org" name="tipo_organizacao" class="form-select form-select-sm">
            <option value="">Todos</option>
            @foreach ($tiposOrganizacao as $tipo)
              <option value="{{ $tipo }}" @selected($filtros['tipo_organizacao'] === $tipo)>
                {{ $tipo }}
              </option>
            @endforeach
          </select>
        </div>

        <div class="col-lg-2 col-md-4">
          <label for="filtro_de" class="form-label small fw-semibold">Inscrito de</label>
          <input type="date" id="filtro_de" name="de" value="{{ $filtros['de'] }}" class="form-control form-control-sm">
        </div>

        <div class="col-lg-2 col-md-4">
          <label for="filtro_ate" class="form-label small fw-semibold">Até</label>
          <input type="date" id="filtro_ate" name="ate" value="{{ $filtros['ate'] }}" class="form-control form-control-sm">
        </div>

        <div class="col-lg-2 col-md-4">
          <label for="filtro_per_page" class="form-label small fw-semibold">Por página</label>
          <select id="filtro_per_page" name="per_page" class="form-select form-select-sm" onchange="this.form.submit()">
            @foreach ([10, 15, 25, 50, 100] as $qtd)
              <option value="{{ $qtd }}" @selected($perPage === $qtd)>{{ $qtd }} registros</option>
            @endforeach
          </select>
        </div>

        <div class="col-lg-6 col-md-12 d-flex gap-2 justify-content-lg-end">
          <button type="submit" class="btn btn-sm btn-engaja px-3">Filtrar</button>
          <a href="{{ route('capf.inscritos.index') }}" class="btn btn-sm btn-light border">Limpar</a>
        </div>
      </form>
    </div>
  </div>

  {{-- Barra contextual de seleção --}}
  <div id="capfSelectionBar" class="alert alert-light border shadow-sm d-none align-items-center justify-content-between flex-wrap gap-2 py-2 px-3 mb-3">
    <div class="small" id="capfSelectionSummaryText">
      <strong id="capfSelectionCount">0</strong> inscrito(s) selecionado(s) nesta página para importação.
    </div>
    <div class="d-flex gap-2">
      <button type="button" class="btn btn-sm btn-outline-secondary" id="capfClearSelectionBtn">Limpar seleção</button>
      <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#capfImportarModal">
        <i class="bi bi-cloud-arrow-up me-1"></i> <span id="capfBarImportBtnText">Importar selecionados</span>
      </button>
    </div>
  </div>

  @php
      $columns = [
          ['field' => 'importado_badge', 'headerName' => 'Importado', 'minWidth' => 140, 'flex' => 1, 'html' => true],
          ['field' => 'nome_completo', 'headerName' => 'Nome completo', 'minWidth' => 210, 'flex' => 2],
          ['field' => 'cpf', 'headerName' => 'CPF', 'minWidth' => 135, 'flex' => 1],
          ['field' => 'data_nascimento', 'headerName' => 'Nascimento', 'minWidth' => 115, 'flex' => 1],
          ['field' => 'email', 'headerName' => 'E-mail', 'minWidth' => 200, 'flex' => 2],
          ['field' => 'whatsapp', 'headerName' => 'WhatsApp', 'minWidth' => 145, 'flex' => 1],
          ['field' => 'localidade', 'headerName' => 'Cidade / UF', 'minWidth' => 165, 'flex' => 1.5],
          ['field' => 'tipo_organizacao', 'headerName' => 'Tipo de Organização', 'minWidth' => 190, 'flex' => 1.5],
          ['field' => 'organizacao', 'headerName' => 'Organização', 'minWidth' => 180, 'flex' => 1.5],
          ['field' => 'modalidade_badge', 'headerName' => 'Modalidade', 'minWidth' => 165, 'flex' => 1.2, 'html' => true],
          ['field' => 'created_at', 'headerName' => 'Inscrito em', 'minWidth' => 140, 'flex' => 1],
      ];

      $rows = $inscritos->getCollection()->map(function ($inscrito) {
          $municipio = $inscrito->municipio?->nome;
          $sigla = $inscrito->estado?->sigla;
          $localidade = $municipio && $sigla ? "{$municipio} - {$sigla}" : ($municipio ?? $sigla ?? '-');
          $isInterativa = $inscrito->modalidade === \App\Models\CapfParticipante::MODALIDADE_INTERATIVA;
          $badgeClass = $isInterativa ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-secondary-subtle text-secondary border border-secondary-subtle';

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
      })->values();
  @endphp

  <div class="card shadow-sm">
    <div class="card-body p-0">
      <x-data-table
        id="grid-capf-inscritos"
        :columns="$columns"
        :rows="$rows"
        :pagination="false"
        row-selection="multiple"
        row-selectable-field="_selectable"
      />
    </div>
    <div class="card-footer bg-white d-flex flex-wrap align-items-center justify-content-between gap-2 py-3 border-top">
      <div class="text-muted small">
        @if ($inscritos->total() > 0)
          Mostrando <strong>{{ $inscritos->firstItem() }}</strong> a <strong>{{ $inscritos->lastItem() }}</strong>
          de <strong>{{ number_format($inscritos->total(), 0, ',', '.') }}</strong> inscrito(s)
          (página {{ $inscritos->currentPage() }} de {{ $inscritos->lastPage() }})
        @else
          Nenhum inscrito encontrado.
        @endif
      </div>
      @if ($inscritos->hasPages())
        <div class="m-0">
          {{ $inscritos->links() }}
        </div>
      @endif
    </div>
  </div>

  {{-- Ações de seleção em lote abaixo da tabela --}}
  <div class="mt-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div class="d-flex flex-wrap gap-2">
      <button
        type="button"
        class="btn btn-outline-secondary btn-sm"
        id="btnSelectAllPageCapf"
        @disabled($rows->where('_selectable', true)->isEmpty())
      >
        <i class="bi bi-check2-square me-1"></i> Selecionar todos da página
      </button>
      <button
        type="button"
        class="btn btn-outline-primary btn-sm"
        id="btnSelectAllGlobalCapf"
        @disabled($totalNaoImportados === 0)
      >
        <i class="bi bi-check2-all me-1"></i> Selecionar todos (todas as páginas — {{ number_format($totalNaoImportados, 0, ',', '.') }})
      </button>
      <button
        type="button"
        class="btn btn-outline-danger btn-sm d-none"
        id="btnClearSelectionFooterCapf"
      >
        Limpar seleção
      </button>
    </div>

    <button
      type="button"
      class="btn btn-success btn-sm"
      id="btnFooterImportarCapf"
      data-bs-toggle="modal"
      data-bs-target="#capfImportarModal"
      @disabled($totalNaoImportados === 0)
    >
      <i class="bi bi-cloud-arrow-up me-1"></i>
      <span id="btnFooterImportarCapfTexto">Importar para Ação Pedagógica</span>
    </button>
  </div>
</div>

{{-- Modal de Importação para Ação Pedagógica --}}
<div class="modal fade" id="capfImportarModal" tabindex="-1" aria-labelledby="capfImportarModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <form method="POST" action="{{ route('capf.inscritos.importar') }}" id="capfImportarForm" class="modal-content">
      @csrf
      <input type="hidden" name="search" value="{{ $filtros['search'] }}">
      <input type="hidden" name="modalidade" value="{{ $filtros['modalidade'] }}">
      <input type="hidden" name="estado_id" value="{{ $filtros['estado_id'] }}">
      <input type="hidden" name="tipo_organizacao" value="{{ $filtros['tipo_organizacao'] }}">
      <input type="hidden" name="importado" value="{{ $filtros['importado'] }}">
      <input type="hidden" name="de" value="{{ $filtros['de'] }}">
      <input type="hidden" name="ate" value="{{ $filtros['ate'] }}">
      <input type="hidden" name="per_page" value="{{ $perPage }}">
      <div id="capfSelectedIdsInputs"></div>

      <div class="modal-header bg-engaja text-white">
        <h5 class="modal-title" id="capfImportarModalLabel">Importar inscritos do CAPF para o Engaja</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>

      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label fw-semibold">Quais inscritos deseja importar?</label>
          <div class="d-flex flex-column gap-2">
            <label class="border rounded p-3 d-flex align-items-start gap-2 mb-0" id="capfEscopoSelecionadosWrap" style="cursor: pointer;">
              <input
                type="radio"
                name="escopo"
                value="selecionados"
                id="capfEscopoSelecionados"
                class="form-check-input mt-1"
                disabled
              >
              <span>
                <span class="fw-semibold d-block">
                  Apenas os inscritos selecionados (<span id="capfModalSelectedCount">0</span>)
                </span>
                <span class="text-muted small">
                  Marque os checkboxes na tabela para escolher participantes específicos. Registros já importados ficam bloqueados.
                </span>
              </span>
            </label>

            <label class="border rounded p-3 d-flex align-items-start gap-2 mb-0" style="cursor: pointer;">
              <input
                type="radio"
                name="escopo"
                value="todos"
                id="capfEscopoTodos"
                class="form-check-input mt-1"
                @checked($totalNaoImportados > 0)
                @disabled($totalNaoImportados === 0)
              >
              <span>
                <span class="fw-semibold d-block">
                  Todos os não importados do filtro atual ({{ number_format($totalNaoImportados, 0, ',', '.') }})
                </span>
                <span class="text-muted small">
                  Importa todos os registros pendentes que atendem aos filtros ativos na tela (todas as páginas).
                </span>
              </span>
            </label>
          </div>
        </div>

        <div class="mb-3">
          <label for="capfEventoId" class="form-label fw-semibold">
            Ação Pedagógica de destino <span class="text-danger">*</span>
          </label>
          <select id="capfEventoId" name="evento_id" class="form-select" required>
            <option value="">Selecione uma ação pedagógica...</option>
            @foreach ($eventos as $evento)
              @php $semMomentos = (int) $evento->atividades_count === 0; @endphp
              <option
                value="{{ $evento->id }}"
                @selected((string) old('evento_id') === (string) $evento->id)
                @disabled($semMomentos)
              >
                {{ $evento->nome }}
                ({{ $evento->atividades_count }} {{ $evento->atividades_count === 1 ? 'momento' : 'momentos' }}@if($semMomentos) — sem momentos cadastrados @endif)
              </option>
            @endforeach
          </select>
          <div class="form-text">
            Os participantes serão inscritos automaticamente em <strong>todos os momentos</strong> da ação pedagógica selecionada.
          </div>
        </div>

        <div class="alert alert-info small mb-0">
          <ul class="mb-0 ps-3">
            <li>Os usuários e participantes serão criados ou vinculados seguindo a regra de importação do Engaja (sem duplicar cadastros existentes).</li>
            <li>Todos os participantes importados receberão a tag <strong>{{ $tagCapf }}</strong>.</li>
            <li>Os registros não serão excluídos desta tela: eles permanecerão listados com o status <strong>Importado</strong>.</li>
          </ul>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-success" id="capfConfirmarImportacaoBtn" @disabled($totalNaoImportados === 0)>
          <i class="bi bi-cloud-arrow-up me-1"></i> Confirmar importação
        </button>
      </div>
    </form>
  </div>
</div>

{{-- Modal com código pronto para Joomla / SP Page Builder --}}
<div class="modal fade" id="capfIframeModal" tabindex="-1" aria-labelledby="capfIframeModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-engaja text-white">
        <h5 class="modal-title" id="capfIframeModalLabel">Código do Iframe para Joomla / SP Page Builder</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <p class="text-muted small mb-2">
          Cole o trecho HTML abaixo em um módulo <strong>HTML Personalizado</strong> ou bloco <strong>Raw HTML</strong> do SP Page Builder no Joomla. O script ajusta a altura do iframe automaticamente e redireciona a página principal do Joomla para a URL de confirmação da modalidade escolhida ao concluir o cadastro.
        </p>
        @php
            $snippet = <<<HTML
<iframe
  id="capf-inscricao-iframe"
  src="{$iframeUrl}"
  title="Formulário de Inscrição - Como Alfabetizar com Paulo Freire"
  style="width: 100%; max-width: 540px; min-height: 1180px; border: 0; background: transparent; display: block; margin: 0 auto;"
  loading="lazy"
></iframe>
<script>
  window.addEventListener('message', function (event) {
    var iframe = document.getElementById('capf-inscricao-iframe');
    if (!iframe || !event.data) return;
    var expectedOrigin = new URL(iframe.src, window.location.href).origin;
    if (event.origin !== expectedOrigin) return;

    if (event.data.type === 'capf-iframe-resize' && Number(event.data.height) > 0) {
      iframe.style.height = Number(event.data.height) + 'px';
    }

    if (event.data.type === 'capf-iframe-scroll-top') {
      iframe.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    if (event.data.type === 'capf-inscricao-sucesso' && typeof event.data.redirectUrl === 'string' && /^https?:\/\//i.test(event.data.redirectUrl)) {
      window.location.href = event.data.redirectUrl;
    }
  });
</script>
HTML;
        @endphp
        <textarea id="capfIframeSnippet" class="form-control font-monospace small" rows="18" readonly>{{ $snippet }}</textarea>
        <div class="form-text mt-2">
          Em produção, configure <code>CAPF_IFRAME_ALLOWED_ORIGINS</code> no <code>.env</code> com o domínio do Joomla (ex.: <code>https://seusite.org.br</code>) e as chaves do reCAPTCHA v2 (<code>CAPF_RECAPTCHA_SITE_KEY</code> e <code>CAPF_RECAPTCHA_SECRET_KEY</code>).
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fechar</button>
        <button type="button" class="btn btn-engaja" id="copyCapfSnippetBtn">Copiar código</button>
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script>
(() => {
    const gridEl = document.getElementById('grid-capf-inscritos');
    const selectionBar = document.getElementById('capfSelectionBar');
    const selectionSummaryText = document.getElementById('capfSelectionSummaryText');
    const barImportBtnText = document.getElementById('capfBarImportBtnText');
    const clearSelectionBtn = document.getElementById('capfClearSelectionBtn');
    const clearSelectionFooterBtn = document.getElementById('btnClearSelectionFooterCapf');
    const selectAllPageBtn = document.getElementById('btnSelectAllPageCapf');
    const selectAllGlobalBtn = document.getElementById('btnSelectAllGlobalCapf');
    const openBtnText = document.getElementById('btnAbrirImportacaoCapfTexto');
    const footerBtnText = document.getElementById('btnFooterImportarCapfTexto');
    const modalSelectedCount = document.getElementById('capfModalSelectedCount');
    const escopoSelecionados = document.getElementById('capfEscopoSelecionados');
    const escopoTodos = document.getElementById('capfEscopoTodos');
    const selectedIdsContainer = document.getElementById('capfSelectedIdsInputs');
    const importarForm = document.getElementById('capfImportarForm');
    const confirmarBtn = document.getElementById('capfConfirmarImportacaoBtn');

    const totalNaoImportadosGlobal = @json($totalNaoImportados);
    let selectedIds = [];
    let allPagesSelected = false;
    let isProgrammaticSelection = false;

    const getSelectableCountOnPage = () => {
        const api = gridEl?._agGridApi;
        if (!api) return 0;
        let count = 0;
        api.forEachNode((node) => {
            if (node.data?._selectable) count++;
        });
        return count;
    };

    const selectAllSelectableOnPage = () => {
        const api = gridEl?._agGridApi;
        if (!api) return;
        isProgrammaticSelection = true;
        api.forEachNode((node) => {
            if (node.data?._selectable) {
                node.setSelected(true);
            }
        });
        isProgrammaticSelection = false;
        selectedIds = api.getSelectedRows()
            .filter((row) => row && row._selectable)
            .map((row) => row.id);
    };

    const syncSelectionUi = () => {
        const count = selectedIds.length;
        const hasAnySelection = allPagesSelected || count > 0;

        if (modalSelectedCount) modalSelectedCount.textContent = String(count);

        if (selectionBar) {
            selectionBar.classList.toggle('d-none', !hasAnySelection);
            selectionBar.classList.toggle('d-flex', hasAnySelection);
        }

        if (clearSelectionFooterBtn) {
            clearSelectionFooterBtn.classList.toggle('d-none', !hasAnySelection);
        }

        if (selectAllGlobalBtn) {
            selectAllGlobalBtn.classList.toggle('btn-primary', allPagesSelected);
            selectAllGlobalBtn.classList.toggle('btn-outline-primary', !allPagesSelected);
        }

        if (allPagesSelected) {
            if (selectionSummaryText) {
                selectionSummaryText.innerHTML = `Todos os <strong>${totalNaoImportadosGlobal}</strong> inscrito(s) não importado(s) do filtro atual (<strong>todas as páginas</strong>) estão selecionados para importação.`;
            }
            const labelTodos = `Importar todos (${totalNaoImportadosGlobal})`;
            if (openBtnText) openBtnText.textContent = labelTodos;
            if (footerBtnText) footerBtnText.textContent = labelTodos;
            if (barImportBtnText) barImportBtnText.textContent = labelTodos;

            if (escopoSelecionados) escopoSelecionados.disabled = count === 0;
            if (escopoTodos && !escopoTodos.disabled) {
                escopoTodos.checked = true;
            }
        } else {
            if (selectionSummaryText) {
                selectionSummaryText.innerHTML = `<strong>${count}</strong> inscrito(s) selecionado(s) nesta página para importação.`;
            }
            const labelSel = count > 0 ? `Importar selecionados (${count})` : 'Importar para Ação Pedagógica';
            if (openBtnText) openBtnText.textContent = labelSel;
            if (footerBtnText) footerBtnText.textContent = labelSel;
            if (barImportBtnText) barImportBtnText.textContent = count > 0 ? `Importar selecionados (${count})` : 'Importar selecionados';

            if (escopoSelecionados) {
                escopoSelecionados.disabled = count === 0;
                if (count > 0) {
                    escopoSelecionados.checked = true;
                } else if (escopoTodos && !escopoTodos.disabled) {
                    escopoTodos.checked = true;
                }
            }
        }

        if (selectedIdsContainer) {
            selectedIdsContainer.innerHTML = '';
            selectedIds.forEach((id) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = String(id);
                selectedIdsContainer.appendChild(input);
            });
        }
    };

    const clearAllSelections = () => {
        allPagesSelected = false;
        isProgrammaticSelection = true;
        gridEl?._agGridApi?.deselectAll();
        isProgrammaticSelection = false;
        selectedIds = [];
        syncSelectionUi();
    };

    gridEl?.addEventListener('datatable:selection-changed', (event) => {
        const rows = event.detail?.rows || [];
        selectedIds = rows
            .filter((row) => row && row._selectable)
            .map((row) => row.id);

        // Se o usuário desmarcar algum item manualmente enquanto "todas as páginas" estava ativo,
        // volta para seleção explícita dos itens marcados na página.
        if (!isProgrammaticSelection && allPagesSelected && selectedIds.length < getSelectableCountOnPage()) {
            allPagesSelected = false;
        }

        syncSelectionUi();
    });

    selectAllPageBtn?.addEventListener('click', () => {
        allPagesSelected = false;
        selectAllSelectableOnPage();
        syncSelectionUi();
    });

    selectAllGlobalBtn?.addEventListener('click', () => {
        if (totalNaoImportadosGlobal <= 0) return;

        if (allPagesSelected) {
            clearAllSelections();
            return;
        }

        allPagesSelected = true;
        selectAllSelectableOnPage();
        syncSelectionUi();
    });

    clearSelectionBtn?.addEventListener('click', clearAllSelections);
    clearSelectionFooterBtn?.addEventListener('click', clearAllSelections);

    importarForm?.addEventListener('submit', () => {
        if (confirmarBtn) {
            confirmarBtn.disabled = true;
            confirmarBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span> Importando...';
        }
    });

    document.getElementById('copyCapfSnippetBtn')?.addEventListener('click', async function () {
        const textarea = document.getElementById('capfIframeSnippet');
        if (!textarea) return;

        try {
            await navigator.clipboard.writeText(textarea.value);
            this.textContent = 'Copiado!';
            setTimeout(() => { this.textContent = 'Copiar código'; }, 2000);
        } catch {
            textarea.select();
            document.execCommand('copy');
        }
    });

    syncSelectionUi();
})();
</script>
@endpush
@endsection
