// Gera doc/entrega-2.pdf a partir de doc/infraestrutura.md, no mesmo formato ABNT da Entrega 1:
// Times New Roman 12, espaçamento 1,5, texto justificado, margens 3/3/2/2 cm, capa centralizada,
// seções "1 TÍTULO" e legendas "Figura N –" / "Quadro N –" acima da ilustração. Tudo em preto.
// Uso (a partir de app/):  npm run pdf   (o HTML intermediário fica numa pasta temporária, apagada no fim)
import { mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { marked } from 'marked';
import { chromium } from '@playwright/test';

const DOC = resolve(dirname(fileURLToPath(import.meta.url)), '../../doc');
const md = readFileSync(resolve(DOC, 'infraestrutura.md'), 'utf8')
    .replace(/^# .*\n/, '')                                  // o título vai na capa
    .replace(/^\*\*Práticas Extensionistas IV[\s\S]*?\n\n/m, ''); // cabeçalho repetido da capa

let figura = 0;
let quadro = 0;
const corpo = marked.parse(md)
    // seções no padrão "1 TÍTULO" (sem ponto após o número; a caixa alta vem do CSS)
    .replace(/<h2>(\d+)\.\s/g, '<h2>$1 ')
    // figuras: legenda acima, centralizada e em negrito
    .replace(/<p><img src="([^"]+)" alt="([^"]*)"><\/p>/g, (_, src, alt) =>
        `<figure><p class="legenda">Figura ${++figura} – ${alt}</p><img src="${src}" alt="${alt}"></figure>`)
    // quadros: a linha "*Quadro: ...*" do Markdown vira a legenda acima da tabela
    .replace(/<p><em>Quadro: ([^<]+)<\/em><\/p>\s*<table>/g, (_, titulo) =>
        `<p class="legenda">Quadro ${++quadro} – ${titulo}</p><table>`);

const html = `<!doctype html><html lang="pt-BR"><head><meta charset="utf-8">
<base href="${pathToFileURL(DOC + '/').href}">
<style>
  * { color: #000 !important; }
  body { font-family: 'Times New Roman', 'Liberation Serif', Tinos, serif; font-size: 12pt; line-height: 1.5; margin: 0; }
  p, li { text-align: justify; margin: 0; }
  p { text-indent: 1.25cm; }
  li p, td p, th p, blockquote p { text-indent: 0; }
  blockquote { margin: 0; padding: 0; }
  blockquote p { text-indent: 1.25cm; }
  ul, ol { margin: 0; padding-left: 1.25cm; }
  h2, h3 { font-size: 12pt; font-weight: bold; margin: 18pt 0 0; page-break-after: avoid; break-after: avoid; }
  h2 { text-transform: uppercase; }
  h2 code, h3 code { text-transform: none; }
  h2 + *, h3 + * { page-break-before: avoid; }
  strong { font-weight: bold; }
  a { text-decoration: none; }
  code { font-family: 'Courier New', 'Liberation Mono', monospace; font-size: 10.5pt; }
  pre { font-size: 10pt; line-height: 1.15; border: 0.5pt solid #000; padding: 6pt 8pt; margin: 6pt 0; white-space: pre-wrap; overflow-wrap: anywhere; page-break-inside: avoid; }
  pre code { font-size: 10pt; }
  hr { display: none; }

  /* capa no formato da Entrega 1 */
  .capa { height: 245mm; display: flex; flex-direction: column; justify-content: space-between; text-align: center; font-weight: bold; text-transform: uppercase; page-break-after: always; }
  .capa p { text-align: center; text-indent: 0; }
  .capa .data { text-transform: none; }

  /* ilustrações e quadros: legenda acima, centralizada e em negrito */
  .legenda { text-align: center; text-indent: 0; font-weight: bold; margin: 12pt 0 4pt; page-break-after: avoid; break-after: avoid; }
  figure { margin: 0 0 12pt; page-break-inside: avoid; break-inside: avoid; }
  figure img { display: block; margin: 0 auto; max-width: 100%; max-height: 195mm; }
  table { border-collapse: collapse; width: 100%; margin: 0 0 12pt; font-size: 10pt; line-height: 1.2; page-break-inside: auto; }
  tr { page-break-inside: avoid; break-inside: avoid; }
  th, td { border: 0.5pt solid #000; padding: 3pt 5pt; vertical-align: top; text-align: left; background: none; }
  th { font-weight: bold; }
  td code, th code { font-size: 9pt; }
</style></head><body>
<section class="capa">
  <div>
    <p>Universidade do Oeste de Santa Catarina – UNOESC</p>
    <p>Curso de Análise e Desenvolvimento de Sistemas</p>
  </div>
  <p>João Vitor Bernardon Schweikart</p>
  <p>Práticas Extensionistas IV</p>
  <p>Diário Escolar Municipal: configuração da infraestrutura em nuvem da PWA para escolas municipais do interior</p>
  <p class="data">CHAPECÓ – SC, dezembro de 2026.</p>
</section>
${corpo}
</body></html>`;

const pastaTemp = mkdtempSync(join(tmpdir(), 'dem-pdf-'));
const arquivoHtml = join(pastaTemp, 'entrega-2.html');
writeFileSync(arquivoHtml, html);
const browser = await chromium.launch();
const page = await browser.newPage();
await page.goto(pathToFileURL(arquivoHtml).href, { waitUntil: 'networkidle' });
await page.pdf({
    path: resolve(DOC, 'entrega-2.pdf'),
    format: 'A4',
    printBackground: true,
    margin: { top: '30mm', left: '30mm', bottom: '20mm', right: '20mm' },
});
await browser.close();
rmSync(pastaTemp, { recursive: true, force: true });
console.log(`gerado doc/entrega-2.pdf (${figura} figuras, ${quadro} quadros)`);
