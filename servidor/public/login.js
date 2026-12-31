document.getElementById('form-entrar').addEventListener('submit', async function (ev) {
  ev.preventDefault();
  var usuario = document.getElementById('usuario').value.trim();
  var senha = document.getElementById('senha').value;
  var aviso = document.getElementById('aviso');
  var botao = ev.target.querySelector('button');
  aviso.hidden = true;
  if (!usuario || !senha) {
    aviso.textContent = 'Preencha usuário e senha.';
    aviso.hidden = false;
    return;
  }
  var caminho = location.pathname.replace(/login\.php$/, '') + 'index.php';
  botao.disabled = true;
  try {
    // Confere a senha sem sair da página, antes de entrar de vez
    var r = await fetch(caminho, { headers: { Authorization: 'Basic ' + btoa(usuario + ':' + senha) } });
    if (!r.ok) {
      aviso.textContent = r.status === 401 ? 'Usuário ou senha incorretos.' : ('Erro do servidor (' + r.status + ').');
      aviso.hidden = false;
      botao.disabled = false;
      return;
    }
  } catch (e) {
    aviso.textContent = 'Sem conexão com o servidor.';
    aviso.hidden = false;
    botao.disabled = false;
    return;
  }
  // Confirmado: agora entra "de verdade", para o navegador guardar a credencial como se
  // você tivesse digitado na caixinha nativa (uma chamada via fetch() não guarda isso).
  location.href = location.protocol + '//' + encodeURIComponent(usuario) + ':' + encodeURIComponent(senha)
    + '@' + location.host + caminho;
});
