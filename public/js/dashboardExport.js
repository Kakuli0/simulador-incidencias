document.addEventListener('DOMContentLoaded', function () {
    const btnPdf = document.getElementById('btn-exportar-pdf');
    const btnExcel = document.getElementById('btn-exportar-excel');

    if (btnExcel) {
        btnExcel.addEventListener('click', function () {
            window.location.href = btnExcel.dataset.url;
        });
    }

    if (btnPdf) {
        btnPdf.addEventListener('click', function () {
            btnPdf.disabled = true;
            const textoOriginal = btnPdf.innerHTML;
            btnPdf.innerHTML = 'Generando PDF...';

            const chartImages = capturarGraficos();
            enviarPdf(chartImages, btnPdf, textoOriginal);
        });
    }

    //Captura los canvas de Chart.js como imágenes base64
    function capturarGraficos() {
        const ids = {
            modos: 'graficoModos',
            tipo: 'graficoTipo',
            distribucion: 'graficoDistribucion',
            evolucion: 'graficoEvolucion',
        };
        const images = {};

        Object.entries(ids).forEach(function ([key, canvasId]) {
            const canvas = document.getElementById(canvasId);
            if (!canvas) {
                return;
            }
            const chart = typeof Chart !== 'undefined' ? Chart.getChart(canvas) : null;
            if (chart) {
                images[key] = chart.toBase64Image('image/png', 1);
            }
        });

        return images;
    }

    function enviarPdf(chartImages, btn, textoOriginal) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = btn.dataset.url;
        form.style.display = 'none';

        const csrf = document.querySelector('meta[name="csrf-token"]');
        if (csrf) {
            const tokenInput = document.createElement('input');
            tokenInput.type = 'hidden';
            tokenInput.name = '_token';
            tokenInput.value = csrf.getAttribute('content');
            form.appendChild(tokenInput);
        }

        Object.entries(chartImages).forEach(function ([key, dataUrl]) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'chart_' + key;
            input.value = dataUrl;
            form.appendChild(input);
        });

        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);

        setTimeout(function () {
            btn.disabled = false;
            btn.innerHTML = textoOriginal;
        }, 2000);
    }
});
