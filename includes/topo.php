<?php
// =====================================================================
// includes/topo.php
// Parte DE CIMA de todas as páginas (cabeçalho do HTML e barra do topo).
// Cada página define a variável $titulo e depois inclui este arquivo.
// Assim não repetimos este código em todas as páginas.
// =====================================================================
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">

  <!-- Faz o site se ajustar à largura de QUALQUER celular (Samsung, iPhone etc.).
       viewport-fit=cover deixa o site ocupar a tela inteira, inclusive atrás do
       "notch" (recorte da câmera) dos iPhones e dos Samsung com furo na tela.
       O CSS usa env(safe-area-inset-...) para não deixar o conteúdo escondido ali. -->
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

  <!-- Cor da barra de status do navegador no celular (combina com o cabeçalho verde). -->
  <meta name="theme-color" content="#2e7d32">

  <!-- Avisa que o site foi feito só com tema claro. Sem isso, o Samsung Internet e o
       Chrome podem escurecer as cores à força no "modo escuro" e bagunçar o visual. -->
  <meta name="color-scheme" content="light">

  <!-- Impede o iPhone de transformar números (código de barras, preços, endereços)
       em links de telefone ou mapa sem a pessoa pedir. -->
  <meta name="format-detection" content="telephone=no, date=no, email=no, address=no">

  <title><?= e($titulo ?? 'Supermercados') ?></title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <header class="barra">
    <!-- Nome que aparece no topo do site. -->
    <a href="index.php" class="barra-link">🛒 Organizador de Compras</a>
  </header>
  <main class="conteudo">
