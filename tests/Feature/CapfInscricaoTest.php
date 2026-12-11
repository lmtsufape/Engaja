<?php

namespace Tests\Feature;

use App\Models\Atividade;
use App\Models\CapfParticipante;
use App\Models\Estado;
use App\Models\Evento;
use App\Models\Inscricao;
use App\Models\Municipio;
use App\Models\Participante;
use App\Models\User;
use App\Services\CapfInscricaoService;
use Database\Factories\CapfParticipanteFactory;
use Database\Seeders\CapfParticipanteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CapfInscricaoTest extends TestCase
{
    use RefreshDatabase;

    private Estado $estado;

    private Municipio $municipio;

    private CapfInscricaoService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(CapfInscricaoService::class);
        $this->estado = Estado::factory()->create(['nome' => 'São Paulo', 'sigla' => 'SP']);
        $this->municipio = Municipio::factory()->create([
            'estado_id' => $this->estado->id,
            'nome' => 'Campinas',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payloadValido(array $overrides = []): array
    {
        return array_merge([
            '_capf_token' => $this->service->gerarTokenFormulario(),
            'nome_completo' => 'MARIA DA SILVA SANTOS',
            'cpf' => CapfParticipanteFactory::gerarCpfValido(),
            'data_nascimento' => '15/05/1990',
            'email' => 'Maria.Silva@Example.COM',
            'whatsapp' => '(11) 98765-4321',
            'estado_id' => $this->estado->id,
            'municipio_id' => $this->municipio->id,
            'tipo_organizacao' => 'Escola da Rede Municipal',
            'organizacao' => 'EMEF Paulo Freire',
            'modalidade' => CapfParticipante::MODALIDADE_INTERATIVA,
            'aceite_termos' => '1',
            'website' => '',
        ], $overrides);
    }

    public function test_formulario_publico_carrega_com_headers_de_iframe_e_campos_obrigatorios(): void
    {
        config(['capf.iframe_allowed_origins' => []]);

        $response = $this->get(route('capf.inscricao.create'));

        $response->assertOk()
            ->assertHeader('Content-Security-Policy', 'frame-ancestors *')
            ->assertHeaderMissing('X-Frame-Options')
            ->assertSee('Nome completo')
            ->assertSee('Data de Nascimento')
            ->assertSee('Modalidade Interativa')
            ->assertSee('Modalidade Autoformação')
            ->assertSee('Quero me inscrever');
    }

    public function test_header_csp_respeita_origens_permitidas_configuradas(): void
    {
        config(['capf.iframe_allowed_origins' => ['https://lp.paulofreire.org', 'https://paulofreire.org']]);

        $this->get(route('capf.inscricao.create'))
            ->assertOk()
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'self' https://lp.paulofreire.org https://paulofreire.org");
    }

    public function test_endpoint_municipios_retorna_apenas_cidades_do_estado(): void
    {
        $outroEstado = Estado::factory()->create(['nome' => 'Bahia', 'sigla' => 'BA']);
        Municipio::factory()->create(['estado_id' => $outroEstado->id, 'nome' => 'Salvador']);
        Municipio::factory()->create(['estado_id' => $this->estado->id, 'nome' => 'Araçatuba']);

        $response = $this->getJson(route('capf.inscricao.municipios', $this->estado));

        $response->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.nome', 'Araçatuba')
            ->assertJsonPath('1.nome', 'Campinas');
    }

    public function test_inscricao_valida_salva_na_tabela_capf_e_padroniza_dados(): void
    {
        $cpf = CapfParticipanteFactory::gerarCpfValido();
        $cpfComMascara = substr($cpf, 0, 3).'.'.substr($cpf, 3, 3).'.'.substr($cpf, 6, 3).'-'.substr($cpf, 9, 2);

        $response = $this->postJson(route('capf.inscricao.store'), $this->payloadValido([
            'nome_completo' => '  MARIA   DA   SILVA   DE   SOUZA  ',
            'cpf' => $cpfComMascara,
            'data_nascimento' => '15/05/1990',
            'email' => 'MARIA@EXEMPLO.ORG',
            'whatsapp' => '(11) 98765-4321',
        ]));

        $response->assertCreated()
            ->assertJsonPath('confirmacao.titulo', config('capf.mensagem_confirmacao.titulo'))
            ->assertJsonPath('confirmacao.nome_completo', 'Maria da Silva de Souza')
            ->assertJsonPath('confirmacao.email', 'maria@exemplo.org')
            ->assertJsonPath('confirmacao.modalidade', CapfParticipante::MODALIDADE_INTERATIVA)
            ->assertJsonPath('confirmacao.modalidade_label', 'Modalidade Interativa')
            ->assertJsonPath('redirect_url', 'https://www.alfaejabrasil.org.br/confirmacao-inscricao-interativa');

        $this->assertDatabaseHas('capf_participantes', [
            'nome_completo' => 'Maria da Silva de Souza',
            'cpf' => $cpf,
            'data_nascimento' => '1990-05-15',
            'email' => 'maria@exemplo.org',
            'whatsapp' => '11987654321',
            'estado_id' => $this->estado->id,
            'municipio_id' => $this->municipio->id,
            'tipo_organizacao' => 'Escola da Rede Municipal',
            'organizacao' => 'EMEF Paulo Freire',
            'modalidade' => CapfParticipante::MODALIDADE_INTERATIVA,
            'aceite_termos' => true,
        ]);

        $this->assertDatabaseCount('participantes', 0);
    }

    public function test_retorna_url_de_redirecionamento_especifica_para_modalidade_autoformacao(): void
    {
        $response = $this->postJson(route('capf.inscricao.store'), $this->payloadValido([
            'modalidade' => CapfParticipante::MODALIDADE_AUTOFORMACAO,
        ]));

        $response->assertCreated()
            ->assertJsonPath('confirmacao.modalidade', CapfParticipante::MODALIDADE_AUTOFORMACAO)
            ->assertJsonPath('confirmacao.modalidade_label', 'Modalidade Autoformação')
            ->assertJsonPath('redirect_url', 'https://www.alfaejabrasil.org.br/confirmacao-inscricao-autoformacao');
    }

    public function test_resolve_urls_dinamicamente_a_partir_da_primeira_origem_em_capf_iframe_allowed_origins(): void
    {
        config([
            'capf.iframe_allowed_origins' => ['https://homolog.alfaejabrasil.org.br/', 'https://alfaejabrasil.org.br'],
            'capf.termos_url' => '{CAPF_IFRAME_ALLOWED_ORIGINS}/termos-de-uso',
            'capf.modalidades.interativa.redirect_url' => '{CAPF_IFRAME_ALLOWED_ORIGINS}/confirmacao-inscricao-interativa',
            'capf.modalidades.autoformacao.redirect_url' => '/confirmacao-inscricao-autoformacao',
        ]);

        $this->get(route('capf.inscricao.create'))
            ->assertOk()
            ->assertSee('https://homolog.alfaejabrasil.org.br/termos-de-uso', false);

        $this->postJson(route('capf.inscricao.store'), $this->payloadValido([
            'modalidade' => CapfParticipante::MODALIDADE_INTERATIVA,
        ]))
            ->assertCreated()
            ->assertJsonPath('redirect_url', 'https://homolog.alfaejabrasil.org.br/confirmacao-inscricao-interativa');

        $this->postJson(route('capf.inscricao.store'), $this->payloadValido([
            'modalidade' => CapfParticipante::MODALIDADE_AUTOFORMACAO,
            'email' => 'outro@exemplo.org',
        ]))
            ->assertCreated()
            ->assertJsonPath('redirect_url', 'https://homolog.alfaejabrasil.org.br/confirmacao-inscricao-autoformacao');
    }

    public function test_aceita_data_nascimento_formato_dd_mm_aa(): void
    {
        $response = $this->postJson(route('capf.inscricao.store'), $this->payloadValido([
            'data_nascimento' => '09/11/85',
        ]));

        $response->assertCreated();

        $this->assertDatabaseHas('capf_participantes', [
            'data_nascimento' => '1985-11-09',
        ]);
    }

    public function test_mensagens_de_validacao_seguem_melhorias_da_equipe_ead(): void
    {
        $response = $this->postJson(route('capf.inscricao.store'), $this->payloadValido([
            'nome_completo' => 'Teste',
            'cpf' => '123.456.789-10',
            'data_nascimento' => '31/02/1995',
            'whatsapp' => '(21) 46758-9',
            'estado_id' => '',
            'municipio_id' => '',
            'aceite_termos' => '',
        ]));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'nome_completo' => 'Por favor, digite seu nome e sobrenome completo.',
                'cpf' => 'Informe um CPF válido.',
                'data_nascimento' => 'Informe uma data de nascimento válida no formato dd/mm/aaaa.',
                'whatsapp' => 'O número de WhatsApp está incompleto. Informe DDD e número válido.',
                'estado_id' => 'Selecione o Estado.',
                'municipio_id' => 'Selecione a Cidade.',
                'aceite_termos' => 'É necessário declarar que leu e concorda com os termos de uso para prosseguir.',
            ]);
    }

    public function test_bloqueia_cpf_e_email_duplicados(): void
    {
        $existente = CapfParticipante::factory()->create([
            'estado_id' => $this->estado->id,
            'municipio_id' => $this->municipio->id,
            'email' => 'duplicado@exemplo.org',
        ]);

        $this->postJson(route('capf.inscricao.store'), $this->payloadValido([
            'cpf' => $existente->cpf,
            'email' => 'outro@exemplo.org',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cpf' => 'Este CPF já está inscrito no curso.']);

        $this->postJson(route('capf.inscricao.store'), $this->payloadValido([
            'email' => 'DUPLICADO@EXEMPLO.ORG',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'Este e-mail já está inscrito no curso.']);
    }

    public function test_rejeita_municipio_de_outro_estado(): void
    {
        $outroEstado = Estado::factory()->create(['nome' => 'Rio de Janeiro', 'sigla' => 'RJ']);
        $municipioRj = Municipio::factory()->create(['estado_id' => $outroEstado->id, 'nome' => 'Niterói']);

        $this->postJson(route('capf.inscricao.store'), $this->payloadValido([
            'estado_id' => $this->estado->id,
            'municipio_id' => $municipioRj->id,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['municipio_id']);
    }

    public function test_rejeita_token_invalido_e_honeypot_preenchido(): void
    {
        $this->postJson(route('capf.inscricao.store'), $this->payloadValido([
            '_capf_token' => 'token-adulterado',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['_capf_token']);

        $this->postJson(route('capf.inscricao.store'), $this->payloadValido([
            'website' => 'https://spam.example',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['website']);
    }

    public function test_valida_recaptcha_quando_chaves_estao_configuradas(): void
    {
        config([
            'capf.recaptcha.site_key' => 'site-key-teste',
            'capf.recaptcha.secret_key' => 'secret-key-teste',
        ]);

        Http::fake([
            'https://www.google.com/recaptcha/api/siteverify' => Http::sequence()
                ->push(['success' => false], 200)
                ->push(['success' => true], 200),
        ]);

        $this->postJson(route('capf.inscricao.store'), $this->payloadValido([
            'g-recaptcha-response' => 'token-invalido',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['g-recaptcha-response' => 'Por favor, confirme que você não é um robô.']);

        $this->postJson(route('capf.inscricao.store'), $this->payloadValido([
            'g-recaptcha-response' => 'token-valido',
        ]))
            ->assertCreated();
    }

    public function test_painel_interno_e_exportacao_restritos_a_perfis_autorizados(): void
    {
        $inscrito = CapfParticipante::factory()->create([
            'nome_completo' => 'Ana Beatriz Lima',
            'estado_id' => $this->estado->id,
            'municipio_id' => $this->municipio->id,
            'modalidade' => CapfParticipante::MODALIDADE_AUTOFORMACAO,
        ]);

        $this->get(route('capf.inscritos.index'))->assertRedirect(route('login'));

        Role::firstOrCreate(['name' => 'participante', 'guard_name' => 'web']);
        $participanteUser = User::factory()->create();
        $participanteUser->assignRole('participante');

        $this->actingAs($participanteUser)
            ->get(route('capf.inscritos.index'))
            ->assertForbidden();

        Role::firstOrCreate(['name' => 'administrador', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole('administrador');

        $this->actingAs($admin)
            ->get(route('capf.inscritos.index', ['search' => 'Ana Beatriz']))
            ->assertOk()
            ->assertSee('Ana Beatriz Lima')
            ->assertSee('grid-capf-inscritos', false);

        $this->actingAs($admin)
            ->get(route('capf.inscritos.export', ['formato' => 'xlsx']))
            ->assertOk()
            ->assertHeader('content-disposition');

        $this->actingAs($admin)
            ->get(route('capf.inscritos.export', ['formato' => 'csv']))
            ->assertOk()
            ->assertHeader('content-disposition');
    }

    public function test_importacao_selecionados_cria_usuarios_com_tag_capf_e_inscreve_em_todos_os_momentos(): void
    {
        Role::firstOrCreate(['name' => 'administrador', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'participante', 'guard_name' => 'web']);

        $admin = User::factory()->create();
        $admin->assignRole('administrador');

        $evento = Evento::factory()->create(['nome' => 'CAPF 2027 - Turma A']);
        $momento1 = Atividade::factory()->create(['evento_id' => $evento->id, 'descricao' => 'Momento 1']);
        $momento2 = Atividade::factory()->create(['evento_id' => $evento->id, 'descricao' => 'Momento 2']);

        $selecionado = CapfParticipante::factory()->create([
            'nome_completo' => 'Joana Darc Pereira',
            'email' => 'joana.capf@exemplo.org',
            'estado_id' => $this->estado->id,
            'municipio_id' => $this->municipio->id,
            'tipo_organizacao' => 'Escola da Rede Municipal',
            'organizacao' => 'EMEF Esperança',
            'importado' => false,
        ]);

        $naoSelecionado = CapfParticipante::factory()->create([
            'nome_completo' => 'Pedro Henrique Souza',
            'email' => 'pedro.capf@exemplo.org',
            'estado_id' => $this->estado->id,
            'municipio_id' => $this->municipio->id,
            'importado' => false,
        ]);

        $response = $this->actingAs($admin)->post(route('capf.inscritos.importar'), [
            'evento_id' => $evento->id,
            'escopo' => 'selecionados',
            'ids' => [$selecionado->id],
        ]);

        $response->assertRedirect(route('capf.inscritos.index'))
            ->assertSessionHas('success');

        $selecionado->refresh();
        $naoSelecionado->refresh();

        $this->assertTrue($selecionado->importado);
        $this->assertNotNull($selecionado->importado_em);
        $this->assertSame($admin->id, $selecionado->importado_por_user_id);
        $this->assertSame($evento->id, $selecionado->importado_evento_id);
        $this->assertNotNull($selecionado->participante_id);

        $this->assertFalse($naoSelecionado->importado);
        $this->assertNull($naoSelecionado->participante_id);

        $userCriado = User::query()
            ->where('email', 'joana.capf@exemplo.org')
            ->where('sistema_origem', User::SISTEMA_ENGAJA)
            ->first();

        $this->assertNotNull($userCriado);
        $this->assertTrue($userCriado->hasRole('participante'));

        $participante = Participante::query()->find($selecionado->participante_id);
        $this->assertNotNull($participante);
        $this->assertSame($userCriado->id, $participante->user_id);
        $this->assertSame('Como Alfabetizar com Paulo Freire', $participante->tag);
        $this->assertSame($selecionado->cpf, $participante->cpf);
        $this->assertSame($selecionado->whatsapp, $participante->telefone);
        $this->assertSame($selecionado->municipio_id, $participante->municipio_id);
        $this->assertSame('Escola da Rede Municipal', $participante->tipo_organizacao);
        $this->assertSame('EMEF Esperança', $participante->escola_unidade);

        $this->assertDatabaseHas('inscricaos', [
            'evento_id' => $evento->id,
            'atividade_id' => $momento1->id,
            'participante_id' => $participante->id,
        ]);
        $this->assertDatabaseHas('inscricaos', [
            'evento_id' => $evento->id,
            'atividade_id' => $momento2->id,
            'participante_id' => $participante->id,
        ]);

        $this->assertDatabaseMissing('users', ['email' => 'pedro.capf@exemplo.org']);
    }

    public function test_importacao_todos_respeita_filtros_reaproveita_usuario_existente_e_bloqueia_reimportacao(): void
    {
        Role::firstOrCreate(['name' => 'administrador', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'participante', 'guard_name' => 'web']);

        $admin = User::factory()->create();
        $admin->assignRole('administrador');

        $evento = Evento::factory()->create(['nome' => 'CAPF Interativa']);
        $momento1 = Atividade::factory()->create(['evento_id' => $evento->id]);
        $momento2 = Atividade::factory()->create(['evento_id' => $evento->id]);

        $userExistente = User::factory()->create([
            'name' => 'Carla Mendes',
            'email' => 'carla@exemplo.org',
            'sistema_origem' => User::SISTEMA_ENGAJA,
        ]);
        $participanteExistente = $userExistente->participante;
        $participanteExistente->update(['tag' => 'Rede de Ensino']);

        // Já inscrita no momento 1 para validar que não duplica inscrição
        Inscricao::create([
            'evento_id' => $evento->id,
            'atividade_id' => $momento1->id,
            'participante_id' => $participanteExistente->id,
            'ouvinte' => false,
        ]);

        $capfInterativa = CapfParticipante::factory()->create([
            'nome_completo' => 'Carla Mendes',
            'email' => 'carla@exemplo.org',
            'estado_id' => $this->estado->id,
            'municipio_id' => $this->municipio->id,
            'modalidade' => CapfParticipante::MODALIDADE_INTERATIVA,
            'importado' => false,
        ]);

        $capfAutoformacao = CapfParticipante::factory()->create([
            'nome_completo' => 'Bruno Costa',
            'email' => 'bruno@exemplo.org',
            'estado_id' => $this->estado->id,
            'municipio_id' => $this->municipio->id,
            'modalidade' => CapfParticipante::MODALIDADE_AUTOFORMACAO,
            'importado' => false,
        ]);

        $capfJaImportado = CapfParticipante::factory()->create([
            'nome_completo' => 'Lucia Ferreira',
            'email' => 'lucia@exemplo.org',
            'estado_id' => $this->estado->id,
            'municipio_id' => $this->municipio->id,
            'modalidade' => CapfParticipante::MODALIDADE_INTERATIVA,
            'importado' => true,
            'importado_em' => now()->subDay(),
        ]);

        // Importa todos respeitando filtro modalidade=interativa
        $this->actingAs($admin)->post(route('capf.inscritos.importar'), [
            'evento_id' => $evento->id,
            'escopo' => 'todos',
            'modalidade' => CapfParticipante::MODALIDADE_INTERATIVA,
        ])->assertRedirect(route('capf.inscritos.index', [
            'modalidade' => CapfParticipante::MODALIDADE_INTERATIVA,
        ]))->assertSessionHas('success');

        $capfInterativa->refresh();
        $capfAutoformacao->refresh();
        $participanteExistente->refresh();

        $this->assertTrue($capfInterativa->importado);
        $this->assertSame($participanteExistente->id, $capfInterativa->participante_id);
        $this->assertSame('Como Alfabetizar com Paulo Freire', $participanteExistente->tag);
        $this->assertFalse($capfAutoformacao->importado);

        $this->assertSame(
            2,
            Inscricao::query()
                ->where('evento_id', $evento->id)
                ->where('participante_id', $participanteExistente->id)
                ->count()
        );
        $this->assertDatabaseHas('inscricaos', [
            'evento_id' => $evento->id,
            'atividade_id' => $momento2->id,
            'participante_id' => $participanteExistente->id,
        ]);

        // Bloqueia nova importação de registro já marcado como importado
        $this->actingAs($admin)->post(route('capf.inscritos.importar'), [
            'evento_id' => $evento->id,
            'escopo' => 'selecionados',
            'ids' => [$capfJaImportado->id],
        ])->assertSessionHasErrors(['ids']);

        // Bloqueia importação em ação pedagógica sem momentos
        $eventoSemMomentos = Evento::factory()->create(['nome' => 'Ação Sem Momentos']);
        $this->actingAs($admin)->post(route('capf.inscritos.importar'), [
            'evento_id' => $eventoSemMomentos->id,
            'escopo' => 'selecionados',
            'ids' => [$capfAutoformacao->id],
        ])->assertSessionHasErrors(['evento_id']);
    }

    public function test_filtro_de_importacao_exibe_todos_apenas_importados_ou_nao_importados(): void
    {
        Role::firstOrCreate(['name' => 'administrador', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole('administrador');

        CapfParticipante::factory()->create([
            'nome_completo' => 'Inscrito Pendente Teste',
            'estado_id' => $this->estado->id,
            'municipio_id' => $this->municipio->id,
            'importado' => false,
        ]);

        CapfParticipante::factory()->create([
            'nome_completo' => 'Inscrito Ja Importado Teste',
            'estado_id' => $this->estado->id,
            'municipio_id' => $this->municipio->id,
            'importado' => true,
            'importado_em' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('capf.inscritos.index'))
            ->assertOk()
            ->assertSee('Inscrito Pendente Teste')
            ->assertSee('Inscrito Ja Importado Teste');

        $this->actingAs($admin)
            ->get(route('capf.inscritos.index', ['importado' => '0']))
            ->assertOk()
            ->assertSee('Inscrito Pendente Teste')
            ->assertDontSee('Inscrito Ja Importado Teste');

        $this->actingAs($admin)
            ->get(route('capf.inscritos.index', ['importado' => '1']))
            ->assertOk()
            ->assertSee('Inscrito Ja Importado Teste')
            ->assertDontSee('Inscrito Pendente Teste');
    }

    public function test_seeder_popula_inscritos_de_teste_de_forma_idempotente(): void
    {
        $this->seed(CapfParticipanteSeeder::class);
        $this->assertDatabaseCount('capf_participantes', 15);
        $this->assertSame(12, CapfParticipante::query()->where('importado', false)->count());
        $this->assertSame(3, CapfParticipante::query()->where('importado', true)->count());

        $this->seed(CapfParticipanteSeeder::class);
        $this->assertDatabaseCount('capf_participantes', 15);
    }

    public function test_listagem_suporta_paginacao_configuravel_e_exibe_botao_selecionar_todas_as_paginas(): void
    {
        Role::firstOrCreate(['name' => 'administrador', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole('administrador');

        $this->seed(CapfParticipanteSeeder::class);

        $this->actingAs($admin)
            ->get(route('capf.inscritos.index', ['per_page' => 10]))
            ->assertOk()
            ->assertSee('página 1 de 2')
            ->assertSee('btnSelectAllGlobalCapf', false)
            ->assertSee('Selecionar todos (todas as páginas — 12)');

        $this->actingAs($admin)
            ->get(route('capf.inscritos.index', ['per_page' => 10, 'page' => 2]))
            ->assertOk()
            ->assertSee('página 2 de 2');
    }

    public function test_busca_e_insensivel_a_maiusculas_acentos_e_aceita_correspondencia_parcial_em_requisicoes_assincronas(): void
    {
        Role::firstOrCreate(['name' => 'administrador', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole('administrador');

        $patricia = CapfParticipante::factory()->create([
            'nome_completo' => 'Patrícia Alves Nogueira',
            'email' => 'capf.teste15@exemplo.org',
            'cpf' => '11122233344',
            'whatsapp' => '11988887777',
            'estado_id' => $this->estado->id,
            'municipio_id' => $this->municipio->id,
            'organizacao' => 'Escola Estadual Cecília Meireles',
            'modalidade' => CapfParticipante::MODALIDADE_INTERATIVA,
            'importado' => true,
            'importado_em' => now(),
        ]);

        CapfParticipante::factory()->create([
            'nome_completo' => 'João Pedro Carvalho',
            'email' => 'joao.pedro@exemplo.org',
            'cpf' => '55566615789',
            'whatsapp' => '11915151515',
            'estado_id' => $this->estado->id,
            'municipio_id' => $this->municipio->id,
            'organizacao' => 'Secretaria Municipal de Educação',
            'modalidade' => CapfParticipante::MODALIDADE_AUTOFORMACAO,
            'importado' => false,
        ]);

        foreach (['Patricia', 'patricia', 'Patrícia', 'PATRÍCIA', 'patr', 'patricia nogueira', 'cecilia'] as $termo) {
            $response = $this->actingAs($admin)
                ->getJson(route('capf.inscritos.index', ['search' => $termo]));

            $response->assertOk()
                ->assertJsonCount(1, 'rows')
                ->assertJsonPath('rows.0.id', $patricia->id)
                ->assertJsonPath('rows.0.nome_completo', 'Patrícia Alves Nogueira')
                ->assertJsonPath('totais.filtrado', 1)
                ->assertJsonPath('totais.importados', 1)
                ->assertJsonPath('totais.nao_importados', 0);

            $exportXlsx = (string) $response->json('export_urls.xlsx');
            $exportCsv = (string) $response->json('export_urls.csv');

            parse_str((string) parse_url($exportXlsx, PHP_URL_QUERY), $xlsxQuery);
            parse_str((string) parse_url($exportCsv, PHP_URL_QUERY), $csvQuery);

            $this->assertSame($termo, $xlsxQuery['search'] ?? null);
            $this->assertSame('xlsx', $xlsxQuery['formato'] ?? null);
            $this->assertSame($termo, $csvQuery['search'] ?? null);
            $this->assertSame('csv', $csvQuery['formato'] ?? null);
        }

        // Busca por e-mail contendo dígitos ("15") não deve retornar outro inscrito só porque CPF/WhatsApp tem "15"
        $this->actingAs($admin)
            ->getJson(route('capf.inscritos.index', ['search' => 'capf.teste15@exemplo.org']))
            ->assertOk()
            ->assertJsonCount(1, 'rows')
            ->assertJsonPath('rows.0.id', $patricia->id);

        // Busca por CPF formatado funciona normalmente
        $this->actingAs($admin)
            ->getJson(route('capf.inscritos.index', ['search' => '111.222.333-44']))
            ->assertOk()
            ->assertJsonCount(1, 'rows')
            ->assertJsonPath('rows.0.id', $patricia->id);

        // Busca com acento ausente na organização ("educacao") encontra "Educação"
        $this->actingAs($admin)
            ->getJson(route('capf.inscritos.index', ['search' => 'educacao']))
            ->assertOk()
            ->assertJsonCount(1, 'rows')
            ->assertJsonPath('rows.0.nome_completo', 'João Pedro Carvalho');

        // Datas malformadas não quebram a consulta
        $this->actingAs($admin)
            ->getJson(route('capf.inscritos.index', ['de' => 'data-invalida', 'ate' => '2026-99-99', 'estado_id' => 'abc']))
            ->assertOk()
            ->assertJsonCount(2, 'rows');
    }

    public function test_exportacao_segue_exatamente_os_mesmos_filtros_da_listagem(): void
    {
        Role::firstOrCreate(['name' => 'administrador', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole('administrador');

        $outroEstado = Estado::factory()->create(['nome' => 'Bahia', 'sigla' => 'BA']);
        $outroMunicipio = Municipio::factory()->create(['estado_id' => $outroEstado->id, 'nome' => 'Salvador']);

        $dataAlvo = now()->subDays(2);
        $dataAntiga = now()->subDays(20);

        CapfParticipante::factory()->create([
            'nome_completo' => 'Patrícia Alves Nogueira',
            'email' => 'patricia.alvo@exemplo.org',
            'estado_id' => $this->estado->id,
            'municipio_id' => $this->municipio->id,
            'tipo_organizacao' => 'Escola da Rede Municipal',
            'modalidade' => CapfParticipante::MODALIDADE_INTERATIVA,
            'importado' => false,
            'created_at' => $dataAlvo,
            'updated_at' => $dataAlvo,
        ]);

        CapfParticipante::factory()->create([
            'nome_completo' => 'Patrícia Fora Do Filtro',
            'email' => 'patricia.fora@exemplo.org',
            'estado_id' => $outroEstado->id,
            'municipio_id' => $outroMunicipio->id,
            'tipo_organizacao' => 'Outros',
            'modalidade' => CapfParticipante::MODALIDADE_AUTOFORMACAO,
            'importado' => true,
            'importado_em' => $dataAntiga,
            'created_at' => $dataAntiga,
            'updated_at' => $dataAntiga,
        ]);

        $filtros = [
            'search' => 'patricia',
            'importado' => '0',
            'modalidade' => CapfParticipante::MODALIDADE_INTERATIVA,
            'estado_id' => (string) $this->estado->id,
            'tipo_organizacao' => 'Escola da Rede Municipal',
            'de' => $dataAlvo->copy()->subDay()->format('Y-m-d'),
            'ate' => $dataAlvo->copy()->addDay()->format('Y-m-d'),
        ];

        $this->actingAs($admin)
            ->getJson(route('capf.inscritos.index', $filtros))
            ->assertOk()
            ->assertJsonCount(1, 'rows')
            ->assertJsonPath('rows.0.nome_completo', 'Patrícia Alves Nogueira');

        $csvResponse = $this->actingAs($admin)
            ->get(route('capf.inscritos.export', array_merge($filtros, ['formato' => 'csv'])));

        $csvResponse->assertOk();
        $csvContent = file_get_contents($csvResponse->getFile()->getPathname());

        $this->assertIsString($csvContent);
        $this->assertStringContainsString('Patrícia Alves Nogueira', $csvContent);
        $this->assertStringContainsString('patricia.alvo@exemplo.org', $csvContent);
        $this->assertStringNotContainsString('Patrícia Fora Do Filtro', $csvContent);
        $this->assertStringNotContainsString('patricia.fora@exemplo.org', $csvContent);
    }
}
