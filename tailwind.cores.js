import colors from 'tailwindcss/colors';
import plugin from 'tailwindcss/plugin';

/**
 * Cores dos dois temas, num lugar só. As classes de sempre (bg-white, text-gray-600, bg-amber-100...) viram variáveis
 * CSS que mudam com a classe `dark` no <html>: as telas não precisam de `dark:`.
 *
 * No escuro cada tom depende do uso: `bg-white` é a superfície dos cartões e `text-white` continua branco; fundos fortes
 * (500 a 900) seguem escuros o bastante para texto branco.
 */
const rgb = (cor) => {
    if (!cor.startsWith('#')) {
        return cor;
    }
    const hex = cor.length === 4 ? [...cor.slice(1)].map((c) => c + c).join('') : cor.slice(1);

    return [0, 2, 4].map((i) => parseInt(hex.slice(i, i + 2), 16)).join(' ');
};

const TONS = ['50', '100', '200', '300', '400', '500', '600', '700', '800', '900', '950'];
const NEUTRAS = ['gray', 'slate', 'zinc', 'neutral', 'stone'];
const MATIZES = [
    'red', 'orange', 'amber', 'yellow', 'lime', 'green', 'emerald', 'teal', 'cyan', 'sky', 'blue', 'indigo', 'violet',
    'purple', 'fuchsia', 'pink', 'rose',
];

/** Tons neutros no escuro, na ordem de TONS. */
const NEUTRAS_ESCURO = {
    fundo: ['#18212f', '#111827', '#374151', '#4b5563', '#6b7280', '#000000', '#4b5563', '#6b7280', '#4b5563', '#374151', '#1f2937'],
    texto: ['#111827', '#1f2937', '#4b5563', '#6b7280', '#949dab', '#9ca3af', '#b0b8c4', '#d1d5db', '#e5e7eb', '#f3f4f6', '#ffffff'],
    borda: ['#273244', '#2d3748', '#374151', '#4b5563', '#6b7280', '#9ca3af', '#9ca3af', '#d1d5db', '#e5e7eb', '#f3f4f6', '#ffffff'],
};

/** Nas cores com matiz, qual tom do Tailwind entra no lugar de cada tom no escuro (os que faltam não mudam). */
const TROCA_ESCURO = {
    fundo: { 50: 950, 100: 900, 200: 800 },
    texto: { 500: 400, 600: 400, 700: 300, 800: 300, 900: 200, 950: 100 },
    borda: { 50: 950, 100: 900, 200: 800, 300: 700 },
};

/** Cores próprias do sistema: [claro, escuro]. Uso: text-negativo, bg-grafico, stroke-eixo... */
const PROPRIAS = {
    grafico: ['#257de0', '#4a97ec'],
    'grafico-suave': ['#92bff0', '#2c5585'],
    concluido: ['#0aac23', '#22b83a'],
    positivo: ['#006c10', '#4ade80'],
    negativo: ['#b42324', '#f87171'],
    apoio: ['#666666', '#9ca3af'],
    eixo: ['#c2c2c2', '#6b7280'],
    grade: ['#e7e7e7', '#374151'],
};

const claro = {};
const escuro = {};

function variavel(nome, corClara, corEscura) {
    claro[`--${nome}`] = rgb(corClara);
    escuro[`--${nome}`] = rgb(corEscura);

    return `rgb(var(--${nome}) / <alpha-value>)`;
}

function paleta(uso) {
    const cores = {};

    for (const nome of NEUTRAS) {
        cores[nome] = Object.fromEntries(TONS.map((tom, i) => [
            tom, variavel(`${uso}-${nome}-${tom}`, colors[nome][tom], NEUTRAS_ESCURO[uso][i]),
        ]));
    }

    for (const nome of MATIZES) {
        cores[nome] = Object.fromEntries(Object.entries(TROCA_ESCURO[uso]).map(([tom, noEscuro]) => [
            tom, variavel(`${uso}-${nome}-${tom}`, colors[nome][tom], colors[nome][noEscuro]),
        ]));
    }

    return cores;
}

const superficie = variavel('superficie', '#ffffff', '#1f2937');
const contraste = variavel('contraste', '#000000', '#ffffff');
const fundo = { ...paleta('fundo'), white: superficie };
const texto = { ...paleta('texto'), black: contraste };
const borda = paleta('borda');

export const cores = {
    colors: Object.fromEntries(Object.entries(PROPRIAS).map(([nome, [c, e]]) => [nome, variavel(nome, c, e)])),
    backgroundColor: fundo,
    gradientColorStops: fundo,
    textColor: texto,
    fill: { black: contraste },
    borderColor: { ...borda, DEFAULT: borda.gray[200] },
    divideColor: { ...borda, DEFAULT: borda.gray[200] },
    ringColor: { ...borda, black: contraste },
    ringOffsetColor: { DEFAULT: 'rgb(var(--superficie))' },
};

export const temas = plugin(({ addBase }) => {
    addBase({
        ':root': claro,
        '.dark': { ...escuro, 'color-scheme': 'dark' },
        '.dark body': { 'background-color': 'rgb(var(--fundo-gray-100))' },
        // O plugin de formulários deixa os campos com fundo branco fixo.
        '.dark :where(input:not([type=range]), select, textarea)': { 'background-color': 'rgb(var(--fundo-gray-100))' },
    });
});
