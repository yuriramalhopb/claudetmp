package br.com.barbearia.app;

import android.app.Notification;
import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.app.job.JobInfo;
import android.app.job.JobParameters;
import android.app.job.JobScheduler;
import android.app.job.JobService;
import android.content.ComponentName;
import android.content.Context;
import android.content.Intent;
import android.os.Build;
import android.webkit.CookieManager;

import org.json.JSONArray;
import org.json.JSONObject;

import java.io.ByteArrayOutputStream;
import java.io.InputStream;
import java.net.HttpURLConnection;
import java.net.URL;

/**
 * Consulta /api/app/poll periodicamente (mínimo de 15 min imposto pelo Android) e mostra
 * notificações de novos agendamentos, cancelamentos e remarcações para a equipe.
 * Usa o cookie de sessão do WebView, então só funciona depois de entrar no painel.
 */
public class PollJobService extends JobService {
    static final String CHANNEL = "avisos";
    private static final int JOB_ID = 4101;
    private volatile Thread worker;

    static void schedule(Context c) {
        JobScheduler js = (JobScheduler) c.getSystemService(Context.JOB_SCHEDULER_SERVICE);
        if (js == null) {
            return;
        }
        for (JobInfo j : js.getAllPendingJobs()) {
            if (j.getId() == JOB_ID) {
                return;
            }
        }
        JobInfo info = new JobInfo.Builder(JOB_ID, new ComponentName(c, PollJobService.class))
                .setRequiredNetworkType(JobInfo.NETWORK_TYPE_ANY)
                .setPeriodic(15 * 60 * 1000L)
                .setPersisted(true)
                .build();
        js.schedule(info);
    }

    @Override
    public boolean onStartJob(final JobParameters params) {
        worker = new Thread(() -> {
            try {
                pollOnce(getApplicationContext());
            } catch (Exception ignored) {
                // sem rede ou servidor fora do ar: tenta de novo no próximo ciclo
            }
            jobFinished(params, false);
        });
        worker.start();
        return true;
    }

    @Override
    public boolean onStopJob(JobParameters params) {
        return true;
    }

    /** Também usado pelo MainActivity enquanto o app está aberto. @return quantidade de avisos novos */
    static int pollOnce(Context ctx) throws Exception {
        String base = Prefs.serverUrl(ctx);
        if (base.isEmpty()) {
            return 0;
        }
        String cookie = CookieManager.getInstance().getCookie(base);
        if (cookie == null || cookie.isEmpty()) {
            return 0;   // não está logado
        }
        long since = Prefs.lastId(ctx);
        HttpURLConnection c = (HttpURLConnection) new URL(base + "/api/app/poll?since=" + since).openConnection();
        try {
            c.setInstanceFollowRedirects(false);
            c.setConnectTimeout(10000);
            c.setReadTimeout(10000);
            c.setRequestProperty("Cookie", cookie);
            c.setRequestProperty("Accept", "application/json");
            c.setRequestProperty("User-Agent", "BarbeariaApp/" + BuildConfig.VERSION_NAME);
            if (c.getResponseCode() != 200) {
                return 0;
            }
            InputStream in = c.getInputStream();
            ByteArrayOutputStream out = new ByteArrayOutputStream();
            byte[] buf = new byte[4096];
            int n;
            while ((n = in.read(buf)) > 0 && out.size() < 200000) {
                out.write(buf, 0, n);
            }
            JSONObject j = new JSONObject(out.toString("UTF-8"));
            JSONArray items = j.optJSONArray("items");
            int shown = 0;
            if (items != null && since >= 0) {
                for (int i = 0; i < items.length() && i < 10; i++) {
                    JSONObject it = items.getJSONObject(i);
                    notify(ctx, it.optInt("id"), it.optString("title"), it.optString("text"), it.optString("url"));
                    shown++;
                }
            }
            Prefs.setLastId(ctx, j.optLong("last_id", since));
            return shown;
        } finally {
            c.disconnect();
        }
    }

    static void ensureChannel(Context ctx) {
        if (Build.VERSION.SDK_INT >= 26) {
            NotificationManager nm = (NotificationManager) ctx.getSystemService(Context.NOTIFICATION_SERVICE);
            NotificationChannel ch = new NotificationChannel(CHANNEL, ctx.getString(R.string.channel_name), NotificationManager.IMPORTANCE_HIGH);
            ch.setDescription(ctx.getString(R.string.channel_desc));
            nm.createNotificationChannel(ch);
        }
    }

    private static void notify(Context ctx, int id, String title, String text, String url) {
        ensureChannel(ctx);
        Intent open = new Intent(ctx, MainActivity.class);
        open.putExtra("url", url);
        open.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_SINGLE_TOP);
        int flags = PendingIntent.FLAG_UPDATE_CURRENT | (Build.VERSION.SDK_INT >= 23 ? PendingIntent.FLAG_IMMUTABLE : 0);
        PendingIntent pi = PendingIntent.getActivity(ctx, id, open, flags);
        Notification.Builder nb = Build.VERSION.SDK_INT >= 26 ? new Notification.Builder(ctx, CHANNEL) : new Notification.Builder(ctx);
        nb.setSmallIcon(android.R.drawable.ic_popup_reminder)
                .setContentTitle(title)
                .setContentText(text)
                .setStyle(new Notification.BigTextStyle().bigText(text))
                .setContentIntent(pi)
                .setAutoCancel(true);
        NotificationManager nm = (NotificationManager) ctx.getSystemService(Context.NOTIFICATION_SERVICE);
        try {
            nm.notify(id, nb.build());
        } catch (SecurityException ignored) {
            // permissão de notificação negada
        }
    }
}
