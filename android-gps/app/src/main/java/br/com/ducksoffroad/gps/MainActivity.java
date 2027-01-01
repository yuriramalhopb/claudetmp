package br.com.ducksoffroad.gps;

import android.Manifest;
import android.app.Activity;
import android.app.AlertDialog;
import android.content.ClipData;
import android.content.Context;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.database.Cursor;
import android.graphics.Color;
import android.graphics.Typeface;
import android.location.LocationManager;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import android.provider.OpenableColumns;
import android.provider.Settings;
import android.text.InputType;
import android.view.View;
import android.widget.Button;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.ScrollView;
import android.widget.TextView;
import android.widget.Toast;

import org.json.JSONException;
import org.json.JSONObject;

import java.io.File;
import java.io.FileOutputStream;
import java.io.IOException;
import java.io.InputStream;
import java.io.OutputStream;
import java.net.URLEncoder;
import java.nio.charset.StandardCharsets;
import java.text.SimpleDateFormat;
import java.util.ArrayList;
import java.util.Date;
import java.util.List;
import java.util.Locale;
import java.util.UUID;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

/** Telas do aplicativo: entrada, gravação e lista de trilhas do celular. */
public class MainActivity extends Activity {
    private static final int YELLOW = Color.parseColor("#FFCC00");
    private static final int CARD = Color.parseColor("#1B1B1E");
    private static final int MUTED = Color.parseColor("#A5A5A0");
    private static final int MAX_GPX = 8 * 1024 * 1024;

    private final Handler ui = new Handler(Looper.getMainLooper());
    private final ExecutorService net = Executors.newSingleThreadExecutor();
    private LinearLayout root;
    private TextView stats;
    private EditText nameField;
    private byte[] incoming;
    private String incomingName = "";
    private boolean busy;

    private final Runnable tick = new Runnable() {
        @Override
        public void run() {
            updateStats();
            ui.postDelayed(this, 1000);
        }
    };

    @Override
    protected void onCreate(Bundle state) {
        super.onCreate(state);
        ScrollView scroll = new ScrollView(this);
        scroll.setFillViewport(true);
        root = new LinearLayout(this);
        root.setOrientation(LinearLayout.VERTICAL);
        root.setPadding(dp(20), dp(24), dp(20), dp(40));
        scroll.addView(root);
        setContentView(scroll);
        if (state == null) {
            readIntent(getIntent());
        }
    }

    @Override
    protected void onNewIntent(Intent intent) {
        super.onNewIntent(intent);
        readIntent(intent);
        render();
    }

    @Override
    protected void onResume() {
        super.onResume();
        render();
        ui.post(tick);
    }

    @Override
    protected void onPause() {
        ui.removeCallbacks(tick);
        super.onPause();
    }

    // ---------------- telas ----------------

    private void render() {
        root.removeAllViews();
        stats = null;
        title("DUCKS GPS");
        if (token() == null) {
            loginScreen();
            return;
        }
        text("Olá, " + Store.prefs(this).getString("name", "trilheiro") + "!", MUTED, 15);
        if (RecorderService.running) {
            recordingScreen();
        } else if (Store.hasRecording(this)) {
            interruptedScreen();
        } else {
            homeScreen();
            if (incoming != null) {
                askIncoming();
            }
        }
    }

    private void loginScreen() {
        text(incoming != null ? "Entre para enviar o arquivo recebido." : "Entre com o mesmo login do site.", MUTED, 15);
        String saved = Store.prefs(this).getString("site", getString(R.string.site_url));
        EditText site = field("Endereço do site (https://...)", saved, InputType.TYPE_TEXT_VARIATION_URI);
        EditText email = field("E-mail", Store.prefs(this).getString("email", ""), InputType.TYPE_TEXT_VARIATION_EMAIL_ADDRESS);
        EditText password = field("Senha", "", InputType.TYPE_TEXT_VARIATION_PASSWORD);
        EditText code = field("Código do autenticador", "", InputType.TYPE_CLASS_NUMBER);
        code.setInputType(InputType.TYPE_CLASS_NUMBER);
        code.setVisibility(View.GONE);
        button("ENTRAR", true, v -> {
            String url = site.getText().toString().trim().replaceAll("/+$", "");
            if (!url.startsWith("https://")) {
                toast("O endereço do site precisa começar com https://");
                return;
            }
            JSONObject data = new JSONObject();
            try {
                data.put("email", email.getText().toString().trim());
                data.put("password", password.getText().toString());
                data.put("code", code.getText().toString().trim());
                data.put("device", Build.MANUFACTURER + " " + Build.MODEL);
            } catch (JSONException e) {
                return;
            }
            background(() -> Api.postJson(url, "/api/entrar", null, data), reply -> {
                if (reply.status == 200 && reply.body.has("token")) {
                    Store.prefs(this).edit()
                            .putString("site", url)
                            .putString("email", email.getText().toString().trim())
                            .putString("token", reply.body.optString("token"))
                            .putString("name", reply.body.optString("name"))
                            .apply();
                    render();
                    return;
                }
                if (reply.body.optBoolean("need_code")) {
                    code.setVisibility(View.VISIBLE);
                    code.requestFocus();
                }
                toast(reply.error());
            });
        });
    }

    private void homeScreen() {
        nameField = field("Nome da trilha", "", InputType.TYPE_TEXT_FLAG_CAP_SENTENCES);
        button("INICIAR GRAVAÇÃO", true, v -> start());
        text("Deixe o celular com o GPS ligado. A tela pode ficar apagada.", MUTED, 13);

        List<JSONObject> trails = Store.trails(this);
        if (!trails.isEmpty()) {
            heading("Minhas trilhas neste celular");
        }
        for (JSONObject trail : trails) {
            trailCard(trail);
        }

        heading("Conta e ajustes");
        button("Abrir o site", false, v -> open(Store.prefs(this).getString("site", "") + "/trilhas-gravadas"));
        button("Bateria: não deixar o sistema fechar o app", false, v -> startActivity(
                new Intent(Settings.ACTION_APPLICATION_DETAILS_SETTINGS, Uri.fromParts("package", getPackageName(), null))));
        button("Sair da conta", false, v -> logout());
    }

    private void recordingScreen() {
        heading(Store.prefs(this).getString("rec_name", "Minha trilha"));
        stats = text("", Color.WHITE, 22);
        updateStats();
        button("FINALIZAR TRILHA", true, v -> confirm("Finalizar a gravação?", this::finishRecording));
        text("Pode bloquear a tela e guardar o celular.", MUTED, 13);
    }

    private void interruptedScreen() {
        heading("A gravação foi interrompida");
        text("O celular fechou o aplicativo. Os pontos gravados até ali estão salvos.", MUTED, 15);
        button("CONTINUAR GRAVANDO", true, v -> {
            if (ready()) {
                startService();
            }
        });
        button("Finalizar com o que foi gravado", false, v -> finishRecording());
        button("Descartar", false, v -> confirm("Apagar esta gravação?", () -> {
            Store.discardRecording(this);
            render();
        }));
    }

    private void updateStats() {
        if (stats == null) {
            return;
        }
        if (!RecorderService.running) {
            render();
            return;
        }
        String gps = RecorderService.accuracy < 0 ? "procurando sinal do GPS…"
                : String.format(Locale.getDefault(), "precisão %.0f m", RecorderService.accuracy);
        stats.setText(String.format(Locale.getDefault(), "%.2f km\n%d pontos\n%s", RecorderService.km, RecorderService.points, gps));
    }

    private void trailCard(JSONObject trail) {
        LinearLayout card = new LinearLayout(this);
        card.setOrientation(LinearLayout.VERTICAL);
        card.setBackgroundColor(CARD);
        card.setPadding(dp(14), dp(12), dp(14), dp(12));
        LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(-1, -2);
        lp.setMargins(0, dp(8), 0, 0);
        root.addView(card, lp);

        boolean sent = trail.has("url");
        String when = new SimpleDateFormat("dd/MM/yyyy HH:mm", Locale.getDefault()).format(new Date(trail.optLong("created")));
        add(card, label(trail.optString("name"), Color.WHITE, 18));
        add(card, label(String.format(Locale.getDefault(), "%s · %.1f km · %s", when, trail.optDouble("km"), sent ? "enviada" : "não enviada"), sent ? MUTED : YELLOW, 13));
        add(card, action(sent ? "Ver no site" : "ENVIAR PARA O SITE", !sent, v -> {
            if (sent) {
                open(trail.optString("url"));
            } else {
                send(trail);
            }
        }));
        add(card, action("Compartilhar GPX com outro app", false, v -> share(trail, Intent.ACTION_SEND)));
        add(card, action("Abrir GPX em um app de mapas", false, v -> share(trail, Intent.ACTION_VIEW)));
        add(card, action("Excluir do celular", false, v -> confirm("Excluir do celular? O que já foi enviado continua no site.", () -> {
            Store.delete(this, trail);
            render();
        })));
    }

    // ---------------- ações ----------------

    private boolean ready() {
        if (checkSelfPermission(Manifest.permission.ACCESS_FINE_LOCATION) != PackageManager.PERMISSION_GRANTED) {
            List<String> wanted = new ArrayList<>();
            wanted.add(Manifest.permission.ACCESS_FINE_LOCATION);
            wanted.add(Manifest.permission.ACCESS_COARSE_LOCATION);
            if (Build.VERSION.SDK_INT >= 33) {
                wanted.add(Manifest.permission.POST_NOTIFICATIONS);
            }
            requestPermissions(wanted.toArray(new String[0]), 1);
            toast("Permita a localização precisa e toque de novo.");
            return false;
        }
        LocationManager lm = (LocationManager) getSystemService(Context.LOCATION_SERVICE);
        if (!lm.isProviderEnabled(LocationManager.GPS_PROVIDER)) {
            toast("Ligue o GPS do celular.");
            startActivity(new Intent(Settings.ACTION_LOCATION_SOURCE_SETTINGS));
            return false;
        }
        return true;
    }

    private void start() {
        String name = nameField.getText().toString().trim();
        if (name.length() < 3) {
            toast("Dê um nome para a trilha.");
            return;
        }
        if (!ready()) {
            return;
        }
        try {
            Store.startRecording(this, name);
        } catch (IOException e) {
            toast("Não foi possível iniciar: " + e.getMessage());
            return;
        }
        startService();
    }

    private void startService() {
        startForegroundService(new Intent(this, RecorderService.class));
        ui.postDelayed(this::render, 500);
    }

    private void finishRecording() {
        stopService(new Intent(this, RecorderService.class));
        RecorderService.running = false;
        try {
            JSONObject trail = Store.finishRecording(this);
            render();
            if (trail == null) {
                toast("Nenhum ponto de GPS foi gravado.");
            } else {
                confirm("Trilha salva. Enviar para o site agora?", () -> send(trail));
            }
        } catch (IOException | JSONException e) {
            toast("Não foi possível salvar: " + e.getMessage());
        }
    }

    private void send(JSONObject trail) {
        String site = Store.prefs(this).getString("site", "");
        background(() -> Api.postJson(site, "/api/trilhas", token(), trail), reply -> {
            if (reply.status == 201) {
                try {
                    trail.put("url", reply.body.optString("url"));
                    Store.save(this, trail);
                } catch (IOException | JSONException e) {
                    toast("Enviada, mas não consegui marcar no celular.");
                }
                toast("Trilha enviada! Aguarde a aprovação.");
                render();
            } else {
                failed(reply);
            }
        });
    }

    private void logout() {
        String site = Store.prefs(this).getString("site", "");
        String token = token();
        Store.prefs(this).edit().remove("token").apply();
        render();
        net.execute(() -> {
            try {
                Api.postJson(site, "/api/sair", token, new JSONObject());
            } catch (IOException ignored) {
                // sem internet: o token expira sozinho
            }
        });
    }

    private void share(JSONObject trail, String action) {
        try {
            String slug = trail.optString("name").replaceAll("[^A-Za-z0-9_-]+", "-").replaceAll("^-+|-+$", "");
            String file = (slug.isEmpty() ? "trilha" : slug.substring(0, Math.min(60, slug.length()))) + ".gpx";
            try (OutputStream out = new FileOutputStream(new File(ShareProvider.folder(this), file))) {
                out.write(Store.gpx(trail).getBytes(StandardCharsets.UTF_8));
            }
            Uri uri = Uri.parse("content://" + ShareProvider.AUTHORITY + "/" + file);
            Intent i = new Intent(action);
            if (Intent.ACTION_SEND.equals(action)) {
                i.setType("application/gpx+xml");
                i.putExtra(Intent.EXTRA_STREAM, uri);
                i.setClipData(ClipData.newRawUri(file, uri));
            } else {
                i.setDataAndType(uri, "application/gpx+xml");
            }
            i.addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION);
            Intent chooser = Intent.createChooser(i, "Enviar GPX");
            chooser.addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION);
            confirm("O arquivo leva o percurso completo, inclusive o local de partida. Continuar?", () -> startActivity(chooser));
        } catch (IOException | JSONException e) {
            toast("Não foi possível gerar o GPX.");
        }
    }

    // ---- arquivo recebido de outro aplicativo ----

    private void readIntent(Intent intent) {
        if (intent == null) {
            return;
        }
        Uri uri = null;
        if (Intent.ACTION_SEND.equals(intent.getAction())) {
            uri = intent.getParcelableExtra(Intent.EXTRA_STREAM);
        } else if (Intent.ACTION_VIEW.equals(intent.getAction())) {
            uri = intent.getData();
        }
        if (uri == null || !"content".equals(uri.getScheme()) || ShareProvider.AUTHORITY.equals(uri.getAuthority())) {
            return;
        }
        try (InputStream in = getContentResolver().openInputStream(uri)) {
            byte[] data = Store.readAll(in, MAX_GPX);
            if (!new String(data, 0, Math.min(data.length, 2000), StandardCharsets.UTF_8).contains("<gpx")) {
                toast("Este arquivo não é um GPX.");
                return;
            }
            incoming = data;
            incomingName = "";
            try (Cursor c = getContentResolver().query(uri, new String[]{OpenableColumns.DISPLAY_NAME}, null, null, null)) {
                if (c != null && c.moveToFirst() && c.getString(0) != null) {
                    incomingName = c.getString(0).replaceAll("(?i)\\.gpx$", "");
                }
            }
        } catch (IOException | SecurityException | NullPointerException e) {
            toast("Não foi possível ler o arquivo.");
        }
    }

    private void askIncoming() {
        byte[] data = incoming;
        EditText name = new EditText(this);
        name.setText(incomingName);
        name.setHint("Nome da trilha");
        incoming = null;
        new AlertDialog.Builder(this)
                .setTitle("Enviar este GPX para o site?")
                .setView(name)
                .setPositiveButton("Enviar", (d, w) -> {
                    String site = Store.prefs(this).getString("site", "");
                    String path;
                    try {
                        path = "/api/gpx?client_id=" + UUID.nameUUIDFromBytes(data)
                                + "&name=" + URLEncoder.encode(name.getText().toString().trim(), "UTF-8");
                    } catch (java.io.UnsupportedEncodingException e) {
                        return;
                    }
                    background(() -> Api.post(site, path, token(), "application/gpx+xml", data), reply -> {
                        if (reply.status == 201) {
                            toast("Trilha enviada! Aguarde a aprovação.");
                        } else {
                            failed(reply);
                        }
                    });
                })
                .setNegativeButton("Cancelar", null)
                .show();
    }

    // ---------------- apoio ----------------

    private interface Call {
        Api.Reply run() throws IOException;
    }

    private interface Done {
        void accept(Api.Reply reply);
    }

    private void background(Call call, Done done) {
        if (busy) {
            toast("Aguarde…");
            return;
        }
        busy = true;
        toast("Conectando…");
        net.execute(() -> {
            try {
                Api.Reply reply = call.run();
                ui.post(() -> {
                    busy = false;
                    if (!isDestroyed()) {
                        done.accept(reply);
                    }
                });
            } catch (IOException e) {
                ui.post(() -> {
                    busy = false;
                    toast("Sem conexão com o site. Tente de novo quando tiver sinal.");
                });
            }
        });
    }

    private void failed(Api.Reply reply) {
        toast(reply.error());
        if (reply.status == 401) {
            Store.prefs(this).edit().remove("token").apply();
            render();
        }
    }

    private String token() {
        return Store.prefs(this).getString("token", null);
    }

    private void open(String url) {
        if (url.startsWith("https://")) {
            startActivity(new Intent(Intent.ACTION_VIEW, Uri.parse(url)));
        }
    }

    private void confirm(String question, Runnable yes) {
        new AlertDialog.Builder(this)
                .setMessage(question)
                .setPositiveButton("Sim", (d, w) -> yes.run())
                .setNegativeButton("Não", null)
                .show();
    }

    private void toast(String message) {
        Toast.makeText(this, message, Toast.LENGTH_LONG).show();
    }

    private int dp(int v) {
        return Math.round(v * getResources().getDisplayMetrics().density);
    }

    private TextView label(String value, int color, int size) {
        TextView t = new TextView(this);
        t.setText(value);
        t.setTextColor(color);
        t.setTextSize(size);
        t.setPadding(0, dp(4), 0, dp(4));
        return t;
    }

    private void add(LinearLayout parent, View child) {
        parent.addView(child, new LinearLayout.LayoutParams(-1, -2));
    }

    private TextView text(String value, int color, int size) {
        TextView t = label(value, color, size);
        add(root, t);
        return t;
    }

    private void title(String value) {
        TextView t = text(value, YELLOW, 30);
        t.setTypeface(Typeface.create("sans-serif-condensed", Typeface.BOLD_ITALIC));
    }

    private void heading(String value) {
        TextView t = text(value, Color.WHITE, 20);
        t.setTypeface(Typeface.DEFAULT_BOLD);
        t.setPadding(0, dp(22), 0, dp(6));
    }

    private EditText field(String hint, String value, int variation) {
        EditText f = new EditText(this);
        f.setHint(hint);
        f.setText(value);
        f.setInputType(InputType.TYPE_CLASS_TEXT | variation);
        f.setTextColor(Color.WHITE);
        f.setHintTextColor(MUTED);
        add(root, f);
        return f;
    }

    private Button action(String value, boolean primary, View.OnClickListener onClick) {
        Button b = new Button(this);
        b.setText(value);
        b.setAllCaps(false);
        b.setTextSize(primary ? 17 : 14);
        b.setBackgroundTintList(android.content.res.ColorStateList.valueOf(primary ? YELLOW : Color.parseColor("#2C2C31")));
        b.setTextColor(primary ? Color.BLACK : Color.WHITE);
        b.setMinHeight(dp(primary ? 60 : 46));
        b.setOnClickListener(onClick);
        return b;
    }

    private void button(String value, boolean primary, View.OnClickListener onClick) {
        add(root, action(value, primary, onClick));
    }
}
