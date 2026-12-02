package bd.suchana.smtii;

import android.content.ContentProvider;
import android.content.ContentValues;
import android.content.Context;
import android.database.Cursor;
import android.database.MatrixCursor;
import android.net.Uri;
import android.os.ParcelFileDescriptor;
import android.provider.OpenableColumns;
import java.io.File;
import java.io.FileNotFoundException;

public final class CaptureProvider extends ContentProvider {
    static File file(Context context) { return new File(context.getCacheDir(), "suchana-camera.jpg"); }
    static Uri uri(Context context) {
        return Uri.parse("content://" + context.getPackageName() + ".camera/photo");
    }

    private boolean valid(Uri uri) { return uri(getContext()).equals(uri); }

    @Override public boolean onCreate() { return true; }
    @Override public String getType(Uri uri) { return valid(uri) ? "image/jpeg" : null; }

    @Override public ParcelFileDescriptor openFile(Uri uri, String mode) throws FileNotFoundException {
        if (!valid(uri)) throw new FileNotFoundException();
        return ParcelFileDescriptor.open(file(getContext()), ParcelFileDescriptor.parseMode(mode));
    }

    @Override public Cursor query(Uri uri, String[] projection, String selection, String[] args, String sort) {
        if (!valid(uri)) return null;
        String[] fields = projection == null ? new String[]{OpenableColumns.DISPLAY_NAME, OpenableColumns.SIZE} : projection;
        MatrixCursor result = new MatrixCursor(fields);
        MatrixCursor.RowBuilder row = result.newRow();
        for (String field : fields) {
            if (OpenableColumns.DISPLAY_NAME.equals(field)) row.add("suchana-camera.jpg");
            else if (OpenableColumns.SIZE.equals(field)) row.add(file(getContext()).length());
            else row.add(null);
        }
        return result;
    }

    @Override public Uri insert(Uri uri, ContentValues values) { throw new UnsupportedOperationException(); }
    @Override public int update(Uri uri, ContentValues values, String selection, String[] args) { throw new UnsupportedOperationException(); }
    @Override public int delete(Uri uri, String selection, String[] args) { throw new UnsupportedOperationException(); }
}
