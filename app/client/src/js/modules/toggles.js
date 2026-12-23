/** Shows only the fields that belong to the chosen membership and way of paying. */
export function initToggles(form) {
  const value = (name) => form.querySelector(`[name="${name}"]:checked`)?.value;
  const update = () => {
    const hostOnly = value('HostOnly') === '1';
    const show = (selector, visible) => form.querySelectorAll(selector).forEach((el) => { el.hidden = !visible; });
    show('[data-full-only]', !hostOnly);
    show('[data-host-only]', hostOnly);
    show('[data-adfc-only]', value('IsAdfc') === '1');
    show('[data-sepa-only]', value('PaymentMethod') === 'sepa');
  };
  form.addEventListener('change', update);
  update();
}
