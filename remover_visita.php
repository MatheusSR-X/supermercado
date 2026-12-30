<?php
// =====================================================================
// remover_visita.php
// Tira um supermercado da lista "Visitados" deste visitante.
// Não é uma página para ver: recebe o pedido, apaga e volta para o início.
// IMPORTANTE: só remove o "já visitei". O supermercado e os produtos que
// foram cadastrados nele continuam salvos no banco.
// Efeito colateral: o mercado deixa de entrar no "Recomendado".
// Se a pessoa abrir o mercado de novo (pela aba Próximos), ele volta.
// =====================================================================

require 'config.php';

// Só aceita pedido do tipo POST (enviado pelo botão), nunca por link.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idMercado = (int)($_POST['supermercado_id'] ?? 0);

    // Apaga somente a visita DESTE visitante (outros aparelhos não são afetados).
    $pdo->prepare('DELETE FROM visitas WHERE visitante = ? AND supermercado_id = ?')
        ->execute([$visitante, $idMercado]);
}

// Volta para a aba Visitados.
header('Location: index.php?aba=visitados');
exit;
