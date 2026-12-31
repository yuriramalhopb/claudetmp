package br.pessoal.rastreador;

import android.Manifest;
import android.app.Activity;
import android.app.AlertDialog;
import android.content.DialogInterface;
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

import java.security.MessageDigest;
import java.security.NoSuchAlgorithmException;
import java.util.ArrayList;
import java.util.List;
import java.util.Locale;

public class Tela extends Activity {
    private EditText url, usuario, senha, intervalo, distancia, pin;
    private TextView status;
    private Button ligar;
    private boolean desbloqueado;
    private final Handler relogio = new Handler(Looper.getMainLooper());

    private final Runnable atualizar = new Runnable() {
        @Override public void run() {
            mostrar();
            relogio.postDelayed(this, 2000);
        }
    };

    @Override protected void onCreate(Bundle b) {
        super.onCreate(b);
        String hash = Servico.prefs(this).getString("pin_hash", "");
        if (hash.isEmpty()) {
            montarTela();
        } else {
            mostrarBloqueio(hash);
        }
    }

    /** Tela de PIN antes de mostrar a configuração — some depois de entrar certo. */
    private void mostrarBloqueio(final String hashEsperado) {
        LinearLayout v = new LinearLayout(this);
        v.setOrientation(LinearLayout.VERTICAL);
        int m = (int) (16 * getResources().getDisplayMetrics().density);
        v.setPadding(m, m, m, m);
        TextView t = new TextView(this);
        t.setText("Digite o PIN para abrir o app");
        v.addView(t);
        final EditText campo = new EditText(this);
        campo.setSingleLine(true);
        campo.setInputType(InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_VARIATION_PASSWORD);
        v.addView(campo);
        final TextView erro = new TextView(this);
        erro.setPadding(0, m, 0, 0);
        v.addView(erro);
        Button entrar = new Button(this);
        entrar.setText("Entrar");
        entrar.setOnClickListener(new View.OnClickListener() {
            @Override public void onClick(View x) {
                if (sha256(campo.getText().toString()).equals(hashEsperado)) {
                    montarTela();
                } else {
                    erro.setText("PIN incorreto.");
                    campo.setText("");
                }
            }
        });
        v.addView(entrar);
        setContentView(v);
    }

    private void montarTela() {
        desbloqueado = true;
        SharedPreferences p = Servico.prefs(this);
        LinearLayout v = new LinearLayout(this);
        v.setOrientation(LinearLayout.VERTICAL);
        int m = (int) (16 * getResources().getDisplayMetrics().density);
        v.setPadding(m, m, m, m);
        url = campo(v, "Endereço do servidor", p.getString("url", Padrao.URL),
                InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_VARIATION_URI);
        usuario = campo(v, "Usuário", p.getString("usuario", "eu"),
                InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_FLAG_NO_SUGGESTIONS);
        senha = campo(v, "Senha", p.getString("senha", ""),
                InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_VARIATION_PASSWORD);
        intervalo = campo(v, "Intervalo mínimo (segundos)", "" + p.getInt("intervalo", 15),
                InputType.TYPE_CLASS_NUMBER);
        distancia = campo(v, "Distância mínima (metros)", "" + p.getInt("distancia", 20),
                InputType.TYPE_CLASS_NUMBER);
        pin = campo(v, "PIN para abrir o app e parar a gravação (opcional)", "",
                InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_VARIATION_PASSWORD);
        // Já nasce com o texto certo (não fica em branco esperando a primeira atualização)
        ligar = botao(v, p.getBoolean("ativo", false) ? "Parar gravação" : "Salvar e iniciar", new View.OnClickListener() {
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
        // Garante que as atualizações periódicas rodem, mesmo que a tela já estivesse em onResume
        // enquanto ainda bloqueada pelo PIN (quando não havia nada para atualizar ainda)
        relogio.removeCallbacks(atualizar);
        relogio.post(atualizar);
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
        // Se o sistema encerrou o serviço, abrir o app o religa (mesmo ainda bloqueado pelo PIN)
        if (Servico.prefs(this).getBoolean("ativo", false) && temLocalizacao()) iniciarServico();
        if (desbloqueado) {
            relogio.removeCallbacks(atualizar);
            relogio.post(atualizar);
        }
    }

    @Override protected void onPause() {
        relogio.removeCallbacks(atualizar);
        super.onPause();
    }

    private void mostrar() {
        SharedPreferences p = Servico.prefs(this);
        boolean ativo = p.getBoolean("ativo", false);
        ligar.setText(ativo ? "Parar gravação" : "Salvar e iniciar");
        for (EditText e : new EditText[] {url, usuario, senha, intervalo, distancia, pin}) e.setEnabled(!ativo);
        // Bolinha: verde = último envio deu certo, vermelha = falhou, cinza = parado ou ainda sem tentativa
        boolean tentou = !p.getString("status", "").isEmpty();
        String bolinha = !ativo ? "⚪" : p.getBoolean("conectado", false) ? "🟢" : tentou ? "🔴" : "⚪";
        status.setText(bolinha + " " + (ativo ? "GRAVANDO" : "Parado")
                + (ativo && !p.getString("pin_hash", "").isEmpty() ? " · protegido por PIN" : "")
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
            String hash = p.getString("pin_hash", "");
            if (hash.isEmpty()) {
                parar();
            } else {
                pedirPin(hash);
            }
            return;
        }
        String endereco = Envio.normalizarUrl(url.getText().toString());
        if (!endereco.startsWith("https://") || senha.getText().length() == 0) {
            status.setText("Preencha um endereço https:// e a senha.");
            return;
        }
        url.setText(endereco);
        SharedPreferences.Editor e = p.edit().putString("url", endereco)
                .putString("usuario", usuario.getText().toString().trim())
                .putString("senha", senha.getText().toString())
                .putInt("intervalo", numero(intervalo, 15, 5, 3600))
                .putInt("distancia", numero(distancia, 20, 0, 1000))
                .putString("status", "").remove("remoto");
        String novoPin = pin.getText().toString();
        if (novoPin.isEmpty()) {
            e.remove("pin_hash");
        } else {
            e.putString("pin_hash", sha256(novoPin));
        }
        e.apply();
        pin.setText("");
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

    private void parar() {
        Servico.prefs(this).edit().putBoolean("ativo", false).apply();
        stopService(new Intent(this, Servico.class));
        Servico.cancelarVigia(this);
        mostrar();
    }

    private void pedirPin(final String hashEsperado) {
        final EditText campo = new EditText(this);
        campo.setInputType(InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_VARIATION_PASSWORD);
        new AlertDialog.Builder(this)
                .setTitle("Digite o PIN para parar a gravação")
                .setView(campo)
                .setPositiveButton("Confirmar", new DialogInterface.OnClickListener() {
                    @Override public void onClick(DialogInterface d, int qual) {
                        if (sha256(campo.getText().toString()).equals(hashEsperado)) {
                            parar();
                        } else {
                            status.setText("PIN incorreto. A gravação continua.");
                        }
                    }
                })
                .setNegativeButton("Cancelar", null)
                .show();
    }

    private static String sha256(String texto) {
        try {
            byte[] bytes = MessageDigest.getInstance("SHA-256").digest(texto.getBytes("UTF-8"));
            StringBuilder hex = new StringBuilder();
            for (byte b : bytes) hex.append(String.format(Locale.US, "%02x", b));
            return hex.toString();
        } catch (NoSuchAlgorithmException | java.io.UnsupportedEncodingException e) {
            throw new RuntimeException(e); // SHA-256 e UTF-8 sempre existem no Android
        }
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
