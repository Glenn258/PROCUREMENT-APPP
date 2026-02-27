<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/layout.php';

requireAuth([]); // any logged-in user can access
$user = getCurrentUser();

$basePath = '/procurement-appp/';
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {
    $file = $_FILES['avatar'];
    if ($file['error'] === UPLOAD_ERR_OK) {
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!isset($allowed[$mime])) {
            $errors[] = 'Format gambar harus JPG, PNG, atau WEBP.';
        }
        if ($file['size'] > 2 * 1024 * 1024) { // 2MB
            $errors[] = 'Ukuran file maksimal 2MB.';
        }

        if (!$errors) {
            $ext = $allowed[$mime];
            $uploadDir = __DIR__ . '/../uploads/avatars/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $destFile = $uploadDir . $user['id'] . '.' . $ext;

            // Remove previous avatar files of same user with other extensions
            foreach (glob($uploadDir . $user['id'] . '.*') as $old) { @unlink($old); }

            if (move_uploaded_file($file['tmp_name'], $destFile)) {
                $publicPath = $basePath . 'uploads/avatars/' . $user['id'] . '.' . $ext;
                $_SESSION['user']['avatar'] = $publicPath;
                $user = getCurrentUser();
                $success = 'Foto profil berhasil diperbarui.';
            } else {
                $errors[] = 'Gagal mengunggah file.';
            }
        }
    } else {
        $errors[] = 'Tidak ada file yang diunggah atau terjadi kesalahan.';
    }
}

ob_start();
?>

<!-- Header -->
<div class="mb-8">
    <h1 class="text-2xl md:text-3xl font-semibold text-slate-900 tracking-tight">Profil</h1>
    <p class="text-slate-600 mt-1">Kelola informasi profil dan foto Anda</p>
    </div>

<!-- Foto Profil -->
<div class="bg-white border border-slate-200 rounded-xl shadow-sm mb-6">
    <div class="px-6 pt-6 border-b border-slate-200 mb-4">
        <h3 class="text-lg font-semibold text-slate-900">Foto Profil</h3>
    </div>
    <div class="p-6">
        <?php if ($success): ?>
            <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 p-3 text-sm"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php if (!empty($errors)): ?>
            <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 p-3 text-sm">
                <?php foreach ($errors as $e): ?>
                    <div><?php echo htmlspecialchars($e); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="flex items-start gap-4">
            <div class="w-24 h-24 rounded-full bg-slate-200 overflow-hidden flex items-center justify-center font-bold text-slate-900">
                <?php if (!empty($user['avatar'])): ?>
                    <img src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="Avatar" class="w-full h-full object-cover">
                <?php else: ?>
                    <span class="text-2xl">
                        <?php
                        $initials = '';
                        $parts = preg_split('/\s+/', trim($user['name']));
                        foreach ($parts as $p) { if ($p !== '') { $initials .= strtoupper($p[0]); } }
                        echo htmlspecialchars(substr($initials ?: 'U', 0, 2));
                        ?>
                    </span>
                <?php endif; ?>
            </div>

            <form method="post" enctype="multipart/form-data" class="flex flex-col gap-2">
                <label for="avatar" class="text-sm font-medium text-slate-700">Pilih Foto (JPG/PNG/WEBP, max 2MB)</label>
                <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp" required class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <div>
                    <button type="submit" class="inline-flex items-center px-4 py-2 text-sm font-medium rounded-lg bg-red-600 hover:bg-red-700 text-white">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Informasi Akun -->
<div class="bg-white border border-slate-200 rounded-xl shadow-sm">
    <div class="px-6 pt-6 border-b border-slate-200 mb-4">
        <h3 class="text-lg font-semibold text-slate-900">Informasi Akun</h3>
    </div>
    <div class="p-6">
        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3">
            <div>
                <dt class="text-sm text-slate-500">Nama</dt>
                <dd class="font-medium text-slate-900"><?php echo htmlspecialchars($user['name']); ?></dd>
            </div>
            <div>
                <dt class="text-sm text-slate-500">Username</dt>
                <dd class="font-medium text-slate-900"><?php echo htmlspecialchars($user['username']); ?></dd>
            </div>
            <div>
                <dt class="text-sm text-slate-500">Role</dt>
                <dd class="font-medium text-slate-900"><?php echo htmlspecialchars(getRoleDisplayName($user['role'])); ?></dd>
            </div>
            <?php if (!empty($user['department'])): ?>
            <div>
                <dt class="text-sm text-slate-500">Departemen</dt>
                <dd class="font-medium text-slate-900"><?php echo htmlspecialchars($user['department']); ?></dd>
            </div>
            <?php endif; ?>
        </dl>
    </div>
</div>

<?php
$content = ob_get_clean();
echo renderDashboardLayout('Profile', $content, $user, '/dashboard/profile.php');
?>
