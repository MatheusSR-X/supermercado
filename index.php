<?php
// =====================================================================
// index.php
// Página inicial. Tem três abas:
//   - Visitados:   mercados que este navegador já abriu (vem do banco).
//   - Próximos:    mercados perto da localização atual (JavaScript busca
//                  no OpenStreetMap, um mapa gratuito).
//   - Recomendado: ranking dos mercados visitados do mais barato ao mais
//                  caro, e o preço de cada produto comparado.
// =====================================================================

require 'config.php';                  // conexão com o banco + visitante
require 'includes/recomendacao.php';   // função que calcula o ranking

$titulo = 'Supermercados';

// A aba vem da URL: index.php?aba=proximos. Se não vier nada, "visitados".
$aba = $_GET['aba'] ?? 'visitados';
if (!in_array($aba, ['visitados', 'proximos', 'recomendado'], true)) {
    $aba = 'visitados';
}

// Só buscamos no banco o que a aba escolhida precisa.
$visitados = [];
$rec = null;

if ($aba === 'visitados') {
    // JOIN junta duas tabelas: pega os dados do supermercado (s) das
    // linhas de visita (v) deste visitante. O "?" é preenchido com
    // segurança pelo PHP (evita o ataque "SQL injection").
    $consulta = $pdo->prepare(
        'SELECT s.id, s.nome, s.endereco, s.latitude, s.longitude,
                (SELECT COUNT(DISTINCT pr.produto_id)
                   FROM precos pr
                  WHERE pr.supermercado_id = s.id) AS total_itens
           FROM visitas v
           JOIN supermercados s ON s.id = v.supermercado_id
          WHERE v.visitante = ?
          ORDER BY v.visitado_em DESC'
    );
    $consulta->execute([$visitante]);
    $visitados = $consulta->fetchAll();   // fetchAll = traz todas as linhas
} elseif ($aba === 'recomendado') {
    $rec = calcular_recomendacao($pdo, $visitante);
}

require 'includes/topo.php';
?>

<!-- Botões das abas. A aba ativa ganha a classe "ativa" (muda a cor). -->
<nav class="abas">
  <a href="index.php?aba=visitados"    class="<?= $aba === 'visitados'    ? 'ativa' : '' ?>">Visitados</a>
  <a href="index.php?aba=proximos"     class="<?= $aba === 'proximos'     ? 'ativa' : '' ?>">Próximos</a>
  <a href="index.php?aba=recomendado"  class="<?= $aba === 'recomendado'  ? 'ativa' : '' ?>">Recomendado</a>
</nav>

<?php if ($aba === 'visitados'): ?>

  <?php if (!$visitados): ?>
    <p class="vazio">Você ainda não visitou nenhum supermercado. Veja a aba "Próximos".</p>
  <?php endif; ?>

  <!-- foreach = repete o bloco para cada mercado da lista. -->
  <?php foreach ($visitados as $mercado): ?>
    <?php
      // Monta o link do Google Maps (rota até o supermercado).
      // Se temos as coordenadas, usamos elas (mais exato); senão, o nome + endereço.
      if ($mercado['latitude'] !== null && $mercado['longitude'] !== null) {
          $destino = $mercado['latitude'] . ',' . $mercado['longitude'];
      } else {
          $destino = $mercado['nome'] . ' ' . $mercado['endereco'];
      }
      // Sem informar a origem, o Google Maps usa a localização atual da pessoa.
      // rawurlencode troca espaços e símbolos por códigos seguros para URL.
      $linkMaps = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($destino);
    ?>
    <!-- Cada item tem: botão de GPS (esquerda), cartão do mercado e botão de remover (direita). -->
    <div class="item">
      <!-- Seta de GPS: abre o Google Maps (no celular, o app) com a rota até o mercado.
           target="_blank" abre em nova aba; rel="noopener" é uma proteção de segurança. -->
      <a class="botao-icone azul" href="<?= e($linkMaps) ?>" target="_blank" rel="noopener"
         title="Ir até aqui pelo Google Maps" aria-label="Ir até aqui pelo Google Maps">
        <!-- Ícone de seta de navegação desenhado em SVG (não precisa de imagem externa). -->
        <svg width="26" height="26" viewBox="0 0 24 24" aria-hidden="true">
          <path d="M12 2L4.5 20.29l.71.71L12 18l6.79 3 .71-.71z"/>
        </svg>
      </a>

      <a class="cartao" href="supermercado.php?id=<?= (int)$mercado['id'] ?>"
         <?php if ($mercado['latitude'] !== null && $mercado['longitude'] !== null): ?>
           data-lat="<?= e($mercado['latitude']) ?>" data-lon="<?= e($mercado['longitude']) ?>"
         <?php endif; ?>>
        <strong><?= e($mercado['nome']) ?></strong>
        <!-- Espaço onde o JavaScript escreve a distância (distancia-visitados.js). -->
        <span class="distancia"></span>
        <?php if ($mercado['endereco']): ?>
          <span class="pequeno"><?= e($mercado['endereco']) ?></span>
        <?php endif; ?>

        <?php
          // Quantidade de produtos diferentes registrados neste mercado.
          // (Se o mesmo produto teve o preço atualizado, conta uma vez só.)
          $total = (int)$mercado['total_itens'];
          if ($total === 0) {
              $textoItens = 'Nenhum item cadastrado';
          } elseif ($total === 1) {
              $textoItens = '1 item cadastrado';
          } else {
              $textoItens = $total . ' itens cadastrados';
          }
        ?>
        <span class="contagem">🛒 <?= e($textoItens) ?></span>
      </a>

      <!-- Remove só dos "Visitados". Pede confirmação antes. -->
      <form method="post" action="remover_visita.php"
            onsubmit="return confirm('Remover este supermercado da lista de visitados? Os produtos cadastrados continuam salvos.');">
        <input type="hidden" name="supermercado_id" value="<?= (int)$mercado['id'] ?>">
        <button type="submit" class="lixeira" title="Remover dos visitados" aria-label="Remover dos visitados">✖</button>
      </form>
    </div>
  <?php endforeach; ?>

  <?php if ($visitados): ?>
    <!-- Scripts que escrevem a distância em cada mercado. A ordem importa. -->
    <script src="assets/distancia.js"></script>
    <script src="assets/distancia-visitados.js"></script>
  <?php endif; ?>

<?php elseif ($aba === 'proximos'): ?>

  <!-- Escolha do raio de busca. O máximo é 15 km para a lista não ficar bagunçada.
       O JavaScript (proximos.js) lê este campo e refaz a busca quando muda. -->
  <div class="filtro-raio">
    <label for="raio">Raio de busca:</label>
    <select id="raio">
      <option value="1">1 km</option>
      <option value="2">2 km</option>
      <option value="3" selected>3 km</option>
      <option value="5">5 km</option>
      <option value="10">10 km</option>
      <option value="15">15 km (máximo)</option>
    </select>
  </div>

  <!-- Aba "Próximos": o JavaScript (proximos.js) preenche estes dois elementos. -->
  <p id="status" class="vazio">Buscando sua localização...</p>
  <div id="lista-proximos"></div>
  <script src="assets/distancia.js"></script>
  <script src="assets/proximos.js"></script>

<?php else: ?>

  <?php if (!$rec['ranking']): ?>
    <!-- Ainda não há dados suficientes para comparar. -->
    <p class="vazio">
      Para recomendar, cadastre os mesmos produtos em pelo menos 2 supermercados
      que você visitou. Escolha o produto na lista ao cadastrar, assim o mesmo item
      é reconhecido em todos os mercados.
    </p>
  <?php else: ?>

    <p class="pequeno">
      Compara só os produtos cadastrados em 2 ou mais dos seus supermercados visitados,
      usando o preço mais recente de cada um.
    </p>

    <?php foreach ($rec['ranking'] as $posicao => $m): ?>
      <!-- O primeiro colocado ganha destaque e o selo "Recomendado". -->
      <a class="cartao <?= $posicao === 0 ? 'destaque' : '' ?>" href="supermercado.php?id=<?= (int)$m['id'] ?>">
        <?php if ($posicao === 0): ?><span class="selo">⭐ Recomendado</span><?php endif; ?>
        <strong><?= ($posicao + 1) ?>º <?= e($m['nome']) ?></strong>
        <span class="pequeno">
          Mais barato em <?= (int)$m['baratos'] ?> de <?= (int)$m['itens'] ?> itens comparados ·
          <?php if ($m['percentual_acima'] == 0): ?>
            sempre com o menor preço
          <?php else: ?>
            em média <?= number_format($m['percentual_acima'], 1, ',', '') ?>% acima do menor preço
          <?php endif; ?>
        </span>
      </a>
    <?php endforeach; ?>

    <?php foreach ($rec['sem_dados'] as $m): ?>
      <div class="cartao apagado">
        <strong><?= e($m['nome']) ?></strong>
        <span class="pequeno">Sem produtos em comum com outros mercados para comparar.</span>
      </div>
    <?php endforeach; ?>

    <h2>Produto a produto</h2>
    <?php foreach ($rec['produtos'] as $produto): ?>
      <div class="cartao">
        <strong><?= e($produto['nome']) ?></strong>
        <span class="pequeno"><?= e($produto['marca'] ?: 'Sem marca') ?></span>
        <!-- Mercados já ordenados do mais barato ao mais caro. -->
        <?php $primeiro = true; foreach ($produto['precos'] as $info): ?>
          <div class="preco-linha <?= $primeiro ? 'melhor' : '' ?>">
            <span><?= $primeiro ? '✅ ' : '' ?><?= e($info['mercado']) ?></span>
            <span><?= formatar_valor($info['valor']) ?></span>
          </div>
        <?php $primeiro = false; endforeach; ?>
      </div>
    <?php endforeach; ?>

  <?php endif; ?>

<?php endif; ?>

<?php require 'includes/rodape.php'; ?>
