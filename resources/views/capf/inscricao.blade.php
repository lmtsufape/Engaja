<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscrição — Como Alfabetizar com Paulo Freire</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    @if ($recaptchaSiteKey)
        <script src="https://www.google.com/recaptcha/api.js?hl=pt-BR" async defer></script>
    @endif
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
        }

        :root {
            --capf-bg-standalone: #e5e7eb;
            --capf-card-bg: #ffffff;
            --capf-text: #1f2937;
            --capf-muted: #6b7280;
            --capf-placeholder: #9ca3af;
            --capf-border: #d1d5db;
            --capf-border-focus: #2563eb;
            --capf-error: #d93829;
            --capf-error-ring: #ea580c;
            --capf-error-bg: #fef2f2;
            --capf-primary: #e61e6e;
            --capf-primary-hover: #c8165d;
            --capf-blue: #1d9bf0;
            --capf-blue-bg: #eef7ff;
            --capf-success: #15803d;
            --capf-success-bg: #f0fdf4;
        }

        html, body {
            margin: 0;
            padding: 0;
            font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif;
            color: var(--capf-text);
            background: transparent;
            -webkit-font-smoothing: antialiased;
        }

        body.is-standalone {
            background: var(--capf-bg-standalone);
            min-height: 100vh;
        }

        .capf-shell {
            width: 100%;
            max-width: 520px;
            margin: 0 auto;
            padding: 12px;
        }

        body.is-standalone .capf-shell {
            padding: 24px 12px;
        }

        .capf-card {
            background: var(--capf-card-bg);
            border-radius: 16px;
            box-shadow: 0 8px 28px rgba(15, 23, 42, 0.08);
            padding: 28px 26px 26px;
        }

        .capf-alert {
            display: none;
            background: var(--capf-error);
            color: #ffffff;
            border-radius: 14px;
            padding: 12px 18px;
            margin-bottom: 18px;
            font-size: 0.92rem;
            font-weight: 500;
            line-height: 1.4;
            text-align: center;
        }

        .capf-alert.is-visible {
            display: block;
        }

        .capf-alert--bottom {
            margin-top: 12px;
            margin-bottom: 10px;
            font-size: 0.84rem;
            padding: 10px 14px;
        }

        .capf-field {
            margin-bottom: 14px;
        }

        .capf-label {
            display: block;
            font-size: 0.84rem;
            font-weight: 700;
            color: #111827;
            margin-bottom: 6px;
        }

        .capf-control-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .capf-icon {
            position: absolute;
            left: 13px;
            width: 17px;
            height: 17px;
            color: #374151;
            pointer-events: none;
            flex-shrink: 0;
        }

        .capf-input,
        .capf-select {
            width: 100%;
            height: 44px;
            padding: 0 14px;
            border: 1.5px solid var(--capf-border);
            border-radius: 10px;
            background: #ffffff;
            color: var(--capf-text);
            font-family: inherit;
            font-size: 0.88rem;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
            appearance: none;
            -webkit-appearance: none;
        }

        .capf-input.has-icon,
        .capf-select.has-icon {
            padding-left: 38px;
        }

        .capf-select {
            padding-right: 36px;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%236b7280' d='M2.2 4.2a.75.75 0 0 1 1.06 0L6 6.94l2.74-2.74a.75.75 0 1 1 1.06 1.06l-3.27 3.27a.75.75 0 0 1-1.06 0L2.2 5.26a.75.75 0 0 1 0-1.06Z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 13px center;
            cursor: pointer;
        }

        .capf-select:disabled {
            background-color: #f9fafb;
            color: var(--capf-placeholder);
            cursor: not-allowed;
        }

        .capf-select.is-placeholder {
            color: var(--capf-placeholder);
        }

        .capf-input::placeholder {
            color: var(--capf-placeholder);
        }

        .capf-input:focus,
        .capf-select:focus {
            outline: none;
            border-color: var(--capf-border-focus);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
        }

        .capf-input.is-invalid,
        .capf-select.is-invalid {
            border-color: var(--capf-error-ring);
            box-shadow: 0 0 0 2px rgba(234, 88, 12, 0.18);
        }

        .capf-helper {
            display: block;
            margin-top: 4px;
            font-size: 0.74rem;
            color: var(--capf-muted);
        }

        .capf-error-msg {
            display: none;
            margin-top: 5px;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--capf-error);
            line-height: 1.35;
        }

        .capf-error-msg.is-visible {
            display: block;
        }

        .capf-section-title {
            font-size: 1rem;
            font-weight: 700;
            color: #111827;
            margin: 18px 0 12px;
        }

        .capf-modalidades {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 16px;
        }

        .capf-modality-card {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 14px 16px;
            border: 1.5px solid var(--capf-border);
            border-radius: 10px;
            background: #ffffff;
            cursor: pointer;
            transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
        }

        .capf-modality-card:hover {
            border-color: #93c5fd;
        }

        .capf-modality-card.is-selected {
            border-color: var(--capf-blue);
            background: var(--capf-blue-bg);
            box-shadow: 0 0 0 1px rgba(29, 155, 240, 0.15);
        }

        .capf-modality-card.is-invalid {
            border-color: var(--capf-error-ring);
        }

        .capf-modality-radio {
            margin-top: 2px;
            width: 17px;
            height: 17px;
            accent-color: var(--capf-blue);
            flex-shrink: 0;
            cursor: pointer;
        }

        .capf-modality-content {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .capf-modality-title {
            font-size: 0.88rem;
            font-weight: 600;
            color: #374151;
            line-height: 1.3;
        }

        .capf-modality-desc {
            font-size: 0.78rem;
            color: var(--capf-muted);
            line-height: 1.4;
        }

        .capf-modality-card.is-selected .capf-modality-title {
            color: #0284c7;
        }

        .capf-modality-card.is-selected .capf-modality-desc {
            color: #0369a1;
        }

        .capf-terms-wrap {
            padding: 8px 10px;
            margin: 6px -10px 14px;
            border-radius: 10px;
            border: 1.5px solid transparent;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .capf-terms-wrap.is-invalid {
            border-color: var(--capf-error-ring);
            background: var(--capf-error-bg);
        }

        .capf-terms-label {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            cursor: pointer;
            font-size: 0.8rem;
            line-height: 1.48;
            color: #374151;
        }

        .capf-terms-checkbox {
            margin-top: 2px;
            width: 17px;
            height: 17px;
            border-radius: 4px;
            accent-color: var(--capf-primary);
            flex-shrink: 0;
            cursor: pointer;
        }

        .capf-terms-label a {
            color: #0284c7;
            text-decoration: none;
            font-weight: 600;
        }

        .capf-terms-label a:hover {
            text-decoration: underline;
        }

        .capf-recaptcha-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin: 14px 0 18px;
            padding: 8px;
            border-radius: 10px;
            border: 1.5px solid transparent;
        }

        .capf-recaptcha-wrap.is-invalid {
            border-color: var(--capf-error-ring);
            background: var(--capf-error-bg);
        }

        .capf-submit {
            width: 100%;
            height: 46px;
            border: none;
            border-radius: 999px;
            background: var(--capf-primary);
            color: #ffffff;
            font-family: inherit;
            font-size: 0.96rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.15s ease, transform 0.1s ease, opacity 0.15s ease;
            margin-top: 4px;
        }

        .capf-submit:hover:not(:disabled) {
            background: var(--capf-primary-hover);
        }

        .capf-submit:active:not(:disabled) {
            transform: scale(0.99);
        }

        .capf-submit:disabled {
            opacity: 0.7;
            cursor: wait;
        }

        .capf-hp {
            position: absolute;
            left: -9999px;
            width: 1px;
            height: 1px;
            overflow: hidden;
        }

        .capf-success {
            display: none;
            text-align: center;
            padding: 12px 4px;
        }

        .capf-success.is-visible {
            display: block;
        }

        .capf-success-icon {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: var(--capf-success-bg);
            color: var(--capf-success);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
            border: 2px solid #bbf7d0;
        }

        .capf-success-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: #111827;
            margin: 0 0 10px;
        }

        .capf-success-desc {
            font-size: 0.9rem;
            line-height: 1.55;
            color: #374151;
            margin: 0 0 18px;
        }

        .capf-success-summary {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 14px 16px;
            text-align: left;
            font-size: 0.84rem;
            color: #374151;
            margin-bottom: 20px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .capf-success-summary strong {
            color: #111827;
        }

        .capf-secondary-btn {
            background: transparent;
            border: 1.5px solid var(--capf-border);
            color: #374151;
            border-radius: 999px;
            padding: 10px 22px;
            font-family: inherit;
            font-size: 0.84rem;
            font-weight: 600;
            cursor: pointer;
            transition: border-color 0.15s ease, color 0.15s ease;
        }

        .capf-secondary-btn:hover {
            border-color: var(--capf-primary);
            color: var(--capf-primary);
        }

        .capf-redirect-notice {
            display: none;
            font-size: 0.82rem;
            color: var(--capf-muted);
            margin: 0 0 14px;
        }

        .capf-redirect-notice.is-visible {
            display: block;
        }

        .capf-continue-btn {
            display: none;
            width: 100%;
            height: 44px;
            line-height: 44px;
            text-align: center;
            text-decoration: none;
            border-radius: 999px;
            background: var(--capf-primary);
            color: #ffffff;
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 10px;
            transition: background-color 0.15s ease;
        }

        .capf-continue-btn.is-visible {
            display: block;
        }

        .capf-continue-btn:hover {
            background: var(--capf-primary-hover);
        }

        @media (max-width: 480px) {
            .capf-card {
                padding: 22px 18px;
            }
        }
    </style>
</head>
<body>
@php
    $sucessoInicial = session('capf_sucesso');
    $primeiraMensagemErro = $errors->first();
    $modalidadeSelecionada = old('modalidade', 'interativa');
@endphp

<div class="capf-shell" id="capfShell">
    <div class="capf-card">
        <div
            id="capfAlert"
            class="capf-alert {{ $primeiraMensagemErro ? 'is-visible' : '' }}"
            role="alert"
            aria-live="assertive"
        >{{ $primeiraMensagemErro }}</div>

        <form
            id="capfForm"
            method="POST"
            action="{{ route('capf.inscricao.store', [], false) }}"
            novalidate
            @if ($sucessoInicial) style="display: none;" @endif
        >
            <input type="hidden" name="_capf_token" id="_capf_token" value="{{ $formToken }}">

            <div class="capf-hp" aria-hidden="true">
                <label for="website">Não preencha este campo</label>
                <input type="text" name="website" id="website" value="" tabindex="-1" autocomplete="off">
            </div>

            {{-- Nome completo --}}
            <div class="capf-field">
                <label for="nome_completo" class="capf-label">Nome completo</label>
                <div class="capf-control-wrap">
                    <svg class="capf-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 21a8 8 0 0 0-16 0"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                    <input
                        type="text"
                        id="nome_completo"
                        name="nome_completo"
                        class="capf-input has-icon @error('nome_completo') is-invalid @enderror"
                        value="{{ old('nome_completo') }}"
                        placeholder="Digite seu nome"
                        autocomplete="name"
                        maxlength="255"
                        required
                    >
                </div>
                <span class="capf-helper">Obrigatório</span>
                <span class="capf-error-msg @error('nome_completo') is-visible @enderror" data-error-for="nome_completo">@error('nome_completo'){{ $message }}@enderror</span>
            </div>

            {{-- CPF --}}
            <div class="capf-field">
                <label for="cpf" class="capf-label">CPF</label>
                <div class="capf-control-wrap">
                    <input
                        type="text"
                        id="cpf"
                        name="cpf"
                        class="capf-input @error('cpf') is-invalid @enderror"
                        value="{{ old('cpf') }}"
                        placeholder="Digite seu CPF"
                        inputmode="numeric"
                        autocomplete="off"
                        maxlength="14"
                        required
                    >
                </div>
                <span class="capf-helper">Obrigatório</span>
                <span class="capf-error-msg @error('cpf') is-visible @enderror" data-error-for="cpf">@error('cpf'){{ $message }}@enderror</span>
            </div>

            {{-- Data de Nascimento --}}
            <div class="capf-field">
                <label for="data_nascimento" class="capf-label">Data de Nascimento</label>
                <div class="capf-control-wrap">
                    <svg class="capf-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                        <line x1="16" y1="2" x2="16" y2="6"/>
                        <line x1="8" y1="2" x2="8" y2="6"/>
                        <line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                    <input
                        type="text"
                        id="data_nascimento"
                        name="data_nascimento"
                        class="capf-input has-icon @error('data_nascimento') is-invalid @enderror"
                        value="{{ old('data_nascimento') }}"
                        placeholder="dd/mm/aaaa"
                        inputmode="numeric"
                        autocomplete="bday"
                        maxlength="10"
                        required
                    >
                </div>
                <span class="capf-helper">Obrigatório</span>
                <span class="capf-error-msg @error('data_nascimento') is-visible @enderror" data-error-for="data_nascimento">@error('data_nascimento'){{ $message }}@enderror</span>
            </div>

            {{-- E-mail --}}
            <div class="capf-field">
                <label for="email" class="capf-label">E-mail</label>
                <div class="capf-control-wrap">
                    <svg class="capf-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="2" y="4" width="20" height="16" rx="2"/>
                        <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
                    </svg>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="capf-input has-icon @error('email') is-invalid @enderror"
                        value="{{ old('email') }}"
                        placeholder="Digite seu E-mail"
                        autocomplete="email"
                        maxlength="255"
                        required
                    >
                </div>
                <span class="capf-helper">Obrigatório</span>
                <span class="capf-error-msg @error('email') is-visible @enderror" data-error-for="email">@error('email'){{ $message }}@enderror</span>
            </div>

            {{-- WhatsApp --}}
            <div class="capf-field">
                <label for="whatsapp" class="capf-label">WhatsApp</label>
                <div class="capf-control-wrap">
                    <svg class="capf-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="5" y="2" width="14" height="20" rx="2" ry="2"/>
                        <line x1="12" y1="18" x2="12.01" y2="18"/>
                    </svg>
                    <input
                        type="tel"
                        id="whatsapp"
                        name="whatsapp"
                        class="capf-input has-icon @error('whatsapp') is-invalid @enderror"
                        value="{{ old('whatsapp') }}"
                        placeholder="Digite seu número do WhatsApp"
                        inputmode="tel"
                        autocomplete="tel"
                        maxlength="15"
                        required
                    >
                </div>
                <span class="capf-helper">Obrigatório</span>
                <span class="capf-error-msg @error('whatsapp') is-visible @enderror" data-error-for="whatsapp">@error('whatsapp'){{ $message }}@enderror</span>
            </div>

            {{-- Estado --}}
            <div class="capf-field">
                <label for="estado_id" class="capf-label">Estado</label>
                <div class="capf-control-wrap">
                    <svg class="capf-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/>
                        <path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/>
                        <path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/>
                        <path d="M10 6h4"/>
                        <path d="M10 10h4"/>
                        <path d="M10 14h4"/>
                        <path d="M10 18h4"/>
                    </svg>
                    <select
                        id="estado_id"
                        name="estado_id"
                        class="capf-select has-icon {{ old('estado_id') ? '' : 'is-placeholder' }} @error('estado_id') is-invalid @enderror"
                        required
                    >
                        <option value="">Selecione o Estado...</option>
                        @foreach ($estados as $estado)
                            <option value="{{ $estado->id }}" @selected((string) old('estado_id') === (string) $estado->id)>
                                {{ $estado->nome }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <span class="capf-helper">Obrigatório</span>
                <span class="capf-error-msg @error('estado_id') is-visible @enderror" data-error-for="estado_id">@error('estado_id'){{ $message }}@enderror</span>
            </div>

            {{-- Cidade --}}
            <div class="capf-field">
                <label for="municipio_id" class="capf-label">Cidade</label>
                <div class="capf-control-wrap">
                    <svg class="capf-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/>
                        <path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/>
                        <path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/>
                        <path d="M10 6h4"/>
                        <path d="M10 10h4"/>
                        <path d="M10 14h4"/>
                        <path d="M10 18h4"/>
                    </svg>
                    <select
                        id="municipio_id"
                        name="municipio_id"
                        class="capf-select has-icon {{ old('municipio_id') ? '' : 'is-placeholder' }} @error('municipio_id') is-invalid @enderror"
                        data-selected="{{ old('municipio_id') }}"
                        @disabled(! old('estado_id'))
                        required
                    >
                        <option value="">Selecione o Município...</option>
                        @foreach ($municipiosSelecionados as $municipio)
                            <option value="{{ $municipio->id }}" @selected((string) old('municipio_id') === (string) $municipio->id)>
                                {{ $municipio->nome }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <span class="capf-helper">Obrigatório</span>
                <span class="capf-error-msg @error('municipio_id') is-visible @enderror" data-error-for="municipio_id">@error('municipio_id'){{ $message }}@enderror</span>
            </div>

            {{-- Tipo de Organização --}}
            <div class="capf-field">
                <label for="tipo_organizacao" class="capf-label">Tipo de Organização</label>
                <div class="capf-control-wrap">
                    <select
                        id="tipo_organizacao"
                        name="tipo_organizacao"
                        class="capf-select {{ old('tipo_organizacao') ? '' : 'is-placeholder' }} @error('tipo_organizacao') is-invalid @enderror"
                        required
                    >
                        <option value="">Escolha o tipo de organização</option>
                        @foreach ($tiposOrganizacao as $tipo)
                            <option value="{{ $tipo }}" @selected(old('tipo_organizacao') === $tipo)>
                                {{ $tipo }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <span class="capf-helper">Obrigatório</span>
                <span class="capf-error-msg @error('tipo_organizacao') is-visible @enderror" data-error-for="tipo_organizacao">@error('tipo_organizacao'){{ $message }}@enderror</span>
            </div>

            {{-- Organização --}}
            <div class="capf-field">
                <label for="organizacao" class="capf-label">Organização</label>
                <div class="capf-control-wrap">
                    <input
                        type="text"
                        id="organizacao"
                        name="organizacao"
                        class="capf-input @error('organizacao') is-invalid @enderror"
                        value="{{ old('organizacao') }}"
                        placeholder="Digite o nome da organização"
                        maxlength="255"
                        required
                    >
                </div>
                <span class="capf-helper">Obrigatório</span>
                <span class="capf-error-msg @error('organizacao') is-visible @enderror" data-error-for="organizacao">@error('organizacao'){{ $message }}@enderror</span>
            </div>

            {{-- Modalidade do Curso --}}
            <div class="capf-section-title">Modalidade do Curso</div>
            <div class="capf-modalidades" id="modalidadesGroup">
                @foreach ($modalidades as $codigo => $info)
                    @php $selecionada = $modalidadeSelecionada === $codigo; @endphp
                    <label class="capf-modality-card {{ $selecionada ? 'is-selected' : '' }} @error('modalidade') is-invalid @enderror" data-modality-card>
                        <input
                            type="radio"
                            name="modalidade"
                            value="{{ $codigo }}"
                            class="capf-modality-radio"
                            @checked($selecionada)
                            required
                        >
                        <span class="capf-modality-content">
                            <span class="capf-modality-title">{{ $info['label'] }}</span>
                            <span class="capf-modality-desc">{{ $info['descricao'] }}</span>
                        </span>
                    </label>
                @endforeach
                <span class="capf-error-msg @error('modalidade') is-visible @enderror" data-error-for="modalidade">@error('modalidade'){{ $message }}@enderror</span>
            </div>

            {{-- Aceite dos termos --}}
            <div class="capf-terms-wrap @error('aceite_termos') is-invalid @enderror" id="termsWrap">
                <label class="capf-terms-label" for="aceite_termos">
                    <input
                        type="checkbox"
                        id="aceite_termos"
                        name="aceite_termos"
                        value="1"
                        class="capf-terms-checkbox"
                        @checked(old('aceite_termos'))
                        required
                    >
                    <span>
                        Declaro que li e concordo com os
                        @if ($termosUrl && $termosUrl !== '#')
                            <a href="{{ $termosUrl }}" target="_blank" rel="noopener noreferrer">termos de uso</a>
                        @else
                            <a href="#termos-de-uso" onclick="event.preventDefault();">termos de uso</a>
                        @endif
                        (curso 100% gratuito) e confirmo minha intenção de participar do curso realizado pelo Instituto Paulo Freire em parceria com a Petrobras.
                    </span>
                </label>
                <span class="capf-error-msg @error('aceite_termos') is-visible @enderror" data-error-for="aceite_termos">@error('aceite_termos'){{ $message }}@enderror</span>
            </div>

            {{-- Google reCAPTCHA v2 --}}
            @if ($recaptchaSiteKey)
                <div class="capf-recaptcha-wrap @error('g-recaptcha-response') is-invalid @enderror" id="recaptchaWrap" tabindex="-1">
                    <div class="g-recaptcha" data-sitekey="{{ $recaptchaSiteKey }}"></div>
                    <span class="capf-error-msg @error('g-recaptcha-response') is-visible @enderror" data-error-for="g-recaptcha-response">@error('g-recaptcha-response'){{ $message }}@enderror</span>
                </div>
            @endif

            <div
                id="capfAlertBottom"
                class="capf-alert capf-alert--bottom {{ $primeiraMensagemErro ? 'is-visible' : '' }}"
                role="alert"
                aria-live="assertive"
            >{{ $primeiraMensagemErro }}</div>

            <button type="submit" class="capf-submit" id="capfSubmitBtn">
                Quero me inscrever
            </button>
        </form>

        {{-- Tela de confirmação --}}
        <div
            id="capfSuccess"
            class="capf-success {{ $sucessoInicial ? 'is-visible' : '' }}"
            role="status"
            aria-live="polite"
        >
            <div class="capf-success-icon" aria-hidden="true">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"/>
                </svg>
            </div>
            <h2 class="capf-success-title" id="capfSuccessTitle">
                {{ $sucessoInicial['titulo'] ?? $mensagemConfirmacao['titulo'] }}
            </h2>
            <p class="capf-success-desc" id="capfSuccessDesc">
                {{ $sucessoInicial['descricao'] ?? $mensagemConfirmacao['descricao'] }}
            </p>
            <div class="capf-success-summary">
                <div><strong>Participante:</strong> <span id="capfSummaryNome">{{ $sucessoInicial['nome_completo'] ?? '' }}</span></div>
                <div><strong>E-mail:</strong> <span id="capfSummaryEmail">{{ $sucessoInicial['email'] ?? '' }}</span></div>
                <div><strong>Modalidade:</strong> <span id="capfSummaryModalidade">{{ $sucessoInicial['modalidade_label'] ?? '' }}</span></div>
            </div>
            @php $redirectUrlInicial = $sucessoInicial['redirect_url'] ?? ''; @endphp
            <p class="capf-redirect-notice {{ $redirectUrlInicial ? 'is-visible' : '' }}" id="capfRedirectNotice">
                Redirecionando para a página de confirmação...
            </p>
            <a
                href="{{ $redirectUrlInicial ?: '#' }}"
                target="_top"
                rel="noopener noreferrer"
                class="capf-continue-btn {{ $redirectUrlInicial ? 'is-visible' : '' }}"
                id="capfContinueLink"
            >
                Ir para a página de confirmação
            </a>
            <button type="button" class="capf-secondary-btn" id="capfNewRegistrationBtn">
                Realizar nova inscrição
            </button>
        </div>
    </div>
</div>

<script>
(() => {
    if (window.self === window.top) {
        document.body.classList.add('is-standalone');
    }

    const shell = document.getElementById('capfShell');
    const form = document.getElementById('capfForm');
    const alertBox = document.getElementById('capfAlert');
    const alertBottomBox = document.getElementById('capfAlertBottom');
    const submitBtn = document.getElementById('capfSubmitBtn');
    const successBox = document.getElementById('capfSuccess');
    const newRegBtn = document.getElementById('capfNewRegistrationBtn');

    const nomeInput = document.getElementById('nome_completo');
    const cpfInput = document.getElementById('cpf');
    const dataNascInput = document.getElementById('data_nascimento');
    const emailInput = document.getElementById('email');
    const whatsappInput = document.getElementById('whatsapp');
    const estadoSelect = document.getElementById('estado_id');
    const municipioSelect = document.getElementById('municipio_id');
    const tipoOrgSelect = document.getElementById('tipo_organizacao');
    const orgInput = document.getElementById('organizacao');
    const termosCheckbox = document.getElementById('aceite_termos');
    const termsWrap = document.getElementById('termsWrap');
    const recaptchaWrap = document.getElementById('recaptchaWrap');
    const tokenInput = document.getElementById('_capf_token');

    const municipiosUrlTemplate = @json(route('capf.inscricao.municipios', ['estado' => '__ESTADO__'], false));
    const recaptchaEnabled = @json((bool) $recaptchaSiteKey);

    const particulasMinusculas = new Set(['da', 'das', 'de', 'do', 'dos', 'e']);

    const notifyHeight = () => {
        if (window.parent && window.parent !== window) {
            const height = Math.ceil(shell.getBoundingClientRect().height) + 16;
            window.parent.postMessage({ type: 'capf-iframe-resize', height }, '*');
        }
    };

    if (typeof ResizeObserver !== 'undefined') {
        new ResizeObserver(notifyHeight).observe(shell);
    }
    window.addEventListener('load', notifyHeight);
    notifyHeight();

    const formatarNome = (valor) => {
        const limpo = valor.replace(/\s+/g, ' ').trim();
        if (!limpo) return '';

        return limpo
            .toLocaleLowerCase('pt-BR')
            .split(' ')
            .map((palavra, indice) => {
                if (indice > 0 && particulasMinusculas.has(palavra)) {
                    return palavra;
                }
                return palavra.charAt(0).toLocaleUpperCase('pt-BR') + palavra.slice(1);
            })
            .join(' ');
    };

    const mascararCpf = (valor) => {
        const d = valor.replace(/\D/g, '').slice(0, 11);
        if (d.length <= 3) return d;
        if (d.length <= 6) return `${d.slice(0, 3)}.${d.slice(3)}`;
        if (d.length <= 9) return `${d.slice(0, 3)}.${d.slice(3, 6)}.${d.slice(6)}`;
        return `${d.slice(0, 3)}.${d.slice(3, 6)}.${d.slice(6, 9)}-${d.slice(9)}`;
    };

    const mascararData = (valor) => {
        const d = valor.replace(/\D/g, '').slice(0, 8);
        if (d.length <= 2) return d;
        if (d.length <= 4) return `${d.slice(0, 2)}/${d.slice(2)}`;
        return `${d.slice(0, 2)}/${d.slice(2, 4)}/${d.slice(4)}`;
    };

    const mascararWhatsapp = (valor) => {
        const d = valor.replace(/\D/g, '').slice(0, 11);
        if (d.length === 0) return '';
        if (d.length <= 2) return `(${d}`;
        if (d.length <= 6) return `(${d.slice(0, 2)}) ${d.slice(2)}`;
        if (d.length <= 10) return `(${d.slice(0, 2)}) ${d.slice(2, 6)}-${d.slice(6)}`;
        return `(${d.slice(0, 2)}) ${d.slice(2, 7)}-${d.slice(7)}`;
    };

    const validarCpf = (valor) => {
        const d = valor.replace(/\D/g, '');
        if (d.length !== 11 || /^(\d)\1{10}$/.test(d)) return false;

        for (let t = 9; t < 11; t++) {
            let soma = 0;
            for (let c = 0; c < t; c++) {
                soma += parseInt(d[c], 10) * ((t + 1) - c);
            }
            const digito = ((10 * soma) % 11) % 10;
            if (parseInt(d[t], 10) !== digito) return false;
        }
        return true;
    };

    const validarDataNascimento = (valor) => {
        const match = valor.trim().match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
        if (!match) return false;
        const dia = parseInt(match[1], 10);
        const mes = parseInt(match[2], 10);
        const ano = parseInt(match[3], 10);
        if (ano < 1900 || mes < 1 || mes > 12 || dia < 1 || dia > 31) return false;

        const data = new Date(ano, mes - 1, dia);
        if (data.getFullYear() !== ano || data.getMonth() !== mes - 1 || data.getDate() !== dia) {
            return false;
        }

        const hoje = new Date();
        hoje.setHours(23, 59, 59, 999);
        return data <= hoje;
    };

    const validarEmail = (valor) => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(valor.trim());

    const possuiNomeESobrenome = (valor) => {
        const partes = valor
            .replace(/\s+/g, ' ')
            .trim()
            .split(' ')
            .filter((p) => /\p{L}/u.test(p));
        return partes.length >= 2;
    };

    const updateSelectPlaceholder = (selectEl) => {
        if (!selectEl) return;
        selectEl.classList.toggle('is-placeholder', !selectEl.value);
    };

    const updateModalityCards = () => {
        document.querySelectorAll('[data-modality-card]').forEach((card) => {
            const radio = card.querySelector('input[type="radio"]');
            card.classList.toggle('is-selected', Boolean(radio && radio.checked));
        });
    };

    const fieldFocusMap = {
        nome_completo: nomeInput,
        cpf: cpfInput,
        data_nascimento: dataNascInput,
        email: emailInput,
        whatsapp: whatsappInput,
        estado_id: estadoSelect,
        municipio_id: municipioSelect,
        tipo_organizacao: tipoOrgSelect,
        organizacao: orgInput,
        modalidade: document.querySelector('input[name="modalidade"]'),
        aceite_termos: termosCheckbox,
        'g-recaptcha-response': recaptchaWrap,
    };

    const fieldOrder = [
        'nome_completo',
        'cpf',
        'data_nascimento',
        'email',
        'whatsapp',
        'estado_id',
        'municipio_id',
        'tipo_organizacao',
        'organizacao',
        'modalidade',
        'aceite_termos',
        'g-recaptcha-response',
        '_capf_token',
    ];

    const clearFieldError = (fieldName) => {
        const msgEl = document.querySelector(`[data-error-for="${fieldName}"]`);
        if (msgEl) {
            msgEl.textContent = '';
            msgEl.classList.remove('is-visible');
        }

        if (fieldName === 'aceite_termos') {
            termsWrap?.classList.remove('is-invalid');
        } else if (fieldName === 'g-recaptcha-response') {
            recaptchaWrap?.classList.remove('is-invalid');
        } else if (fieldName === 'modalidade') {
            document.querySelectorAll('[data-modality-card]').forEach((c) => c.classList.remove('is-invalid'));
        } else {
            fieldFocusMap[fieldName]?.classList.remove('is-invalid');
        }
    };

    const clearAllErrors = () => {
        alertBox.textContent = '';
        alertBox.classList.remove('is-visible');
        if (alertBottomBox) {
            alertBottomBox.textContent = '';
            alertBottomBox.classList.remove('is-visible');
        }
        fieldOrder.forEach(clearFieldError);
    };

    const applyErrors = (errors) => {
        clearAllErrors();

        let firstField = null;
        let firstMessage = null;

        for (const field of fieldOrder) {
            if (errors[field] && errors[field].length > 0) {
                const message = Array.isArray(errors[field]) ? errors[field][0] : errors[field];

                if (!firstField) {
                    firstField = field;
                    firstMessage = message;
                }

                const msgEl = document.querySelector(`[data-error-for="${field}"]`);
                if (msgEl) {
                    msgEl.textContent = message;
                    msgEl.classList.add('is-visible');
                }

                if (field === 'aceite_termos') {
                    termsWrap?.classList.add('is-invalid');
                } else if (field === 'g-recaptcha-response') {
                    recaptchaWrap?.classList.add('is-invalid');
                } else if (field === 'modalidade') {
                    document.querySelectorAll('[data-modality-card]').forEach((c) => c.classList.add('is-invalid'));
                } else {
                    fieldFocusMap[field]?.classList.add('is-invalid');
                }
            }
        }

        if (!firstMessage) {
            const fallback = Object.values(errors).flat()[0];
            if (fallback) firstMessage = fallback;
        }

        if (firstMessage) {
            alertBox.textContent = firstMessage;
            alertBox.classList.add('is-visible');
            if (alertBottomBox) {
                alertBottomBox.textContent = firstMessage;
                alertBottomBox.classList.add('is-visible');
            }
        }

        if (firstField && fieldFocusMap[firstField]) {
            const target = fieldFocusMap[firstField];
            if (typeof target.focus === 'function') {
                target.focus({ preventScroll: true });
            }
            target.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } else if (firstMessage) {
            alertBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        if (window.parent && window.parent !== window) {
            window.parent.postMessage({ type: 'capf-iframe-scroll-top' }, '*');
        }

        notifyHeight();
    };

    const validateClientSide = () => {
        const errors = {};

        const nome = formatarNome(nomeInput.value);
        if (!nome || !possuiNomeESobrenome(nome)) {
            errors.nome_completo = ['Por favor, digite seu nome e sobrenome completo.'];
        }

        if (!validarCpf(cpfInput.value)) {
            errors.cpf = ['Informe um CPF válido.'];
        }

        const dataVal = dataNascInput.value.trim();
        if (!dataVal) {
            errors.data_nascimento = ['Informe sua data de nascimento.'];
        } else if (!validarDataNascimento(dataVal)) {
            errors.data_nascimento = ['Informe uma data de nascimento válida no formato dd/mm/aaaa.'];
        }

        if (!emailInput.value.trim() || !validarEmail(emailInput.value)) {
            errors.email = ['Informe um endereço de e-mail válido.'];
        }

        const whatsDigits = whatsappInput.value.replace(/\D/g, '');
        if (!whatsDigits) {
            errors.whatsapp = ['Informe seu número de WhatsApp com DDD.'];
        } else if (whatsDigits.length < 10 || whatsDigits.length > 11) {
            errors.whatsapp = ['O número de WhatsApp está incompleto. Informe DDD e número válido.'];
        }

        if (!estadoSelect.value) {
            errors.estado_id = ['Selecione o Estado.'];
        }

        if (!municipioSelect.value) {
            errors.municipio_id = ['Selecione a Cidade.'];
        }

        if (!tipoOrgSelect.value) {
            errors.tipo_organizacao = ['Selecione o Tipo de Organização.'];
        }

        if (!orgInput.value.trim()) {
            errors.organizacao = ['Informe o nome da Organização.'];
        }

        const modalidade = form.querySelector('input[name="modalidade"]:checked');
        if (!modalidade) {
            errors.modalidade = ['Selecione a Modalidade do Curso.'];
        }

        if (!termosCheckbox.checked) {
            errors.aceite_termos = ['É necessário declarar que leu e concorda com os termos de uso para prosseguir.'];
        }

        if (recaptchaEnabled && typeof window.grecaptcha !== 'undefined') {
            if (!window.grecaptcha.getResponse()) {
                errors['g-recaptcha-response'] = ['Por favor, confirme que você não é um robô.'];
            }
        }

        return errors;
    };

    // Máscaras e formatação em tempo real
    nomeInput.addEventListener('blur', () => {
        if (nomeInput.value.trim()) {
            nomeInput.value = formatarNome(nomeInput.value);
        }
    });
    nomeInput.addEventListener('input', () => clearFieldError('nome_completo'));

    cpfInput.addEventListener('input', () => {
        cpfInput.value = mascararCpf(cpfInput.value);
        clearFieldError('cpf');
    });

    dataNascInput.addEventListener('input', () => {
        dataNascInput.value = mascararData(dataNascInput.value);
        clearFieldError('data_nascimento');
    });

    emailInput.addEventListener('input', () => clearFieldError('email'));

    whatsappInput.addEventListener('input', () => {
        whatsappInput.value = mascararWhatsapp(whatsappInput.value);
        clearFieldError('whatsapp');
    });

    tipoOrgSelect.addEventListener('change', () => {
        updateSelectPlaceholder(tipoOrgSelect);
        clearFieldError('tipo_organizacao');
    });

    orgInput.addEventListener('input', () => clearFieldError('organizacao'));

    document.querySelectorAll('input[name="modalidade"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            updateModalityCards();
            clearFieldError('modalidade');
        });
    });

    termosCheckbox.addEventListener('change', () => clearFieldError('aceite_termos'));

    const carregarMunicipios = async (estadoId, selectedId = '') => {
        municipioSelect.innerHTML = '';

        if (!estadoId) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = 'Selecione o Município...';
            municipioSelect.appendChild(opt);
            municipioSelect.disabled = true;
            updateSelectPlaceholder(municipioSelect);
            return;
        }

        const loadingOpt = document.createElement('option');
        loadingOpt.value = '';
        loadingOpt.textContent = 'Carregando municípios...';
        municipioSelect.appendChild(loadingOpt);
        municipioSelect.disabled = true;
        updateSelectPlaceholder(municipioSelect);

        try {
            const url = municipiosUrlTemplate.replace('__ESTADO__', encodeURIComponent(estadoId));
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Falha ao carregar municípios');

            const lista = await response.json();
            municipioSelect.innerHTML = '';

            const placeholderOpt = document.createElement('option');
            placeholderOpt.value = '';
            placeholderOpt.textContent = 'Selecione o Município...';
            municipioSelect.appendChild(placeholderOpt);

            lista.forEach((mun) => {
                const opt = document.createElement('option');
                opt.value = String(mun.id);
                opt.textContent = mun.nome;
                if (selectedId && String(mun.id) === String(selectedId)) {
                    opt.selected = true;
                }
                municipioSelect.appendChild(opt);
            });

            municipioSelect.disabled = false;
            updateSelectPlaceholder(municipioSelect);
        } catch {
            municipioSelect.innerHTML = '';
            const errorOpt = document.createElement('option');
            errorOpt.value = '';
            errorOpt.textContent = 'Não foi possível carregar os municípios';
            municipioSelect.appendChild(errorOpt);
            municipioSelect.disabled = false;
            updateSelectPlaceholder(municipioSelect);
        }
    };

    estadoSelect.addEventListener('change', () => {
        updateSelectPlaceholder(estadoSelect);
        clearFieldError('estado_id');
        clearFieldError('municipio_id');
        carregarMunicipios(estadoSelect.value);
    });

    municipioSelect.addEventListener('change', () => {
        updateSelectPlaceholder(municipioSelect);
        clearFieldError('municipio_id');
    });

    // Inicializar máscaras caso exista old() após fallback server-side
    if (cpfInput.value) cpfInput.value = mascararCpf(cpfInput.value);
    if (whatsappInput.value) whatsappInput.value = mascararWhatsapp(whatsappInput.value);
    if (dataNascInput.value) dataNascInput.value = mascararData(dataNascInput.value);
    updateSelectPlaceholder(estadoSelect);
    updateSelectPlaceholder(municipioSelect);
    updateSelectPlaceholder(tipoOrgSelect);
    updateModalityCards();

    // Se houver erro retornado via fallback server-side, foca o campo correto
    @if ($errors->any())
        (() => {
            const serverErrors = @json($errors->toArray());
            applyErrors(serverErrors);
        })();
    @endif

    let redirecting = false;
    let redirectFallbackTimer = null;

    window.addEventListener('pagehide', () => {
        clearTimeout(redirectFallbackTimer);
    });

    // Envio assíncrono (funciona em iframe cross-origin sem dependência de cookie de sessão)
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        redirecting = false;
        clearTimeout(redirectFallbackTimer);

        try {
            if (nomeInput.value.trim()) {
                nomeInput.value = formatarNome(nomeInput.value);
            }

            const clientErrors = validateClientSide();
            if (Object.keys(clientErrors).length > 0) {
                applyErrors(clientErrors);
                return;
            }

            clearAllErrors();
            submitBtn.disabled = true;
            submitBtn.textContent = 'Enviando inscrição...';

            const formData = new FormData(form);
            if (recaptchaEnabled && typeof window.grecaptcha !== 'undefined') {
                formData.set('g-recaptcha-response', window.grecaptcha.getResponse());
            }

            const response = await fetch(form.getAttribute('action'), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: formData,
            });

            const payload = await response.json().catch(() => ({}));

            if (response.status === 422 && payload.errors) {
                if (recaptchaEnabled && typeof window.grecaptcha !== 'undefined') {
                    window.grecaptcha.reset();
                }
                applyErrors(payload.errors);
                return;
            }

            if (response.status === 429) {
                applyErrors({
                    _capf_token: ['Muitas tentativas em sequência. Aguarde um minuto e tente novamente.'],
                });
                return;
            }

            if (!response.ok) {
                applyErrors({
                    _capf_token: [payload.message || 'Não foi possível concluir sua inscrição. Tente novamente em instantes.'],
                });
                return;
            }

            if (payload.novo_token && tokenInput) {
                tokenInput.value = payload.novo_token;
            }

            const conf = payload.confirmacao || {};
            const redirectUrl = payload.redirect_url || conf.redirect_url || '';
            const redirectNotice = document.getElementById('capfRedirectNotice');
            const continueLink = document.getElementById('capfContinueLink');

            const isValidHttpUrl = (valor) => {
                if (!valor || typeof valor !== 'string') return false;
                try {
                    const parsed = new URL(valor);
                    return parsed.protocol === 'http:' || parsed.protocol === 'https:';
                } catch {
                    return false;
                }
            };

            const showSuccessFallback = (hasValidUrl, url) => {
                if (hasValidUrl) {
                    if (redirectNotice) {
                        redirectNotice.textContent = 'Não foi possível redirecionar automaticamente. Use o botão abaixo para abrir a página de confirmação.';
                        redirectNotice.classList.add('is-visible');
                    }
                    if (continueLink) {
                        continueLink.href = url;
                        continueLink.classList.add('is-visible');
                    }
                } else {
                    redirectNotice?.classList.remove('is-visible');
                    continueLink?.classList.remove('is-visible');
                }

                form.style.display = 'none';
                successBox.classList.add('is-visible');
                successBox.scrollIntoView({ behavior: 'smooth', block: 'start' });
                if (window.parent && window.parent !== window) {
                    window.parent.postMessage({ type: 'capf-iframe-scroll-top' }, '*');
                }
                notifyHeight();
            };

            document.getElementById('capfSuccessTitle').textContent = conf.titulo || @json($mensagemConfirmacao['titulo']);
            document.getElementById('capfSuccessDesc').textContent = conf.descricao || @json($mensagemConfirmacao['descricao']);
            document.getElementById('capfSummaryNome').textContent = conf.nome_completo || nomeInput.value;
            document.getElementById('capfSummaryEmail').textContent = conf.email || emailInput.value;
            document.getElementById('capfSummaryModalidade').textContent = conf.modalidade_label || '';

            if (!isValidHttpUrl(redirectUrl)) {
                showSuccessFallback(false, '');
                return;
            }

            redirecting = true;
            submitBtn.disabled = true;
            submitBtn.textContent = 'Redirecionando...';

            clearTimeout(redirectFallbackTimer);
            redirectFallbackTimer = setTimeout(() => {
                redirecting = false;
                submitBtn.disabled = false;
                submitBtn.textContent = 'Quero me inscrever';
                showSuccessFallback(true, redirectUrl);
            }, 10000);

            if (window.parent && window.parent !== window) {
                window.parent.postMessage({
                    type: 'capf-inscricao-sucesso',
                    modalidade: conf.modalidade || '',
                    redirectUrl,
                }, '*');

                setTimeout(() => {
                    try {
                        window.top.location.href = redirectUrl;
                    } catch {
                        // Se o navegador bloquear top navigation e o parent não escutar postMessage,
                        // o fallback de 10 segundos exibirá a tela de confirmação com botão target="_top".
                    }
                }, 250);
            } else {
                try {
                    window.location.assign(redirectUrl);
                } catch {
                    clearTimeout(redirectFallbackTimer);
                    redirecting = false;
                    showSuccessFallback(true, redirectUrl);
                }
            }
        } catch {
            clearTimeout(redirectFallbackTimer);
            redirecting = false;
            applyErrors({
                _capf_token: ['Erro de conexão ao enviar o formulário. Verifique sua internet e tente novamente.'],
            });
        } finally {
            if (!redirecting) {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Quero me inscrever';
            }
        }
    });

    newRegBtn?.addEventListener('click', () => {
        clearTimeout(redirectFallbackTimer);
        redirecting = false;
        form.reset();
        const interativa = form.querySelector('input[name="modalidade"][value="interativa"]');
        if (interativa) interativa.checked = true;
        updateModalityCards();
        carregarMunicipios('');
        updateSelectPlaceholder(estadoSelect);
        updateSelectPlaceholder(tipoOrgSelect);
        clearAllErrors();
        if (recaptchaEnabled && typeof window.grecaptcha !== 'undefined') {
            window.grecaptcha.reset();
        }
        successBox.classList.remove('is-visible');
        form.style.display = '';
        notifyHeight();
    });
})();
</script>
</body>
</html>
