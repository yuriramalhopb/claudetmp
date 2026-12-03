package br.com.barbearia.app;

import android.app.Activity;
import android.content.Intent;
import android.graphics.Color;
import android.graphics.Typeface;
import android.os.Bundle;
import android.text.InputType;
import android.view.Gravity;
import android.view.View;
import android.view.inputmethod.EditorInfo;
import android.widget.Button;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.TextView;

import org.json.JSONObject;

import java.net.HttpURLConnection;
import java.net.URL;

/** Tela para informar o endereço do servidor da barbearia (validado em /api/ping). */
public class SetupActivity extends Activity {
    private EditText input;
    private TextView msg;
    private Button btn;

    @Override
    protected void onCreate(Bundle b) {
        super.onCreate(b);
        int pad = dp(24);
        LinearLayout root = new LinearLayout(this);
        root.setOrientation(LinearLayout.VERTICAL);
        root.setGravity(Gravity.CENTER_VERTICAL);
        root.setPadding(pad, pad, pad, pad);
        root.setBackgroundColor(Color.parseColor("#111111"));

        TextView title = new TextView(this);
        title.setText("Conectar à barbearia");
        title.setTextColor(Color.WHITE);
        title.setTextSize(24);
        title.setTypeface(Typeface.DEFAULT_BOLD);
        root.addView(title);

        TextView hint = new TextView(this);
        hint.setText("Digite o endereço do sistema, o mesmo que você abre no navegador.");
        hint.setTextColor(Color.parseColor("#AAAAAA"));
        hint.setPadding(0, dp(8), 0, dp(16));
        root.addView(hint);

        input = new EditText(this);
        input.setHint("barbearia.seusite.com.br");
        input.setHintTextColor(Color.parseColor("#777777"));
        input.setTextColor(Color.WHITE);
        input.setSingleLine(true);
        input.setInputType(InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_VARIATION_URI);
        input.setImeOptions(EditorInfo.IME_ACTION_GO);
        input.setText(Prefs.serverUrl(this));
        root.addView(input);

        msg = new TextView(this);
        msg.setTextColor(Color.parseColor("#FF6B6B"));
        msg.setPadding(0, dp(8), 0, dp(8));
        root.addView(msg);

        btn = new Button(this);
        btn.setText("Conectar");
        btn.setBackgroundColor(Color.parseColor("#C8A24A"));
        btn.setTextColor(Color.BLACK);
        root.addView(btn);

        setContentView(root);
        btn.setOnClickListener(v -> connect());
        input.setOnEditorActionListener((v, id, e) -> {
            connect();
            return true;
        });
    }

    private void connect() {
        final String url = Prefs.normalize(input.getText().toString());
        if (url.isEmpty()) {
            msg.setText("Informe o endereço do servidor.");
            return;
        }
        btn.setEnabled(false);
        msg.setTextColor(Color.parseColor("#AAAAAA"));
        msg.setText("Testando conexão...");
        new Thread(() -> {
            final String error = check(url);
            runOnUiThread(() -> {
                btn.setEnabled(true);
                if (error != null) {
                    msg.setTextColor(Color.parseColor("#FF6B6B"));
                    msg.setText(error);
                    return;
                }
                Prefs.setServerUrl(this, url);
                Intent i = new Intent(this, MainActivity.class);
                i.addFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP | Intent.FLAG_ACTIVITY_NEW_TASK);
                startActivity(i);
                finish();
            });
        }).start();
    }

    /** @return null se o servidor respondeu como um sistema de barbearia; senão, a mensagem de erro. */
    private static String check(String base) {
        HttpURLConnection c = null;
        try {
            c = (HttpURLConnection) new URL(base + "/api/ping").openConnection();
            c.setConnectTimeout(8000);
            c.setReadTimeout(8000);
            c.setInstanceFollowRedirects(true);
            int code = c.getResponseCode();
            if (code != 200) {
                return "O servidor respondeu com erro " + code + ". Confira o endereço.";
            }
            java.io.InputStream in = c.getInputStream();
            java.io.ByteArrayOutputStream out = new java.io.ByteArrayOutputStream();
            byte[] buf = new byte[2048];
            int n;
            while ((n = in.read(buf)) > 0 && out.size() < 20000) {
                out.write(buf, 0, n);
            }
            JSONObject j = new JSONObject(out.toString("UTF-8"));
            if (!"barbearia".equals(j.optString("app"))) {
                return "Esse endereço não parece ser do sistema da barbearia.";
            }
            return null;
        } catch (java.net.UnknownHostException e) {
            return "Endereço não encontrado. Confira se digitou certo.";
        } catch (javax.net.ssl.SSLException e) {
            return "Problema com o certificado HTTPS do servidor.";
        } catch (java.io.IOException e) {
            return "Não foi possível conectar. Verifique a internet e o endereço.";
        } catch (org.json.JSONException e) {
            return "Esse endereço não parece ser do sistema da barbearia.";
        } finally {
            if (c != null) {
                c.disconnect();
            }
        }
    }

    private int dp(int v) {
        return Math.round(v * getResources().getDisplayMetrics().density);
    }
}
