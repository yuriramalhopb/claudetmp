package br.com.barbearia.app;

import android.content.BroadcastReceiver;
import android.content.Context;
import android.content.Intent;

/** Reagenda a verificação de avisos depois de reiniciar o celular ou atualizar o app. */
public class BootReceiver extends BroadcastReceiver {
    @Override
    public void onReceive(Context context, Intent intent) {
        PollJobService.schedule(context);
    }
}
