<?php
// =====================================================================
// config.php
// Arquivo de CONFIGURAÇÃO. Todas as páginas do site começam com:
//     require 'config.php';
// Ele faz 3 coisas:
//   1) Conecta ao banco de dados MySQL.
//   2) Identifica o visitante (sem precisar de login).
//   3) Define pequenas funções de ajuda usadas em várias páginas.
// Em PHP, todo código fica entre <?php ... e termina com ponto e vírgula (;).
// =====================================================================

// ---------- 1) DADOS DE CONEXÃO COM O BANCO ----------
// No XAMPP o padrão é usuário "root" e senha vazia.
// Na hospedagem, troque pelos dados que ela fornecer.
$DB_HOST    = 'localhost';
$DB_NOME    = 'supermercado';
$DB_USUARIO = 'root';
$DB_SENHA   = '';

try {
    // PDO é a forma moderna e segura do PHP conversar com bancos de dados.
    // $pdo passa a ser o nosso "telefone" para falar com o MySQL.
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NOME;charset=utf8mb4",
        $DB_USUARIO,
        $DB_SENHA,
        [
            // Se der erro no SQL, o PHP avisa (em vez de falhar em silêncio).
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            // Cada linha do banco vira um array com os nomes das colunas.
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $erro) {
    // Não conseguiu conectar: mostra a mensagem e encerra a página.
    die('Erro ao conectar ao banco: ' . htmlspecialchars($erro->getMessage()));
}

// ---------- 2) IDENTIFICAR O VISITANTE ----------
// Em vez de pedir e-mail e senha, damos a cada navegador um código
// aleatório guardado num "cookie" (um bilhetinho que o navegador guarda).
// Assim sabemos quais mercados AQUELE aparelho já visitou.
// Limitação: se a pessoa limpar os cookies ou trocar de aparelho, perde o histórico.
$codigo = $_COOKIE['visitante'] ?? '';

// Só aceita códigos no formato esperado (32 letras/números), por segurança.
if (!preg_match('/^[a-f0-9]{32}$/', $codigo)) {
    // Não tem cookie (ou é inválido): cria um código novo e aleatório.
    $codigo = bin2hex(random_bytes(16));
    // Guarda no navegador por 1 ano. "httponly" impede o JavaScript de ler.
    setcookie('visitante', $codigo, [
        'expires'  => time() + 60 * 60 * 24 * 365,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}
// $visitante é a variável que as páginas usam para saber "quem é".
$visitante = $codigo;

// ---------- 3) FUNÇÕES DE AJUDA ----------

// e() = "escapar" texto antes de mostrar na tela. Impede que alguém
// cadastre um nome com código malicioso (ataque XSS). Use SEMPRE que
// mostrar algo vindo do banco ou do usuário.
function e($texto) {
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

// Transforma 5.9 em "R$ 5,90" (padrão brasileiro).
function formatar_valor($valor) {
    return 'R$ ' . number_format((float)$valor, 2, ',', '.');
}
