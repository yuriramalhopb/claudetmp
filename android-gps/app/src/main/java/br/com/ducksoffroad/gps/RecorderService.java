package br.com.ducksoffroad.gps;

import android.app.Notification;
import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.app.Service;
import android.content.Context;
import android.content.Intent;
import android.content.pm.ServiceInfo;
import android.location.Location;
import android.location.LocationListener;
import android.location.LocationManager;
import android.os.Build;
import android.os.Bundle;
import android.os.IBinder;
import android.os.Looper;
import android.os.PowerManager;

import java.io.IOException;
import java.util.List;
import java.util.Locale;

/**
 * Serviço em primeiro plano que grava o GPS com a tela apagada. Enquanto ele
 * roda, o Android mostra uma notificação fixa.
 */
public class RecorderService extends Service implements LocationListener {
    private static final String CHANNEL = "gravando";
    private static final float MAX_ACCURACY_M = 30;
    private static final float MIN_STEP_M = 4;

    static volatile boolean running;
    static volatile double km;
    static volatile int points;
    static volatile float accuracy = -1;

    private LocationManager locations;
    private PowerManager.WakeLock wakeLock;
    private Location last;

    @Override
    public int onStartCommand(Intent intent, int flags, int startId) {
        if (running) {
            return START_NOT_STICKY;
        }
        NotificationManager nm = (NotificationManager) getSystemService(Context.NOTIFICATION_SERVICE);
        nm.createNotificationChannel(new NotificationChannel(CHANNEL, "Gravação de trilha", NotificationManager.IMPORTANCE_LOW));

        List<String[]> saved = Store.recordedPoints(this);
        points = saved.size();
        km = Store.km(saved);
        accuracy = -1;
        try {
            if (Build.VERSION.SDK_INT >= 29) {
                startForeground(1, notification(), ServiceInfo.FOREGROUND_SERVICE_TYPE_LOCATION);
            } else {
                startForeground(1, notification());
            }
            locations = (LocationManager) getSystemService(Context.LOCATION_SERVICE);
            locations.requestLocationUpdates(LocationManager.GPS_PROVIDER, 2000, 0, this, Looper.getMainLooper());
        } catch (SecurityException | IllegalArgumentException e) {
            stopSelf();
            return START_NOT_STICKY;
        }
        PowerManager pm = (PowerManager) getSystemService(Context.POWER_SERVICE);
        wakeLock = pm.newWakeLock(PowerManager.PARTIAL_WAKE_LOCK, "ducksgps:gravando");
        wakeLock.acquire(14 * 60 * 60 * 1000L);
        running = true;
        return START_NOT_STICKY;
    }

    private Notification notification() {
        PendingIntent open = PendingIntent.getActivity(this, 0, new Intent(this, MainActivity.class), PendingIntent.FLAG_IMMUTABLE);
        return new Notification.Builder(this, CHANNEL)
                .setSmallIcon(R.drawable.ic_notification)
                .setContentTitle("Gravando trilha")
                .setContentText(String.format(Locale.getDefault(), "%.2f km", km))
                .setContentIntent(open)
                .setOngoing(true)
                .setOnlyAlertOnce(true)
                .build();
    }

    @Override
    public void onLocationChanged(Location location) {
        accuracy = location.hasAccuracy() ? location.getAccuracy() : -1;
        if (!location.hasAccuracy() || location.getAccuracy() > MAX_ACCURACY_M) {
            return;
        }
        float step = last == null ? 0 : last.distanceTo(location);
        if (last != null && step < MIN_STEP_M) {
            return;
        }
        try {
            Store.addPoint(this, location);
        } catch (IOException e) {
            return;
        }
        last = location;
        km += step / 1000;
        points++;
        ((NotificationManager) getSystemService(Context.NOTIFICATION_SERVICE)).notify(1, notification());
    }

    @Override
    public void onDestroy() {
        running = false;
        if (locations != null) {
            locations.removeUpdates(this);
        }
        if (wakeLock != null && wakeLock.isHeld()) {
            wakeLock.release();
        }
        super.onDestroy();
    }

    // exigidos em versões antigas do Android
    @Override
    public void onStatusChanged(String provider, int status, Bundle extras) {
    }

    @Override
    public void onProviderEnabled(String provider) {
    }

    @Override
    public void onProviderDisabled(String provider) {
        accuracy = -1;
    }

    @Override
    public IBinder onBind(Intent intent) {
        return null;
    }
}
