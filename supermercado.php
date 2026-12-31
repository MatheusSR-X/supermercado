<?php
// =====================================================================
// supermercado.php
// Mostra os produtos já cadastrados em UM supermercado (marca e valor),
// com busca, edição, exclusão e um CARRINHO para somar o valor final
// dos itens escolhidos.
// Endereço de exemplo: supermercado.php?id=3
// =====================================================================

require 'config.php';

// (int) converte para número inteiro: impede que alguém coloque texto
// estranho no endereço.
$id = (int)($_GET['id'] ?? 0);

// Busca o supermercado pelo id.
$consulta = $pdo->prepare('SELECT * FROM supermercados WHERE id = ?');
$consulta->execute([$id]);
$mercado = $consulta->fetch();   // fetch = traz UMA linha (ou false)

// Se não existe, mostra erro 404 e para.
if (!$mercado) {
    http_response_code(404);
    die('Supermercado não encontrado.');
}

// Texto digitado na busca (vem de supermercado.php?id=3&q=arroz).
$busca = trim($_GET['q'] ?? '');

// ---------- LISTA QUE APARECE NA TELA (com a busca aplicada) ----------
// Se o mesmo produto foi cadastrado mais de uma vez neste mercado,
// mostramos só o preço MAIS RECENTE (o de maior id).
$sql = 'SELECT pr.id, pr.produto_id, pr.valor, pr.visitante, p.nome, p.marca
          FROM precos pr
          JOIN produtos p ON p.id = pr.produto_id
         WHERE pr.supermercado_id = ?
           AND pr.id IN (SELECT MAX(id) FROM precos WHERE supermercado_id = ? GROUP BY produto_id)';
$parametros = [$id, $id];

// Se há texto de busca, acrescenta o filtro por nome ou marca.
// LIKE '%texto%' significa "contém o texto".
if ($busca !== '') {
    $sql .= ' AND (p.nome LIKE ? OR p.marca LIKE ?)';
    $parametros[] = "%$busca%";
    $parametros[] = "%$busca%";
}

$sql .= ' ORDER BY p.nome';   // ordem alfabética

$consulta = $pdo->prepare($sql);
$consulta->execute($parametros);
$precos = $consulta->fetchAll();

// ---------- DADOS DO CARRINHO (TODOS os produtos do mercado) ----------
// Esta segunda consulta NÃO usa a busca. Assim, mesmo que a pessoa filtre
// a lista, o carrinho continua calculando o total com todos os itens.
$consulta = $pdo->prepare(
    'SELECT pr.produto_id, pr.valor, p.nome, p.marca
       FROM precos pr
       JOIN produtos p ON p.id = pr.produto_id
      WHERE pr.supermercado_id = ?
        AND pr.id IN (SELECT MAX(id) FROM precos WHERE supermercado_id = ? GROUP BY produto_id)'
);
$consulta->execute([$id, $id]);

$produtosCarrinho = [];
foreach ($consulta->fetchAll() as $linha) {
    $produtosCarrinho[$linha['produto_id']] = [
        'nome'  => $linha['nome'],
        'marca' => $linha['marca'],
        'valor' => (float)$linha['valor'],
    ];
}

// Converte os dados para JSON, o formato que o JavaScript (carrinho.js) lê.
// As opções JSON_HEX_* trocam caracteres especiais por códigos seguros,
// para o texto não "quebrar" a página.
$dadosCarrinho = json_encode(
    ['mercadoId' => $id, 'produtos' => $produtosCarrinho],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
);

$titulo = $mercado['nome'];
require 'includes/topo.php';
?>

<h1><?= e($mercado['nome']) ?></h1>

<!-- Formulário de busca: envia o texto para esta mesma página. -->
<form method="get" class="busca">
  <!-- Campo escondido para manter o id do mercado ao buscar. -->
  <input type="hidden" name="id" value="<?= $id ?>">
  <input type="search" name="q" value="<?= e($busca) ?>" placeholder="Buscar produto ou marca">
</form>

<?php if (!$precos): ?>
  <p class="vazio">Nenhum produto cadastrado ainda.</p>
<?php else: ?>
  <p class="pequeno">🛒 adiciona ao carrinho · toque no item para editar · lixeira para excluir.</p>
<?php endif; ?>

<?php foreach ($precos as $linha): ?>
  <!-- data-produto guarda o id do produto; o carrinho.js usa para saber qual item é. -->
  <div class="item" data-produto="<?= (int)$linha['produto_id'] ?>">

    <!-- CONTROLE DO CARRINHO (à esquerda). Começa com o botão 🛒.
         Quando o item entra no carrinho, vira um contador com + e −.
         O carrinho.js liga e desliga cada parte (atributo "hidden"). -->
    <div class="carrinho-ctrl">
      <button type="button" class="cart-add" title="Adicionar ao carrinho" aria-label="Adicionar ao carrinho">🛒</button>
      <div class="cart-stepper" hidden>
        <button type="button" class="cart-mais" aria-label="Mais um">+</button>
        <span class="cart-qtd">1</span>
        <button type="button" class="cart-menos" aria-label="Menos um">−</button>
      </div>
    </div>

    <?php if ($linha['visitante'] === $visitante): ?>
      <!-- Item SEU: o cartão inteiro leva para a edição e a lixeira fica à direita. -->
      <a class="cartao linha" href="editar.php?id=<?= (int)$linha['id'] ?>">
        <div>
          <strong><?= e($linha['nome']) ?></strong>
          <span class="pequeno"><?= e($linha['marca'] ?: 'Sem marca') ?></span>
        </div>
        <span class="valor"><?= formatar_valor($linha['valor']) ?></span>
      </a>

      <!-- Lixeira: envia o pedido de exclusão para editar.php (que confere
           se o item é seu). O confirm() pergunta antes de apagar. -->
      <form method="post" action="editar.php?id=<?= (int)$linha['id'] ?>"
            onsubmit="return confirm('Excluir este produto da lista deste supermercado?');">
        <input type="hidden" name="acao" value="excluir">
        <button type="submit" class="lixeira" title="Excluir" aria-label="Excluir">🗑️</button>
      </form>
    <?php else: ?>
      <!-- Item cadastrado por outra pessoa: só aparece, sem editar nem excluir
           (mas pode ser colocado no carrinho). -->
      <div class="cartao linha">
        <div>
          <strong><?= e($linha['nome']) ?></strong>
          <span class="pequeno"><?= e($linha['marca'] ?: 'Sem marca') ?></span>
        </div>
        <span class="valor"><?= formatar_valor($linha['valor']) ?></span>
      </div>
    <?php endif; ?>
  </div>
<?php endforeach; ?>

<a class="botao" href="cadastro.php?id=<?= $id ?>">+ Cadastrar produto</a>

<!-- ===== CARRINHO ===== -->
<!-- Dados dos produtos em JSON (não aparece na tela; o JavaScript lê). -->
<script type="application/json" id="dados-carrinho"><?= $dadosCarrinho ?></script>

<!-- Painel com a lista de itens do carrinho (abre ao tocar em "Ver itens"). -->
<div id="painel-carrinho" hidden>
  <h2>Seu carrinho</h2>
  <div id="lista-carrinho"></div>
  <p class="pequeno">Valores conforme o último preço cadastrado neste supermercado.</p>
</div>

<!-- Barra fixa na parte de baixo da tela: resumo e botões. Só aparece com itens. -->
<div id="barra-carrinho" hidden>
  <div id="resumo-carrinho"></div>
  <button type="button" id="ver-carrinho">Ver itens</button>
  <button type="button" id="limpar-carrinho">Limpar</button>
</div>

<!-- Espaço extra no fim da página, para a barra do carrinho não cobrir o botão. -->
<div class="espaco-barra"></div>

<script src="assets/carrinho.js"></script>

<?php require 'includes/rodape.php'; ?>
