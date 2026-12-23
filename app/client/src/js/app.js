import 'bootstrap/js/dist/offcanvas';

import { initToggles } from './modules/toggles.js';
import { initSteps } from './modules/steps.js';
import { initErrors } from './modules/errors.js';

const form = document.querySelector('[data-steps], [data-toggles]');
if (form) initToggles(form);
initSteps(document.querySelector('[data-steps]'));
initErrors();

// The map code (Leaflet) is only fetched where there is a map.
if (document.querySelector('[data-map]')) import('./modules/member-map.js').then((m) => m.initMemberMap(document.querySelector('[data-map]')));
if (document.querySelector('[data-pin]')) import('./modules/pin.js').then((m) => m.initPin(document.querySelector('[data-pin]')));
