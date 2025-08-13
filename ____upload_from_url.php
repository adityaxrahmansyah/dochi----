<?php
session_start();

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Video dari URL</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
     .custom-width {
        max-width: 700px; /* Adjust as needed */
        width: 90%; /* Make it responsive */
    }
    </style>
</head>
<body class="bg-gray-100 h-screen flex items-center justify-center">

    <div class="bg-white p-8 rounded shadow-md w-full max-w-md">
        <h2 class="text-2xl font-semibold mb-4 text-center">Upload Video dari URL</h2>

        <form id="upload-form">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

            <div class="mb-4">
                <label for="video_url" class="block text-gray-700 text-sm font-bold mb-2">URL Video:</label>
                <input type="url" id="video_url" name="video_url" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" placeholder="Masukkan URL video" required>
                <p class="text-gray-600 text-xs italic">Masukkan hingga 10 URL, dipisahkan dengan koma.</p>
            </div>

            <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                Upload
            </button>

            <div id="progress-container" class="mt-4 hidden">
                <div class="font-semibold mb-1">Progress: <span id="progress-percent">0%</span></div>
                <div class="w-full bg-gray-200 rounded-full h-2.5 dark:bg-gray-700">
                    <div id="progress-bar" class="bg-blue-600 h-2.5 rounded-full" style="width: 0%"></div>
                </div>
                <div id="status_message" class="mt-2 text-sm text-gray-600 italic"></div>
            </div>
        </form>

        <div id="upload-results" class="mt-6">
            <!-- Hasil upload akan ditampilkan di sini -->
        </div>
    </div>

<script>
$(document).ready(function() {
    $('#upload-form').submit(function(e) {
        e.preventDefault();

        // Reset tampilan
        $('#upload-results').empty();
        $('#progress-container').removeClass('hidden');
        $('#progress-bar').width('0%');
        $('#progress-percent').text('0%');
        $('#status_message').text('');

        var videoUrls = $('#video_url').val();
        var csrfToken = $('input[name="csrf_token"]').val();

        $.ajax({
            url: 'process_url_upload.php',
            type: 'POST',
            data: { video_urls: videoUrls, csrf_token: csrfToken },
            dataType: 'json',
            xhr: function() {
                var xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener("progress", function(evt) {
                    if (evt.lengthComputable) {
                        var percentComplete = Math.round((evt.loaded / evt.total) * 100);
                        $('#progress-bar').width(percentComplete + '%');
                        $('#progress-percent').text(percentComplete + '%');
                    }
                }, false);
                return xhr;
            },
            success: function(response) {
                console.log("Response dari server:", response);
                if (response.success) {
                   var videoUrl = 'https://dochi.co/v?go=' + response.video_id;
                    Swal.fire({
                        title: 'Upload Successful!',
                        html: response.message + '<br><a href="' + videoUrl + '" target="_blank" class="text-blue-500">Lihat Video</a>', // Tambahkan kelas Tailwind untuk tampilan
                        icon: 'success',
                        confirmButtonColor: '#3085d6',
                        confirmButtonText: 'OK',
                        customClass: {
                            popup: 'custom-width' // Gunakan class yang didefinisikan di style
                        }
                    });
                } else {
                    $('#upload-results').html('<p class="text-red-500 font-semibold">' + response.message + '</p>');
                      Swal.fire({
                        title: 'Upload Error!',
                        text: response.message,
                        icon: 'error'
                    });
                }
            },
            error: function(xhr, status, error) {
                console.error("Error: " + error);

                  Swal.fire({
                        title: 'Upload Error!',
                        text: 'An unexpected error occurred.',
                        icon: 'error'
                    });
            }

        });
    });
});
</script>
</body>
</html>
