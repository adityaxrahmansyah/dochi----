<!-- BANNER ADS START HERE-->
<div style="display: flex; justify-content: center; align-items: center; gap: 10px; margin: 0 auto; flex-wrap: wrap;">

    <?php
    $directory1 = 'assets/img/ads/indo';
    $images1 = glob($directory1 . "/*.png");

    if (!empty($images1)) {
        $randomImage1 = $images1[array_rand($images1)]; 
    }
    ?>

    <?php if (!empty($randomImage1)): ?>
        <img src="<?php echo $randomImage1; ?>" 
             alt="Random Image 1" 
             style="max-width: 100%; height: auto; display: block;" 
             id="redirectImage1"> 
    <?php else: ?>
        <p>No images available in folder 1</p>
    <?php endif; ?>


    <?php
    $directory2 = 'assets/img/ads/random-images'; 
    $images2 = glob($directory2 . "/*.png"); 

    if (!empty($images2)) {
        $randomImage2 = $images2[array_rand($images2)]; 
    }
    ?>

    <?php if (!empty($randomImage2)): ?>
        <img src="<?php echo $randomImage2; ?>" 
             alt="Random Image 2" 
             style="max-width: 100%; height: auto; display: block;" 
             id="redirectImage2">
    <?php else: ?>
        <p>No images available in folder 2</p>
    <?php endif; ?>
</div>

<script>
    function redirectByPercentage(event) {
        var counts = JSON.parse(localStorage.getItem('redirectCounts')) || { A: 0, B: 0 };
        var url;

        if (counts.A <= counts.B) {
            url = 'https://pretenceprevail.com/stke8bsf?key=13b3c4759a8ed056a04bf4c90faad000';
            counts.A++;
        } else {
            url = 'https://www.profitablecpmrate.com/w9e5qjt13j?key=fc14a8c4ef34025aa10e8792db17908d';
            counts.B++;
        }

        localStorage.setItem('redirectCounts', JSON.stringify(counts));

        try {
            window.open(url, '_blank');
        } catch (error) {
            console.error('Redirect failed, navigating to fallback page.', error);
            window.location.href = url; 
        }
    }

    document.addEventListener('DOMContentLoaded', function () {

        const image1 = document.getElementById('redirectImage1');
        if (image1) {
            image1.addEventListener('click', redirectByPercentage);
        }

        const image2 = document.getElementById('redirectImage2');
        if (image2) {
            image2.addEventListener('click', redirectByPercentage);
        }
    });
</script>

<!-- BANNER ADS END HERE-->