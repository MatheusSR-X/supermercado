// =====================================================================
// assets/carrinho.js
// Carrinho da página de um supermercado. Permite escolher itens da lista,
// definir a quantidade de cada um e ver o VALOR FINAL.
// É só uma calculadora: não faz compra de verdade. O carrinho fica salvo
// no próprio celular (localStorage), separado para cada supermercado,
// então não se perde ao recarregar a página.
// =====================================================================

// ---------- DADOS ----------
// Lê o JSON que o PHP colocou na página (todos os produtos do mercado).
// Formato: { mercadoId: 3, produtos: { "12": {nome, marca, valor}, ... } }
const dados = JSON.parse(document.getElementById('dados-carrinho').textContent);
const produtos = dados.produtos || {};

const CHAVE_SALVA = 'carrinho_mercado_' + dados.mercadoId;  // nome da "gaveta" no celular
const QUANTIDADE_MAXIMA = 99;                                // limite por item

// O carrinho: relaciona o id do produto com a quantidade. Ex.: { "12": 2 }
let carrinho = {};

// ---------- ELEMENTOS DA PÁGINA ----------
const barra = document.getElementById('barra-carrinho');
const resumo = document.getElementById('resumo-carrinho');
const painel = document.getElementById('painel-carrinho');
const listaCarrinho = document.getElementById('lista-carrinho');
const botaoVer = document.getElementById('ver-carrinho');
const botaoLimpar = document.getElementById('limpar-carrinho');

// ---------- SALVAR E CARREGAR ----------

// Recupera o carrinho salvo, ignorando produtos que não existem mais
// (por exemplo, itens que foram excluídos do mercado).
try {
  const salvo = JSON.parse(localStorage.getItem(CHAVE_SALVA) || '{}');
  Object.keys(salvo).forEach((id) => {
    const quantidade = parseInt(salvo[id], 10);
    if (produtos[id] && quantidade > 0) {
      carrinho[id] = Math.min(quantidade, QUANTIDADE_MAXIMA);
    }
  });
} catch (erro) {
  // Se o navegador bloquear o localStorage, começamos com o carrinho vazio.
}

// Guarda o carrinho no celular.
function salvar() {
  try {
    localStorage.setItem(CHAVE_SALVA, JSON.stringify(carrinho));
  } catch (erro) {
    // Sem localStorage: o carrinho só vale até recarregar a página.
  }
}

// ---------- CÁLCULOS ----------

// Trabalhamos em CENTAVOS (números inteiros) para evitar erros de
// arredondamento, como 0,1 + 0,2 = 0,30000000000000004.
function paraCentavos(valor) {
  return Math.round(Number(valor) * 100);
}

// Transforma centavos em texto: 4570 vira "R$ 45,70".
function formatarReais(centavos) {
  return (centavos / 100).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
}

// Soma as quantidades e os valores de todo o carrinho.
function calcularTotais() {
  let itens = 0;
  let centavos = 0;
  Object.keys(carrinho).forEach((id) => {
    itens += carrinho[id];
    centavos += carrinho[id] * paraCentavos(produtos[id].valor);
  });
  return { itens, centavos };
}

// ---------- AÇÕES ----------

// Soma (ou subtrai) a quantidade de um produto. Chegou a zero: sai do carrinho.
function alterarQuantidade(id, diferenca) {
  const nova = (carrinho[id] || 0) + diferenca;
  if (nova <= 0) {
    delete carrinho[id];
  } else {
    carrinho[id] = Math.min(nova, QUANTIDADE_MAXIMA);
  }
  salvar();
  atualizarTela();
}

// ---------- DESENHAR NA TELA ----------

// Atualiza tudo o que depende do carrinho: botões dos itens, barra e painel.
function atualizarTela() {
  // 1) Cada item da lista: mostra o botão 🛒 ou o contador com + e −.
  document.querySelectorAll('.item[data-produto]').forEach((item) => {
    const id = item.dataset.produto;
    const quantidade = carrinho[id] || 0;

    item.querySelector('.cart-add').hidden = quantidade > 0;       // some se já está no carrinho
    item.querySelector('.cart-stepper').hidden = quantidade === 0; // aparece se está
    item.querySelector('.cart-qtd').textContent = quantidade;
    item.classList.toggle('no-carrinho', quantidade > 0);          // destaca o item
  });

  // 2) Barra de baixo: só aparece se houver itens.
  const { itens, centavos } = calcularTotais();
  barra.hidden = itens === 0;
  resumo.textContent = '🛒 ' + itens + (itens === 1 ? ' item' : ' itens') + ' · ' + formatarReais(centavos);

  // 3) Painel com a lista: se o carrinho esvaziou, fecha o painel.
  if (itens === 0) {
    painel.hidden = true;
    botaoVer.textContent = 'Ver itens';
  }
  montarPainel(centavos);
}

// Monta as linhas do painel: "2 × Arroz — Tio João ........ R$ 59,80".
function montarPainel(totalCentavos) {
  listaCarrinho.innerHTML = '';   // limpa o conteúdo anterior

  Object.keys(carrinho).forEach((id) => {
    const produto = produtos[id];
    const linha = document.createElement('div');
    linha.className = 'preco-linha';

    // textContent trata o texto como texto puro (seguro).
    const descricao = document.createElement('span');
    descricao.textContent =
      carrinho[id] + ' × ' + produto.nome + (produto.marca ? ' — ' + produto.marca : '');

    const subtotal = document.createElement('span');
    subtotal.textContent = formatarReais(carrinho[id] * paraCentavos(produto.valor));

    linha.appendChild(descricao);
    linha.appendChild(subtotal);
    listaCarrinho.appendChild(linha);
  });

  // Linha final com o total.
  const linhaTotal = document.createElement('div');
  linhaTotal.className = 'preco-linha melhor';
  const rotulo = document.createElement('span');
  rotulo.textContent = 'Total';
  const valorTotal = document.createElement('span');
  valorTotal.textContent = formatarReais(totalCentavos);
  linhaTotal.appendChild(rotulo);
  linhaTotal.appendChild(valorTotal);
  listaCarrinho.appendChild(linhaTotal);
}

// ---------- LIGAR OS BOTÕES ----------

// Para cada item da lista, liga os botões 🛒, + e −.
document.querySelectorAll('.item[data-produto]').forEach((item) => {
  const id = item.dataset.produto;
  item.querySelector('.cart-add').addEventListener('click', () => alterarQuantidade(id, 1));
  item.querySelector('.cart-mais').addEventListener('click', () => alterarQuantidade(id, 1));
  item.querySelector('.cart-menos').addEventListener('click', () => alterarQuantidade(id, -1));
});

// Botão "Ver itens" / "Ocultar": abre e fecha o painel do carrinho.
botaoVer.addEventListener('click', () => {
  painel.hidden = !painel.hidden;
  botaoVer.textContent = painel.hidden ? 'Ver itens' : 'Ocultar';
});

// Botão "Limpar": esvazia o carrinho (depois de confirmar).
botaoLimpar.addEventListener('click', () => {
  if (confirm('Esvaziar o carrinho deste supermercado?')) {
    carrinho = {};
    salvar();
    atualizarTela();
  }
});

// Desenha a tela uma primeira vez, com o carrinho recuperado do celular.
atualizarTela();
