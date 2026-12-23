/** The member's own point: found from the address, moved by hand. Works without it, too: the address is enough. */
export function initPin(root) {
  const form = root.closest('form');
  const status = root.querySelector('[data-pin-status]');
  const canvas = root.querySelector('[data-pin-map]');
  const button = root.querySelector('[data-pin-open]');
  const lat = form.querySelector('#Latitude');
  const lon = form.querySelector('#Longitude');
  let map = null;
  let marker = null;
  root.querySelector('[data-pin-ui]').hidden = false;

  const locate = async () => {
    const data = new FormData();
    ['Street', 'PostalCode', 'City', 'Country', 'SecurityID'].forEach((name) => data.set(name, form.querySelector(`[name="${name}"]`)?.value ?? ''));
    const response = await fetch(root.dataset.url, { method: 'POST', body: data });
    const point = response.ok ? await response.json() : null;
    return point?.lat !== undefined ? [point.lat, point.lon] : null;
  };

  const store = ({ lat: a, lng: o }) => { lat.value = a.toFixed(6); lon.value = o.toFixed(6); };

  button.addEventListener('click', async () => {
    button.disabled = true;
    status.textContent = 'Wir suchen Ihre Adresse …';
    try {
      const own = parseFloat(lat.value.replace(',', '.')) && !map ? [parseFloat(lat.value.replace(',', '.')), parseFloat(lon.value.replace(',', '.'))] : null;
      const point = own ?? await locate();
      const { L, createMap, pinIcon } = await import('./map-base.js');
      canvas.hidden = false;
      map ??= createMap(canvas, root.dataset.tiles);
      map.setView(point ?? [51.2, 10.4], point ? 16 : 6);
      if (!marker) {
        marker = L.marker(map.getCenter(), { icon: pinIcon(true), draggable: true, title: 'Ihr Schlaf-Ort', alt: 'Ihr Schlaf-Ort' }).addTo(map);
        marker.on('dragend', () => store(marker.getLatLng()));
        map.on('click', (event) => { marker.setLatLng(event.latlng); store(event.latlng); });
      }
      if (point) {
        marker.setLatLng(point);
        store(marker.getLatLng());
        status.textContent = 'Stimmt der Punkt? Ziehen Sie das Haus an die richtige Stelle oder klicken Sie auf die Karte.';
      } else {
        status.textContent = 'Diese Adresse haben wir nicht gefunden. Klicken Sie auf der Karte auf die richtige Stelle.';
      }
      button.textContent = 'Adresse neu suchen';
    } catch {
      status.textContent = 'Die Karte lässt sich gerade nicht laden. Das macht nichts, wir setzen den Punkt aus Ihrer Adresse.';
    }
    button.disabled = false;
  });
}
