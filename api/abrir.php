<?php
// =====================================================================
// api/abrir.php
// Não é uma página: é um "serviço" chamado pelo JavaScript (proximos.js).
// Recebe os dados de um supermercado do OpenStreetMap, garante que ele
// existe no nosso banco, registra a visita e devolve o id em JSON.
// =====================================================================

require '../config.php';

// Avisa ao navegador que a resposta é JSON (formato de dados), não HTML.
header('Content-Type: application/json; charset=utf-8');

// Lê o JSON enviado pelo JavaScript e transforma em array do PHP.
$dados = json_decode(file_get_contents('php://input'), true);

// Validação básica: precisamos de pelo menos osm_id e nome.
if (!$dados || empty($dados['osm_id']) || empty($dados['nome'])) {
    http_response_code(400);   // 400 = pedido inválido
    echo json_encode(['erro' => 'Dados inválidos.']);
    exit;
}

// Procura se esse mercado já está cadastrado (pelo osm_id).
$busca = $pdo->prepare('SELECT id FROM supermercados WHERE osm_id = ?');
$busca->execute([$dados['osm_id']]);
$existente = $busca->fetch();

if ($existente) {
    $id = $existente['id'];
} else {
    // Não existe: cadastra. substr limita o tamanho dos textos.
    $inserir = $pdo->prepare(
        'INSERT INTO supermercados (osm_id, nome, endereco, latitude, longitude)
         VALUES (?, ?, ?, ?, ?)'
    );
    $inserir->execute([
        substr($dados['osm_id'], 0, 40),
        substr($dados['nome'], 0, 150),
        substr($dados['endereco'] ?? '', 0, 255),
        $dados['latitude'] ?? null,
        $dados['longitude'] ?? null,
    ]);
    $id = $pdo->lastInsertId();   // id que o MySQL acabou de gerar
}

// Registra a visita. "ON DUPLICATE KEY UPDATE": se este visitante já
// visitou este mercado, apenas atualiza a data em vez de dar erro.
$visita = $pdo->prepare(
    'INSERT INTO visitas (visitante, supermercado_id) VALUES (?, ?)
     ON DUPLICATE KEY UPDATE visitado_em = CURRENT_TIMESTAMP'
);
$visita->execute([$visitante, $id]);

// Devolve o id para o JavaScript abrir a página do supermercado.
echo json_encode(['id' => (int)$id]);
