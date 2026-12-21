const numero = new Intl.NumberFormat('pt-BR', { maximumFractionDigits: 2 });
const moeda = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });

/** Formata um valor da API de gestão conforme o formato do indicador. */
export function formatar(valor, formato) {
    if (valor === null || valor === undefined || valor === '') {
        return '—';
    }

    if (formato === 'texto') {
        return String(valor);
    }

    const n = Number(valor);

    switch (formato) {
        case 'moeda':
            return moeda.format(n);
        case 'percentual':
            return `${numero.format(n)}%`;
        case 'horas':
            return n < 1 ? `${Math.round(n * 60)} min` : `${numero.format(n)} h`;
        case 'nota':
            return numero.format(n);
        default:
            return numero.format(n);
    }
}

/** Data AAAA-MM-DD → DD/MM. */
export function diaCurto(data) {
    const [, mes, dia] = data.split('-');

    return `${dia}/${mes}`;
}

/** Data AAAA-MM-DD → DD/MM/AAAA. */
export function dataBr(data) {
    if (!data) {
        return '—';
    }
    const [ano, mes, dia] = data.slice(0, 10).split('-');

    return `${dia}/${mes}/${ano}`;
}

/** Data e hora ISO → "21/12/2026 às 14:05" no fuso de São Paulo. */
export function dataHora(iso) {
    if (!iso) {
        return '—';
    }

    return new Intl.DateTimeFormat('pt-BR', {
        timeZone: 'America/Sao_Paulo', day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit',
    }).format(new Date(iso)).replace(',', ' às');
}
