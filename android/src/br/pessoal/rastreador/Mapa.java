package br.pessoal.rastreador;

import android.app.Activity;
import android.content.SharedPreferences;
import android.net.Uri;
import android.os.Bundle;
import android.webkit.HttpAuthHandler;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.Toast;

/** O mapa é a própria página do servidor, já com o login preenchido. */
public class Mapa extends Activity {
    private WebView pagina;

    @Override protected void onCreate(Bundle b) {
        super.onCreate(b);
        setTitle("Minha rota");
        final SharedPreferences p = Servico.prefs(this);
        final String mapa = Envio.urlDoMapa(p.getString("url", ""));
        final String host = Uri.parse(mapa).getHost();

        pagina = new WebView(this);
        pagina.setFitsSystemWindows(true);
        pagina.getSettings().setJavaScriptEnabled(true);
        pagina.setWebViewClient(new WebViewClient() {
            @Override public void onReceivedHttpAuthRequest(WebView v, HttpAuthHandler h, String onde, String realm) {
                // A senha só vai para o seu servidor, e não é repetida se ele a recusar
                if (onde.equalsIgnoreCase(host) && h.useHttpAuthUsernamePassword()) {
                    h.proceed(p.getString("usuario", ""), p.getString("senha", ""));
                } else {
                    h.cancel();
                    avisar("Usuário ou senha recusados pelo servidor.");
                }
            }

            @Override public boolean shouldOverrideUrlLoading(WebView v, WebResourceRequest pedido) {
                // Links para fora do servidor não abrem aqui dentro
                return !String.valueOf(pedido.getUrl().getHost()).equalsIgnoreCase(host);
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
        setContentView(pagina);
        pagina.loadUrl(mapa);
    }

    private void avisar(String texto) {
        Toast.makeText(this, texto, Toast.LENGTH_LONG).show();
    }

    @Override protected void onDestroy() {
        pagina.destroy();
        super.onDestroy();
    }
}
