<?php
// =====================================================================
// supermercado.php
// Mostra os produtos já cadastrados em UM supermercado (marca e valor),
// com busca, link para editar e o botão para cadastrar um novo produto.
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

// Monta a consulta dos preços. Se o mesmo produto foi cadastrado mais de
// uma vez neste mercado, mostramos só o preço MAIS RECENTE (o de maior id).
$sql = 'SELECT pr.id, pr.valor, pr.visitante, p.nome, p.marca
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
<?php endif; ?>

<?php if ($precos): ?>
  <p class="pequeno">Toque em um item para editar. Use a lixeira para excluir.</p>
<?php endif; ?>

<?php foreach ($precos as $linha): ?>
  <?php if ($linha['visitante'] === $visitante): ?>
    <!-- Item SEU: o cartão inteiro leva para a edição e a lixeira fica à direita. -->
    <div class="item">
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
    </div>
  <?php else: ?>
    <!-- Item cadastrado por outra pessoa: só aparece, sem editar nem excluir. -->
    <div class="item">
      <div class="cartao linha">
        <div>
          <strong><?= e($linha['nome']) ?></strong>
          <span class="pequeno"><?= e($linha['marca'] ?: 'Sem marca') ?></span>
        </div>
        <span class="valor"><?= formatar_valor($linha['valor']) ?></span>
      </div>
    </div>
  <?php endif; ?>
<?php endforeach; ?>

<a class="botao" href="cadastro.php?id=<?= $id ?>">+ Cadastrar produto</a>

<?php require 'includes/rodape.php'; ?>
