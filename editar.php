<?php
// =====================================================================
// editar.php
// Corrige um preço já cadastrado (valor, nome e marca do produto) ou
// EXCLUI o produto da lista deste supermercado.
// Endereço de exemplo: editar.php?id=12   (12 = id do preço)
// Regra: só quem cadastrou o preço (neste aparelho/navegador) pode editar.
// Atenção: nome e marca pertencem ao PRODUTO, que é compartilhado entre
// todos os supermercados. Alterar aqui muda o produto em todos eles.
// =====================================================================

require 'config.php';

$id = (int)($_GET['id'] ?? 0);

// Busca o preço junto com os dados do produto e do supermercado.
$consulta = $pdo->prepare(
    'SELECT pr.id, pr.valor, pr.supermercado_id, pr.visitante,
            p.id AS produto_id, p.nome, p.marca, p.codigo_barras,
            s.nome AS mercado
       FROM precos pr
       JOIN produtos p      ON p.id = pr.produto_id
       JOIN supermercados s ON s.id = pr.supermercado_id
      WHERE pr.id = ?'
);
$consulta->execute([$id]);
$registro = $consulta->fetch();

if (!$registro) {
    http_response_code(404);
    die('Registro não encontrado.');
}

// Permissão: só o visitante que cadastrou pode editar.
if ($registro['visitante'] !== $visitante) {
    http_response_code(403);
    die('Você só pode editar os preços que cadastrou neste aparelho.');
}

// ---------- EXCLUIR ----------
// Se o botão "Excluir" foi usado (ele envia o campo escondido acao=excluir),
// apagamos o produto da lista DESTE supermercado e voltamos para a lista.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'excluir') {
    // Apaga TODOS os registros de preço desse produto neste mercado
    // (inclusive os antigos). Se apagássemos só o mais recente, o preço
    // antigo voltaria a aparecer na lista, o que confundiria.
    // O produto em si continua na lista geral e nos outros mercados.
    $pdo->prepare('DELETE FROM precos WHERE produto_id = ? AND supermercado_id = ?')
        ->execute([$registro['produto_id'], $registro['supermercado_id']]);

    header('Location: supermercado.php?id=' . $registro['supermercado_id']);
    exit;
}

$erro = '';

// Valores iniciais dos campos: os que estão no banco.
// number_format(..., ',', '') mostra 5.9 como "5,90".
$nome  = $registro['nome'];
$marca = $registro['marca'] ?? '';
$valor = number_format((float)$registro['valor'], 2, ',', '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Se enviou o formulário, usa o que a pessoa digitou.
    $nome  = trim($_POST['nome']  ?? '');
    $marca = trim($_POST['marca'] ?? '');
    $valor = trim($_POST['valor'] ?? '');
    $valorNumero = str_replace(',', '.', $valor);

    if ($nome === '') {
        $erro = 'Informe o nome do produto.';
    } elseif (!is_numeric($valorNumero) || $valorNumero < 0) {
        $erro = 'Informe um valor válido, por exemplo 5,99.';
    } else {
        // Já existe OUTRO produto com este mesmo nome e marca?
        // (id <> ? significa "id diferente do que estamos editando")
        $duplicado = $pdo->prepare('SELECT id FROM produtos WHERE nome = ? AND marca <=> ? AND id <> ?');
        $duplicado->execute([$nome, $marca ?: null, $registro['produto_id']]);

        if ($duplicado->fetch()) {
            $erro = 'Já existe um produto com este nome e marca. '
                  . 'Para usar o produto existente, cadastre o preço escolhendo-o na lista.';
        } else {
            // Transação: atualiza produto e preço juntos, ou nada.
            $pdo->beginTransaction();
            try {
                $pdo->prepare('UPDATE produtos SET nome = ?, marca = ? WHERE id = ?')
                    ->execute([$nome, $marca ?: null, $registro['produto_id']]);

                $pdo->prepare('UPDATE precos SET valor = ? WHERE id = ?')
                    ->execute([$valorNumero, $id]);

                $pdo->commit();
                header('Location: supermercado.php?id=' . $registro['supermercado_id']);
                exit;
            } catch (Exception $e) {
                $pdo->rollBack();
                $erro = 'Erro ao salvar. Tente novamente.';
            }
        }
    }
}

$titulo = 'Editar produto';
require 'includes/topo.php';
?>

<h1>Editar produto</h1>
<p class="pequeno"><?= e($registro['mercado']) ?></p>

<?php if ($erro): ?>
  <p class="erro"><?= e($erro) ?></p>
<?php endif; ?>

<form method="post">
  <label>Produto
    <input type="text" name="nome" value="<?= e($nome) ?>" required>
  </label>

  <label>Marca
    <input type="text" name="marca" value="<?= e($marca) ?>">
  </label>

  <p class="pequeno">Mudar nome ou marca altera o produto em todos os supermercados.</p>

  <label>Valor (R$)
    <input type="text" name="valor" value="<?= e($valor) ?>" inputmode="decimal" required>
  </label>

  <button type="submit" class="botao">Salvar alterações</button>
</form>

<!-- Formulário separado só para EXCLUIR. O confirm() pergunta antes de apagar. -->
<form method="post" onsubmit="return confirm('Excluir este produto da lista deste supermercado?');">
  <!-- Campo escondido que avisa ao PHP que a ação é excluir. -->
  <input type="hidden" name="acao" value="excluir">
  <button type="submit" class="botao vermelho">🗑️ Excluir da lista deste mercado</button>
</form>
<p class="pequeno">O produto continua na lista geral e nos outros supermercados; só deixa de aparecer neste.</p>

<a class="botao cinza" href="supermercado.php?id=<?= (int)$registro['supermercado_id'] ?>">Cancelar</a>

<?php require 'includes/rodape.php'; ?>
