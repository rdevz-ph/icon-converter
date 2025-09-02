<?php
$out192 = $out512 = null;
$error = null;
$savedDir = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['image'])) {
    $tmp = $_FILES['image']['tmp_name'] ?? '';
    $name = pathinfo($_FILES['image']['name'] ?? 'icon', PATHINFO_FILENAME);
    $name = preg_replace('/[^A-Za-z0-9_-]+/', '-', $name) ?: 'icon';

    if (!is_uploaded_file($tmp)) {
        $error = "Upload failed.";
    } else {
        $info = @getimagesize($tmp);
        if (!$info) {
            $error = "Unsupported or invalid image.";
        } else {
            $src = @imagecreatefromstring(file_get_contents($tmp));
            if (!$src) {
                $error = "Could not read image data.";
            } else {
                // Create base /icons folder
                $baseDir = __DIR__ . '/icons';
                if (!is_dir($baseDir)) {
                    mkdir($baseDir, 0777, true);
                }

                // Unique folder for this upload
                $uploadDirName = $name . '-' . date('Ymd-His');
                $uploadDirPath = $baseDir . '/' . $uploadDirName;
                mkdir($uploadDirPath, 0777, true);
                $savedDir = 'icons/' . $uploadDirName; // for HTML preview

                // Square canvas with transparency
                $w = imagesx($src);
                $h = imagesy($src);
                $max = max($w, $h);
                $square = imagecreatetruecolor($max, $max);
                imagesavealpha($square, true);
                imagealphablending($square, false);
                $transparent = imagecolorallocatealpha($square, 0, 0, 0, 127);
                imagefill($square, 0, 0, $transparent);
                imagecopy($square, $src, ($max - $w) / 2, ($max - $h) / 2, 0, 0, $w, $h);

                // Resize helper
                function save_icon($src, $size, $dirPath, $name)
                {
                    $dst = imagecreatetruecolor($size, $size);
                    imagesavealpha($dst, true);
                    imagealphablending($dst, false);
                    $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
                    imagefill($dst, 0, 0, $transparent);
                    imagecopyresampled($dst, $src, 0, 0, 0, 0, $size, $size, imagesx($src), imagesy($src));
                    $filePath = rtrim($dirPath, '/\\') . '/' . $name . '-' . $size . '.png';
                    imagepng($dst, $filePath, 9);
                    imagedestroy($dst);
                    return $filePath;
                }

                // Save icons in folder
                $out192 = save_icon($square, 192, $uploadDirPath, $name);
                $out512 = save_icon($square, 512, $uploadDirPath, $name);

                // Make URLs for HTML (relative path)
                $out192 = $savedDir . '/' . basename($out192);
                $out512 = $savedDir . '/' . basename($out512);

                imagedestroy($square);
                imagedestroy($src);
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Image → Icon (192 & 512)</title>

    <!-- Basecoat UI -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/basecoat-css@0.3.2/dist/basecoat.cdn.min.css">
    <script src="https://cdn.jsdelivr.net/npm/basecoat-css@0.3.2/dist/js/all.min.js" defer></script>

    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        :root {
            --wrap-w: 720px;
        }

        body {
            display: flex;
            justify-content: center;
            padding: 2rem;
        }

        .wrap {
            width: 100%;
            max-width: var(--wrap-w);
        }

        .card {
            padding: 1.25rem;
            border-radius: 1rem;
            background: var(--bc-surface);
            box-shadow: var(--bc-shadow-sm);
        }

        .grid {
            display: grid;
            gap: 1rem;
        }

        .preview {
            display: flex;
            gap: 1.5rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .thumb {
            border-radius: 14px;
            box-shadow: var(--bc-shadow-sm);
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
        }

        .muted {
            color: var(--bc-muted-foreground);
        }
    </style>
</head>

<body>
    <div class="wrap">
        <div class="topbar">
            <h1 class="text-xl font-semibold">Convert Image to Icons</h1>
            <button class="btn btn-ghost" id="toggleTheme" type="button" title="Toggle dark mode">🌗</button>
        </div>

        <div class="card grid">
            <form class="form grid" method="post" enctype="multipart/form-data">
                <label class="label">Upload image (PNG/JPG/SVG*)</label>
                <input class="input" type="file" name="image" accept="image/*" required>
                <div class="muted text-sm">
                    *SVG will be rasterized by PHP GD if supported. For best results, use a high-res PNG with
                    transparency.
                </div>
                <button class="btn" type="submit">Convert to 192 & 512</button>
            </form>
        </div>

        <?php if (!empty($error)): ?>
            <div class="card" style="margin-top:1rem;">
                <div class="alert alert-destructive"><?= htmlspecialchars($error) ?></div>
            </div>
        <?php endif; ?>

        <?php if (!empty($out192) && !empty($out512)): ?>
            <div class="card" style="margin-top:1rem;">
                <h2 class="text-lg font-semibold">Results</h2>
                <div class="preview" style="margin-top:0.75rem;">
                    <div>
                        <a class="btn" href="<?= htmlspecialchars($out192) ?>" download>Download icon-192.png</a>
                        <div class="muted text-xs" style="margin-top:0.25rem;">192 × 192</div>
                        <img class="thumb" src="<?= htmlspecialchars($out192) ?>" width="96" height="96"
                            alt="icon-192 preview" loading="lazy">
                    </div>
                    <div>
                        <a class="btn" href="<?= htmlspecialchars($out512) ?>" download>Download icon-512.png</a>
                        <div class="muted text-xs" style="margin-top:0.25rem;">512 × 512</div>
                        <img class="thumb" src="<?= htmlspecialchars($out512) ?>" width="128" height="128"
                            alt="icon-512 preview" loading="lazy">
                    </div>
                </div>
                <div class="muted text-xs" style="margin-top:0.75rem;">
                    Saved in <code><?= htmlspecialchars($savedDir) ?></code>
                </div>
            </div>
        <?php endif; ?>

        <p class="muted text-xs" style="margin-top:1rem;">
            Tip: add these to your <code>manifest.json</code> as <code>icons</code> for PWAs.
        </p>
    </div>

    <script>
        // Dark mode toggle
        (function () {
            const key = 'icon-tool-theme';
            const root = document.documentElement;
            const btn = document.getElementById('toggleTheme');
            function apply(theme) {
                if (theme === 'dark') root.classList.add('dark'); else root.classList.remove('dark');
                localStorage.setItem(key, theme);
            }
            apply(localStorage.getItem(key) || 'light');
            btn.addEventListener('click', () => {
                const next = root.classList.contains('dark') ? 'light' : 'dark';
                apply(next);
            });
        })();
    </script>
</body>

</html>