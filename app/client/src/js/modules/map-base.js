import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

export { L };

const house = (fill, window, size) => `<svg width="${size}" height="${size * 1.32}" viewBox="0 0 50 66" aria-hidden="true"><path fill="${fill}" stroke="#fff" stroke-width="3" stroke-linejoin="round" d="M25 64 12 46H2V20L25 2l23 18v26H38z"/><path fill="${window}" d="M18 20h14v16H18z"/></svg>`;

export const pinIcon = (current = false) => {
  const size = current ? 46 : 36;
  return L.divIcon({
    className: `dg-pin${current ? ' is-current' : ''}`,
    html: current ? house('#0C3B29', '#FFC83D', size) : house('#00693E', '#fff', size),
    iconSize: [size, size * 1.32],
    iconAnchor: [size / 2, size * 1.28],
  });
};

export function createMap(element, tiles) {
  const map = L.map(element, { zoomControl: false, scrollWheelZoom: true });
  map.attributionControl.setPrefix(false);
  L.control.zoom({ position: 'topright', zoomInTitle: 'Hineinzoomen', zoomOutTitle: 'Herauszoomen' }).addTo(map);
  L.tileLayer(tiles, { maxZoom: 19, attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>-Mitwirkende' }).addTo(map);
  return map;
}
