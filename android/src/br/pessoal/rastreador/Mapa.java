package br.pessoal.rastreador;

import android.app.Activity;
import android.app.AlertDialog;
import android.content.ActivityNotFoundException;
import android.content.Intent;
import android.content.SharedPreferences;
import android.net.Uri;
import android.os.Bundle;
import android.webkit.CookieManager;
import android.webkit.JsPromptResult;
import android.webkit.JsResult;
import android.webkit.WebChromeClient;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.EditText;
import android.widget.Toast;

import java.io.IOException;
import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.net.URLEncoder;

/**
 * O mapa é a própria página do servidor. O painel usa sessão (cookie), não mais HTTP Basic,
 * então antes de abrir a página aqui dentro, fazemos o login de verdade em segundo plano e
 * guardamos o cookie de sessão que ele devolve — como se você tivesse entrado pelo navegador.
 */
public class Mapa extends Activity {
    private WebView pagina;

    @Override protected void onCreate(Bundle b) {
        super.onCreate(b);
        setTitle("Minha rota");
        SharedPreferences p = Servico.prefs(this);
        final String mapa = Envio.urlDoMapa(p.getString("url", ""));
        final String host = Uri.parse(mapa).getHost();
        String loginUrl = mapa.substring(0, mapa.lastIndexOf('/') + 1) + "login.php";

        pagina = new WebView(this);
        pagina.setFitsSystemWindows(true);
        pagina.getSettings().setJavaScriptEnabled(true);
        pagina.setWebViewClient(new WebViewClient() {
            @Override public boolean shouldOverrideUrlLoading(WebView v, WebResourceRequest pedido) {
                Uri destino = pedido.getUrl();
                if (host.equalsIgnoreCase(destino.getHost())) {
                    return false; // é do próprio servidor: continua aqui dentro
                }
                // "Compartilhar" da trilha: deixa escolher o app (WhatsApp, Instagram etc.)
                if ("wa.me".equals(destino.getHost())) {
                    Intent enviar = new Intent(Intent.ACTION_SEND).setType("text/plain")
                            .putExtra(Intent.EXTRA_TEXT, destino.getQueryParameter("text"));
                    startActivity(Intent.createChooser(enviar, "Compartilhar trilha"));
                    return true;
                }
                // Link para fora (ex.: Google Maps): abre no app ou navegador, não aqui dentro
                try {
                    startActivity(new Intent(Intent.ACTION_VIEW, destino));
                } catch (ActivityNotFoundException e) {
                    avisar("Nenhum app para abrir esse link.");
                }
                return true;
            }

            @Override public void onReceivedError(WebView v, WebResourceRequest pedido, WebResourceError erro) {
                if (pedido.isForMainFrame()) avisar("Não abriu o mapa: " + erro.getDescription());
            }
        });
        pagina.setDownloadListener(new android.webkit.DownloadListener() {
            @Override public void onDownloadStart(String url, String agente, String disposicao, String tipo, long n) {
                avisar("Para baixar o GPX, abra o endereço no navegador.");
            }
        });
        // Sem isto, confirm()/prompt() do JavaScript da página (ex.: "Encerrar esta viagem
        // agora?") não aparecem dentro do WebView — o clique simplesmente não faz nada.
        pagina.setWebChromeClient(new WebChromeClient() {
            @Override public boolean onJsConfirm(WebView v, String url, String mensagem, final JsResult r) {
                new AlertDialog.Builder(Mapa.this).setMessage(mensagem)
                        .setPositiveButton("OK", new android.content.DialogInterface.OnClickListener() {
                            @Override public void onClick(android.content.DialogInterface d, int i) { r.confirm(); }
                        })
                        .setNegativeButton("Cancelar", new android.content.DialogInterface.OnClickListener() {
                            @Override public void onClick(android.content.DialogInterface d, int i) { r.cancel(); }
                        })
                        .setOnCancelListener(new android.content.DialogInterface.OnCancelListener() {
                            @Override public void onCancel(android.content.DialogInterface d) { r.cancel(); }
                        })
                        .show();
                return true;
            }

            @Override public boolean onJsAlert(WebView v, String url, String mensagem, final JsResult r) {
                new AlertDialog.Builder(Mapa.this).setMessage(mensagem)
                        .setPositiveButton("OK", new android.content.DialogInterface.OnClickListener() {
                            @Override public void onClick(android.content.DialogInterface d, int i) { r.confirm(); }
                        })
                        .setOnCancelListener(new android.content.DialogInterface.OnCancelListener() {
                            @Override public void onCancel(android.content.DialogInterface d) { r.confirm(); }
                        })
                        .show();
                return true;
            }

            @Override public boolean onJsPrompt(WebView v, String url, String mensagem, String padrao, final JsPromptResult r) {
                final EditText campo = new EditText(Mapa.this);
                campo.setText(padrao);
                new AlertDialog.Builder(Mapa.this).setMessage(mensagem).setView(campo)
                        .setPositiveButton("OK", new android.content.DialogInterface.OnClickListener() {
                            @Override public void onClick(android.content.DialogInterface d, int i) { r.confirm(campo.getText().toString()); }
                        })
                        .setNegativeButton("Cancelar", new android.content.DialogInterface.OnClickListener() {
                            @Override public void onClick(android.content.DialogInterface d, int i) { r.cancel(); }
                        })
                        .setOnCancelListener(new android.content.DialogInterface.OnCancelListener() {
                            @Override public void onCancel(android.content.DialogInterface d) { r.cancel(); }
                        })
                        .show();
                return true;
            }
        });
        setContentView(pagina);
        entrarEMostrar(loginUrl, mapa, p.getString("usuario", ""), p.getString("senha", ""));
    }

    /** Faz o POST de login em segundo plano, guarda o cookie e só então carrega o mapa. */
    private void entrarEMostrar(final String loginUrl, final String mapa, final String usuario, final String senha) {
        new Thread(new Runnable() {
            @Override public void run() {
                String erro = null;
                String cookie = null;
                HttpURLConnection c = null;
                try {
                    c = (HttpURLConnection) new URL(loginUrl).openConnection();
                    c.setConnectTimeout(15000);
                    c.setReadTimeout(20000);
                    c.setInstanceFollowRedirects(false);
                    c.setRequestMethod("POST");
                    c.setDoOutput(true);
                    c.setRequestProperty("Content-Type", "application/x-www-form-urlencoded");
                    String corpo = "usuario=" + URLEncoder.encode(usuario, "UTF-8")
                            + "&senha=" + URLEncoder.encode(senha, "UTF-8");
                    byte[] bytes = corpo.getBytes("UTF-8");
                    c.setFixedLengthStreamingMode(bytes.length);
                    try (OutputStream o = c.getOutputStream()) {
                        o.write(bytes);
                    }
                    // O login.php responde 302 (redireciona pro painel) só quando a senha está certa
                    if (c.getResponseCode() == 302) {
                        cookie = c.getHeaderField("Set-Cookie");
                    } else {
                        erro = "usuário ou senha recusados pelo servidor";
                    }
                } catch (IOException | RuntimeException e) {
                    erro = "sem conexão: " + e.getMessage();
                } finally {
                    if (c != null) c.disconnect();
                }
                final String erroFinal = erro;
                final String cookieFinal = cookie;
                runOnUiThread(new Runnable() {
                    @Override public void run() {
                        if (pagina == null) return; // a tela já pode ter sido fechada
                        if (erroFinal != null) {
                            avisar("Não abriu o mapa: " + erroFinal);
                            return;
                        }
                        if (cookieFinal != null) {
                            CookieManager cm = CookieManager.getInstance();
                            cm.setAcceptCookie(true);
                            cm.setCookie(mapa, cookieFinal);
                            cm.flush();
                        }
                        pagina.loadUrl(mapa);
                    }
                });
            }
        }).start();
    }

    private void avisar(String texto) {
        Toast.makeText(this, texto, Toast.LENGTH_LONG).show();
    }

    @Override protected void onDestroy() {
        pagina.destroy();
        pagina = null;
        super.onDestroy();
    }
}
