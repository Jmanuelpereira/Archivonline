document.documentElement.classList.add('js');

const boton = document.querySelector('.menu-boton');
boton.addEventListener('click', () => {
  const abierto = boton.getAttribute('aria-expanded') !== 'true';
  boton.setAttribute('aria-expanded', abierto);
});

document.querySelectorAll('form[data-confirmar]').forEach((f) =>
  f.addEventListener('submit', (ev) => {
    if (!confirm(f.dataset.confirmar)) ev.preventDefault();
  })
);

const archivo = document.querySelector('input[type=file][data-max]');
archivo?.addEventListener('change', () => {
  const f = archivo.files[0];
  const pesa = f && f.size > Number(archivo.dataset.max);
  archivo.setCustomValidity(pesa ? 'El archivo pesa demasiado.' : '');
  archivo.reportValidity();
  const titulo = document.querySelector('#c-titulo');
  if (f && !titulo.value) titulo.value = f.name.replace(/\.[^.]+$/, '').slice(0, 150);
});
