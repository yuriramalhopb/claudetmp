package br.pessoal.rastreador;

import android.content.ContentValues;
import android.content.Context;
import android.database.Cursor;
import android.database.DatabaseUtils;
import android.database.sqlite.SQLiteDatabase;
import android.database.sqlite.SQLiteOpenHelper;

final class Fila extends SQLiteOpenHelper {
    private static Fila unica;

    static synchronized Fila de(Context c) {
        if (unica == null) unica = new Fila(c.getApplicationContext());
        return unica;
    }

    private Fila(Context c) {
        super(c, "fila.db", null, 1);
    }

    @Override public void onCreate(SQLiteDatabase db) {
        db.execSQL("CREATE TABLE fila (id INTEGER PRIMARY KEY AUTOINCREMENT, json TEXT NOT NULL)");
    }

    @Override public void onUpgrade(SQLiteDatabase db, int de, int para) {}

    void guardar(String json) {
        ContentValues v = new ContentValues();
        v.put("json", json);
        getWritableDatabase().insert("fila", null, v);
    }

    /** O ponto mais antigo como {id, json}, ou null se a fila está vazia. */
    String[] proximo() {
        try (Cursor c = getReadableDatabase().rawQuery("SELECT id, json FROM fila ORDER BY id LIMIT 1", null)) {
            return c.moveToFirst() ? new String[] {c.getString(0), c.getString(1)} : null;
        }
    }

    void remover(String id) {
        getWritableDatabase().delete("fila", "id = ?", new String[] {id});
    }

    long tamanho() {
        return DatabaseUtils.queryNumEntries(getReadableDatabase(), "fila");
    }
}
