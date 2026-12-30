const button = document.querySelector('.menu-btn');
button?.addEventListener('click', () => {
    const open = document.getElementById('meny').classList.toggle('open');
    button.setAttribute('aria-expanded', String(open));
});
document.addEventListener('submit', (event) => {
    const text = event.target.dataset.confirm;
    if (text && !window.confirm(text)) event.preventDefault();
});
