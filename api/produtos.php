<?php
// =====================================================================
// api/produtos.php
// Serviço chamado pelo JavaScript (produto-lista.js e scanner.js).
// Devolve em JSON a lista de produtos já cadastrados, para a pessoa
// ESCOLHER o item em vez de digitar de novo (assim o mesmo produto tem
// o mesmo cadastro em todos os mercados e a comparação funciona).
//   api/produtos.php?q=arroz       -> busca por nome/marca (até 15)
//   api/produtos.php?codigo=789... -> busca pelo código de barras
//   api/produtos.php               -> primeiros 15, em ordem alfabética
// =====================================================================

require '../config.php';
header('Content-Type: application/json; charset=utf-8');

$codigo = trim($_GET['codigo'] ?? '');
$busca  = trim($_GET['q'] ?? '');

if ($codigo !== '') {
    // Busca exata pelo código de barras.
    $consulta = $pdo->prepare(
        'SELECT id, nome, marca, codigo_barras FROM produtos WHERE codigo_barras = ?'
    );
    $consulta->execute([$codigo]);
} else {
    // Busca por texto. Cada palavra digitada precisa aparecer no nome
    // ou na marca ("arroz tio" encontra "Arroz branco 5kg — Tio João").
    $condicoes = [];
    $parametros = [];
    foreach (preg_split('/\s+/', $busca, -1, PREG_SPLIT_NO_EMPTY) as $palavra) {
        $condicoes[] = "CONCAT(nome, ' ', IFNULL(marca, '')) LIKE ?";
        $parametros[] = "%$palavra%";
    }
    // Sem texto digitado: sem filtro (mostra os primeiros da lista).
    $filtro = $condicoes ? 'WHERE ' . implode(' AND ', $condicoes) : '';

    $consulta = $pdo->prepare(
        "SELECT id, nome, marca, codigo_barras FROM produtos $filtro ORDER BY nome, marca LIMIT 15"
    );
    $consulta->execute($parametros);
}

// Devolve o resultado em JSON.
echo json_encode($consulta->fetchAll());
