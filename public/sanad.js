const menu = document.querySelector('.menu-toggle');
menu?.addEventListener('click', () => {
    const isOpen = document.body.classList.toggle('menu-open');
    menu.setAttribute('aria-expanded', String(isOpen));
});
document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && document.body.classList.contains('menu-open')) {
        document.body.classList.remove('menu-open');
        menu.setAttribute('aria-expanded', 'false');
        menu.focus();
    }
});
document.querySelector('[data-print]')?.addEventListener('click', () => window.print());

const locality = document.querySelector('[data-gaza-locality]');
const streetSuggestions = document.getElementById('gaza-street-suggestions');
if (locality && streetSuggestions) {
    const updateStreetSuggestions = () => {
        const streets = JSON.parse(locality.selectedOptions[0]?.dataset.streets ?? '[]');
        streetSuggestions.replaceChildren(...streets.map(street => new Option(street, street)));
    };

    locality.addEventListener('change', updateStreetSuggestions);
    updateStreetSuggestions();
}
