package br.com.barbearia.app;

import android.Manifest;
import android.app.Activity;
import android.content.ActivityNotFoundException;
import android.content.Intent;
import android.graphics.Bitmap;
import android.graphics.Color;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import android.view.Gravity;
import android.view.View;
import android.view.ViewGroup;
import android.webkit.CookieManager;
import android.webkit.ValueCallback;
import android.webkit.WebChromeClient;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.Button;
import android.widget.FrameLayout;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.TextView;

/** Casca nativa que abre o sistema da barbearia em um WebView e avisa a equipe sobre novos agendamentos. */
public class MainActivity extends Activity {
    private static final int REQ_FILE = 11;
    private static final int REQ_NOTIF = 12;
    private static final long LIVE_POLL_MS = 30_000L;

    private WebView web;
    private ProgressBar progress;
    private LinearLayout errorBox;
    private TextView errorText;
    private ValueCallback<Uri[]> fileCallback;
    private String base = "";
    private boolean failed;
    private final Handler handler = new Handler(Looper.getMainLooper());
    private final Runnable livePoll = new Runnable() {
        @Override
        public void run() {
            new Thread(() -> {
                try {
                    PollJobService.pollOnce(getApplicationContext());
                } catch (Exception ignored) {
                    // offline: tenta no próximo ciclo
                }
            }).start();
            handler.postDelayed(this, LIVE_POLL_MS);
        }
    };

    @Override
    protected void onCreate(Bundle saved) {
        super.onCreate(saved);
        base = Prefs.serverUrl(this);
        if (base.isEmpty()) {
            startActivity(new Intent(this, SetupActivity.class));
            finish();
            return;
        }
        buildUi();
        PollJobService.ensureChannel(this);
        PollJobService.schedule(this);
        if (Build.VERSION.SDK_INT >= 33 && checkSelfPermission(Manifest.permission.POST_NOTIFICATIONS) != android.content.pm.PackageManager.PERMISSION_GRANTED) {
            requestPermissions(new String[]{Manifest.permission.POST_NOTIFICATIONS}, REQ_NOTIF);
        }
        if (saved != null) {
            web.restoreState(saved);
        } else {
            web.loadUrl(targetFrom(getIntent()));
        }
    }

    private String targetFrom(Intent i) {
        String u = i != null ? i.getStringExtra("url") : null;
        if (u != null && u.startsWith(base)) {
            return u;
        }
        Uri data = i != null ? i.getData() : null;
        if (data != null && base.contains(String.valueOf(data.getHost()))) {
            return data.toString();
        }
        return base + "/";
    }

    private void buildUi() {
        FrameLayout root = new FrameLayout(this);
        root.setBackgroundColor(Color.parseColor("#111111"));

        web = new WebView(this);
        root.addView(web, new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT));

        progress = new ProgressBar(this, null, android.R.attr.progressBarStyleHorizontal);
        progress.setMax(100);
        FrameLayout.LayoutParams plp = new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, 8);
        plp.gravity = Gravity.TOP;
        root.addView(progress, plp);

        errorBox = new LinearLayout(this);
        errorBox.setOrientation(LinearLayout.VERTICAL);
        errorBox.setGravity(Gravity.CENTER);
        errorBox.setBackgroundColor(Color.parseColor("#111111"));
        errorBox.setPadding(48, 48, 48, 48);
        errorBox.setVisibility(View.GONE);
        errorText = new TextView(this);
        errorText.setTextColor(Color.WHITE);
        errorText.setTextSize(16);
        errorText.setGravity(Gravity.CENTER);
        errorBox.addView(errorText);
        Button retry = new Button(this);
        retry.setText("Tentar de novo");
        retry.setOnClickListener(v -> {
            errorBox.setVisibility(View.GONE);
            failed = false;
            web.reload();
        });
        errorBox.addView(retry);
        Button cfg = new Button(this);
        cfg.setText("Trocar servidor");
        cfg.setOnClickListener(v -> openSetup());
        errorBox.addView(cfg);
        root.addView(errorBox, new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT));
        setContentView(root);

        WebSettings s = web.getSettings();
        s.setJavaScriptEnabled(true);
        s.setDomStorageEnabled(true);
        s.setAllowFileAccess(false);
        s.setAllowContentAccess(false);
        s.setMediaPlaybackRequiresUserGesture(true);
        s.setMixedContentMode(WebSettings.MIXED_CONTENT_NEVER_ALLOW);
        s.setUserAgentString(s.getUserAgentString() + " BarbeariaApp/" + BuildConfig.VERSION_NAME);
        CookieManager cm = CookieManager.getInstance();
        cm.setAcceptCookie(true);
        cm.setAcceptThirdPartyCookies(web, false);

        web.setWebViewClient(new WebViewClient() {
            @Override
            public boolean shouldOverrideUrlLoading(WebView v, WebResourceRequest r) {
                return handleUrl(r.getUrl());
            }

            @Override
            public void onPageStarted(WebView v, String url, Bitmap icon) {
                progress.setVisibility(View.VISIBLE);
            }

            @Override
            public void onPageFinished(WebView v, String url) {
                progress.setVisibility(View.GONE);
                CookieManager.getInstance().flush();
                if (!failed) {
                    errorBox.setVisibility(View.GONE);
                }
            }

            @Override
            public void onReceivedError(WebView v, WebResourceRequest r, WebResourceError e) {
                if (r.isForMainFrame()) {
                    failed = true;
                    errorText.setText("Sem conexão com o servidor.\nVerifique a internet e tente de novo.");
                    errorBox.setVisibility(View.VISIBLE);
                }
            }
        });
        web.setWebChromeClient(new WebChromeClient() {
            @Override
            public void onProgressChanged(WebView v, int p) {
                progress.setProgress(p);
            }

            @Override
            public boolean onShowFileChooser(WebView v, ValueCallback<Uri[]> cb, FileChooserParams params) {
                if (fileCallback != null) {
                    fileCallback.onReceiveValue(null);
                }
                fileCallback = cb;
                try {
                    startActivityForResult(params.createIntent(), REQ_FILE);
                } catch (ActivityNotFoundException e) {
                    fileCallback = null;
                    return false;
                }
                return true;
            }
        });
    }

    /** @return true se tratamos o link fora do WebView */
    private boolean handleUrl(Uri u) {
        String scheme = u.getScheme() == null ? "" : u.getScheme().toLowerCase();
        if (scheme.equals("app")) {
            openSetup();
            return true;
        }
        if (scheme.equals("http") || scheme.equals("https")) {
            Uri b = Uri.parse(base);
            if (b.getHost() != null && b.getHost().equalsIgnoreCase(u.getHost())) {
                String p = u.getPath() == null ? "" : u.getPath();
                if (p.toLowerCase().endsWith(".ics") || p.toLowerCase().endsWith(".csv") || p.contains("/exportar")) {
                    return external(u);   // arquivos: deixa o sistema tratar
                }
                return false;
            }
        }
        return external(u);
    }

    private boolean external(Uri u) {
        try {
            startActivity(new Intent(Intent.ACTION_VIEW, u).addFlags(Intent.FLAG_ACTIVITY_NEW_TASK));
        } catch (ActivityNotFoundException ignored) {
            // nenhum app para abrir (ex.: WhatsApp não instalado)
        }
        return true;
    }

    private void openSetup() {
        startActivity(new Intent(this, SetupActivity.class));
        finish();
    }

    @Override
    protected void onNewIntent(Intent intent) {
        super.onNewIntent(intent);
        setIntent(intent);
        if (web != null) {
            web.loadUrl(targetFrom(intent));
        }
    }

    @Override
    protected void onActivityResult(int req, int res, Intent data) {
        if (req == REQ_FILE && fileCallback != null) {
            fileCallback.onReceiveValue(res == Activity.RESULT_OK ? WebChromeClient.FileChooserParams.parseResult(res, data) : null);
            fileCallback = null;
            return;
        }
        super.onActivityResult(req, res, data);
    }

    @Override
    protected void onResume() {
        super.onResume();
        if (web != null) {
            web.onResume();
            handler.postDelayed(livePoll, 3000);
        }
    }

    @Override
    protected void onPause() {
        handler.removeCallbacks(livePoll);
        if (web != null) {
            web.onPause();
            CookieManager.getInstance().flush();
        }
        super.onPause();
    }

    @Override
    protected void onSaveInstanceState(Bundle out) {
        super.onSaveInstanceState(out);
        if (web != null) {
            web.saveState(out);
        }
    }

    @Override
    public void onBackPressed() {
        if (web != null && web.canGoBack()) {
            web.goBack();
        } else {
            super.onBackPressed();
        }
    }

    @Override
    protected void onDestroy() {
        if (web != null) {
            ((ViewGroup) web.getParent()).removeView(web);
            web.destroy();
        }
        super.onDestroy();
    }
}
