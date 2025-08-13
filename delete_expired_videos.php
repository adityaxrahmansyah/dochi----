<?php
$metadataFile = 'metadata.json';
$uploadDir = './uploads/';

if (file_exists($metadataFile)) {
    $metadata = json_decode(file_get_contents($metadataFile), true);
    $newMetadata = [];
    $currentTime = time();

    foreach ($metadata as $video) {
        if (isset($video['expiration']) && $video['expiration']) {
            $expirationTime = strtotime($video['expiration']);
            if ($expirationTime < $currentTime) {
                $filePath = $uploadDir . $video['filename'];
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
                continue; // Skip adding to new metadata
            }
        }
        $newMetadata[] = $video;
    }

    file_put_contents($metadataFile, json_encode($newMetadata, JSON_PRETTY_PRINT));
}
?>
