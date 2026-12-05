// Gera doc/entrega-2.docx a partir de doc/infraestrutura.md, no formato ABNT da Entrega 1 (o mesmo do PDF):
// Times New Roman 12, espaçamento 1,5, texto justificado com recuo de 1,25 cm, margens 3/3/2/2 cm,
// capa centralizada, seções "1 TÍTULO" e legendas "Figura N –" / "Quadro N –" acima da ilustração. Tudo em preto.
// Uso (a partir de app/):  npm run docx
import { readFileSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { marked } from 'marked';
import {
    AlignmentType, BorderStyle, Document, ExternalHyperlink, HeadingLevel, ImageRun, LevelFormat, Packer,
    LineRuleType, Paragraph, Table, TableCell, TableRow, TextRun, WidthType,
} from 'docx';

const DOC = resolve(dirname(fileURLToPath(import.meta.url)), '../../doc');
const md = readFileSync(resolve(DOC, 'infraestrutura.md'), 'utf8')
    .replace(/^# .*\n/, '')
    .replace(/^\*\*Práticas Extensionistas IV[\s\S]*?\n\n/m, '');

const PRETO = '000000';
const FONTE = 'Times New Roman';
const MONO = 'Courier New';
const RECUO = 709;           // 1,25 cm
const LARGURA = 9071;        // largura útil: 21 cm - 3 cm - 2 cm = 16 cm (em twips)
const LINHA_15 = 360;        // espaçamento 1,5
const LINHA_1 = 240;         // espaçamento simples

const entidades = (s) => s.replace(/&amp;/g, '&').replace(/&lt;/g, '<').replace(/&gt;/g, '>')
    .replace(/&quot;/g, '"').replace(/&#39;/g, "'");

// ---------- trechos (inline) ----------
function trechos(tokens, fmt = {}) {
    const runs = [];
    for (const t of tokens ?? []) {
        switch (t.type) {
            case 'strong': runs.push(...trechos(t.tokens, { ...fmt, bold: true })); break;
            case 'em': runs.push(...trechos(t.tokens, { ...fmt, italics: true })); break;
            case 'codespan':
                runs.push(new TextRun({ text: entidades(t.text), font: MONO, size: fmt.tamanhoCodigo ?? 21, bold: fmt.bold, color: PRETO, allCaps: false }));
                break;
            case 'link':
                runs.push(new ExternalHyperlink({ link: t.href, children: trechos(t.tokens, fmt) }));
                break;
            case 'br': runs.push(new TextRun({ break: 1 })); break;
            case 'text':
            case 'escape':
                if (t.tokens?.length) runs.push(...trechos(t.tokens, fmt));
                else runs.push(new TextRun({ text: entidades(t.text).replace(/\n/g, ' '), bold: fmt.bold, italics: fmt.italics, size: fmt.tamanho, color: PRETO, allCaps: fmt.caixaAlta }));
                break;
            default:
                if (t.text) runs.push(new TextRun({ text: entidades(t.text).replace(/\n/g, ' '), color: PRETO, size: fmt.tamanho }));
        }
    }
    return runs;
}

const textoPuro = (tokens) => (tokens ?? []).map((t) => (t.tokens ? textoPuro(t.tokens) : entidades(t.text ?? ''))).join('');

// ---------- blocos ----------
let figura = 0;
let quadro = 0;
let listaNumerada = 0;
const numeracoes = [];
const corpo = [];

const paragrafo = (children, extra = {}) => new Paragraph({
    children, alignment: AlignmentType.JUSTIFIED, indent: { firstLine: RECUO }, spacing: { line: LINHA_15, before: 0, after: 0 }, ...extra,
});
const legenda = (texto) => new Paragraph({
    children: [new TextRun({ text: texto, bold: true, color: PRETO })],
    alignment: AlignmentType.CENTER, keepNext: true, spacing: { line: LINHA_15, before: 240, after: 60 },
});

function tamanhoPng(caminho) {
    const b = readFileSync(caminho);
    return { w: b.readUInt32BE(16), h: b.readUInt32BE(20) };
}

function imagem(src, alt) {
    const caminho = resolve(DOC, src);
    const { w, h } = tamanhoPng(caminho);
    const maxW = 604, maxH = 700; // px a 96 dpi: 16 cm de largura, ~18,5 cm de altura
    const escala = Math.min(maxW / w, maxH / h, 1);
    corpo.push(legenda(`Figura ${++figura} – ${alt}`));
    corpo.push(new Paragraph({
        alignment: AlignmentType.CENTER, spacing: { line: LINHA_1, lineRule: LineRuleType.AUTO, before: 0, after: 240 }, keepLines: true,
        children: [new ImageRun({ type: 'png', data: readFileSync(caminho), transformation: { width: Math.round(w * escala), height: Math.round(h * escala) }, altText: { title: alt, description: alt, name: alt } })],
    }));
}

function tabela(t) {
    const colunas = t.header.length;
    // larguras proporcionais ao conteúdo, com mínimo para colunas curtas
    const pesos = t.header.map((_, i) => {
        const textos = [t.header[i], ...t.rows.map((r) => r[i])].map((c) => textoPuro(c.tokens).length);
        return Math.min(Math.max(...textos, 12), 60);
    });
    const soma = pesos.reduce((a, b) => a + b, 0);
    const larguras = pesos.map((p) => Math.floor((p / soma) * LARGURA));
    larguras[colunas - 1] += LARGURA - larguras.reduce((a, b) => a + b, 0);
    const borda = { style: BorderStyle.SINGLE, size: 4, color: PRETO };
    const celula = (c, i, cabecalho) => new TableCell({
        width: { size: larguras[i], type: WidthType.DXA },
        borders: { top: borda, bottom: borda, left: borda, right: borda },
        margins: { top: 40, bottom: 40, left: 80, right: 80 },
        children: [new Paragraph({
            spacing: { line: LINHA_1, before: 0, after: 0 }, alignment: AlignmentType.LEFT,
            children: trechos(c.tokens, { bold: cabecalho || undefined, tamanho: 20, tamanhoCodigo: 18 }),
        })],
    });
    corpo.push(new Table({
        width: { size: LARGURA, type: WidthType.DXA },
        columnWidths: larguras,
        rows: [
            new TableRow({ tableHeader: true, children: t.header.map((c, i) => celula(c, i, true)) }),
            ...t.rows.map((r) => new TableRow({ cantSplit: true, children: r.map((c, i) => celula(c, i, false)) })),
        ],
    }));
    corpo.push(new Paragraph({ spacing: { line: LINHA_1, after: 120 }, children: [] }));
}

function lista(t, nivel = 0, ref = null) {
    let referencia = ref;
    if (t.ordered && !ref) {
        referencia = `num-${++listaNumerada}`;
        numeracoes.push({
            reference: referencia,
            levels: [0, 1, 2].map((n) => ({
                level: n, format: LevelFormat.DECIMAL, text: `%${n + 1}.`, start: n === 0 ? (t.start === '' || t.start === undefined ? 1 : Number(t.start)) : 1,
                alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: RECUO * (n + 1), hanging: 360 } } },
            })),
        });
    }
    for (const item of t.items) {
        let primeiro = true;
        for (const sub of item.tokens) {
            if (sub.type === 'space') continue;
            if (sub.type === 'list') { lista(sub, nivel + 1, sub.ordered ? referencia : null); continue; }
            // o primeiro parágrafo do item leva o marcador/número; os seguintes continuam alinhados ao texto
            corpo.push(new Paragraph({
                children: trechos(sub.tokens ?? [sub]),
                alignment: AlignmentType.JUSTIFIED, spacing: { line: LINHA_15, before: 0, after: 0 },
                ...(primeiro
                    ? { numbering: t.ordered ? { reference: referencia, level: nivel } : { reference: 'marcador', level: nivel } }
                    : { indent: { left: RECUO * (nivel + 1) } }),
            }));
            primeiro = false;
        }
    }
}

function codigo(texto) {
    const borda = { style: BorderStyle.SINGLE, size: 4, color: PRETO, space: 4 };
    for (const linha of texto.split('\n')) {
        corpo.push(new Paragraph({
            spacing: { line: LINHA_1, before: 0, after: 0 }, alignment: AlignmentType.LEFT,
            border: { top: borda, bottom: borda, left: borda, right: borda },
            children: [new TextRun({ text: linha || ' ', font: MONO, size: 20, color: PRETO })],
        }));
    }
    corpo.push(new Paragraph({ spacing: { line: LINHA_1, after: 120 }, children: [] }));
}

function bloco(t) {
    switch (t.type) {
        case 'heading': {
            const secao = t.depth === 2;
            const tokens = secao ? t.tokens.map((x, i) => (i === 0 && x.type === 'text' ? { ...x, tokens: undefined, text: x.text.replace(/^(\d+)\.\s/, '$1 ') } : x)) : t.tokens;
            corpo.push(new Paragraph({
                heading: secao ? HeadingLevel.HEADING_1 : HeadingLevel.HEADING_2,
                children: trechos(tokens, { bold: true, caixaAlta: secao }),
                keepNext: true,
            }));
            break;
        }
        case 'paragraph': {
            const unico = t.tokens.length === 1 ? t.tokens[0] : null;
            if (unico?.type === 'image') { imagem(unico.href, unico.text); break; }
            if (unico?.type === 'em' && /^Quadro: /.test(textoPuro(unico.tokens))) {
                corpo.push(legenda(`Quadro ${++quadro} – ${textoPuro(unico.tokens).replace(/^Quadro: /, '')}`));
                break;
            }
            corpo.push(paragrafo(trechos(t.tokens)));
            break;
        }
        case 'list': lista(t); break;
        case 'table': tabela(t); break;
        case 'code': codigo(t.text); break;
        case 'blockquote': t.tokens.forEach(bloco); break;
        default: break; // hr, space, html
    }
}

marked.lexer(md).forEach(bloco);

// ---------- capa (formato da Entrega 1) ----------
const capaLinha = (texto, antes = 0, caixaAlta = true) => new Paragraph({
    alignment: AlignmentType.CENTER, spacing: { line: LINHA_15, before: antes, after: 0 },
    children: [new TextRun({ text: texto, bold: true, color: PRETO, allCaps: caixaAlta })],
});
const capa = [
    capaLinha('Universidade do Oeste de Santa Catarina – UNOESC'),
    capaLinha('Curso de Análise e Desenvolvimento de Sistemas'),
    capaLinha('João Vitor Bernardon Schweikart', 3960),
    capaLinha('Práticas Extensionistas IV', 2160),
    capaLinha('Diário Escolar Municipal: configuração da infraestrutura em nuvem da PWA para escolas municipais do interior', 1440),
    capaLinha('CHAPECÓ – SC, dezembro de 2026.', 3600, false),
];

const margens = { top: 1701, left: 1701, bottom: 1134, right: 1134 };
const documento = new Document({
    creator: 'João Vitor Bernardon Schweikart',
    title: 'Diário Escolar Municipal: configuração da infraestrutura em nuvem',
    styles: {
        default: {
            document: { run: { font: FONTE, size: 24, color: PRETO }, paragraph: { spacing: { line: LINHA_15 } } },
            heading1: { run: { font: FONTE, size: 24, bold: true, color: PRETO }, paragraph: { spacing: { before: 360, after: 0, line: LINHA_15 }, keepNext: true } },
            heading2: { run: { font: FONTE, size: 24, bold: true, color: PRETO }, paragraph: { spacing: { before: 360, after: 0, line: LINHA_15 }, keepNext: true } },
            hyperlink: { run: { color: PRETO, underline: {} } },
        },
    },
    numbering: {
        config: [
            {
                reference: 'marcador',
                levels: [0, 1, 2].map((n) => ({
                    level: n, format: LevelFormat.BULLET, text: ['•', '◦', '▪'][n], alignment: AlignmentType.LEFT,
                    style: { paragraph: { indent: { left: RECUO * (n + 1), hanging: 360 } } },
                })),
            },
            ...numeracoes,
        ],
    },
    sections: [
        { properties: { page: { size: { width: 11906, height: 16838 }, margin: margens } }, children: capa },
        { properties: { page: { size: { width: 11906, height: 16838 }, margin: margens } }, children: corpo },
    ],
});

writeFileSync(resolve(DOC, 'entrega-2.docx'), await Packer.toBuffer(documento));
console.log(`gerado doc/entrega-2.docx (${figura} figuras, ${quadro} quadros)`);
