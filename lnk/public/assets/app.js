document.querySelectorAll('[data-copiar]').forEach(botao => botao.addEventListener('click', () => {
  const campo = document.getElementById(botao.dataset.copiar);
  campo.select();
  const ok = () => { botao.textContent = 'Copiado!'; setTimeout(() => botao.textContent = 'Copiar', 1500); };
  if (navigator.clipboard) navigator.clipboard.writeText(campo.value).then(ok);
  else if (document.execCommand('copy')) ok();
}));

const dica = document.createElement('div');
dica.className = 'dica';
dica.hidden = true;
document.body.appendChild(dica);
document.querySelectorAll('.grafico .dia').forEach(dia => {
  dia.querySelector('title')?.remove();
  dia.addEventListener('pointermove', ev => {
    dica.textContent = dia.dataset.dica;
    dica.hidden = false;
    dica.style.left = Math.min(ev.pageX + 12, scrollX + innerWidth - dica.offsetWidth - 8) + 'px';
    dica.style.top = (ev.pageY - 36) + 'px';
  });
  dia.addEventListener('pointerleave', () => dica.hidden = true);
});

document.querySelectorAll('[data-imprimir]').forEach(b => b.addEventListener('click', () => window.print()));
