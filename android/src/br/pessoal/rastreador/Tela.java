package br.pessoal.rastreador;

import android.Manifest;
import android.app.Activity;
import android.content.Intent;
import android.content.SharedPreferences;
import android.content.pm.PackageManager;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import android.os.PowerManager;
import android.provider.Settings;
import android.text.InputType;
import android.view.View;
import android.widget.Button;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.ScrollView;
import android.widget.TextView;

import java.util.ArrayList;
import java.util.List;

public class Tela extends Activity {
    private EditText url, usuario, senha, intervalo, distancia;
    private TextView status;
    private Button ligar;
    private final Handler relogio = new Handler(Looper.getMainLooper());

    private final Runnable atualizar = new Runnable() {
        @Override public void run() {
            mostrar();
            relogio.postDelayed(this, 2000);
        }
    };

    @Override protected void onCreate(Bundle b) {
        super.onCreate(b);
        SharedPreferences p = Servico.prefs(this);
        LinearLayout v = new LinearLayout(this);
        v.setOrientation(LinearLayout.VERTICAL);
        int m = (int) (16 * getResources().getDisplayMetrics().density);
        v.setPadding(m, m, m, m);
        url = campo(v, "Endereço do servidor", p.getString("url", ""),
                InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_VARIATION_URI);
        usuario = campo(v, "Usuário", p.getString("usuario", "eu"),
                InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_FLAG_NO_SUGGESTIONS);
        senha = campo(v, "Senha", p.getString("senha", ""),
                InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_VARIATION_PASSWORD);
        intervalo = campo(v, "Intervalo mínimo (segundos)", "" + p.getInt("intervalo", 15),
                InputType.TYPE_CLASS_NUMBER);
        distancia = campo(v, "Distância mínima (metros)", "" + p.getInt("distancia", 20),
                InputType.TYPE_CLASS_NUMBER);
        ligar = botao(v, "", new View.OnClickListener() {
            @Override public void onClick(View x) { alternar(); }
        });
        botao(v, "Ver mapa", new View.OnClickListener() {
            @Override public void onClick(View x) { verMapa(); }
        });
        botao(v, "1. Permitir localização o tempo todo", new View.OnClickListener() {
            @Override public void onClick(View x) { permitirSempre(); }
        });
        botao(v, "2. Não economizar bateria neste app", new View.OnClickListener() {
            @Override public void onClick(View x) { liberarBateria(); }
        });
        status = new TextView(this);
        status.setPadding(0, m, 0, 0);
        v.addView(status);
        ScrollView s = new ScrollView(this);
        s.setFitsSystemWindows(true);
        s.addView(v);
        setContentView(s);
    }

    private void verMapa() {
        if (Servico.prefs(this).getString("url", "").isEmpty()) {
            status.setText("Preencha o servidor e toque em \"Salvar e iniciar\" antes de ver o mapa.");
        } else {
            startActivity(new Intent(this, Mapa.class));
        }
    }

    private EditText campo(LinearLayout v, String rotulo, String valor, int tipo) {
        TextView t = new TextView(this);
        t.setText(rotulo);
        v.addView(t);
        EditText e = new EditText(this);
        e.setSingleLine(true);
        e.setInputType(tipo);
        e.setText(valor);
        v.addView(e);
        return e;
    }

    private Button botao(LinearLayout v, String texto, View.OnClickListener acao) {
        Button b = new Button(this);
        b.setText(texto);
        b.setOnClickListener(acao);
        v.addView(b);
        return b;
    }

    @Override protected void onResume() {
        super.onResume();
        // Se o sistema encerrou o serviço, abrir o app o religa
        if (Servico.prefs(this).getBoolean("ativo", false) && temLocalizacao()) iniciarServico();
        relogio.post(atualizar);
    }

    @Override protected void onPause() {
        relogio.removeCallbacks(atualizar);
        super.onPause();
    }

    private void mostrar() {
        SharedPreferences p = Servico.prefs(this);
        boolean ativo = p.getBoolean("ativo", false);
        ligar.setText(ativo ? "Parar gravação" : "Salvar e iniciar");
        for (EditText e : new EditText[] {url, usuario, senha, intervalo, distancia}) e.setEnabled(!ativo);
        status.setText((ativo ? "GRAVANDO" : "Parado")
                + "\nPontos aguardando envio: " + Fila.de(this).tamanho()
                + "\n" + p.getString("status", "")
                + (Envio.lerConfig(p.getString("remoto", "")) == null ? ""
                        : "\nModo definido pelo administrador: a cada " + Servico.intervalo(this) + " s e "
                                + Servico.distancia(this) + " m"));
    }

    private boolean temLocalizacao() {
        return checkSelfPermission(Manifest.permission.ACCESS_FINE_LOCATION) == PackageManager.PERMISSION_GRANTED;
    }

    private void alternar() {
        SharedPreferences p = Servico.prefs(this);
        if (p.getBoolean("ativo", false)) {
            p.edit().putBoolean("ativo", false).apply();
            stopService(new Intent(this, Servico.class));
            Servico.cancelarVigia(this);
            mostrar();
            return;
        }
        String endereco = Envio.normalizarUrl(url.getText().toString());
        if (!endereco.startsWith("https://") || senha.getText().length() == 0) {
            status.setText("Preencha um endereço https:// e a senha.");
            return;
        }
        url.setText(endereco);
        p.edit().putString("url", endereco)
                .putString("usuario", usuario.getText().toString().trim())
                .putString("senha", senha.getText().toString())
                .putInt("intervalo", numero(intervalo, 15, 5, 3600))
                .putInt("distancia", numero(distancia, 20, 0, 1000))
                .putString("status", "").remove("remoto").apply();
        if (temLocalizacao()) {
            comecar();
            return;
        }
        List<String> pedir = new ArrayList<>();
        pedir.add(Manifest.permission.ACCESS_FINE_LOCATION);
        pedir.add(Manifest.permission.ACCESS_COARSE_LOCATION);
        if (Build.VERSION.SDK_INT >= 33) pedir.add(Manifest.permission.POST_NOTIFICATIONS);
        requestPermissions(pedir.toArray(new String[0]), 1);
    }

    private static int numero(EditText e, int padrao, int min, int max) {
        try {
            return Math.max(min, Math.min(max, Integer.parseInt(e.getText().toString().trim())));
        } catch (NumberFormatException x) {
            return padrao;
        }
    }

    @Override public void onRequestPermissionsResult(int pedido, String[] quais, int[] respostas) {
        if (pedido != 1) return;
        if (temLocalizacao()) comecar();
        else status.setText("Sem permissão de localização PRECISA o app não grava.");
    }

    private void comecar() {
        Servico.prefs(this).edit().putBoolean("ativo", true).apply();
        iniciarServico();
        mostrar();
    }

    private void iniciarServico() {
        startForegroundService(new Intent(this, Servico.class));
    }

    private void permitirSempre() {
        if (!temLocalizacao()) {
            status.setText("Primeiro toque em \"Salvar e iniciar\".");
        } else if (Build.VERSION.SDK_INT >= 29) {
            if (checkSelfPermission(Manifest.permission.ACCESS_BACKGROUND_LOCATION)
                    == PackageManager.PERMISSION_GRANTED) {
                status.setText("Já está permitido.");
            } else {
                startActivity(new Intent(Settings.ACTION_APPLICATION_DETAILS_SETTINGS,
                        Uri.parse("package:" + getPackageName())));
            }
        }
    }

    private void liberarBateria() {
        if (getSystemService(PowerManager.class).isIgnoringBatteryOptimizations(getPackageName())) {
            status.setText("Já está liberado.");
        } else {
            startActivity(new Intent(Settings.ACTION_REQUEST_IGNORE_BATTERY_OPTIMIZATIONS,
                    Uri.parse("package:" + getPackageName())));
        }
    }
}
