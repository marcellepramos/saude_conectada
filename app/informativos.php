<?php
/**
 * Informativos de saúde pública (carrossel de 3 banners).
 * Aparece no celular de quem chega pelo QR Code: aproveita a espera para informar.
 * Os textos são resumos em linguagem simples das orientações do Ministério da Saúde
 * (gov.br/saude). São informações GERAIS e não substituem a avaliação de um profissional.
 */

function informativos_saude(): array
{
    return [
        [
            'classe'  => 'mpox',
            'selo'    => 'Alerta · Mpox',
            'antes'   => 'Manchas ou bolhas na pele? Fique atento à ',
            'destaque'=> 'mpox',
            'depois'  => '',
            'texto'   => 'Lesões, febre e ínguas são sinais. Evite contato próximo com lesões suspeitas e não divida toalhas.',
            'chips'   => ['Lesões na pele', 'Febre', 'Ínguas'],
            'link'    => 'https://www.gov.br/saude/pt-br/assuntos/saude-de-a-a-z/m/mpox',
        ],
        [
            'classe'  => 'dengue',
            'selo'    => 'Alerta · Dengue',
            'antes'   => 'Febre alta e dor atrás dos olhos? Pode ser ',
            'destaque'=> 'dengue',
            'depois'  => '',
            'texto'   => 'Dor forte na barriga, vômitos que não param ou sangramento: procure atendimento na hora. E sem água parada!',
            'chips'   => ['Febre alta', 'Dor atrás dos olhos', 'Manchas vermelhas'],
            'link'    => 'https://www.gov.br/saude/pt-br/assuntos/saude-de-a-a-z/d/dengue',
        ],
        [
            'classe'  => 'covid',
            'selo'    => 'Prevenção · Covid-19',
            'antes'   => 'Covid-19: ',
            'destaque'=> 'vacina em dia',
            'depois'  => ' evita casos graves',
            'texto'   => 'Com tosse, febre ou coriza, evite contato com idosos e doentes crônicos e procure atendimento.',
            'chips'   => ['Tosse', 'Febre', 'Coriza'],
            'link'    => 'https://www.gov.br/saude/pt-br/assuntos/saude-de-a-a-z/c/covid-19',
        ],
    ];
}

/** Ícones simples (desenhados em SVG, sem imagens externas). A cor vem do CSS (currentColor). */
function informativos_icone(string $classe): string
{
    if ($classe === 'dengue') { // termômetro
        return '<svg viewBox="0 0 80 80" width="64" height="64" aria-hidden="true"><rect x="32" y="6" width="16" height="46" rx="8" fill="none" stroke="currentColor" stroke-width="4"/>'
             . '<circle cx="40" cy="58" r="13" fill="currentColor"/><rect x="38" y="24" width="4" height="34" rx="2" fill="currentColor"/>'
             . '<path d="M54 16h8M54 26h8M54 36h8" stroke="currentColor" stroke-width="4" stroke-linecap="round"/></svg>';
    }
    if ($classe === 'covid') { // vírus
        $s = '<svg viewBox="0 0 80 80" width="64" height="64" aria-hidden="true"><circle cx="40" cy="40" r="17" fill="currentColor"/>';
        for ($i = 0; $i < 8; $i++) {
            $ang = deg2rad($i * 45);
            $x1 = round(40 + 20 * cos($ang), 1); $y1 = round(40 + 20 * sin($ang), 1);
            $x2 = round(40 + 29 * cos($ang), 1); $y2 = round(40 + 29 * sin($ang), 1);
            $s .= '<path d="M' . $x1 . ' ' . $y1 . 'L' . $x2 . ' ' . $y2 . '" stroke="currentColor" stroke-width="4" stroke-linecap="round"/>'
                . '<circle cx="' . round(40 + 32 * cos($ang), 1) . '" cy="' . round(40 + 32 * sin($ang), 1) . '" r="4" fill="currentColor"/>';
        }
        return $s . '<circle cx="34" cy="36" r="3" fill="#fff"/><circle cx="46" cy="44" r="4" fill="#fff"/><circle cx="40" cy="30" r="2.5" fill="#fff"/></svg>';
    }
    // mpox: pele com lesões
    return '<svg viewBox="0 0 80 80" width="64" height="64" aria-hidden="true"><circle cx="40" cy="40" r="32" fill="currentColor" opacity="0.15"/>'
         . '<circle cx="40" cy="40" r="32" fill="none" stroke="currentColor" stroke-width="3"/>'
         . '<circle cx="30" cy="32" r="6" fill="currentColor"/><circle cx="48" cy="28" r="4" fill="currentColor"/>'
         . '<circle cx="50" cy="46" r="7" fill="currentColor"/><circle cx="32" cy="52" r="4.5" fill="currentColor"/>'
         . '<circle cx="42" cy="38" r="2.5" fill="currentColor"/><circle cx="50" cy="46" r="3" fill="#fff"/><circle cx="30" cy="32" r="2.5" fill="#fff"/></svg>';
}

/** Desenha o carrossel. Sem JavaScript, os três banners aparecem um embaixo do outro. */
function informativos_html(): string
{
    $itens = informativos_saude();
    $total = count($itens);
    ob_start(); ?>
<section class="banners" aria-roledescription="carrossel" aria-label="Informativos de saúde pública">
  <p class="banners-titulo">Saúde pública · informe-se enquanto espera</p>
  <div class="banners-lista">
    <?php foreach ($itens as $i => $b): ?>
      <article class="banner banner-<?= h($b['classe']) ?><?= $i === 0 ? ' ativo' : '' ?>"
               aria-roledescription="slide" aria-label="<?= $i + 1 ?> de <?= $total ?>">
        <div class="banner-icone"><?= informativos_icone($b['classe']) ?></div>
        <p class="banner-selo"><span class="banner-ponto-selo"></span><?= h($b['selo']) ?></p>
        <h2><?= h($b['antes']) ?><span class="destaque"><?= h($b['destaque']) ?></span><?= h($b['depois']) ?></h2>
        <p class="banner-texto"><?= h($b['texto']) ?></p>
        <ul class="banner-chips">
          <?php foreach ($b['chips'] as $c): ?><li><?= h($c) ?></li><?php endforeach; ?>
        </ul>
        <p class="banner-acao"><a class="banner-botao" href="<?= h($b['link']) ?>" target="_blank" rel="noopener noreferrer">Saiba mais</a>
          <span class="banner-fonte">Fonte: Ministério da Saúde</span></p>
      </article>
    <?php endforeach; ?>
  </div>
  <div class="banners-controles" hidden>
    <button type="button" class="banners-seta" data-dir="-1" aria-label="Informativo anterior">‹</button>
    <span class="banners-pontos">
      <?php for ($i = 0; $i < $total; $i++): ?>
        <button type="button" class="banners-ponto<?= $i === 0 ? ' ativo' : '' ?>" data-ir="<?= $i ?>"
                aria-label="Ir para o informativo <?= $i + 1 ?>"></button>
      <?php endfor; ?>
    </span>
    <button type="button" class="banners-seta" data-dir="1" aria-label="Próximo informativo">›</button>
  </div>
  <p class="banners-aviso">Informação geral. <strong>Não substitui a avaliação de um profissional de saúde.</strong>
     Em emergência, ligue <strong>192 (SAMU)</strong>.</p>
</section>
<script src="<?= h(asset('assets/banners.js')) ?>"></script>
<?php
    return (string)ob_get_clean();
}
