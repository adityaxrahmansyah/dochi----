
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
