package br.pessoal.rastreador;

import android.Manifest;
import android.content.BroadcastReceiver;
import android.content.Context;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.os.Build;

/** Volta a gravar depois de reiniciar o celular ou atualizar o app. */
public class Inicio extends BroadcastReceiver {
    @Override public void onReceive(Context c, Intent i) {
        String a = i.getAction();
        boolean esperado = Intent.ACTION_BOOT_COMPLETED.equals(a) || Intent.ACTION_MY_PACKAGE_REPLACED.equals(a);
        if (!esperado || !Servico.prefs(c).getBoolean("ativo", false)) return;
        // Sem "Permitir o tempo todo" o Android não deixa iniciar daqui e o app fecharia com erro
        if (c.checkSelfPermission(Build.VERSION.SDK_INT >= 29
                ? Manifest.permission.ACCESS_BACKGROUND_LOCATION
                : Manifest.permission.ACCESS_FINE_LOCATION) != PackageManager.PERMISSION_GRANTED) {
            Servico.prefs(c).edit().putString("status", "Abra o app para voltar a gravar.").apply();
            return;
        }
        try {
            c.startForegroundService(new Intent(c, Servico.class));
        } catch (RuntimeException e) {
            Servico.prefs(c).edit().putString("status", "Abra o app para voltar a gravar.").apply();
        }
    }
}
