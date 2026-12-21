<?php
/** SOBRE: justificativa do projeto, tecnologias, segurança, limites e próximos passos. */
require_once __DIR__ . '/app/layout.php';
pagina_inicio('Sobre o projeto', 'sobre');
?>
<h1>Sobre o projeto</h1>

<section class="cartao">
  <h2>Qual problema da saúde pública?</h2>
  <p>Em emergências e em atendimentos de urgência (UPAs, SAMU, hospitais), a equipe muitas vezes recebe o paciente
     <strong>sem acesso ao histórico</strong>: alergias, doenças e medicamentos em uso. O desafio não é só a fila,
     é reunir informação útil no momento certo, sem criar barreiras ao atendimento.</p>
  <h2>Como a solução ajuda</h2>
  <ul>
    <li><strong>Pré-triagem digital:</strong> o paciente adianta os dados e acompanha a fila, com menos retrabalho na chegada.</li>
    <li><strong>Resumo de emergência:</strong> o profissional consulta informações relevantes quando o paciente não pode relatá-las.</li>
    <li><strong>Rastreabilidade:</strong> cada consulta ao resumo exige um motivo e fica registrada.</li>
    <li><strong>Sem barreira digital:</strong> o atendimento presencial continua sendo o caminho para quem não usa celular.</li>
  </ul>
</section>

<section class="cartao">
  <h2>O que o sistema NÃO faz</h2>
  <ul>
    <li>Não faz diagnóstico, não recomenda medicamentos e não define condutas.</li>
    <li>Não decide a classificação de risco: ela é escolhida por um profissional habilitado.</li>
    <li>Não é um serviço oficial do SUS nem tem integração aprovada com RNDS, SAMU, Bombeiros ou hospitais.</li>
  </ul>
</section>

<section class="cartao">
  <h2>Tecnologias</h2>
  <p>PHP 8 · SQLite (via PDO) · HTML e CSS · hospedagem HostGator. Sem frameworks pesados: código simples,
     comentado e fácil de auditar. Parte do desenvolvimento foi feita com apoio de IA (veja o README no GitHub).</p>
  <h2>Segurança e privacidade (por projeto)</h2>
  <ul>
    <li>Dados <strong>100% fictícios</strong>; aviso e confirmação no formulário.</li>
    <li>Senhas guardadas apenas como <em>hash</em>; <strong>limite de tentativas de login</strong> com bloqueio temporário.</li>
    <li>Proteção contra SQL Injection (consultas preparadas), XSS (escape de saída) e CSRF (token em todos os formulários).</li>
    <li>Sessão com cookie protegido e expiração por inatividade; cabeçalhos de segurança no navegador.</li>
    <li>QR Code com apenas o endereço do sistema; o paciente vê só a própria posição na fila.</li>
    <li>Minimização: o resumo mostra apenas o necessário e indica origem e data da informação.</li>
    <li><strong>Identificação única:</strong> o CPF identifica a pessoa; é guardado só como <em>hash</em> (HMAC com segredo do servidor) e exibido mascarado.
        Sem documento, a busca exige nome, data de nascimento e nome da mãe, critérios usados nos cadastros do SUS para separar homônimos.
        No modo demonstração, CPFs com dígitos verificadores válidos são recusados, para impedir a entrada de dados reais.</li>
  </ul>
</section>

<section class="cartao">
  <h2>Roadmap: do protótipo à escala</h2>
  <div class="grade-4">
    <div><h3>Fase 1 (este protótipo)</h3><p>Cadastro, QR, pré-triagem, fila, resumo de emergência e auditoria.</p></div>
    <div><h3>Fase 2</h3><p>Piloto em uma UPA, em ambiente controlado e com testes com usuários.</p></div>
    <div><h3>Fase 3</h3><p>Integração com sistemas locais, hospital e regulação; notificação de chamada no celular.</p></div>
    <div><h3>Fase 4</h3><p>Expansão e possível conexão com a RNDS (padrão HL7 FHIR R4), conforme requisitos e parcerias.</p></div>
  </div>
  <p class="nota">Indicadores previstos para o piloto: tempo de cadastro, completude dos dados, acessos bem-sucedidos
     ao histórico, satisfação de pacientes e profissionais, e incidentes de segurança.</p>
</section>
<?php pagina_fim();
