// =====================================================================
// assets/produto-lista.js
// Usado na página de cadastro. Deixa a pessoa ESCOLHER o produto numa
// lista (com busca) em vez de digitar. Se escolher, o produto existente
// é reaproveitado, então o mesmo item fica igual em todos os mercados.
// Se não achar, ela preenche os campos e cria um produto novo.
// =====================================================================

// Pega os elementos da página (cada um tem um "id" no HTML).
const campoBusca = document.getElementById('busca-produto');
const caixaSugestoes = document.getElementById('sugestoes');
const areaBusca = document.getElementById('area-busca');
const campoProdutoId = document.getElementById('produto_id');
const areaEscolhido = document.getElementById('produto-escolhido');
const textoEscolhido = document.getElementById('texto-escolhido');
const areaNovo = document.getElementById('dados-novo');

let temporizador = null;   // usado para esperar a pessoa parar de digitar

// A cada letra digitada, espera 250 ms e então busca (evita muitas buscas).
campoBusca.addEventListener('input', () => {
  clearTimeout(temporizador);
  temporizador = setTimeout(buscar, 250);
});
// Ao tocar no campo, já mostra os primeiros produtos da lista.
campoBusca.addEventListener('focus', buscar);

// Pergunta ao PHP quais produtos combinam com o texto digitado.
async function buscar() {
  try {
    const resposta = await fetch('api/produtos.php?q=' + encodeURIComponent(campoBusca.value.trim()));
    mostrarSugestoes(await resposta.json());
  } catch (erro) {
    caixaSugestoes.textContent = 'Não foi possível carregar a lista.';
  }
}

// Desenha um botão para cada produto encontrado.
function mostrarSugestoes(lista) {
  caixaSugestoes.innerHTML = '';   // limpa as sugestões anteriores
  lista.forEach((produto) => {
    const botao = document.createElement('button');
    botao.type = 'button';         // "button" para não enviar o formulário
    botao.className = 'sugestao';
    // textContent trata o texto como texto puro (seguro).
    botao.textContent = produto.nome + (produto.marca ? ' — ' + produto.marca : '');
    botao.addEventListener('click', () => selecionarProduto(produto));
    caixaSugestoes.appendChild(botao);
  });
}

// Chamada quando a pessoa escolhe um produto da lista (ou o scanner acha um).
function selecionarProduto(produto) {
  campoProdutoId.value = produto.id;   // o PHP vai receber este id
  textoEscolhido.textContent = produto.nome + (produto.marca ? ' — ' + produto.marca : '');
  areaEscolhido.hidden = false;        // mostra "Produto escolhido"
  areaBusca.hidden = true;             // esconde a busca
  areaNovo.hidden = true;              // esconde os campos de produto novo
  caixaSugestoes.innerHTML = '';
  campoBusca.value = '';
}

// Chamada pelo botão "Trocar": volta ao estado inicial.
function limparProduto() {
  campoProdutoId.value = '';
  areaEscolhido.hidden = true;
  areaBusca.hidden = false;
  areaNovo.hidden = false;
}

document.getElementById('trocar-produto').addEventListener('click', limparProduto);
