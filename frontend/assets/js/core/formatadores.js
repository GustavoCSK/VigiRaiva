/**
 * Formatação de datas, números e valores para exibição em pt-BR.
 * As datas da API vêm como "YYYY-MM-DD HH:MM:SS" no fuso de Canoinhas;
 * a formatação é feita por texto para não sofrer conversão de fuso.
 * @module core/formatadores
 */

const MESES = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
const NUMERO = new Intl.NumberFormat('pt-BR');
const DECIMAL = new Intl.NumberFormat('pt-BR', { maximumFractionDigits: 1 });

/**
 * Completa com zero à esquerda.
 * @param {number} valor - Número.
 * @returns {string} Dois dígitos.
 */
function doisDigitos(valor) {
    return String(valor).padStart(2, '0');
}

/**
 * "2026-11-18 14:05:00" → "18/11/2026 14:05".
 * @param {string|null} texto - Data e hora da API.
 * @returns {string} Data e hora legíveis (vazio se não houver).
 */
export function formatarDataHora(texto) {
    if (!texto) {
        return '';
    }
    const [data, hora = ''] = String(texto).split(/[ T]/);
    return `${formatarData(data)} ${hora.slice(0, 5)}`.trim();
}

/**
 * "2026-11-18" → "18/11/2026".
 * @param {string|null} texto - Data da API.
 * @returns {string} Data legível.
 */
export function formatarData(texto) {
    if (!texto) {
        return '';
    }
    const [ano, mes, dia] = String(texto).slice(0, 10).split('-');
    return `${dia}/${mes}/${ano}`;
}

/**
 * "2026-11" → "nov/2026".
 * @param {string} texto - Ano e mês.
 * @returns {string} Mês legível.
 */
export function formatarMes(texto) {
    const [ano, mes] = String(texto).split('-');
    return `${MESES[Number(mes) - 1] ?? mes}/${ano}`;
}

/**
 * Data local no formato de <input type="datetime-local">.
 * @param {Date} [data] - Data (padrão: agora).
 * @returns {string} "YYYY-MM-DDTHH:MM".
 */
export function paraEntradaDataHora(data = new Date()) {
    return `${paraEntradaData(data)}T${doisDigitos(data.getHours())}:${doisDigitos(data.getMinutes())}`;
}

/**
 * Data local no formato de <input type="date">.
 * @param {Date} [data] - Data (padrão: hoje).
 * @returns {string} "YYYY-MM-DD".
 */
export function paraEntradaData(data = new Date()) {
    return `${data.getFullYear()}-${doisDigitos(data.getMonth() + 1)}-${doisDigitos(data.getDate())}`;
}

/**
 * Data de N dias atrás, no formato de <input type="date">.
 * @param {number} dias - Quantidade de dias.
 * @returns {string} "YYYY-MM-DD".
 */
export function diasAtras(dias) {
    const data = new Date();
    data.setDate(data.getDate() - dias);
    return paraEntradaData(data);
}

/**
 * "2026-11-18 14:05:00" → "2026-11-18T14:05" (para preencher datetime-local).
 * @param {string} texto - Data e hora da API.
 * @returns {string} Valor do campo.
 */
export function apiParaEntradaDataHora(texto) {
    return String(texto ?? '').replace(' ', 'T').slice(0, 16);
}

/**
 * 1/0/true/false → "Sim"/"Não".
 * @param {any} valor - Valor booleano da API.
 * @returns {string} Sim ou Não (vazio se nulo).
 */
export function simNao(valor) {
    if (valor === null || valor === undefined || valor === '') {
        return '';
    }
    return Number(valor) === 1 || valor === true ? 'Sim' : 'Não';
}

/**
 * Número inteiro com separador de milhar.
 * @param {number} valor - Número.
 * @returns {string} Número formatado.
 */
export function formatarNumero(valor) {
    return NUMERO.format(Number(valor ?? 0));
}

/**
 * Percentual com uma casa decimal; nulo vira "sem dados".
 * @param {number|null} valor - Percentual (0 a 100).
 * @returns {string} Ex.: "42,5%".
 */
export function formatarPercentual(valor) {
    return valor === null || valor === undefined ? 'sem dados' : `${DECIMAL.format(valor)}%`;
}

/**
 * Número decimal com uma casa.
 * @param {number|null} valor - Número.
 * @returns {string} Número formatado ou "sem dados".
 */
export function formatarDecimal(valor) {
    return valor === null || valor === undefined ? 'sem dados' : DECIMAL.format(valor);
}

/**
 * Nome do bairro ou o texto padrão para registros sem bairro.
 * @param {string|null} nome - Nome do bairro.
 * @returns {string} Nome a exibir.
 */
export function nomeBairro(nome) {
    return nome || 'Bairro não identificado';
}
