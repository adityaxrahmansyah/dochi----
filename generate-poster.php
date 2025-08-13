<?php
include './config/config.php';

function generateWebPThumbnail($videoPath, $outputPath, $seconds = 10) {
    $thumbnailPath = $outputPath . basename($videoPath) . '_' . $seconds . '.webp';

    // Pastikan direktori output ada
    if (!is_dir($outputPath)) {
        mkdir($outputPath, 0755, true);
    }

    // Generate screenshot menggunakan ffmpeg
    $cmd = "ffmpeg -ss $seconds -i $videoPath -vframes 1 -q:v 2 -pix_fmt yuv420p -f webp $thumbnailPath";
    
    exec($cmd, $output, $returnVar);
    
    if ($returnVar === 0) {
        return $thumbnailPath;
    }
    return false;
}

// Contoh penggunaan:
$videoPath = './uploads-example/video.mp4';
$posterPath = generateWebPThumbnail($videoPath, './uploads/thumbnails/');
if ($posterPath) {
    echo "Thumbnail berhasil dibuat: $posterPath";
} else {
    echo "Gagal membuat thumbnail";
}
?>
