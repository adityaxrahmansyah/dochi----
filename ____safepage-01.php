<?php
session_start();

// Pastikan ada referer untuk mencegah akses langsung
if (!isset($_SERVER['HTTP_REFERER'])) {
    header('HTTP/1.1 403 Forbidden');
    echo "Akses ditolak.";
    exit;
}

// Ambil parameter videoPath dan videoFilename dari session agar aman
if (isset($_SESSION['videoPath']) && isset($_SESSION['videoFilename'])) {
    $videoPath = $_SESSION['videoPath'];
    $videoFilename = $_SESSION['videoFilename'];
    unset($_SESSION['videoPath']); // Hapus dari session setelah digunakan
    unset($_SESSION['videoFilename']);// Hapus dari session setelah digunakan
} else {
    // Jika tidak ada di session, redirect ke halaman asal
    header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit;
}

const SEO_TITLE = 'Dochi.co | Tunggu Sebentar!';
const SEO_DESCRIPTION = 'Harap tunggu sebentar sementara tautan unduhan Anda sedang diproses.';
const SEO_KEYWORDS = 'video viral, video trending, video lucu, video terbaru, tonton video, dochi.co';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(SEO_TITLE); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars(SEO_DESCRIPTION); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars(SEO_KEYWORDS); ?>">
    <style>
        body {
            font-family: sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background-color: #f0f0f0;
        }

        .container {
            text-align: center;
            background-color: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        #countdown {
            font-size: 2em;
            margin-bottom: 20px;
        }

        #downloadButton {
            display: none;
            padding: 10px 20px;
            background-color: #4CAF50;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }

        #loading{
            width: 50px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Harap Tunggu...</h2>
        <div id="countdown">20</div>
        <img id="loading" src="https://i.stack.imgur.com/kOnzy.gif" alt="">
        <a id="downloadButton" href="<?php echo htmlspecialchars($videoPath); ?>" download="<?php echo htmlspecialchars($videoFilename); ?>">Download Sekarang</a>
    </div>

    <script>
        var countdown = 20;
        var countdownElement = document.getElementById('countdown');
        var downloadButton = document.getElementById('downloadButton');
        var loadingElement = document.getElementById('loading');

        var countdownInterval = setInterval(function() {
            countdown--;
            countdownElement.textContent = countdown;

            if (countdown <= 0) {
                clearInterval(countdownInterval);
                countdownElement.style.display = 'none';
                loadingElement.style.display = 'none';
                downloadButton.style.display = 'inline-block';
            }
        }, 1000);
    </script>
</body>
</html>
