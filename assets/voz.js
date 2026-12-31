// =====================================================================
// assets/voz.js
// Cadastro por VOZ, usado na página de cadastro. A pessoa toca no
// botão 🎤 e fala, por exemplo:
//     "arroz branco 5 quilos marca Tio João valor 29 e 90"
// O navegador transforma a fala em texto (reconhecimento de voz), e este
// código separa o texto em PRODUTO, MARCA e VALOR e preenche o formulário.
// A pessoa sempre confere e corrige os campos antes de salvar.
//
// REQUISITOS: internet e página em HTTPS (ou localhost).
//   - Android (Samsung etc.): use o Google Chrome.
//   - iPhone: use o Safari. Pode ser preciso ativar o "Ditado" em
//     Ajustes > Geral > Teclado.
//   - Computador: Chrome ou Edge. O Firefox não tem esse recurso.
// Palavras-chave que o código procura: "marca" e "valor" (ou "preço").
// =====================================================================

const botaoVoz = document.getElementById('botao-voz');
const avisoVoz = document.getElementById('aviso-voz');

// O nome do recurso muda de navegador para navegador, então testamos os dois.
const Reconhecimento = window.SpeechRecognition || window.webkitSpeechRecognition;

if (!Reconhecimento) {
  // Navegador sem suporte: desliga o botão e explica.
  botaoVoz.disabled = true;
  avisoVoz.textContent = 'Este navegador não suporta reconhecimento de voz. No Android use o Google Chrome; no iPhone, o Safari.';
} else {
  let reconhecedor = null;   // o "ouvido" do navegador
  let ouvindo = false;       // true enquanto o microfone está ligado

  botaoVoz.addEventListener('click', () => {
    // Se já está ouvindo, o clique encerra a gravação.
    if (ouvindo) {
      reconhecedor.stop();
      return;
    }

    reconhecedor = new Reconhecimento();
    reconhecedor.lang = 'pt-BR';          // português do Brasil
    reconhecedor.interimResults = false;  // só devolve a frase final
    reconhecedor.continuous = false;      // para sozinho ao terminar de falar
    reconhecedor.maxAlternatives = 1;

    // Microfone ligou.
    reconhecedor.onstart = () => {
      ouvindo = true;
      botaoVoz.textContent = '🛑 Ouvindo... toque para parar';
      avisoVoz.textContent = 'Fale agora. Ex.: "arroz branco 5 quilos marca Tio João valor 29 e 90"';
    };

    // Chegou o texto reconhecido.
    reconhecedor.onresult = (evento) => {
      const texto = evento.results[0][0].transcript;   // frase reconhecida
      preencherPelaFala(texto);
    };

    // Algo deu errado: traduz o código do erro em uma mensagem clara.
    reconhecedor.onerror = (evento) => {
      const mensagens = {
        'not-allowed': 'Permita o uso do microfone no navegador para usar a voz.',
        'service-not-allowed': 'Permita o microfone. No iPhone, pode ser preciso ativar o Ditado em Ajustes > Geral > Teclado.',
        'no-speech': 'Não ouvi nada. Toque no botão e tente de novo.',
        'audio-capture': 'Não encontrei um microfone.',
        'network': 'Sem internet para reconhecer a voz.',
      };
      avisoVoz.textContent = mensagens[evento.error] || 'Não foi possível reconhecer a voz. Tente novamente.';
    };

    // Terminou de ouvir (por qualquer motivo): volta o botão ao normal.
    reconhecedor.onend = () => {
      ouvindo = false;
      botaoVoz.textContent = '🎤 Falar produto, marca e valor';
    };

    reconhecedor.start();
  });
}

// ---------- PREENCHER O FORMULÁRIO ----------

function preencherPelaFala(texto) {
  const dados = interpretarFala(texto);

  // Cadastro por voz cria um produto NOVO: volta ao modo "produto novo"
  // (função definida em produto-lista.js).
  if (typeof limparProduto === 'function') {
    limparProduto();
  }

  if (dados.nome) document.getElementById('nome').value = primeiraMaiuscula(dados.nome);
  if (dados.marca) document.getElementById('marca').value = iniciaisMaiusculas(dados.marca);
  if (dados.valor) document.getElementById('valor').value = dados.valor;

  // Mostra o que foi entendido e avisa o que faltou.
  const faltou = [];
  if (!dados.nome) faltou.push('produto');
  if (!dados.marca) faltou.push('marca');
  if (!dados.valor) faltou.push('valor');

  avisoVoz.textContent =
    'Entendi: "' + texto + '". ' +
    (faltou.length
      ? 'Não identifiquei: ' + faltou.join(', ') + '. Preencha à mão.'
      : 'Confira os campos e corrija se precisar.');
}

// ---------- SEPARAR PRODUTO, MARCA E VALOR ----------

// Recebe a frase e devolve { nome, marca, valor }.
// Estrutura esperada: [produto] marca [marca] valor [preço]
function interpretarFala(texto) {
  let resto = texto.toLowerCase().replace(/\s+/g, ' ').trim();
  let valorTexto = '';
  let marca = '';

  // Procura a palavra isolada (com espaço antes e depois). Não usamos \b
  // porque ele não funciona bem com letras acentuadas como o "ç" de "preço".
  const regValor = /(^|\s)(valor|preço|preco)(?=\s|$)/;
  const regMarca = /(^|\s)marca(?=\s|$)/;

  // 1) VALOR: tudo que vem depois da palavra "valor" (ou "preço").
  const achouValor = resto.match(regValor);
  if (achouValor) {
    valorTexto = resto.slice(achouValor.index + achouValor[0].length);
    resto = resto.slice(0, achouValor.index).trim();
  } else {
    // Sem a palavra "valor": tenta achar um preço no FIM da frase,
    // como "29 reais e 90 centavos" ou "29,90".
    const fim = resto.match(/(\d+\s*(?:reais|real)(?:\s*e\s*\d{1,2}(?:\s*centavos?)?)?|\d+[.,]\d{1,2})\s*$/);
    if (fim) {
      valorTexto = fim[0];
      resto = resto.slice(0, fim.index).trim();
    }
  }

  // Se a pessoa falou o valor ANTES da marca ("valor 29 marca tio joão"),
  // a palavra "marca" caiu dentro do texto do valor: separamos aqui.
  const marcaNoValor = valorTexto.match(regMarca);
  if (marcaNoValor) {
    marca = valorTexto.slice(marcaNoValor.index + marcaNoValor[0].length).trim();
    valorTexto = valorTexto.slice(0, marcaNoValor.index).trim();
  }

  // 2) MARCA: tudo que vem depois da palavra "marca". O que vem antes é o produto.
  const achouMarca = resto.match(regMarca);
  if (achouMarca) {
    if (!marca) {
      marca = resto.slice(achouMarca.index + achouMarca[0].length).trim();
    }
    resto = resto.slice(0, achouMarca.index).trim();
  }

  return { nome: resto, marca: marca, valor: interpretarPreco(valorTexto) };
}

// Entende o preço falado e devolve no formato "29,90" (ou "" se não entendeu).
// Obs.: o Chrome costuma devolver os números já em dígitos (29, não "vinte e nove").
function interpretarPreco(texto) {
  // Tira "R$" e espaços repetidos.
  const t = texto.toLowerCase().replace(/r\$/g, ' ').replace(/\s+/g, ' ').trim();
  if (!t) return '';

  // Formato com vírgula ou ponto: "29,90", "29.90" ou "29,5" (= 29,50).
  let achou = t.match(/(\d+)[.,](\d{1,2})(?!\d)/);
  if (achou) {
    return achou[1] + ',' + achou[2].padEnd(2, '0');
  }

  // Formato falado: "29 reais e 90 centavos", "29 reais e 90" ou "29 e 90".
  achou = t.match(/(\d+)\s*(?:reais|real)?\s*e\s*(\d{1,2})(?!\d)/);
  if (achou) {
    return achou[1] + ',' + achou[2].padStart(2, '0');
  }

  // Só o número inteiro: "29" ou "29 reais".
  achou = t.match(/(\d+)/);
  if (achou) {
    return achou[1] + ',00';
  }

  return '';   // não achou nenhum número
}

// "tio joão" vira "Tio João" (primeira letra de cada palavra maiúscula).
function iniciaisMaiusculas(texto) {
  return texto.replace(/(^|\s)(\S)/g, (tudo, espaco, letra) => espaco + letra.toUpperCase());
}

// "arroz branco" vira "Arroz branco" (só a primeira letra maiúscula).
function primeiraMaiuscula(texto) {
  return texto.charAt(0).toUpperCase() + texto.slice(1);
}
