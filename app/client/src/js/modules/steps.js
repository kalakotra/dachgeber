const euro = (cents) => `${cents % 100 === 0 ? cents / 100 : (cents / 100).toFixed(2).replace('.', ',')}\u00a0€`;

/** Splits the application form into five steps. The server checks everything again on submit. */
export function initSteps(form) {
  if (!form) return;
  const steps = [...form.querySelectorAll('[data-step]')];
  const nav = form.querySelector('[data-steps-nav]');
  const items = [...nav.children];
  const back = form.querySelector('[data-back]');
  const next = form.querySelector('[data-next]');
  const submit = form.querySelector('[data-submit]');
  const start = Number(form.dataset.start) || 1;
  let current = 0;
  let reached = form.querySelector('[aria-invalid="true"]') || document.getElementById('fehler') ? steps.length - 1 : 0;

  form.classList.add('is-enhanced');
  nav.hidden = false;

  const show = (index, focus = true) => {
    current = index;
    reached = Math.max(reached, index);
    steps.forEach((step, i) => { step.hidden = i !== index; });
    items.forEach((item, i) => {
      item.className = i === index ? 'is-current' : i < index ? 'is-done' : '';
      const button = item.firstElementChild;
      button.disabled = i > reached;
      if (i === index) button.setAttribute('aria-current', 'step'); else button.removeAttribute('aria-current');
    });
    back.hidden = index === 0;
    next.hidden = index === steps.length - 1;
    submit.hidden = index !== steps.length - 1;
    if (index === steps.length - 1) review();
    if (focus) {
      steps[index].querySelector('h2').focus({ preventScroll: true });
      form.scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    }
  };

  /** Only „is it filled in“; formats are the server's business. */
  const complete = () => {
    const visible = (el) => el.closest('[hidden]') === null || el.closest('[hidden]') === steps[current];
    const empty = [...steps[current].querySelectorAll('[aria-required="true"]')].filter((el) => visible(el) && !el.value.trim());
    steps[current].querySelectorAll('.dg-error[data-client]').forEach((el) => el.remove());
    steps[current].querySelectorAll('[data-client-invalid]').forEach((el) => { el.removeAttribute('aria-invalid'); el.removeAttribute('data-client-invalid'); el.classList.remove('is-invalid'); });
    empty.forEach((el) => {
      const message = document.createElement('p');
      message.className = 'dg-error';
      message.dataset.client = '';
      message.id = `${el.id}-client`;
      message.textContent = `Bitte füllen Sie „${el.labels[0].textContent.trim()}“ aus.`;
      el.after(message);
      el.setAttribute('aria-invalid', 'true');
      el.dataset.clientInvalid = '';
      el.classList.add('is-invalid');
      el.setAttribute('aria-describedby', [el.getAttribute('aria-describedby'), message.id].filter(Boolean).join(' '));
    });
    empty[0]?.focus();
    return empty.length === 0;
  };

  back.addEventListener('click', () => show(current - 1));
  next.addEventListener('click', () => { if (complete()) show(current + 1); });
  items.forEach((item, i) => item.firstElementChild.addEventListener('click', () => { if (i <= current || complete()) show(i); }));
  form.addEventListener('dg:reveal', (event) => {
    const index = steps.indexOf(event.target.closest('[data-step]'));
    if (index >= 0) show(index, false);
  });
  form.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && event.target.matches('input:not([type="checkbox"]):not([type="radio"])') && current < steps.length - 1) {
      event.preventDefault();
      next.click();
    }
  });

  const value = (name) => form.querySelector(`[name="${name}"]:checked`)?.value;
  const row = (term, text) => {
    const div = document.createElement('div');
    div.append(Object.assign(document.createElement('dt'), { textContent: term }), Object.assign(document.createElement('dd'), { textContent: text }));
    return div;
  };

  // Fee summary
  const fees = JSON.parse(form.dataset.fees);
  const summary = form.querySelector('[data-summary]');
  const updateFees = () => {
    const annual = value('IsAdfc') === '1' ? fees.adfc : fees.standard;
    const lines = value('HostOnly') === '1' ? [['Nur-Gastgeber', 0]] : [
      ...(value('StartsNow') === '1' ? [[`Beitrag ${fees.year}`, annual]] : []),
      [`Beitrag ${fees.year + 1}`, annual],
      ['Einmalige Aufnahme', fees.joining],
    ];
    summary.querySelector('[data-summary-lines]').replaceChildren(...lines.map(([label, cents]) => row(label, euro(cents))));
    summary.querySelector('[data-summary-total]').textContent = euro(lines.reduce((sum, [, cents]) => sum + cents, 0));
  };
  form.addEventListener('change', updateFees);
  summary.hidden = false;
  updateFees();

  // Last step: what the entry will say
  const review = () => {
    const text = (id) => form.querySelector(`#${id}`)?.value.trim() ?? '';
    const labels = [...form.querySelectorAll('[name="Features[]"]:checked')].map((el) => el.labels[0].textContent.trim());
    const rows = [
      ['Name', `${text('FirstName')} ${text('Surname')}`],
      ['Adresse', `${text('Street')}, ${text('PostalCode')} ${text('City')}`],
      ['E-Mail für Login', text('EmailPrivate')],
      ['Für Mitglieder sichtbar', [text('Phone'), text('Mobile'), text('EmailPublic')].filter(Boolean).join(', ')],
      ['Plätze', `Haus: ${text('PlacesHouse') || 0}, Garten: ${text('PlacesGarden') || 0}`],
      ['Ausstattung', labels.join(', ') || 'keine Angabe'],
    ];
    const list = form.querySelector('[data-review]');
    list.replaceChildren(...rows.map(([term, content]) => row(term, content)));
    list.hidden = false;
  };

  show(start - 1, false);
}
