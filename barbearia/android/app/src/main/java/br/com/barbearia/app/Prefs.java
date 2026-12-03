package br.com.barbearia.app;

import android.content.Context;
import android.content.SharedPreferences;

/** Configurações guardadas no aparelho (endereço do servidor e último aviso lido). */
final class Prefs {
    private static final String FILE = "barbearia";

    private Prefs() {
    }

    private static SharedPreferences sp(Context c) {
        return c.getApplicationContext().getSharedPreferences(FILE, Context.MODE_PRIVATE);
    }

    /** Endereço salvo no app, ou o embutido no build, ou vazio. Sempre sem barra no final. */
    static String serverUrl(Context c) {
        String saved = sp(c).getString("server", "");
        if (saved != null && !saved.isEmpty()) {
            return saved;
        }
        return normalize(BuildConfig.SERVER_URL);
    }

    static void setServerUrl(Context c, String url) {
        sp(c).edit().putString("server", normalize(url)).putLong("last_id", -1).apply();
    }

    static long lastId(Context c) {
        return sp(c).getLong("last_id", -1);
    }

    static void setLastId(Context c, long id) {
        sp(c).edit().putLong("last_id", id).apply();
    }

    /** "meusite.com/barbearia/" -> "https://meusite.com/barbearia". Vazio se inválido. */
    static String normalize(String raw) {
        if (raw == null) {
            return "";
        }
        String u = raw.trim();
        if (u.isEmpty()) {
            return "";
        }
        if (!u.toLowerCase().startsWith("http://") && !u.toLowerCase().startsWith("https://")) {
            u = "https://" + u;
        }
        while (u.endsWith("/")) {
            u = u.substring(0, u.length() - 1);
        }
        // remove um eventual /public ou /index.php colado no final
        if (u.toLowerCase().endsWith("/index.php")) {
            u = u.substring(0, u.length() - "/index.php".length());
        }
        return u.length() > 8 ? u : "";
    }
}
