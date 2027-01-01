package br.com.ducksoffroad.gps;

import android.content.Context;
import android.content.SharedPreferences;
import android.location.Location;

import org.json.JSONArray;
import org.json.JSONException;
import org.json.JSONObject;

import java.io.BufferedReader;
import java.io.File;
import java.io.FileInputStream;
import java.io.FileOutputStream;
import java.io.IOException;
import java.io.InputStream;
import java.io.InputStreamReader;
import java.io.ByteArrayOutputStream;
import java.io.OutputStream;
import java.nio.charset.StandardCharsets;
import java.text.SimpleDateFormat;
import java.util.ArrayList;
import java.util.Collections;
import java.util.Date;
import java.util.List;
import java.util.Locale;
import java.util.TimeZone;
import java.util.UUID;

/** Tudo o que o app guarda no celular (memória privada do aplicativo). */
final class Store {
    private Store() {
    }

    static SharedPreferences prefs(Context c) {
        return c.getSharedPreferences("ducks", Context.MODE_PRIVATE);
    }

    // ---- gravação em andamento: um ponto por linha, para não perder nada se o app fechar ----

    private static File recordingFile(Context c) {
        return new File(c.getFilesDir(), "recording.csv");
    }

    static boolean hasRecording(Context c) {
        return recordingFile(c).exists();
    }

    static void startRecording(Context c, String name) throws IOException {
        prefs(c).edit().putString("rec_name", name).apply();
        new FileOutputStream(recordingFile(c), false).close();
    }

    static void addPoint(Context c, Location l) throws IOException {
        String ele = l.hasAltitude() ? String.format(Locale.US, "%.1f", l.getAltitude()) : "";
        String line = String.format(Locale.US, "%.6f,%.6f,%s,%d%n", l.getLatitude(), l.getLongitude(), ele, l.getTime());
        try (OutputStream out = new FileOutputStream(recordingFile(c), true)) {
            out.write(line.getBytes(StandardCharsets.UTF_8));
        }
    }

    static List<String[]> recordedPoints(Context c) {
        List<String[]> points = new ArrayList<>();
        try (BufferedReader r = new BufferedReader(new InputStreamReader(new FileInputStream(recordingFile(c)), StandardCharsets.UTF_8))) {
            String line;
            while ((line = r.readLine()) != null) {
                String[] p = line.split(",", -1);
                if (p.length == 4 && !p[3].isEmpty()) {
                    points.add(p);
                }
            }
        } catch (IOException ignored) {
            // sem arquivo: sem pontos
        }
        return points;
    }

    static double km(List<String[]> points) {
        double total = 0;
        float[] d = new float[1];
        for (int i = 1; i < points.size(); i++) {
            try {
                Location.distanceBetween(Double.parseDouble(points.get(i - 1)[0]), Double.parseDouble(points.get(i - 1)[1]),
                        Double.parseDouble(points.get(i)[0]), Double.parseDouble(points.get(i)[1]), d);
                total += d[0];
            } catch (NumberFormatException ignored) {
                // linha cortada: ignora
            }
        }
        return total / 1000;
    }

    static void discardRecording(Context c) {
        //noinspection ResultOfMethodCallIgnored
        recordingFile(c).delete();
    }

    /** Transforma a gravação em uma trilha pronta para enviar. Retorna null se não houver pontos. */
    static JSONObject finishRecording(Context c) throws IOException, JSONException {
        List<String[]> points = recordedPoints(c);
        if (points.size() < 2) {
            discardRecording(c);
            return null;
        }
        JSONArray array = new JSONArray();
        for (String[] p : points) {
            JSONArray point = new JSONArray();
            try {
                point.put(Double.parseDouble(p[0]));
                point.put(Double.parseDouble(p[1]));
                point.put(p[2].isEmpty() ? JSONObject.NULL : Double.parseDouble(p[2]));
                point.put(Long.parseLong(p[3]));
            } catch (NumberFormatException e) {
                continue;
            }
            array.put(point);
        }
        JSONObject trail = new JSONObject();
        trail.put("client_id", UUID.randomUUID().toString());
        trail.put("name", prefs(c).getString("rec_name", "Minha trilha"));
        trail.put("created", System.currentTimeMillis());
        trail.put("km", km(points));
        trail.put("points", array);
        save(c, trail);
        discardRecording(c);
        return trail;
    }

    // ---- trilhas guardadas ----

    private static File dir(Context c) {
        File d = new File(c.getFilesDir(), "trails");
        //noinspection ResultOfMethodCallIgnored
        d.mkdirs();
        return d;
    }

    static void save(Context c, JSONObject trail) throws IOException, JSONException {
        File f = new File(dir(c), trail.getString("client_id") + ".json");
        try (OutputStream out = new FileOutputStream(f)) {
            out.write(trail.toString().getBytes(StandardCharsets.UTF_8));
        }
    }

    static void delete(Context c, JSONObject trail) {
        //noinspection ResultOfMethodCallIgnored
        new File(dir(c), trail.optString("client_id") + ".json").delete();
    }

    static List<JSONObject> trails(Context c) {
        List<JSONObject> list = new ArrayList<>();
        File[] files = dir(c).listFiles();
        if (files != null) {
            for (File f : files) {
                try (InputStream in = new FileInputStream(f)) {
                    list.add(new JSONObject(new String(readAll(in, 16 * 1024 * 1024), StandardCharsets.UTF_8)));
                } catch (IOException | JSONException ignored) {
                    // arquivo danificado: não lista
                }
            }
        }
        Collections.sort(list, (a, b) -> Long.compare(b.optLong("created"), a.optLong("created")));
        return list;
    }

    static byte[] readAll(InputStream in, int limit) throws IOException {
        ByteArrayOutputStream out = new ByteArrayOutputStream();
        byte[] buf = new byte[8192];
        int n;
        while ((n = in.read(buf)) > 0) {
            if (out.size() + n > limit) {
                throw new IOException("Arquivo grande demais.");
            }
            out.write(buf, 0, n);
        }
        return out.toByteArray();
    }

    /** Arquivo GPX completo (para o próprio dono levar a outros aplicativos). */
    static String gpx(JSONObject trail) throws JSONException {
        SimpleDateFormat iso = new SimpleDateFormat("yyyy-MM-dd'T'HH:mm:ss'Z'", Locale.US);
        iso.setTimeZone(TimeZone.getTimeZone("UTC"));
        String name = trail.optString("name").replace("&", "&amp;").replace("<", "&lt;").replace(">", "&gt;");
        StringBuilder x = new StringBuilder("<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n")
                .append("<gpx version=\"1.1\" creator=\"Ducks GPS\" xmlns=\"http://www.topografix.com/GPX/1/1\">\n")
                .append("<trk><name>").append(name).append("</name><trkseg>\n");
        JSONArray points = trail.getJSONArray("points");
        for (int i = 0; i < points.length(); i++) {
            JSONArray p = points.getJSONArray(i);
            x.append("<trkpt lat=\"").append(p.getDouble(0)).append("\" lon=\"").append(p.getDouble(1)).append("\">");
            if (!p.isNull(2)) {
                x.append("<ele>").append(p.getDouble(2)).append("</ele>");
            }
            x.append("<time>").append(iso.format(new Date(p.getLong(3)))).append("</time></trkpt>\n");
        }
        return x.append("</trkseg></trk>\n</gpx>\n").toString();
    }
}
