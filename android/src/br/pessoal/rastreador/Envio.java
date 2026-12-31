package br.pessoal.rastreador;

import java.io.IOException;
import java.io.InputStream;
import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;
import java.util.Base64;
import java.util.Locale;

/** Envio de um ponto ao servidor (mesmo formato do OwnTracks). */
public final class Envio {
    private Envio() {}

    /** Aceita "meusite.com/rastreador" e completa para a URL de pos.php. */
    public static String normalizarUrl(String s) {
        s = s.trim();
        if (s.isEmpty()) return "";
        if (!s.contains("://")) s = "https://" + s;
        if (!s.endsWith(".php")) s = s.replaceAll("/+$", "") + "/pos.php";
        return s;
    }

    /** A página do mapa fica ao lado de pos.php. */
    public static String urlDoMapa(String urlDeEnvio) {
        return urlDeEnvio.substring(0, urlDeEnvio.lastIndexOf('/') + 1) + "index.php";
    }

    /** Valores negativos ou NaN significam "o aparelho não informou". */
    public static String json(double lat, double lon, long tst, float precisao, float velocidadeMs, int bateria) {
        StringBuilder j = new StringBuilder(String.format(Locale.US,
                "{\"_type\":\"location\",\"lat\":%.7f,\"lon\":%.7f,\"tst\":%d", lat, lon, tst));
        if (precisao >= 0) j.append(",\"acc\":").append(Math.round(precisao));
        if (velocidadeMs >= 0) j.append(",\"vel\":").append(Math.round(velocidadeMs * 3.6f));
        if (bateria >= 0) j.append(",\"batt\":").append(bateria);
        return j.append('}').toString();
    }

    /** erro == null significa que o servidor confirmou; config é o modo pedido pelo painel. */
    public static final class Resposta {
        public final String erro;
        public final String config;

        Resposta(String erro, String config) {
            this.erro = erro;
            this.config = config;
        }
    }

    private static Resposta falha(String erro) {
        return new Resposta(erro, null);
    }

    /** "60,100" vira {segundos, metros} dentro dos limites; qualquer outra coisa vira null. */
    public static int[] lerConfig(String s) {
        if (s == null || !s.matches("\\d{1,4},\\d{1,4}")) return null;
        String[] p = s.split(",");
        int intervalo = Integer.parseInt(p[0]);
        int distancia = Integer.parseInt(p[1]);
        if (intervalo < 5 || intervalo > 3600 || distancia > 1000) return null;
        return new int[] {intervalo, distancia};
    }

    public static Resposta enviar(String url, String usuario, String senha, String aparelho, String json) {
        HttpURLConnection c = null;
        try {
            c = (HttpURLConnection) new URL(url).openConnection();
            c.setConnectTimeout(15000);
            c.setReadTimeout(20000);
            c.setInstanceFollowRedirects(false);
            c.setRequestMethod("POST");
            c.setDoOutput(true);
            c.setRequestProperty("Content-Type", "application/json");
            c.setRequestProperty("X-Limit-D", aparelho.replaceAll("[^A-Za-z0-9_.-]", ""));
            c.setRequestProperty("Authorization", "Basic " + Base64.getEncoder()
                    .encodeToString((usuario + ":" + senha).getBytes(StandardCharsets.UTF_8)));
            byte[] corpo = json.getBytes(StandardCharsets.UTF_8);
            c.setFixedLengthStreamingMode(corpo.length);
            try (OutputStream o = c.getOutputStream()) {
                o.write(corpo);
            }
            int codigo = c.getResponseCode();
            if (codigo == 401) return falha("usuário ou senha incorretos");
            if (codigo != 200) return falha("servidor respondeu " + codigo);
            // Exige "[]": uma página de login de Wi-Fi público também responde 200
            try (InputStream i = c.getInputStream()) {
                byte[] b = new byte[2];
                int n = i.read(b);
                if (n == 2 && b[0] == '[' && b[1] == ']') return new Resposta(null, c.getHeaderField("X-Config"));
                return falha("resposta inesperada (confira o endereço)");
            }
        } catch (IOException | RuntimeException e) {
            return falha("sem conexão: " + e.getMessage());
        } finally {
            if (c != null) c.disconnect();
        }
    }
}
