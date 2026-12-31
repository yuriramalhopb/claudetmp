package br.pessoal.rastreador;

import android.app.AlarmManager;
import android.app.Notification;
import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.app.Service;
import android.content.Context;
import android.content.Intent;
import android.content.IntentFilter;
import android.content.SharedPreferences;
import android.content.pm.PackageManager;
import android.content.pm.ServiceInfo;
import android.location.Location;
import android.location.LocationListener;
import android.location.LocationManager;
import android.location.LocationRequest;
import android.net.ConnectivityManager;
import android.net.Network;
import android.os.BatteryManager;
import android.os.Build;
import android.os.Bundle;
import android.os.Handler;
import android.os.IBinder;
import android.os.Looper;
import android.os.PowerManager;
import android.os.SystemClock;

import java.text.SimpleDateFormat;
import java.util.Date;
import java.util.Locale;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;
import java.util.concurrent.atomic.AtomicBoolean;
import java.util.function.Consumer;

/** Serviço em primeiro plano: coleta a posição, guarda na fila e envia. */
public class Servico extends Service implements LocationListener {
    static final String VIGIA = "br.pessoal.rastreador.VIGIA";
    private static final long VIGIA_MS = 5 * 60000; // em repouso o Android pode atrasar para ~10 min

    private final ExecutorService rede = Executors.newSingleThreadExecutor();
    private final AtomicBoolean enviando = new AtomicBoolean();
    private final Handler relogio = new Handler(Looper.getMainLooper());
    private LocationManager gps;
    private PowerManager.WakeLock trava;
    private ConnectivityManager.NetworkCallback internet;
    private String ouvindo;     // "intervalo,distancia" em uso, ou null
    private long ultimoPonto;   // relógio desde o boot

    private final Runnable repetir = new Runnable() {
        @Override public void run() {
            esvaziarFila();
            relogio.postDelayed(this, 60000);
        }
    };

    static SharedPreferences prefs(Context c) {
        return c.getSharedPreferences("config", MODE_PRIVATE);
    }

    /** O modo escolhido no painel vale mais que o digitado no celular. */
    static int intervalo(Context c) {
        int[] remoto = Envio.lerConfig(prefs(c).getString("remoto", ""));
        return remoto != null ? remoto[0] : prefs(c).getInt("intervalo", 15);
    }

    static int distancia(Context c) {
        int[] remoto = Envio.lerConfig(prefs(c).getString("remoto", ""));
        return remoto != null ? remoto[1] : prefs(c).getInt("distancia", 20);
    }

    private static PendingIntent vigia(Context c) {
        return PendingIntent.getBroadcast(c, 2, new Intent(c, Inicio.class).setAction(VIGIA),
                PendingIntent.FLAG_IMMUTABLE | PendingIntent.FLAG_UPDATE_CURRENT);
    }

    /** Alarme que dispara mesmo em repouso: manda sinal e religa o serviço se o sistema o encerrou. */
    static void agendarVigia(Context c) {
        c.getSystemService(AlarmManager.class).setAndAllowWhileIdle(AlarmManager.ELAPSED_REALTIME_WAKEUP,
                SystemClock.elapsedRealtime() + VIGIA_MS, vigia(c));
    }

    static void cancelarVigia(Context c) {
        c.getSystemService(AlarmManager.class).cancel(vigia(c));
    }

    @Override public void onCreate() {
        super.onCreate();
        gps = (LocationManager) getSystemService(LOCATION_SERVICE);
        trava = ((PowerManager) getSystemService(POWER_SERVICE))
                .newWakeLock(PowerManager.PARTIAL_WAKE_LOCK, "rastreador:envio");
        trava.setReferenceCounted(false);
        // Envia a fila assim que a internet voltar
        internet = new ConnectivityManager.NetworkCallback() {
            @Override public void onAvailable(Network n) {
                relogio.post(repetirAgora);
            }
        };
        getSystemService(ConnectivityManager.class).registerDefaultNetworkCallback(internet);
    }

    private final Runnable repetirAgora = new Runnable() {
        @Override public void run() {
            esvaziarFila();
        }
    };

    @Override public int onStartCommand(Intent intent, int flags, int id) {
        if (!prefs(this).getBoolean("ativo", false)
                || checkSelfPermission(android.Manifest.permission.ACCESS_FINE_LOCATION)
                        != PackageManager.PERMISSION_GRANTED) {
            stopSelf();
            return START_NOT_STICKY;
        }
        getSystemService(NotificationManager.class).createNotificationChannel(
                new NotificationChannel("rastreio", "Rastreamento", NotificationManager.IMPORTANCE_LOW));
        try {
            if (Build.VERSION.SDK_INT >= 29) {
                startForeground(1, aviso("Iniciando"), ServiceInfo.FOREGROUND_SERVICE_TYPE_LOCATION);
            } else {
                startForeground(1, aviso("Iniciando"));
            }
            ouvir();
        } catch (RuntimeException e) {
            // Android 14+ recusa iniciar em segundo plano sem "Permitir o tempo todo"
            prefs(this).edit().putString("status", "O Android bloqueou o início: " + e.getMessage())
                    .putBoolean("conectado", false).apply();
            stopSelf();
            return START_NOT_STICKY;
        }
        agendarVigia(this);
        if (intent != null && VIGIA.equals(intent.getAction())) sinalDeVida();
        relogio.removeCallbacks(repetir);
        relogio.post(repetir);
        return START_STICKY;
    }

    private Notification aviso(String texto) {
        return new Notification.Builder(this, "rastreio")
                .setSmallIcon(R.drawable.icone)
                .setContentTitle("Gravando sua rota")
                .setContentText(texto)
                .setOngoing(true)
                .setOnlyAlertOnce(true)
                .setContentIntent(PendingIntent.getActivity(this, 0, new Intent(this, Mapa.class),
                        PendingIntent.FLAG_IMMUTABLE))
                .build();
    }

    private void avisar(String texto) {
        getSystemService(NotificationManager.class).notify(1, aviso(texto));
    }

    /** Liga a localização, ou religa se o intervalo ou a distância mudaram. */
    private void ouvir() {
        String desejado = intervalo(this) + "," + distancia(this);
        if (desejado.equals(ouvindo)) return;
        gps.removeUpdates(this);
        long ms = intervalo(this) * 1000L;
        float metros = distancia(this);
        // Android 12+: "fused" combina GPS, Wi-Fi e antenas. É preciso pedir alta precisão,
        // porque o padrão é o modo econômico. Antes disso, usa o GPS.
        if (Build.VERSION.SDK_INT >= 31 && gps.getAllProviders().contains("fused")) {
            LocationRequest pedido = new LocationRequest.Builder(ms)
                    .setMinUpdateDistanceMeters(metros)
                    .setQuality(LocationRequest.QUALITY_HIGH_ACCURACY)
                    .build();
            gps.requestLocationUpdates("fused", pedido, getMainExecutor(), this);
        } else {
            gps.requestLocationUpdates(fonte(), ms, metros, this, Looper.getMainLooper());
        }
        ouvindo = desejado;
    }

    private String fonte() {
        if (Build.VERSION.SDK_INT >= 31 && gps.getAllProviders().contains("fused")) return "fused";
        return gps.getAllProviders().contains(LocationManager.GPS_PROVIDER)
                ? LocationManager.GPS_PROVIDER : LocationManager.NETWORK_PROVIDER;
    }

    /** Parado não há atualizações; pede uma posição para o painel saber que o celular está vivo. */
    private void sinalDeVida() {
        esvaziarFila();
        if (SystemClock.elapsedRealtime() - ultimoPonto < VIGIA_MS - 60000) return;
        try {
            if (Build.VERSION.SDK_INT >= 30) {
                gps.getCurrentLocation(fonte(), null, getMainExecutor(), new Consumer<Location>() {
                    @Override public void accept(Location l) {
                        if (l != null && !rede.isShutdown()) onLocationChanged(l);
                    }
                });
            } else {
                gps.requestSingleUpdate(fonte(), new LocationListener() {
                    @Override public void onLocationChanged(Location l) {
                        if (!rede.isShutdown()) Servico.this.onLocationChanged(l);
                    }
                    @Override public void onStatusChanged(String p, int s, Bundle e) {}
                    @Override public void onProviderEnabled(String p) {}
                    @Override public void onProviderDisabled(String p) {}
                }, Looper.getMainLooper());
            }
        } catch (RuntimeException e) {
            // localização desligada ou permissão retirada: tenta no próximo alarme
        }
    }

    @Override public void onLocationChanged(Location l) {
        ultimoPonto = SystemClock.elapsedRealtime();
        Intent b = registerReceiver(null, new IntentFilter(Intent.ACTION_BATTERY_CHANGED));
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

    @Override public void onProviderEnabled(String p) {
        avisar("Localização ligada");
    }

    @Override public void onProviderDisabled(String p) {
        if (Build.VERSION.SDK_INT < 28 || !gps.isLocationEnabled()) {
            avisar("A localização do celular está DESLIGADA");
        }
    }

    private void esvaziarFila() {
        if (rede.isShutdown() || !enviando.compareAndSet(false, true)) return;
        trava.acquire(120000);
        final Context c = getApplicationContext();
        rede.execute(new Runnable() {
            @Override public void run() {
                boolean sobrou = false;
                try {
                    SharedPreferences p = prefs(c);
                    Fila fila = Fila.de(c);
                    long limite = SystemClock.elapsedRealtime() + 100000;
                    String[] item;
                    while (p.getBoolean("ativo", false) && (item = fila.proximo()) != null) {
                        if (SystemClock.elapsedRealtime() > limite) {
                            sobrou = true; // fila grande: continua numa nova rodada
                            break;
                        }
                        Envio.Resposta r = Envio.enviar(p.getString("url", ""), p.getString("usuario", ""),
                                p.getString("senha", ""), Build.MODEL, item[1]);
                        if (r.erro != null) {
                            p.edit().putString("status", "Falha no envio: " + r.erro).putBoolean("conectado", false).apply();
                            publicar("Aguardando conexão · " + fila.tamanho() + " ponto(s) guardados");
                            return;
                        }
                        fila.remover(item[0]);
                        String agora = new SimpleDateFormat("dd/MM HH:mm:ss", Locale.getDefault()).format(new Date());
                        SharedPreferences.Editor e = p.edit().putString("status", "Último envio: " + agora).putBoolean("conectado", true);
                        if (r.config != null) e.putString("remoto", r.config);
                        e.apply();
                        if (fila.tamanho() == 0) publicar("Último envio: " + agora);
                    }
                } finally {
                    enviando.set(false);
                    if (trava.isHeld()) trava.release();
                    final boolean continuar = sobrou;
                    relogio.post(new Runnable() {
                        @Override public void run() {
                            if (rede.isShutdown()) return;
                            try {
                                ouvir(); // aplica o modo que o painel pediu
                            } catch (RuntimeException x) {
                                // permissão retirada nesse meio tempo
                            }
                            if (continuar) esvaziarFila();
                        }
                    });
                }
            }
        });
    }

    private void publicar(final String texto) {
        relogio.post(new Runnable() {
            @Override public void run() {
                if (!rede.isShutdown()) avisar(texto);
            }
        });
    }

    @Override public void onDestroy() {
        relogio.removeCallbacks(repetir);
        gps.removeUpdates(this);
        getSystemService(ConnectivityManager.class).unregisterNetworkCallback(internet);
        rede.shutdown();
        super.onDestroy();
    }

    @Override public IBinder onBind(Intent i) {
        return null;
    }
}
