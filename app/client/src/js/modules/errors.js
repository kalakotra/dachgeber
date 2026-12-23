/** Error summary: focus it, and let its links jump to the field even inside a hidden step or closed details. */
export function initErrors() {
  const box = document.getElementById('fehler');
  if (!box) return;
  box.focus();
  box.addEventListener('click', (event) => {
    const link = event.target.closest('a[data-field]');
    const field = link && document.getElementById(link.dataset.field);
    if (!field) return;
    event.preventDefault();
    field.dispatchEvent(new CustomEvent('dg:reveal', { bubbles: true }));
    field.closest('details')?.setAttribute('open', '');
    field.focus();
    field.scrollIntoView({ block: 'center' });
  });
}
