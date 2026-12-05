/**
 * pwa.ui — script comum a todas as páginas: Alpine.js, registro do service
 * worker, indicador de conexão e limpeza dos dados locais no logout.
 */
import Alpine from 'alpinejs';
import { lerFila, limparTudo } from './offline/db.js';

window.Alpine = Alpine;

// Instalação da PWA: o navegador avisa (uma única vez) que o app pode ser instalado. O evento pode chegar
// antes do Alpine iniciar, por isso é guardado aqui e repassado ao store "instalacao" (botão no layout).
let promptInstalacao = null;
window.addEventListener('beforeinstallprompt', (evento) => {
    evento.preventDefault();
    promptInstalacao = evento;
    if (Alpine.store('instalacao')) Alpine.store('instalacao').disponivel = true;
});
window.addEventListener('appinstalled', () => {
    promptInstalacao = null;
    if (Alpine.store('instalacao')) Alpine.store('instalacao').disponivel = false;
});

if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/build/sw.js', { scope: '/' }).catch((e) => console.warn('[DEM] SW não registrado', e));
    });
}

// Indicador global de conexão (usado nas telas de gestão)
document.addEventListener('alpine:init', () => {
    Alpine.store('instalacao', {
        disponivel: promptInstalacao !== null,
        async instalar() {
            if (!promptInstalacao) return;
            promptInstalacao.prompt();
            await promptInstalacao.userChoice;
            promptInstalacao = null;
            this.disponivel = false;
        },
    });

    Alpine.store('conexao', {
        online: navigator.onLine,
        init() {
            window.addEventListener('online', () => (this.online = true));
            window.addEventListener('offline', () => (this.online = false));
        },
    });
});

// Logout: apaga IndexedDB e caches antes de encerrar a sessão no servidor
document.addEventListener('submit', async (evento) => {
    const form = evento.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-logout') || form.dataset.limpo) return;
    evento.preventDefault();
    // Lançamentos do diário ainda não enviados seriam perdidos: pede confirmação
    const pendentes = (await lerFila().catch(() => [])).length;
    if (pendentes && !confirm(`Há ${pendentes} lançamento(s) do diário ainda não sincronizado(s). Se sair agora eles serão perdidos. Deseja sair mesmo assim?`)) {
        return;
    }
    try {
        await limparTudo();
    } finally {
        form.dataset.limpo = '1';
        form.submit();
    }
});

// Alpine inicia depois que todos os módulos da página registraram seus componentes
document.addEventListener('DOMContentLoaded', () => Alpine.start());
