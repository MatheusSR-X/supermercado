<?php
// =====================================================================
// includes/recomendacao.php
// Contém a função que calcula o "Recomendado": entre os supermercados
// que o visitante já abriu, quais têm os preços mais baixos.
//
// COMO A COMPARAÇÃO FUNCIONA (para ser justa):
//  1) Só entram produtos que têm preço em 2 ou mais supermercados
//     visitados (não dá para comparar um item que só existe em um).
//  2) Usa-se sempre o preço MAIS RECENTE de cada produto em cada mercado.
//  3) Para cada produto, acha-se o menor preço entre os mercados.
//  4) Cada mercado ganha um "índice" por produto = seu preço ÷ menor preço.
//     Índice 1,00 = foi o mais barato. Índice 1,10 = 10% mais caro.
//  5) A nota do mercado é a MÉDIA dos índices. Quanto menor, mais barato.
// Por isso é importante escolher o produto na lista ao cadastrar: assim
// o mesmo item é reconhecido em todos os mercados.
// =====================================================================

function calcular_recomendacao(PDO $pdo, string $visitante): array
{
    // ---------- Supermercados visitados por este visitante ----------
    $consulta = $pdo->prepare(
        'SELECT s.id, s.nome
           FROM visitas v
           JOIN supermercados s ON s.id = v.supermercado_id
          WHERE v.visitante = ?'
    );
    $consulta->execute([$visitante]);

    // $estatisticas guarda, para cada mercado, os números do cálculo.
    $estatisticas = [];
    foreach ($consulta->fetchAll() as $m) {
        $estatisticas[$m['id']] = [
            'id' => $m['id'],
            'nome' => $m['nome'],
            'itens' => 0,          // quantos produtos foram comparados
            'baratos' => 0,        // em quantos ele teve o menor preço
            'soma_indice' => 0.0,  // soma dos índices (para tirar a média)
        ];
    }

    // ---------- Preço mais recente de cada produto em cada mercado ----------
    // O subselect pega o maior id (= registro mais novo) de cada par
    // produto + supermercado. Só consideramos os mercados visitados.
    $consulta = $pdo->prepare(
        'SELECT pr.produto_id, pr.supermercado_id, pr.valor, p.nome, p.marca
           FROM precos pr
           JOIN produtos p ON p.id = pr.produto_id
          WHERE pr.id IN (SELECT MAX(id) FROM precos GROUP BY produto_id, supermercado_id)
            AND pr.supermercado_id IN (SELECT supermercado_id FROM visitas WHERE visitante = ?)'
    );
    $consulta->execute([$visitante]);

    // Agrupa os preços por produto: $produtos[id_do_produto]['precos'][id_do_mercado]
    $produtos = [];
    foreach ($consulta->fetchAll() as $linha) {
        $pid = $linha['produto_id'];
        $sid = $linha['supermercado_id'];
        if (!isset($produtos[$pid])) {
            $produtos[$pid] = ['nome' => $linha['nome'], 'marca' => $linha['marca'], 'precos' => []];
        }
        $produtos[$pid]['precos'][$sid] = [
            'valor' => (float)$linha['valor'],
            'mercado' => $estatisticas[$sid]['nome'],
        ];
    }

    // ---------- Compara produto por produto ----------
    $comparaveis = [];
    foreach ($produtos as $pid => $produto) {
        // Precisa estar em pelo menos 2 mercados para comparar.
        if (count($produto['precos']) < 2) {
            continue;
        }
        $menor = min(array_column($produto['precos'], 'valor'));
        if ($menor <= 0) {
            continue; // evita divisão por zero
        }

        // Ordena os mercados do mais barato para o mais caro.
        uasort($produto['precos'], function ($a, $b) {
            return $a['valor'] <=> $b['valor'];
        });
        $produto['menor'] = $menor;
        $comparaveis[$pid] = $produto;

        // Soma os números de cada mercado para o ranking.
        foreach ($produto['precos'] as $sid => $info) {
            $estatisticas[$sid]['itens']++;
            $estatisticas[$sid]['soma_indice'] += $info['valor'] / $menor;
            if ($info['valor'] == $menor) {
                $estatisticas[$sid]['baratos']++;
            }
        }
    }

    // ---------- Monta o ranking ----------
    $ranking = [];
    $sem_dados = [];   // mercados sem nenhum item em comum para comparar
    foreach ($estatisticas as $m) {
        if ($m['itens'] === 0) {
            $sem_dados[] = $m;
            continue;
        }
        $media = $m['soma_indice'] / $m['itens'];
        // Quantos % acima do menor preço, em média (0 = sempre o mais barato).
        $m['percentual_acima'] = round(($media - 1) * 100, 1);
        $m['media'] = $media;
        $ranking[] = $m;
    }
    // Menor média primeiro; em empate, quem foi mais barato em mais itens.
    usort($ranking, function ($a, $b) {
        if ($a['media'] == $b['media']) {
            return $b['baratos'] <=> $a['baratos'];
        }
        return $a['media'] <=> $b['media'];
    });

    // Produtos comparados em ordem alfabética.
    uasort($comparaveis, function ($a, $b) {
        return strcasecmp($a['nome'], $b['nome']);
    });

    return ['ranking' => $ranking, 'sem_dados' => $sem_dados, 'produtos' => $comparaveis];
}
