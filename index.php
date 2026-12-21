<?php
/** PÁGINA INICIAL: apresenta o problema, a solução e o caminho de uso. */
require_once __DIR__ . '/app/layout.php';
pagina_inicio('Início', 'inicio');
?>
<section class="heroi">
  <p class="selo">Hackathon Tech Girls · Saúde Pública</p>
  <h1>Informação certa, no momento em que ela pode fazer a diferença.</h1>
  <p class="heroi-texto">Uma pessoa sofre um acidente, fica inconsciente e chega à UPA sem conseguir contar suas
     alergias, doenças ou medicamentos. <strong>A tecnologia não substitui a avaliação clínica: ela ajuda a
     equipe a não começar do zero.</strong></p>
  <div class="botoes">
    <a class="botao" href="triagem.php">Sou paciente: fazer pré-triagem</a>
    <a class="botao botao-contorno" href="login.php">Sou profissional de saúde</a>
  </div>
</section>

<section>
  <h2>O problema</h2>
  <div class="grade-3">
    <div class="cartao"><h3>Histórico disperso</h3><p>Registros ficam em sistemas e unidades diferentes.</p></div>
    <div class="cartao"><h3>Paciente sem condições de responder</h3><p>Em acidentes ou desmaios, o relato pode não estar disponível.</p></div>
    <div class="cartao"><h3>Retrabalho na chegada</h3><p>Dados administrativos e clínicos são coletados de novo a cada atendimento.</p></div>
  </div>
</section>

<section>
  <h2>Como o protótipo funciona</h2>
  <ol class="passos">
    <li><strong>Paciente</strong> escaneia o QR Code da unidade e envia a pré-triagem.</li>
    <li><strong>Fila:</strong> recebe um código e acompanha a própria posição, sem ver dados de ninguém.</li>
    <li><strong>Enfermagem</strong> registra sinais vitais e escolhe a classificação de risco. A decisão é sempre do profissional.</li>
    <li><strong>Chamada:</strong> ao ser chamado, o paciente vê o consultório na própria tela.</li>
    <li><strong>Emergência:</strong> o profissional localiza o paciente pelo <strong>CPF</strong> do documento (ou, sem documento, por nome, data de nascimento e nome da mãe; ou ainda pelo QR do cartão, se houver), abre o resumo clínico informando o motivo, e o acesso fica registrado na auditoria.</li>
  </ol>
  <div class="cartao qr">
    <img src="assets/qr-triagem.png" width="160" height="160" alt="QR Code demonstrativo que abre a pré-triagem">
    <p><strong>QR Code da unidade (demonstrativo).</strong><br>
       Aponte a câmera do celular para abrir a pré-triagem. O QR contém apenas o endereço do sistema,
       <strong>nunca dados médicos</strong>.</p>
  </div>
</section>

<section class="cartao aviso-atencao">
  <h2>Para quem for testar</h2>
  <p>Todos os dados são <strong>fictícios</strong>. Para ver o resumo de emergência com dados de demonstração, entre
     como profissional e busque os CPFs fictícios <code>000.000.001-01</code>, <code>000.000.002-02</code> ou <code>000.000.003-03</code>
     (ou os códigos <code>SC-1001</code>, <code>SC-1002</code>, <code>SC-1003</code>).
     Este sistema não substitui um profissional de saúde.</p>
</section>
<?php pagina_fim();
