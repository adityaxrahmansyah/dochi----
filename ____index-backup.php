<?php
session_start();
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<?php include 'include/head-home.php'; ?>
<?php include 'config/config.php'; ?>

<div class="container mx-auto py-20">
    <div class="text-center judul-container">
        <h1 class="text-5xl font-bold gradient-text">
            Share Videos Instantly!
        </h1>
        <p class="video-upload-text">
          Upload your video in seconds. No accounts, no hassle — Fast, Free, and Fun!
        </p>
    </div>
    <br>
    <div id="drop-area" class="mt-10 border-2 border-dashed border-gray-300 rounded-lg p-10 bg-gray-50">
        <p class="text-gray-500">Drag your MP4 here or tap ‘Browse’ to get started!</p>
        <form id="upload-form" method="post" enctype="multipart/form-data" class="mt-4" accept-charset="UTF-8">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" id="latitude" name="latitude">
            <input type="hidden" id="longitude" name="longitude">
            <label class="inline-block px-6 py-3 bg-blue-500 text-white font-medium rounded shadow cursor-pointer hover:bg-blue-600 transition">
                Browse
                <input type="file" name="video" accept="video/mp4" class="hidden" id="video-input">
                <button type="button" class="hidden" id="video-upload-button">Upload Video</button>
            </label>
        </form>
        <br>
        <p id="file-size-limit" class="text-sm text-gray-400">Max file size: 100MB — perfect for short clips!</p>
        <div id="upload-status" class="mt-8 hidden text-center flex items-center justify-center">
            <h2 class="text-sm text-gray-400">Upload Progress...</h2>
            <p id="upload-percentage" class="text-sm text-gray-400">0%</p>
        </div>
    </div>
</div>
<?php include 'include/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    const maxFileSize = 100 * 1024 * 1024;
    const videoInput = document.getElementById('video-input');
    const uploadStatus = document.getElementById('upload-status');
    const uploadPercentage = document.getElementById('upload-percentage');
    const dropArea = document.getElementById('drop-area');
    const latitudeInput = document.getElementById('latitude');
    const longitudeInput = document.getElementById('longitude');

    // Geolocation Function
    function getLocation() {
        return new Promise((resolve, reject) => {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(resolve, reject, {
                    enableHighAccuracy: true,
                    timeout: 5000,
                    maximumAge: 0
                });
            } else {
                reject(new Error("Geolocation is not supported by this browser."));
            }
        });
    }

    // Show Position Function
    function showPosition(position) {
        latitudeInput.value = position.coords.latitude;
        longitudeInput.value = position.coords.longitude;
        console.log("Latitude:", position.coords.latitude, "Longitude:", position.coords.longitude);
    }

    // Handle File Selection Function
    function handleFileSelection(file) {
        Swal.fire({
            title: 'Are You 18 or Older?',
            text: 'Please confirm your age to continue.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: "Yes, I'm 18+",
            cancelButtonText: "No, I'm under 18",
        }).then((result) => {
            if (result.isConfirmed) {
                getLocation()
                    .then(position => {
                        showPosition(position);
                        showNextStepPrompt(file);
                    })
                    .catch(error => {
                        console.error("Geolocation error:", error.message);
                        latitudeInput.value = null;
                        longitudeInput.value = null;
                        showNextStepPrompt(file);
                    });
            } else {
                Swal.fire('Access Denied', 'You must be 18 or older to proceed.', 'error');
                resetFileInput(); // Reset input file
            }
        });
    }

    // Reset File Input Function
    function resetFileInput() {
        videoInput.value = ""; // Reset input file
    }

    // Show Next Step Prompt Function
    function showNextStepPrompt(file) {
        Swal.fire({
            title: 'What’s Next? Add Details or Upload Instantly!',
            text: "Would you like to customize your video with metadata (title, description, link, and expiration date), or would you prefer to skip this step and upload directly?",
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Add Details',
            cancelButtonText: 'Upload Now'
        }).then((metadataResult) => {
            if (metadataResult.isConfirmed) {
                showMetadataPrompt(file);
            } else {
                uploadFile(file, null);
            }
        });
    }

    // Show Metadata Prompt Function
    function showMetadataPrompt(file) {
        Swal.fire({
            title: 'Make Your Video Stand Out!',
            html: `
                <div style="display: flex; flex-direction: column; gap: 20px; align-items: center; max-width: 600px; margin: 0 auto; padding: 20px;">
                    <input
                        id="video-title"
                        class="swal2-input"
                        placeholder="Enter an engaging title"
                        style="text-align: left; width: 100%; padding: 12px; font-size: 14px; border: 1px solid #ccc; border-radius: 5px;"
                    >
                    <textarea
                        id="video-description"
                        class="swal2-textarea"
                        placeholder="Write a short and catchy description (max 200 characters)"
                        maxlength="200"
                        style="resize: none; text-align: left; width: 100%; padding: 12px; height: 120px; font-size: 14px; border: 1px solid #ccc; border-radius: 5px;"
                    ></textarea>
                    <div
                        style="width: 100%; padding: 15px; border: 1px solid #ccc; border-radius: 5px; display: flex; flex-direction: column; align-items: flex-start; gap: 10px;"
                    >
                        <label
                            for="video-duration"
                            style="font-size: 12px; font-weight: bold;"
                        >
                            Video Duration:
                        </label>
                        <select
                            id="video-duration"
                            class="swal2-select"
                            style="width: 75%; max-width: 400px; padding: 10px; font-size: 12px; border-radius: 5px; border: 1px solid #ccc; color: #000; background-color: #fff;"
                        >
                            <option value="1" style="color: #000;">1 Day</option>
                            <option value="7" style="color: #000;">1 Week</option>
                            <option value="30" selected style="color: #000;">1 Month</option>
                            <option value="0" style="color: #000;">Forever</option>
                        </select>
                    </div>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-save"></i> Upload',
            cancelButtonText: '<i class="fas fa-times"></i> Cancel',
            customClass: {
                popup: 'swal2-popup-custom',
                title: 'swal2-title-custom',
                confirmButton: 'swal2-confirm-custom',
                cancelButton: 'swal2-cancel-custom',
            },
            buttonsStyling: false,
            preConfirm: () => {
                const title = document.getElementById('video-title').value.trim();
                const description = document.getElementById('video-description').value.trim();
                const duration = document.getElementById('video-duration').value;

                if (!title || !description || !duration) {
                    Swal.showValidationMessage('Please fill out all fields before continuing.');
                }

                return { title, description, duration };
            }
        }).then((result) => {
            if (result.isConfirmed) {
                uploadFile(file, result.value);
            }
        });
    }

    // Upload File Function
    function uploadFile(file, metadata) {
        const xhr = new XMLHttpRequest();
        const formData = new FormData();
        formData.append('video', file);
        formData.append('latitude', latitudeInput.value);
        formData.append('longitude', longitudeInput.value);
        formData.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);

        if (metadata) {
          // Encode the description for safe transport
          metadata.description = encodeURIComponent(metadata.description);
          formData.append('metadata', JSON.stringify(metadata));
        }

        xhr.upload.addEventListener('progress', (e) => {
            const percent = (e.loaded / e.total) * 100;
            uploadPercentage.textContent = Math.round(percent) + '%';
            uploadStatus.classList.remove('hidden');
        });

        xhr.addEventListener('readystatechange', () => {
            if (xhr.readyState === XMLHttpRequest.DONE) {
                if (xhr.status === 200) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        if (response.success && response.url) {
                            window.location.href = response.url;
                        } else {
                            Swal.fire('Upload Failed', response.message || 'Unexpected response.', 'error');
                        }
                    } catch (error) {
                        Swal.fire('Upload Failed', 'Error processing response: ' + error.message, 'error');
                    }
                } else {
                    Swal.fire('Upload Failed', 'HTTP error: ' + xhr.status, 'error');
                }
            }
        });

        xhr.open('POST', 'upload.php');
        xhr.send(formData);
    }


    // Drag and Drop Event Listeners
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        dropArea.addEventListener(eventName, preventDefaults, false)
    });

    function preventDefaults (e) {
      e.preventDefault()
      e.stopPropagation()
    }

    ['dragenter', 'dragover'].forEach(eventName => {
      dropArea.addEventListener(eventName, highlight, false)
    });

    ['dragleave', 'drop'].forEach(eventName => {
      dropArea.addEventListener(eventName, unhighlight, false)
    });

    function highlight(e) {
      dropArea.classList.add('highlight')
    }

    function unhighlight(e) {
      dropArea.classList.remove('highlight')
    }

    dropArea.addEventListener('drop', (e) => {
        e.preventDefault();
        const file = e.dataTransfer.files[0];
        if (file && file.type === 'video/mp4' && file.size <= maxFileSize) {
            handleFileSelection(file);
        } else {
            Swal.fire('Invalid File', 'File must be an MP4 and under 100MB.', 'error');
        }
    });

    // File Input Change Listener
    videoInput.addEventListener('change', () => {
        const file = videoInput.files[0];
        if (file && file.type === 'video/mp4' && file.size <= maxFileSize) {
            handleFileSelection(file);
        } else {
            Swal.fire('Invalid File', 'File must be an MP4 and under 100MB.', 'error');
        }
    });

    // Menu Toggle Listener
    document.getElementById('menu-toggle').addEventListener('click', function() {
        const menu = document.getElementById('menu');
        menu.style.display = (menu.style.display === 'none' || menu.style.display === '') ? 'block' : 'none';
    });

    // Window Resize Listener
    window.addEventListener('resize', () => {
        document.getElementById('video').style.maxHeight = `${window.innerHeight}px`;
    });
</script>
</body>
</html>
