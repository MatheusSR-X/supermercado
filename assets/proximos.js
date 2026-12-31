// =====================================================================
// assets/proximos.js
// JavaScript que roda NO CELULAR (navegador). Ele:
//   1) pede a localização (GPS);
//   2) pergunta ao OpenStreetMap quais supermercados há dentro do raio
//      escolhido pela pessoa (de 1 a 15 km);
//   3) calcula a distância até cada um e mostra do mais perto ao mais longe;
//   4) ao tocar em um, avisa o PHP e abre a página dele.
// IMPORTANTE: o navegador só libera o GPS em páginas HTTPS (ou localhost).
// =====================================================================

// ---------- CONFIGURAÇÕES (pode ajustar estes números) ----------
const LIMITE_MAXIMO_KM = 15;   // raio máximo permitido (evita lista bagunçada)
const RAIO_PADRAO_KM = 3;      // raio usado se o valor escolhido for inválido
const MAXIMO_RESULTADOS = 40;  // quantos mercados mostrar, no máximo

// ---------- ELEMENTOS DA PÁGINA ----------
const status = document.getElementById('status');          // mensagens para a pessoa
const lista = document.getElementById('lista-proximos');   // onde os cartões aparecem
const seletorRaio = document.getElementById('raio');       // menu "Raio de busca"

// Guarda a posição da pessoa depois que o GPS responde, para podermos
// refazer a busca (ao mudar o raio) sem pedir o GPS de novo.
let posicaoAtual = null;

// Número da busca em andamento. Se a pessoa trocar o raio rapidamente,
// ignoramos as respostas das buscas antigas.
let numeroBusca = 0;

// ---------- RAIO ESCOLHIDO ----------

// Se a pessoa já escolheu um raio antes, recupera do celular (localStorage).
try {
  const salvo = parseInt(localStorage.getItem('raio_km'), 10);
  const opcaoExiste = Array.from(seletorRaio.options).some((o) => parseInt(o.value, 10) === salvo);
  if (opcaoExiste && salvo >= 1 && salvo <= LIMITE_MAXIMO_KM) {
    seletorRaio.value = String(salvo);
  }
} catch (erro) {
  // Se o navegador bloquear o localStorage, seguimos com o raio padrão.
}

// Devolve o raio em km, sempre entre 1 e o limite máximo.
function raioEmKm() {
  const valor = parseInt(seletorRaio.value, 10);
  if (isNaN(valor) || valor < 1) {
    return RAIO_PADRAO_KM;
  }
  return Math.min(valor, LIMITE_MAXIMO_KM);   // nunca passa de 15
}

// Quando a pessoa muda o raio: guarda a escolha e refaz a busca.
seletorRaio.addEventListener('change', () => {
  try {
    localStorage.setItem('raio_km', String(raioEmKm()));
  } catch (erro) {
    // Sem localStorage: apenas não lembra da escolha na próxima vez.
  }
  if (posicaoAtual) {
    buscarMercados();
  }
});

// ---------- GPS ----------

// Verifica se o navegador tem suporte a GPS.
if (!navigator.geolocation) {
  status.textContent = 'Seu navegador não suporta localização.';
} else {
  // Pede a posição. Se a pessoa permitir, chama "aoObterPosicao";
  // se negar ou falhar, chama "aoFalhar".
  navigator.geolocation.getCurrentPosition(aoObterPosicao, aoFalhar, {
    enableHighAccuracy: true,   // pede a localização mais precisa
    timeout: 15000,             // desiste após 15 segundos
  });
}

// Chamada quando o GPS responde com sucesso.
function aoObterPosicao(posicao) {
  posicaoAtual = {
    lat: posicao.coords.latitude,
    lon: posicao.coords.longitude,
  };
  buscarMercados();
}

// Mostra a mensagem certa quando o GPS não funciona.
function aoFalhar() {
  status.textContent = 'Não conseguimos acessar sua localização. Permita o acesso no navegador.';
}

// ---------- BUSCA NO OPENSTREETMAP ----------

// "async" permite usar "await" (esperar uma resposta da internet).
async function buscarMercados() {
  const minhaBusca = ++numeroBusca;   // identifica esta busca
  const raioKm = raioEmKm();
  const raioMetros = raioKm * 1000;
  const { lat, lon } = posicaoAtual;

  lista.innerHTML = '';               // limpa a lista anterior
  status.textContent = 'Procurando supermercados num raio de ' + raioKm + ' km...';

  // Consulta na linguagem do Overpass (API do OpenStreetMap):
  // "pontos (node) E prédios (way) marcados como supermercado dentro do
  // raio". "out center" devolve o ponto central dos prédios.
  const consulta =
    '[out:json][timeout:25];(' +
    'node["shop"="supermarket"](around:' + raioMetros + ',' + lat + ',' + lon + ');' +
    'way["shop"="supermarket"](around:' + raioMetros + ',' + lat + ',' + lon + ');' +
    ');out center;';

  try {
    const resposta = await fetch('https://overpass-api.de/api/interpreter', {
      method: 'POST',
      body: 'data=' + encodeURIComponent(consulta),
    });
    const dados = await resposta.json();

    // Se a pessoa já iniciou outra busca (trocou o raio), ignora esta.
    if (minhaBusca !== numeroBusca) {
      return;
    }

    // Converte o formato do OpenStreetMap para o formato que o nosso PHP espera.
    const mercados = [];
    dados.elements.forEach((el) => {
      // Pontos têm lat/lon direto; prédios têm o ponto central em "center".
      const latMercado = el.lat !== undefined ? el.lat : el.center && el.center.lat;
      const lonMercado = el.lon !== undefined ? el.lon : el.center && el.center.lon;
      if (latMercado === undefined || lonMercado === undefined) {
        return;   // sem coordenadas: não dá para usar
      }
      const tags = el.tags || {};
      mercados.push({
        osm_id: el.type + '/' + el.id,   // ex.: "node/123" ou "way/456"
        nome: tags.name || 'Supermercado sem nome',
        endereco: [tags['addr:street'], tags['addr:housenumber']].filter(Boolean).join(', '),
        latitude: latMercado,
        longitude: lonMercado,
        // Distância em metros, em linha reta, até a pessoa.
        distancia: calcularDistanciaMetros(lat, lon, latMercado, lonMercado),
      });
    });

    if (mercados.length === 0) {
      status.textContent = 'Nenhum supermercado encontrado num raio de ' + raioKm + ' km. Tente aumentar o raio.';
      return;
    }

    // Ordena do mais perto para o mais longe.
    mercados.sort((a, b) => a.distancia - b.distancia);

    // Mostra só os mais próximos, para a lista não ficar enorme.
    const mostrados = mercados.slice(0, MAXIMO_RESULTADOS);
    status.textContent =
      mercados.length > MAXIMO_RESULTADOS
        ? 'Mostrando os ' + MAXIMO_RESULTADOS + ' mais próximos (de ' + mercados.length + ') num raio de ' + raioKm + ' km.'
        : mostrados.length + ' supermercado(s) num raio de ' + raioKm + ' km.';
    mostrados.forEach(mostrarMercado);
  } catch (erro) {
    if (minhaBusca === numeroBusca) {
      status.textContent = 'Não foi possível buscar os supermercados. Tente novamente.';
    }
  }
}

// ---------- DISTÂNCIA ----------
// As funções calcularDistanciaMetros() e formatarDistancia() ficam em
// assets/distancia.js (carregado antes deste arquivo em index.php).

// ---------- CARTÃO NA TELA ----------

// Cria na tela o "cartão" clicável de um supermercado.
function mostrarMercado(mercado) {
  const cartao = document.createElement('a');
  cartao.className = 'cartao';
  cartao.href = '#';

  // textContent (e não innerHTML) é seguro: trata o nome como texto puro.
  const nome = document.createElement('strong');
  nome.textContent = mercado.nome;
  cartao.appendChild(nome);

  // Linha com a distância até o supermercado.
  const distancia = document.createElement('span');
  distancia.className = 'distancia';
  distancia.textContent = '📍 ' + formatarDistancia(mercado.distancia);
  cartao.appendChild(distancia);

  if (mercado.endereco) {
    const endereco = document.createElement('span');
    endereco.className = 'pequeno';
    endereco.textContent = mercado.endereco;
    cartao.appendChild(endereco);
  }

  // Ao tocar: envia o mercado ao PHP (api/abrir.php), que salva no banco
  // e registra a visita. Depois abrimos a página do supermercado.
  cartao.addEventListener('click', async (evento) => {
    evento.preventDefault();   // não deixa o link "#" recarregar a página

    // A distância só serve para exibir; não precisa ir para o banco.
    const { distancia: _ignorada, ...dadosMercado } = mercado;

    try {
      const resposta = await fetch('api/abrir.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(dadosMercado),
      });
      const resultado = await resposta.json();
      if (resultado.id) {
        window.location.href = 'supermercado.php?id=' + resultado.id;
      } else {
        alert(resultado.erro || 'Erro ao abrir o supermercado.');
      }
    } catch (erro) {
      alert('Erro de conexão.');
    }
  });

  lista.appendChild(cartao);
}
