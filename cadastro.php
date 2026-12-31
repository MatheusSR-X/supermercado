<?php
// =====================================================================
// cadastro.php
// Cadastra o preço de um produto em um supermercado.
// A pessoa pode:
//   a) ESCOLHER um produto já existente na lista (recomendado: assim o
//      mesmo item é igual em todos os mercados e dá para comparar); ou
//   b) criar um produto NOVO (nome, marca) se não estiver na lista.
// O scanner de código de barras ajuda nas duas opções.
// Se o produto já tinha preço neste mercado, o novo valor passa a valer
// (o app sempre usa o preço mais recente).
// Esta página tem DUAS funções:
//   - GET  (abrir a página): mostra o formulário vazio.
//   - POST (clicar em Salvar): valida e grava no banco.
// =====================================================================

require 'config.php';

$id = (int)($_GET['id'] ?? 0);

// Confirma que o supermercado existe.
$consulta = $pdo->prepare('SELECT id, nome FROM supermercados WHERE id = ?');
$consulta->execute([$id]);
$mercado = $consulta->fetch();
if (!$mercado) {
    http_response_code(404);
    die('Supermercado não encontrado.');
}

$erro = '';
// Valores dos campos. Começam vazios; se houver erro, mantemos o que a
// pessoa digitou para ela não precisar digitar tudo de novo.
$nome   = trim($_POST['nome']   ?? '');
$marca  = trim($_POST['marca']  ?? '');
$valor  = trim($_POST['valor']  ?? '');
$codigo = trim($_POST['codigo'] ?? '');

// Produto escolhido na lista (id enviado em um campo escondido).
$produtoEscolhido = null;
$produtoIdPostado = (int)($_POST['produto_id'] ?? 0);
if ($produtoIdPostado > 0) {
    $consulta = $pdo->prepare('SELECT id, nome, marca FROM produtos WHERE id = ?');
    $consulta->execute([$produtoIdPostado]);
    $produtoEscolhido = $consulta->fetch() ?: null;   // false vira null
}

// Se o formulário foi enviado (botão Salvar)...
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Aceita "5,99" ou "5.99": troca vírgula por ponto para virar número.
    $valorNumero = str_replace(',', '.', $valor);

    // ----- Validações -----
    if (!$produtoEscolhido && $nome === '') {
        $erro = 'Escolha um produto da lista ou informe o nome de um produto novo.';
    } elseif (!is_numeric($valorNumero) || $valorNumero < 0) {
        $erro = 'Informe um valor válido, por exemplo 5,99.';
    } else {
        // ----- Gravação -----
        // Transação: ou grava produto E preço, ou não grava nada.
        $pdo->beginTransaction();
        try {
            // Se escolheu da lista, já temos o id do produto.
            $produtoId = $produtoEscolhido ? $produtoEscolhido['id'] : null;

            // Produto novo com código de barras: vê se o código já existe.
            if (!$produtoId && $codigo !== '') {
                $busca = $pdo->prepare('SELECT id FROM produtos WHERE codigo_barras = ?');
                $busca->execute([$codigo]);
                $achado = $busca->fetch();
                if ($achado) {
                    $produtoId = $achado['id'];
                }
            }

            // Produto novo: vê se já existe um com o mesmo nome e marca
            // (evita duplicar "Arroz Tio João" digitado de novo).
            // "<=>" compara também quando a marca é vazia (NULL).
            if (!$produtoId) {
                $busca = $pdo->prepare('SELECT id FROM produtos WHERE nome = ? AND marca <=> ?');
                $busca->execute([$nome, $marca ?: null]);
                $achado = $busca->fetch();
                if ($achado) {
                    $produtoId = $achado['id'];
                }
            }

            // Realmente não existe: cria o produto. "?: null" grava vazio como NULL.
            if (!$produtoId) {
                $novo = $pdo->prepare(
                    'INSERT INTO produtos (nome, marca, codigo_barras) VALUES (?, ?, ?)'
                );
                $novo->execute([$nome, $marca ?: null, $codigo ?: null]);
                $produtoId = $pdo->lastInsertId();
            }

            // Grava o preço ligando produto + supermercado + visitante.
            $preco = $pdo->prepare(
                'INSERT INTO precos (produto_id, supermercado_id, valor, visitante)
                 VALUES (?, ?, ?, ?)'
            );
            $preco->execute([$produtoId, $id, $valorNumero, $visitante]);

            $pdo->commit();   // confirma tudo

            // Deu certo: volta para a lista de produtos do mercado.
            header('Location: supermercado.php?id=' . $id);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack(); // desfaz tudo se algo falhou
            $erro = 'Erro ao salvar. Tente novamente.';
        }
    }
}

$titulo = 'Cadastrar produto';
require 'includes/topo.php';
?>

<h1><?= e($mercado['nome']) ?></h1>

<?php if ($erro): ?>
  <p class="erro"><?= e($erro) ?></p>
<?php endif; ?>

<!-- Botão que abre a câmera (o JavaScript está em assets/scanner.js). -->
<button type="button" id="botao-scan" class="botao azul">📷 Escanear código de barras</button>
<!-- Aqui a câmera aparece. Fica escondido até clicar no botão. -->
<div id="leitor" hidden></div>
<p id="aviso-scan" class="pequeno"></p>

<!-- Botão de cadastro por VOZ (o JavaScript está em assets/voz.js).
     A pessoa fala "produto marca ... valor ..." e o formulário é preenchido. -->
<button type="button" id="botao-voz" class="botao roxo">🎤 Falar produto, marca e valor</button>
<p id="aviso-voz" class="pequeno">Diga, por exemplo: "arroz branco 5 quilos marca Tio João valor 29 e 90".</p>

<!-- PASSO 1: escolher um produto da lista. Some depois de escolher. -->
<div id="area-busca" <?= $produtoEscolhido ? 'hidden' : '' ?>>
  <label>Escolha o produto na lista
    <input type="search" id="busca-produto" placeholder="Digite para buscar (ex.: arroz)" autocomplete="off">
  </label>
  <!-- As sugestões aparecem aqui (preenchidas por produto-lista.js). -->
  <div id="sugestoes"></div>
  <p class="pequeno">Não encontrou? Preencha os dados abaixo para criar um produto novo.</p>
</div>

<!-- Aparece quando um produto foi escolhido. -->
<div id="produto-escolhido" class="cartao linha" <?= $produtoEscolhido ? '' : 'hidden' ?>>
  <div>
    <span class="pequeno">Produto escolhido</span>
    <strong id="texto-escolhido"><?php
      if ($produtoEscolhido) {
          echo e($produtoEscolhido['nome'] . ($produtoEscolhido['marca'] ? ' — ' . $produtoEscolhido['marca'] : ''));
      }
    ?></strong>
  </div>
  <button type="button" id="trocar-produto" class="botao-pequeno">Trocar</button>
</div>

<form method="post">
  <!-- Campo escondido: guarda o id do produto escolhido na lista. -->
  <input type="hidden" name="produto_id" id="produto_id" value="<?= $produtoEscolhido ? (int)$produtoEscolhido['id'] : '' ?>">

  <!-- Campos de produto NOVO. Ficam escondidos se escolheu da lista. -->
  <div id="dados-novo" <?= $produtoEscolhido ? 'hidden' : '' ?>>
    <label>Produto novo
      <input type="text" name="nome" id="nome" value="<?= e($nome) ?>" placeholder="Ex.: Arroz branco 5kg">
    </label>

    <label>Marca
      <input type="text" name="marca" id="marca" value="<?= e($marca) ?>" placeholder="Ex.: Tio João">
    </label>

    <label>Código de barras (opcional)
      <input type="text" name="codigo" id="codigo" value="<?= e($codigo) ?>" inputmode="numeric">
    </label>
  </div>

  <label>Valor (R$)
    <!-- inputmode="decimal" abre o teclado numérico no celular. -->
    <input type="text" name="valor" id="valor" value="<?= e($valor) ?>" inputmode="decimal" placeholder="Ex.: 29,90" required>
  </label>

  <button type="submit" class="botao">Salvar</button>
</form>

<!-- Biblioteca gratuita que lê códigos de barras pela câmera. -->
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<!-- Ordem importa: produto-lista.js define funções que o scanner.js usa. -->
<script src="assets/produto-lista.js"></script>
<script src="assets/scanner.js"></script>
<script src="assets/voz.js"></script>

<?php require 'includes/rodape.php'; ?>
