document.addEventListener("DOMContentLoaded", function () {
    setTimeout(() => {
        const error = document.getElementById('alert-error');
        const success = document.getElementById('alert-success');

        if (error) {
            error.style.transition = "opacity 0.5s";
            error.style.opacity = "0";
            setTimeout(() => error.remove(), 500);
        }

        if (success) {
            success.style.transition = "opacity 0.5s";
            success.style.opacity = "0";
            setTimeout(() => success.remove(), 500);
        }
    }, 3000);
});