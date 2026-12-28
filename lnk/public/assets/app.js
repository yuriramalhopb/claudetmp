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

document.querySelectorAll('[data-copiar-texto]').forEach(botao => botao.addEventListener('click', () => {
  const campo = document.createElement('input');
  campo.value = botao.dataset.copiarTexto;
  document.body.appendChild(campo);
  campo.select();
  const rotulo = botao.textContent;
  const fim = () => { campo.remove(); botao.textContent = 'Copiado!'; setTimeout(() => botao.textContent = rotulo, 1500); };
  if (navigator.clipboard) navigator.clipboard.writeText(campo.value).then(fim);
  else if (document.execCommand('copy')) fim();
}));

// PNG do QR code, desenhado no próprio navegador (não precisa de biblioteca de imagem no servidor).
document.querySelectorAll('[data-png]').forEach(botao => botao.addEventListener('click', () => {
  const svg = document.getElementById(botao.dataset.png).cloneNode(true);
  svg.setAttribute('width', 1024);
  svg.setAttribute('height', 1024);
  const imagem = new Image();
  imagem.onload = () => {
    const tela = document.createElement('canvas');
    tela.width = tela.height = 1024;
    const c = tela.getContext('2d');
    c.fillStyle = '#fff';
    c.fillRect(0, 0, 1024, 1024);
    c.drawImage(imagem, 0, 0, 1024, 1024);
    const link = document.createElement('a');
    link.href = tela.toDataURL('image/png');
    link.download = botao.dataset.nome;
    link.click();
  };
  imagem.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(new XMLSerializer().serializeToString(svg));
}));

// Encurtar: o campo do código só fica aberto na opção "Digitar".
const modos = document.querySelectorAll('input[name=modo]');
if (modos.length) {
  const codigo = document.querySelector('input[name=keyword]');
  const ajustar = () => codigo.disabled = !document.querySelector('input[name=modo][value=digitar]').checked;
  modos.forEach(modo => modo.addEventListener('change', () => { ajustar(); if (!codigo.disabled) codigo.focus(); }));
  ajustar();
}

// Pede confirmação antes de excluir.
document.querySelectorAll('[data-confirmar]').forEach(botao => botao.addEventListener('click', ev => {
  if (!confirm(botao.dataset.confirmar)) ev.preventDefault();
}));
