import { L, createMap, pinIcon } from './map-base.js';
import 'leaflet.markercluster';
import 'leaflet.markercluster/dist/MarkerCluster.css';

const REMEMBER = 'dg-map';
const stored = () => { try { return localStorage.getItem(REMEMBER) === '1'; } catch { return false; } };
const remember = () => { try { localStorage.setItem(REMEMBER, '1'); } catch { /* private mode */ } };

export function initMemberMap(root) {
  const consent = root.querySelector('[data-map-consent]');
  const card = root.querySelector('[data-card]');
  const body = root.querySelector('[data-card-body]');
  const close = root.querySelector('[data-card-close]');
  const markers = new Map();
  let clusters = null;
  let map = null;
  let current = null;
  let opener = null;

  const highlight = (id) => {
    markers.get(current)?.setIcon(pinIcon(false));
    current = id;
    markers.get(id)?.setIcon(pinIcon(true));
    document.querySelectorAll('[data-entry]').forEach((el) => {
      if (Number(el.dataset.entry) === id) el.setAttribute('aria-current', 'true'); else el.removeAttribute('aria-current');
    });
  };

  const open = async (id) => {
    highlight(id);
    try {
      const response = await fetch(`${root.dataset.entryUrl}/${id}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      if (response.redirected || (!response.ok && response.status !== 429)) throw new Error(String(response.status));
      body.innerHTML = await response.text();
    } catch {
      body.textContent = 'Der Eintrag lässt sich gerade nicht laden. Bitte laden Sie die Seite neu.';
    }
    card.hidden = false;
    close.hidden = false;
    card.focus({ preventScroll: true });
    if (matchMedia('(max-width: 991.98px)').matches) root.scrollIntoView({ block: 'start' });
  };

  close.addEventListener('click', () => { card.hidden = true; highlight(null); opener?.focus(); });
  if (!card.hidden) close.hidden = false;

  document.querySelectorAll('[data-entry]').forEach((link) => link.addEventListener('click', (event) => {
    if (event.metaKey || event.ctrlKey || event.shiftKey) return;
    event.preventDefault();
    opener = link;
    const id = Number(link.dataset.entry);
    const marker = markers.get(id);
    if (marker && map) clusters.zoomToShowLayer(marker, () => map.panTo(marker.getLatLng()));
    open(id);
  }));

  const load = async () => {
    consent.hidden = true;
    const { points, centre } = await (await fetch(root.dataset.points)).json();
    map = createMap(root.querySelector('[data-map-canvas]'), root.dataset.tiles);
    clusters = L.markerClusterGroup({
      showCoverageOnHover: false,
      maxClusterRadius: 60,
      animate: !matchMedia('(prefers-reduced-motion: reduce)').matches,
      iconCreateFunction: (cluster) => {
        const count = cluster.getChildCount();
        const size = Math.round(40 + Math.min(20, Math.sqrt(count)));
        return L.divIcon({ className: 'dg-cluster', html: `<span>${count}</span>`, iconSize: [size, size] });
      },
    });
    points.forEach(([id, lat, lon, label]) => {
      const marker = L.marker([lat, lon], { icon: pinIcon(false), title: label, alt: label });
      marker.on('click', () => { opener = null; open(id); });
      markers.set(id, marker);
      clusters.addLayer(marker);
    });
    map.addLayer(clusters);
    if (points.length) map.fitBounds(clusters.getBounds(), { padding: [40, 40], maxZoom: 13 });
    else if (centre) map.setView([centre.lat, centre.lon], 10);
    else map.setView([51.2, 10.4], 6);
    const selected = Number(new URLSearchParams(location.search).get('eintrag'));
    if (selected) highlight(selected);
  };

  consent.querySelector('[data-map-load]').addEventListener('click', () => {
    if (consent.querySelector('[data-map-remember]').checked) remember();
    load();
  });
  if (stored()) load(); else consent.hidden = false;
}
