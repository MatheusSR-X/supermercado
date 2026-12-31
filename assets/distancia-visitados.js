// =====================================================================
// assets/distancia-visitados.js
// Usado na aba "Visitados". Descobre onde a pessoa está (GPS) e escreve,
// em cada supermercado da lista, a distância até ele. Assim dá para
// perceber quando um mercado visitado é de outra cidade (muito longe).
// Depende de distancia.js (carregado antes), que tem as funções de cálculo.
// =====================================================================

// A partir desta distância avisamos que o mercado fica longe (15 km,
// o mesmo limite máximo do raio de busca dos "Próximos").
const DISTANCIA_LONGE_METROS = 15000;

// Cada cartão de mercado com coordenadas tem os atributos data-lat e
// data-lon (colocados pelo PHP em index.php).
const cartoes = document.querySelectorAll('[data-lat]');

if (cartoes.length > 0 && navigator.geolocation) {
  // Pede a posição. Se a pessoa negar o GPS, não mostramos distância.
  navigator.geolocation.getCurrentPosition(
    (posicao) => {
      const minhaLat = posicao.coords.latitude;
      const minhaLon = posicao.coords.longitude;

      cartoes.forEach((cartao) => {
        // dataset.lat lê o atributo data-lat; parseFloat converte texto em número.
        const lat = parseFloat(cartao.dataset.lat);
        const lon = parseFloat(cartao.dataset.lon);
        if (isNaN(lat) || isNaN(lon)) {
          return;   // sem coordenadas válidas: pula este mercado
        }

        const metros = calcularDistanciaMetros(minhaLat, minhaLon, lat, lon);
        const campo = cartao.querySelector('.distancia');   // espaço reservado no cartão
        if (!campo) {
          return;
        }

        campo.textContent = '📍 ' + formatarDistancia(metros);
        // Se estiver muito longe, destaca em laranja e avisa.
        if (metros > DISTANCIA_LONGE_METROS) {
          campo.classList.add('longe');
          campo.textContent += ' · longe de você';
        }
      });
    },
    () => {
      // GPS negado ou indisponível: simplesmente não mostra a distância.
    },
    { timeout: 15000 }   // desiste após 15 segundos
  );
}
