window.inicioModoData = function (statsPorModo = window.statsPorModo) {
    return {
        hoverOpen: false,
        x: 0,
        y: 0,
        selectedModo: null,
        statsPorModo: statsPorModo || {},

        setHover(dataset) {
            this.selectedModo = {
                id: parseInt(dataset.modoId),
                nombre: dataset.modoNombre,
                dificultad: dataset.modoDificultad,
                tipo: dataset.modoTipo
            };
            this.hoverOpen = true;
        },

        clearHover() {
            this.hoverOpen = false;
            this.selectedModo = null;
        },

        getModoStats() {
            if (!this.selectedModo) {
                return { sobresaliente: 0, notable: 0, suficiente: 0, suspendido: 0, total: 0 };
            }
            return this.statsPorModo[this.selectedModo.id] || { sobresaliente: 0, notable: 0, suficiente: 0, suspendido: 0, total: 0 };
        },

        getSegments() {
            const stats = this.getModoStats();
            const total = stats.total || 0;
            const r = 35;
            const C = 2 * Math.PI * r;
            const defs = [
                { label: 'Sobresaliente', rango: '9\u201310',  key: 'sobresaliente', color: '#16A34A' },
                { label: 'Notable',       rango: '7\u20138.9', key: 'notable',       color: '#2F80FF' },
                { label: 'Suficiente',    rango: '5\u20136.9', key: 'suficiente',    color: '#F4B400' },
                { label: 'Suspendido',    rango: '0\u20134.9', key: 'suspendido',    color: '#EF4444' },
            ];
            let cumStart = 0;
            return defs.map(d => {
                const valor = stats[d.key] || 0;
                const fraction = total > 0 ? valor / total : 0;
                const segLen = fraction * C;
                const pct = Math.round(fraction * 1000) / 10;
                const result = {
                    label: d.label,
                    rango: d.rango,
                    valor,
                    color: d.color,
                    dasharray: `${segLen.toFixed(2)} ${(C - segLen).toFixed(2)}`,
                    dashoffset: `${(-cumStart * C).toFixed(2)}`,
                    pct,
                    total
                };
                cumStart += fraction;
                return result;
            });
        }
    };
};
