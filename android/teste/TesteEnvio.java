import br.pessoal.rastreador.Envio;

/** Roda a parte de envio do app contra o servidor PHP. Uso: java TesteEnvio URL SENHA */
public class TesteEnvio {
    static int falhas = 0;

    static void conferir(String nome, boolean ok) {
        System.out.println((ok ? "ok     " : "FALHOU ") + nome);
        if (!ok) falhas++;
    }

    public static void main(String[] a) {
        String url = Envio.normalizarUrl(a[0]);
        String json = Envio.json(-23.55, -46.63, System.currentTimeMillis() / 1000, 8.4f, 10f, 77);
        conferir("endereço sem https ganha https e pos.php",
                Envio.normalizarUrl(" meusite.com/r/ ").equals("https://meusite.com/r/pos.php"));
        conferir("endereço do mapa",
                Envio.urlDoMapa("https://meusite.com/r/pos.php").equals("https://meusite.com/r/index.php"));
        conferir("ponto confirmado pelo servidor", Envio.enviar(url, "eu", a[1], "Meu Celular", json) == null);
        conferir("senha errada é informada",
                "usuário ou senha incorretos".equals(Envio.enviar(url, "eu", "errada", "x", json)));
        conferir("página que não é o servidor não conta como enviado",
                Envio.enviar(url.replace("pos.php", "leaflet/leaflet.css"), "eu", a[1], "x", json) != null);
        conferir("servidor fora do ar não conta como enviado",
                Envio.enviar("http://127.0.0.1:1/pos.php", "eu", a[1], "x", json) != null);
        System.exit(falhas == 0 ? 0 : 1);
    }
}
