/**
 * Serenadia frontend interactions.
 */
document.addEventListener('DOMContentLoaded', () => {
  const searchToggle = document.querySelector('[data-search-toggle]');
  const searchPanel = document.querySelector('[data-search-panel]');
  if (searchToggle && searchPanel) {
    searchToggle.addEventListener('click', () => {
      const expanded = searchToggle.getAttribute('aria-expanded') === 'true';
      searchToggle.setAttribute('aria-expanded', String(!expanded));
      searchPanel.hidden = expanded;
    });
  }
});
