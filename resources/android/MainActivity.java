package bd.suchana.smtii;

import android.Manifest;
import android.app.Activity;
import android.app.AlertDialog;
import android.content.ActivityNotFoundException;
import android.content.ClipData;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.content.res.ColorStateList;
import android.graphics.Bitmap;
import android.graphics.Color;
import android.graphics.pdf.PdfRenderer;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.os.ParcelFileDescriptor;
import android.provider.MediaStore;
import android.view.Gravity;
import android.view.View;
import android.view.WindowInsets;
import android.view.WindowInsetsController;
import android.webkit.CookieManager;
import android.webkit.PermissionRequest;
import android.webkit.ValueCallback;
import android.webkit.WebChromeClient;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.Button;
import android.widget.FrameLayout;
import android.widget.ImageView;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.TextView;
import android.widget.Toast;
import java.io.File;
import java.io.FileOutputStream;
import java.io.IOException;
import java.io.InputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.util.Arrays;
import java.util.concurrent.Executors;
import java.util.concurrent.ExecutorService;

public final class MainActivity extends Activity {
    private static final int PICK_FILE = 14;
    private static final int CAMERA_PERMISSION = 15;
    private static final int PDF_LIMIT = 20 * 1024 * 1024;
    private final ExecutorService io = Executors.newSingleThreadExecutor();
    private WebView web;
    private LinearLayout connectionError;
    private ProgressBar progress;
    private ValueCallback<Uri[]> picker;
    private PermissionRequest pendingCamera;
    private Intent pendingChooser;
    private Intent pendingCapture;
    private Uri home;
    private String retryUrl;
    private String paymentReturn;
    private String currentLanguage = "bn";

    @Override public void onCreate(Bundle state) {
        super.onCreate(state);
        home = Uri.parse(getString(R.string.backend_url));
        FrameLayout container = new FrameLayout(this);
        container.setBackgroundColor(Color.WHITE);
        web = new WebView(this);
        container.addView(web, new FrameLayout.LayoutParams(-1, -1));
        progress = new ProgressBar(this, null, android.R.attr.progressBarStyleHorizontal);
        progress.setProgressTintList(ColorStateList.valueOf(Color.rgb(8, 125, 52)));
        container.addView(progress, new FrameLayout.LayoutParams(-1, dp(3), Gravity.TOP));
        connectionError = errorPanel();
        container.addView(connectionError, new FrameLayout.LayoutParams(-1, -1));
        setContentView(container);
        applySystemInsets(container);
        configureWebView();
        if (state == null || web.restoreState(state) == null) openEntry(getIntent());
    }

    @Override protected void onNewIntent(Intent intent) {
        super.onNewIntent(intent);
        setIntent(intent);
        openEntry(intent);
    }

    @Override protected void onSaveInstanceState(Bundle state) {
        web.saveState(state);
        super.onSaveInstanceState(state);
    }

    private void openEntry(Intent intent) {
        Uri target = intent.getData();
        if (target != null && sameOrigin(target) && allowedDeepLink(target.getPath())) {
            paymentReturn = null;
            web.loadUrl(target.toString());
        } else if (web.getUrl() == null) {
            web.loadUrl(home.toString());
        }
    }

    private boolean allowedDeepLink(String path) {
        return path != null && (path.equals("/") || path.equals("/track") || path.equals("/verify")
            || path.startsWith("/verify/") || path.equals("/payments/return/bkash") || path.equals("/payments/return/nagad"));
    }

    private int port(Uri uri) {
        return uri.getPort() != -1 ? uri.getPort() : ("https".equals(uri.getScheme()) ? 443 : 80);
    }

    private boolean sameOrigin(Uri uri) {
        return uri != null && uri.getUserInfo() == null && home.getScheme().equals(uri.getScheme())
            && home.getHost().equalsIgnoreCase(uri.getHost()) && port(home) == port(uri);
    }

    private void configureWebView() {
        WebSettings settings = web.getSettings();
        settings.setJavaScriptEnabled(true);
        settings.setDomStorageEnabled(true);
        settings.setUseWideViewPort(true);
        settings.setAllowFileAccess(false);
        settings.setAllowContentAccess(false);
        settings.setMixedContentMode(WebSettings.MIXED_CONTENT_NEVER_ALLOW);
        settings.setJavaScriptCanOpenWindowsAutomatically(false);
        settings.setSupportMultipleWindows(false);
        settings.setSafeBrowsingEnabled(true);
        settings.setCacheMode(WebSettings.LOAD_NO_CACHE);
        CookieManager.getInstance().setAcceptThirdPartyCookies(web, false);
        web.setWebViewClient(new WebViewClient() {
            @Override public boolean shouldOverrideUrlLoading(WebView view, WebResourceRequest request) {
                if (!request.isForMainFrame()) return false;
                Uri target = request.getUrl();
                if (sameOrigin(target)) return false;
                if ("https".equals(target.getScheme()) && target.getHost() != null && target.getUserInfo() == null) {
                    String current = view.getUrl();
                    if (current != null && sameOrigin(Uri.parse(current)) &&
                        Uri.parse(current).getPath().matches("/account/ebt/[0-9]+/preview")) paymentReturn = current;
                    openExternal(target);
                } else if (request.hasGesture() && ("mailto".equals(target.getScheme()) || "tel".equals(target.getScheme()))) {
                    openExternal(target);
                }
                return true;
            }

            @Override public void onPageStarted(WebView view, String url, Bitmap icon) {
                connectionError.setVisibility(View.GONE);
                progress.setVisibility(View.VISIBLE);
            }

            @Override public void onPageFinished(WebView view, String url) {
                progress.setVisibility(View.GONE);
                if (sameOrigin(Uri.parse(url))) view.evaluateJavascript("document.documentElement.lang", value -> {
                    currentLanguage = "\"en\"".equals(value) ? "en" : "bn";
                });
            }

            @Override public void onReceivedError(WebView view, WebResourceRequest request, WebResourceError error) {
                if (request.isForMainFrame()) {
                    retryUrl = sameOrigin(request.getUrl()) ? request.getUrl().toString() : home.toString();
                    connectionError.setVisibility(View.VISIBLE);
                    progress.setVisibility(View.GONE);
                }
            }
        });
        web.setWebChromeClient(new WebChromeClient() {
            @Override public void onProgressChanged(WebView view, int value) { progress.setProgress(value); }

            @Override public boolean onShowFileChooser(WebView view, ValueCallback<Uri[]> callback, FileChooserParams options) {
                if (picker != null) picker.onReceiveValue(null);
                picker = callback;
                String current = view.getUrl();
                if (current == null || !sameOrigin(Uri.parse(current)) || options.getMode() != FileChooserParams.MODE_OPEN) {
                    finishPicker(null);
                    return true;
                }
                launchChooser(options.getAcceptTypes());
                return true;
            }

            @Override public void onPermissionRequest(PermissionRequest request) {
                if (!sameOrigin(request.getOrigin()) || !Arrays.asList(request.getResources()).contains(PermissionRequest.RESOURCE_VIDEO_CAPTURE)) {
                    request.deny();
                } else if (checkSelfPermission(Manifest.permission.CAMERA) == PackageManager.PERMISSION_GRANTED) {
                    request.grant(new String[]{PermissionRequest.RESOURCE_VIDEO_CAPTURE});
                } else {
                    if (pendingCamera != null) pendingCamera.deny();
                    pendingCamera = request;
                    requestPermissions(new String[]{Manifest.permission.CAMERA}, CAMERA_PERMISSION);
                }
            }

            @Override public void onPermissionRequestCanceled(PermissionRequest request) {
                if (pendingCamera == request) pendingCamera = null;
            }
        });
        web.setDownloadListener((url, agent, disposition, mime, size) -> {
            if (url != null && sameOrigin(Uri.parse(url)) && mime != null && mime.toLowerCase(java.util.Locale.ROOT).startsWith("application/pdf")) {
                fetchPdf(url);
            }
        });
    }

    private void launchChooser(String[] types) {
        String[] accepted = Arrays.stream(types).filter(type -> type.startsWith("image/") || type.equals("application/pdf")).distinct().toArray(String[]::new);
        boolean images = accepted.length == 0 || Arrays.stream(accepted).anyMatch(type -> type.startsWith("image/"));
        Intent documents = new Intent(Intent.ACTION_OPEN_DOCUMENT).addCategory(Intent.CATEGORY_OPENABLE);
        documents.setType(accepted.length == 1 ? accepted[0] : "*/*");
        documents.putExtra(Intent.EXTRA_MIME_TYPES, accepted.length == 0 ? new String[]{"image/*", "application/pdf"} : accepted);
        Intent chooser = Intent.createChooser(documents, text("ফাইল বাছাই করুন", "Choose a file"));
        File capture = CaptureProvider.file(this);
        capture.delete();
        if (images) {
            Uri destination = CaptureProvider.uri(this);
            Intent camera = new Intent(MediaStore.ACTION_IMAGE_CAPTURE);
            camera.putExtra(MediaStore.EXTRA_OUTPUT, destination);
            camera.setClipData(ClipData.newRawUri("photo", destination));
            camera.addFlags(Intent.FLAG_GRANT_WRITE_URI_PERMISSION | Intent.FLAG_GRANT_READ_URI_PERMISSION);
            if (checkSelfPermission(Manifest.permission.CAMERA) != PackageManager.PERMISSION_GRANTED) {
                pendingChooser = chooser;
                pendingCapture = camera;
                requestPermissions(new String[]{Manifest.permission.CAMERA}, PICK_FILE);
                return;
            }
            chooser.putExtra(Intent.EXTRA_INITIAL_INTENTS, new Intent[]{camera});
        }
        showChooser(chooser);
    }

    private void showChooser(Intent chooser) {
        try { startActivityForResult(chooser, PICK_FILE); }
        catch (ActivityNotFoundException unavailable) { finishPicker(null); }
    }

    private void finishPicker(Uri uri) {
        if (picker != null) {
            picker.onReceiveValue(uri == null ? null : new Uri[]{uri});
            picker = null;
        }
    }

    @Override protected void onActivityResult(int request, int result, Intent data) {
        super.onActivityResult(request, result, data);
        if (request != PICK_FILE) return;
        Uri uri = result == RESULT_OK && data != null ? data.getData() : null;
        if (result == RESULT_OK && uri == null && CaptureProvider.file(this).length() > 0) uri = CaptureProvider.uri(this);
        revokeUriPermission(CaptureProvider.uri(this), Intent.FLAG_GRANT_WRITE_URI_PERMISSION | Intent.FLAG_GRANT_READ_URI_PERMISSION);
        finishPicker(uri != null && "content".equals(uri.getScheme()) ? uri : null);
    }

    @Override public void onRequestPermissionsResult(int code, String[] permissions, int[] grants) {
        super.onRequestPermissionsResult(code, permissions, grants);
        boolean allowed = grants.length > 0 && grants[0] == PackageManager.PERMISSION_GRANTED;
        if (code == PICK_FILE && pendingChooser != null) {
            if (allowed) pendingChooser.putExtra(Intent.EXTRA_INITIAL_INTENTS, new Intent[]{pendingCapture});
            showChooser(pendingChooser);
            pendingChooser = null;
            pendingCapture = null;
        } else if (code == CAMERA_PERMISSION && pendingCamera != null) {
            if (allowed && sameOrigin(pendingCamera.getOrigin())) pendingCamera.grant(new String[]{PermissionRequest.RESOURCE_VIDEO_CAPTURE});
            else pendingCamera.deny();
            pendingCamera = null;
        }
    }

    private void openExternal(Uri url) {
        try {
            startActivity(new Intent(Intent.ACTION_VIEW, url).addCategory(Intent.CATEGORY_BROWSABLE));
        } catch (ActivityNotFoundException unavailable) {
            paymentReturn = null;
            message("লিংকটি খোলার অ্যাপ পাওয়া যায়নি।", "No app is available to open this link.");
        }
    }

    @Override protected void onResume() {
        super.onResume();
        if (paymentReturn != null) {
            web.loadUrl(paymentReturn);
            paymentReturn = null;
        }
    }

    @Override protected void onPause() {
        CookieManager.getInstance().flush();
        super.onPause();
    }

    @Override public void onBackPressed() {
        if (web.canGoBack()) web.goBack();
        else super.onBackPressed();
    }

    private void fetchPdf(String url) {
        String cookies = CookieManager.getInstance().getCookie(url);
        io.execute(() -> {
            File file = null;
            HttpURLConnection response = null;
            try {
                response = (HttpURLConnection) new URL(url).openConnection();
                response.setInstanceFollowRedirects(false);
                response.setUseCaches(false);
                response.setConnectTimeout(12000);
                response.setReadTimeout(20000);
                if (cookies != null && sameOrigin(Uri.parse(url))) response.setRequestProperty("Cookie", cookies);
                String type = response.getContentType();
                if (response.getResponseCode() != 200 || type == null || !type.startsWith("application/pdf")
                    || response.getContentLengthLong() > PDF_LIMIT) throw new IOException();
                file = File.createTempFile("suchana-pdf-", ".pdf", getCacheDir());
                try (InputStream input = response.getInputStream(); FileOutputStream output = new FileOutputStream(file)) {
                    byte[] buffer = new byte[8192];
                    int total = 0;
                    int read;
                    while ((read = input.read(buffer)) != -1) {
                        total += read;
                        if (total > PDF_LIMIT) throw new IOException();
                        output.write(buffer, 0, read);
                    }
                }
                File downloaded = file;
                runOnUiThread(() -> {
                    if (isFinishing() || isDestroyed()) downloaded.delete();
                    else displayPdf(downloaded);
                });
            } catch (IOException | SecurityException failure) {
                if (file != null) file.delete();
                runOnUiThread(() -> message("PDF খোলা যায়নি। সংযোগ ও অ্যাকাউন্ট দেখে আবার চেষ্টা করুন।", "Could not open the PDF. Check your connection and account, then try again."));
            } finally {
                if (response != null) response.disconnect();
            }
        });
    }

    private void displayPdf(File file) {
        PdfRenderer renderer = null;
        ParcelFileDescriptor descriptor = null;
        try {
            descriptor = ParcelFileDescriptor.open(file, ParcelFileDescriptor.MODE_READ_ONLY);
            renderer = new PdfRenderer(descriptor);
            PdfRenderer document = renderer;
            ImageView pageView = new ImageView(this);
            pageView.setAdjustViewBounds(true);
            pageView.setContentDescription("PDF");
            LinearLayout root = new LinearLayout(this);
            root.setOrientation(LinearLayout.VERTICAL);
            root.addView(pageView, new LinearLayout.LayoutParams(-1, 0, 1));
            LinearLayout controls = new LinearLayout(this);
            controls.setGravity(Gravity.CENTER);
            Button previous = new Button(this);
            previous.setText(text("আগের পৃষ্ঠা", "Previous"));
            Button next = new Button(this);
            next.setText(text("পরের পৃষ্ঠা", "Next"));
            controls.addView(previous);
            controls.addView(next);
            root.addView(controls);
            int[] index = {0};
            Runnable render = () -> {
                try (PdfRenderer.Page page = document.openPage(index[0])) {
                    int width = Math.min(900, Math.max(1, page.getWidth()));
                    int height = Math.min(1500, Math.max(1, (int) ((long) page.getHeight() * width / page.getWidth())));
                    Bitmap frame = Bitmap.createBitmap(width, height, Bitmap.Config.ARGB_8888);
                    frame.eraseColor(Color.WHITE);
                    page.render(frame, null, null, PdfRenderer.Page.RENDER_MODE_FOR_DISPLAY);
                    pageView.setImageBitmap(frame);
                    previous.setEnabled(index[0] > 0);
                    next.setEnabled(index[0] + 1 < document.getPageCount());
                } catch (RuntimeException invalidPage) {
                    message("এই পৃষ্ঠাটি খোলা যায়নি।", "This page could not be opened.");
                }
            };
            previous.setOnClickListener(view -> { if (index[0] > 0) { index[0]--; render.run(); } });
            next.setOnClickListener(view -> { if (index[0] + 1 < document.getPageCount()) { index[0]++; render.run(); } });
            AlertDialog viewer = new AlertDialog.Builder(this).setTitle("PDF").setView(root)
                .setPositiveButton(text("বন্ধ করুন", "Close"), null).create();
            viewer.setOnDismissListener(dialog -> {
                document.close();
                file.delete();
            });
            viewer.show();
            viewer.getWindow().setLayout(-1, -1);
            render.run();
        } catch (IOException | RuntimeException invalidPdf) {
            if (renderer != null) renderer.close();
            else if (descriptor != null) {
                try { descriptor.close(); } catch (IOException ignored) { }
            }
            file.delete();
            message("PDF খোলা যায়নি।", "Could not open the PDF.");
        }
    }

    private LinearLayout errorPanel() {
        LinearLayout panel = new LinearLayout(this);
        panel.setOrientation(LinearLayout.VERTICAL);
        panel.setGravity(Gravity.CENTER);
        panel.setPadding(dp(24), dp(24), dp(24), dp(24));
        panel.setBackgroundColor(Color.WHITE);
        TextView help = new TextView(this);
        help.setGravity(Gravity.CENTER);
        help.setTextSize(17);
        help.setText("সংযোগ পরীক্ষা করে আবার চেষ্টা করুন।\nCheck your connection and try again.");
        panel.addView(help);
        Button retry = new Button(this);
        retry.setText("আবার চেষ্টা করুন / Try again");
        retry.setOnClickListener(view -> web.loadUrl(retryUrl == null ? home.toString() : retryUrl));
        panel.addView(retry);
        panel.setVisibility(View.GONE);
        return panel;
    }

    private void applySystemInsets(View container) {
        if (Build.VERSION.SDK_INT >= 30) {
            WindowInsetsController system = getWindow().getInsetsController();
            if (system != null) {
                int lightBars = WindowInsetsController.APPEARANCE_LIGHT_STATUS_BARS | WindowInsetsController.APPEARANCE_LIGHT_NAVIGATION_BARS;
                system.setSystemBarsAppearance(lightBars, lightBars);
            }
            container.setOnApplyWindowInsetsListener((view, insets) -> {
                android.graphics.Insets safe = insets.getInsets(WindowInsets.Type.systemBars() | WindowInsets.Type.displayCutout() | WindowInsets.Type.ime());
                view.setPadding(safe.left, safe.top, safe.right, safe.bottom);
                return insets;
            });
        }
    }

    private int dp(int value) { return Math.round(value * getResources().getDisplayMetrics().density); }
    private String text(String bn, String en) { return "en".equals(currentLanguage) ? en : bn; }
    private void message(String bn, String en) { Toast.makeText(this, text(bn, en), Toast.LENGTH_LONG).show(); }

    @Override protected void onDestroy() {
        finishPicker(null);
        if (pendingCamera != null) pendingCamera.deny();
        io.shutdownNow();
        web.destroy();
        CaptureProvider.file(this).delete();
        super.onDestroy();
    }
}
