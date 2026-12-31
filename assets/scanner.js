// =====================================================================
// assets/scanner.js
// Usado na página de cadastro. Ao tocar em "Escanear código de barras":
//   1) abre a câmera traseira;
//   2) lê o código de barras do produto;
//   3) consulta o Open Food Facts (base aberta e gratuita de produtos)
//      para descobrir nome e marca;
//   4) preenche o formulário (a pessoa pode editar antes de salvar).
// IMPORTANTE: o navegador só libera a câmera em páginas HTTPS (ou localhost).
// =====================================================================

const botao = document.getElementById('botao-scan');
const areaLeitor = document.getElementById('leitor');
const aviso = document.getElementById('aviso-scan');

let leitor = null;   // guarda o leitor enquanto a câmera está ligada

botao.addEventListener('click', async () => {
  // Se a câmera já está ligada, o clique desliga.
  if (leitor) {
    await pararCamera();
    return;
  }

  areaLeitor.hidden = false;   // mostra a área da câmera
  aviso.textContent = 'Aponte para o código de barras.';
  botao.textContent = '✖ Cancelar';

  // Cria o leitor, limitando aos tipos de código comuns em produtos.
  leitor = new Html5Qrcode('leitor', {
    formatsToSupport: [
      Html5QrcodeSupportedFormats.EAN_13,
      Html5QrcodeSupportedFormats.EAN_8,
      Html5QrcodeSupportedFormats.UPC_A,
      Html5QrcodeSupportedFormats.UPC_E,
    ],
  });

  try {
    await leitor.start(
      { facingMode: 'environment' },            // câmera traseira
      { fps: 10, qrbox: { width: 250, height: 120 } },
      aoLerCodigo                                // chamada ao ler um código
    );
  } catch (erro) {
    aviso.textContent = 'Não foi possível abrir a câmera. Verifique a permissão (e se o site usa HTTPS).';
    await pararCamera();
  }
});

// Desliga a câmera e volta o botão ao normal.
async function pararCamera() {
  if (leitor) {
    try { await leitor.stop(); } catch (e) { /* já estava parada */ }
    leitor = null;
  }
  areaLeitor.hidden = true;
  botao.textContent = '📷 Escanear código de barras';
}

// Chamada automaticamente quando a câmera reconhece um código.
async function aoLerCodigo(codigo) {
  await pararCamera();                                  // já leu: desliga a câmera
  aviso.textContent = 'Código lido: ' + codigo + '. Buscando dados do produto...';

  // PASSO 1: esse código já existe na NOSSA lista de produtos?
  // Se existir, escolhemos o produto existente (mantém a comparação certa).
  try {
    const nossa = await fetch('api/produtos.php?codigo=' + encodeURIComponent(codigo));
    const achados = await nossa.json();
    if (achados.length > 0) {
      selecionarProduto(achados[0]);   // função de produto-lista.js
      aviso.textContent = 'Produto encontrado na lista! Informe o valor.';
      return;
    }
  } catch (erro) {
    // Sem resposta do nosso servidor: segue para o próximo passo.
  }

  // PASSO 2: não existe na nossa lista. Será um produto NOVO:
  // voltamos ao modo "produto novo" e preenchemos o código.
  limparProduto();                                      // função de produto-lista.js
  document.getElementById('codigo').value = codigo;

  // Consulta o Open Food Facts para tentar descobrir nome e marca.
  try {
    const resposta = await fetch(
      'https://world.openfoodfacts.org/api/v2/product/' + codigo + '.json'
    );
    const dados = await resposta.json();

    if (dados.status === 1) {
      // Achou o produto. "||" usa o texto vazio se o dado não existir.
      const nome = dados.product.product_name || '';
      // "brands" pode vir como "Marca A, Marca B": pegamos a primeira.
      const marca = (dados.product.brands || '').split(',')[0].trim();
      if (nome) document.getElementById('nome').value = nome;
      if (marca) document.getElementById('marca').value = marca;
      aviso.textContent = 'Produto encontrado! Confira os dados e informe o valor.';
    } else {
      aviso.textContent = 'Produto não encontrado na base. Preencha nome e marca à mão.';
    }
  } catch (erro) {
    aviso.textContent = 'Sem conexão para buscar o produto. Preencha à mão.';
  }
}
