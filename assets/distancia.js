// =====================================================================
// assets/distancia.js
// Funções de DISTÂNCIA usadas em mais de uma página:
//   - aba "Próximos"  (proximos.js)
//   - aba "Visitados" (distancia-visitados.js)
// Fica num arquivo só para não repetir o mesmo código em vários lugares.
// =====================================================================

// Calcula a distância em linha reta entre dois pontos do mapa, em metros
// (fórmula de Haversine, que considera a curvatura da Terra).
// Atenção: é em linha reta, o caminho real por ruas costuma ser maior.
function calcularDistanciaMetros(lat1, lon1, lat2, lon2) {
  const RAIO_TERRA = 6371000;                          // raio da Terra em metros
  const paraRadianos = (graus) => (graus * Math.PI) / 180;
  const dLat = paraRadianos(lat2 - lat1);
  const dLon = paraRadianos(lon2 - lon1);
  const a =
    Math.sin(dLat / 2) ** 2 +
    Math.cos(paraRadianos(lat1)) * Math.cos(paraRadianos(lat2)) * Math.sin(dLon / 2) ** 2;
  return 2 * RAIO_TERRA * Math.asin(Math.sqrt(a));
}

// Transforma metros em texto: "350 m" (menos de 1 km) ou "1,2 km".
function formatarDistancia(metros) {
  if (metros < 1000) {
    // Arredonda de 10 em 10 metros (o GPS não é tão preciso quanto isso).
    return Math.max(10, Math.round(metros / 10) * 10) + ' m';
  }
  // toFixed(1) = uma casa decimal; troca ponto por vírgula (padrão brasileiro).
  return (metros / 1000).toFixed(1).replace('.', ',') + ' km';
}
