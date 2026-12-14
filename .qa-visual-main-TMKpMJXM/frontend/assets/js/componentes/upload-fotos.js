/**
 * Seleção de fotos com pré-visualização em miniatura e remoção individual
 * antes do envio. O backend confere de novo tipo, tamanho e quantidade.
 * @module componentes/upload-fotos
 */

import { criar, icone, mostrarAviso, limparAviso, substituir } from '../core/dom.js';

/** Tamanho máximo por foto (igual a fotos.tamanho_max_bytes do backend). */
const TAMANHO_MAXIMO_BYTES = 8 * 1024 * 1024;
const TIPOS_ACEITOS = ['image/jpeg', 'image/png', 'image/webp'];

/**
 * Liga o comportamento de seleção de fotos a um <input type="file">.
 * @param {{entrada: HTMLInputElement, lista: HTMLElement, aviso: HTMLElement, limite: number}} config
 * @returns {{arquivos: () => File[], limpar: () => void}}
 */
export function criarUploadFotos({ entrada, lista, aviso, limite }) {
    let arquivos = [];
    const enderecos = new Map();

    const renderizar = () => {
        substituir(lista, arquivos.map((arquivo, indice) => {
            if (!enderecos.has(arquivo)) {
                enderecos.set(arquivo, URL.createObjectURL(arquivo));
            }
            const numero = indice + 1;
            return criar('div', { classe: 'miniatura' }, [
                criar('img', { src: enderecos.get(arquivo), alt: `Foto ${numero} selecionada` }),
                criar('button', {
                    classe: 'miniatura__remover',
                    type: 'button',
                    'aria-label': `Remover foto ${numero}`,
                    aoClicar: () => remover(arquivo),
                }, icone('fechar')),
            ]);
        }));
    };

    const remover = (arquivo) => {
        URL.revokeObjectURL(enderecos.get(arquivo));
        enderecos.delete(arquivo);
        arquivos = arquivos.filter((item) => item !== arquivo);
        limparAviso(aviso);
        renderizar();
        entrada.focus();
    };

    entrada.addEventListener('change', () => {
        const problemas = [];
        for (const arquivo of entrada.files ?? []) {
            if (arquivos.length >= limite) {
                problemas.push(`Você pode enviar até ${limite} fotos.`);
                break;
            }
            if (!TIPOS_ACEITOS.includes(arquivo.type)) {
                problemas.push(`"${arquivo.name}" não é uma foto aceita (use JPG, PNG ou WEBP).`);
                continue;
            }
            if (arquivo.size > TAMANHO_MAXIMO_BYTES) {
                problemas.push(`"${arquivo.name}" passa de 8 MB.`);
                continue;
            }
            arquivos.push(arquivo);
        }
        entrada.value = '';
        if (problemas.length) {
            mostrarAviso(aviso, 'alerta', criar('ul', {}, problemas.map((texto) => criar('li', { texto }))));
        } else {
            limparAviso(aviso);
        }
        renderizar();
    });

    return {
        arquivos: () => [...arquivos],
        limpar: () => {
            for (const endereco of enderecos.values()) {
                URL.revokeObjectURL(endereco);
            }
            enderecos.clear();
            arquivos = [];
            limparAviso(aviso);
            renderizar();
        },
    };
}
