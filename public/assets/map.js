// Story map on the exhibition page and the location picker on the operator page. Leaflet with OpenStreetMap tiles.
(() => {
  'use strict';
  const tiles = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
  const attribution = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> 기여자';
  const escape = value => String(value ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const pinIcon = number => L.divIcon({ className: 'story-pin', html: `<span>${escape(number)}</span>`, iconSize: [44, 44], iconAnchor: [22, 22], popupAnchor: [0, -20] });
  const failed = (box, message) => { box.classList.add('is-unavailable'); const note = document.createElement('p'); note.className = 'story-map-note'; note.textContent = message; box.append(note); };

  function exhibitionMap(box) {
    const canvas = box.querySelector('.story-map-canvas');
    const center = JSON.parse(box.dataset.center || '[33.5264,126.6198]');
    const points = JSON.parse(box.dataset.points || '[]');
    // One-finger drags scroll the page on phones; the zoom buttons and two-finger pinch still work.
    const map = L.map(canvas, { scrollWheelZoom: false, zoomControl: true, dragging: !L.Browser.mobile }).setView(center, 14);
    L.tileLayer(tiles, { maxZoom: 19, attribution }).addTo(map);
    const markers = points.map(point => L.marker([point.lat, point.lng], { icon: pinIcon(String(point.id).padStart(2, '0')), title: point.name || point.label, keyboard: true })
      .bindPopup(`<strong>${escape(point.name || point.label)}</strong>${point.food ? `<span>${escape(point.food)}</span>` : ''}${point.place ? `<small>${escape(point.place)}</small>` : ''}<a href="/story.html?id=${Number(point.id)}">이야기 보기</a>`)
      .addTo(map));
    if (markers.length > 1) map.fitBounds(L.featureGroup(markers).getBounds().pad(0.3), { maxZoom: 16 });
    else if (markers.length === 1) map.setView(markers[0].getLatLng(), 15);
    canvas.addEventListener('focus', () => map.scrollWheelZoom.enable());
    canvas.addEventListener('blur', () => map.scrollWheelZoom.disable());
  }

  function locationPicker(box) {
    const lat = document.getElementById(box.dataset.lat), lng = document.getElementById(box.dataset.lng);
    const center = JSON.parse(box.dataset.center || '[33.5264,126.6198]');
    const current = lat.value && lng.value ? [Number(lat.value), Number(lng.value)] : null;
    const map = L.map(box.querySelector('.story-map-canvas')).setView(current || center, current ? 16 : 14);
    L.tileLayer(tiles, { maxZoom: 19, attribution }).addTo(map);
    let marker = current ? L.marker(current, { icon: pinIcon(box.dataset.number || '') }).addTo(map) : null;
    const place = latlng => {
      lat.value = latlng.lat.toFixed(6); lng.value = latlng.lng.toFixed(6);
      if (marker) marker.setLatLng(latlng); else marker = L.marker(latlng, { icon: pinIcon(box.dataset.number || '') }).addTo(map);
    };
    map.on('click', event => place(event.latlng));
    [lat, lng].forEach(field => field.addEventListener('change', () => {
      if (lat.value && lng.value && !Number.isNaN(Number(lat.value)) && !Number.isNaN(Number(lng.value))) place(L.latLng(Number(lat.value), Number(lng.value)));
    }));
    document.querySelector('[data-clear-location]')?.addEventListener('click', () => { lat.value = ''; lng.value = ''; if (marker) { marker.remove(); marker = null; } });
  }

  function init() {
    const boxes = [...document.querySelectorAll('[data-story-map], [data-location-picker]')];
    if (!boxes.length) return;
    if (!window.L) { boxes.forEach(box => failed(box, '지도를 불러오지 못했습니다. 목록에서 같은 이야기를 볼 수 있습니다.')); return; }
    boxes.forEach(box => {
      try { box.hasAttribute('data-location-picker') ? locationPicker(box) : exhibitionMap(box); }
      catch (error) { console.error(error); failed(box, '지도를 불러오지 못했습니다.'); }
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
