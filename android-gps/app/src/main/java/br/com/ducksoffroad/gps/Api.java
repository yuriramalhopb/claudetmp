package br.com.ducksoffroad.gps;

import org.json.JSONException;
import org.json.JSONObject;

import java.io.IOException;
import java.io.InputStream;
import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;

/** Conversa com o site, sempre por HTTPS. */
final class Api {
    static final class Reply {
        final int status;
        final JSONObject body;

        Reply(int status, JSONObject body) {
            this.status = status;
            this.body = body;
        }

        String error() {
            return body.optString("error", "O site respondeu com erro (" + status + ").");
        }
    }

    private Api() {
    }

    static Reply post(String site, String path, String token, String contentType, byte[] body) throws IOException {
        if (!site.startsWith("https://")) {
            throw new IOException("O endereço do site precisa começar com https://");
        }
        HttpURLConnection c = (HttpURLConnection) new URL(site + path).openConnection();
        try {
            c.setRequestMethod("POST");
            c.setConnectTimeout(20000);
            c.setReadTimeout(60000);
            c.setDoOutput(true);
            // não segue redirecionamentos: a senha e o token só vão para o endereço informado
            c.setInstanceFollowRedirects(false);
            c.setRequestProperty("Content-Type", contentType);
            c.setRequestProperty("Accept", "application/json");
            c.setRequestProperty("User-Agent", "DucksGPS/1.0 (Android)");
            if (token != null) {
                c.setRequestProperty("X-Ducks-Token", token);
            }
            c.setFixedLengthStreamingMode(body.length);
            try (OutputStream out = c.getOutputStream()) {
                out.write(body);
            }
            int status = c.getResponseCode();
            InputStream in = status >= 400 ? c.getErrorStream() : c.getInputStream();
            JSONObject json = new JSONObject();
            if (in != null) {
                try (InputStream stream = in) {
                    json = new JSONObject(new String(Store.readAll(stream, 65536), StandardCharsets.UTF_8));
                } catch (JSONException e) {
                    json = new JSONObject();
                }
            }
            return new Reply(status, json);
        } finally {
            c.disconnect();
        }
    }

    static Reply postJson(String site, String path, String token, JSONObject data) throws IOException {
        return post(site, path, token, "application/json", data.toString().getBytes(StandardCharsets.UTF_8));
    }
}
