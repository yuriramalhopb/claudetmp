package br.pessoal.rastreador;

import android.app.Notification;
import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.app.Service;
import android.content.Context;
import android.content.Intent;
import android.content.SharedPreferences;
import android.content.pm.PackageManager;
import android.content.pm.ServiceInfo;
import android.location.Location;
import android.location.LocationListener;
import android.location.LocationManager;
import android.location.LocationRequest;
import android.os.BatteryManager;
import android.os.Build;
import android.os.Bundle;
import android.os.Handler;
import android.os.IBinder;
import android.os.Looper;
import android.os.PowerManager;

import java.text.SimpleDateFormat;
import java.util.Date;
import java.util.Locale;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;
import java.util.concurrent.atomic.AtomicBoolean;

/** Serviço em primeiro plano: coleta a posição, guarda na fila e envia. */
public class Servico extends Service implements LocationListener {
    private final ExecutorService rede = Executors.newSingleThreadExecutor();
    private final AtomicBoolean enviando = new AtomicBoolean();
    private final Handler relogio = new Handler(Looper.getMainLooper());
    private LocationManager gps;
    private PowerManager.WakeLock trava;
    private boolean ouvindo;

    private final Runnable repetir = new Runnable() {
        @Override public void run() {
            esvaziarFila();
            relogio.postDelayed(this, 60000);
        }
    };

    static SharedPreferences prefs(Context c) {
        return c.getSharedPreferences("config", MODE_PRIVATE);
    }

    @Override public void onCreate() {
        super.onCreate();
        gps = (LocationManager) getSystemService(LOCATION_SERVICE);
        trava = ((PowerManager) getSystemService(POWER_SERVICE))
                .newWakeLock(PowerManager.PARTIAL_WAKE_LOCK, "rastreador:envio");
        trava.setReferenceCounted(false);
    }

    @Override public int onStartCommand(Intent intent, int flags, int id) {
        if (!prefs(this).getBoolean("ativo", false)
                || checkSelfPermission(android.Manifest.permission.ACCESS_FINE_LOCATION)
                        != PackageManager.PERMISSION_GRANTED) {
            stopSelf();
            return START_NOT_STICKY;
        }
        NotificationManager n = getSystemService(NotificationManager.class);
        n.createNotificationChannel(new NotificationChannel("rastreio", "Rastreamento",
                NotificationManager.IMPORTANCE_LOW));
        Notification aviso = new Notification.Builder(this, "rastreio")
                .setSmallIcon(R.drawable.icone)
                .setContentTitle("Gravando sua rota")
                .setContentText("Toque para abrir ou parar")
                .setOngoing(true)
                .setContentIntent(PendingIntent.getActivity(this, 0, new Intent(this, Tela.class),
                        PendingIntent.FLAG_IMMUTABLE))
                .build();
        try {
            if (Build.VERSION.SDK_INT >= 29) {
                startForeground(1, aviso, ServiceInfo.FOREGROUND_SERVICE_TYPE_LOCATION);
            } else {
                startForeground(1, aviso);
            }
            if (!ouvindo) ouvir();
        } catch (RuntimeException e) {
            // Android 14+ recusa iniciar em segundo plano sem "Permitir o tempo todo"
            prefs(this).edit().putString("status", "O Android bloqueou o início: " + e.getMessage()).apply();
            stopSelf();
            return START_NOT_STICKY;
        }
        relogio.removeCallbacks(repetir);
        relogio.post(repetir);
        return START_STICKY;
    }

    private void ouvir() {
        long intervalo = prefs(this).getInt("intervalo", 15) * 1000L;
        float distancia = prefs(this).getInt("distancia", 20);
        // Android 12+: "fused" combina GPS, Wi-Fi e antenas. É preciso pedir alta precisão,
        // porque o padrão é o modo econômico. Antes disso, usa o GPS.
        if (Build.VERSION.SDK_INT >= 31 && gps.getAllProviders().contains("fused")) {
            LocationRequest pedido = new LocationRequest.Builder(intervalo)
                    .setMinUpdateDistanceMeters(distancia)
                    .setQuality(LocationRequest.QUALITY_HIGH_ACCURACY)
                    .build();
            gps.requestLocationUpdates("fused", pedido, getMainExecutor(), this);
        } else {
            String fonte = gps.getAllProviders().contains(LocationManager.GPS_PROVIDER)
                    ? LocationManager.GPS_PROVIDER : LocationManager.NETWORK_PROVIDER;
            gps.requestLocationUpdates(fonte, intervalo, distancia, this, Looper.getMainLooper());
        }
        ouvindo = true;
    }

    @Override public void onLocationChanged(Location l) {
        Intent b = registerReceiver(null, new android.content.IntentFilter(Intent.ACTION_BATTERY_CHANGED));
        int bateria = -1;
        if (b != null) {
            int nivel = b.getIntExtra(BatteryManager.EXTRA_LEVEL, -1);
            int escala = b.getIntExtra(BatteryManager.EXTRA_SCALE, 100);
            if (nivel >= 0 && escala > 0) bateria = nivel * 100 / escala;
        }
        Fila.de(this).guardar(Envio.json(l.getLatitude(), l.getLongitude(), l.getTime() / 1000,
                l.hasAccuracy() ? l.getAccuracy() : -1, l.hasSpeed() ? l.getSpeed() : -1, bateria));
        esvaziarFila();
    }

    // Antes do Android 11 estes métodos não têm implementação padrão
    @Override public void onStatusChanged(String p, int status, Bundle extras) {}
    @Override public void onProviderEnabled(String p) {}
    @Override public void onProviderDisabled(String p) {}

    private void esvaziarFila() {
        if (rede.isShutdown() || !enviando.compareAndSet(false, true)) return;
        trava.acquire(120000);
        final Context c = getApplicationContext();
        rede.execute(new Runnable() {
            @Override public void run() {
                try {
                    SharedPreferences p = prefs(c);
                    Fila fila = Fila.de(c);
                    long limite = System.currentTimeMillis() + 100000;
                    String[] item;
                    while (p.getBoolean("ativo", false) && System.currentTimeMillis() < limite
                            && (item = fila.proximo()) != null) {
                        String erro = Envio.enviar(p.getString("url", ""), p.getString("usuario", ""),
                                p.getString("senha", ""), Build.MODEL, item[1]);
                        if (erro != null) {
                            p.edit().putString("status", "Falha no envio: " + erro).apply();
                            return;
                        }
                        fila.remover(item[0]);
                        p.edit().putString("status", "Último envio: "
                                + new SimpleDateFormat("dd/MM HH:mm:ss", Locale.getDefault()).format(new Date()))
                                .apply();
                    }
                } finally {
                    enviando.set(false);
                    if (trava.isHeld()) trava.release();
                }
            }
        });
    }

    @Override public void onDestroy() {
        relogio.removeCallbacks(repetir);
        gps.removeUpdates(this);
        rede.shutdown();
        super.onDestroy();
    }

    @Override public IBinder onBind(Intent i) {
        return null;
    }
}
