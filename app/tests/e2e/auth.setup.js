import { test as setup, expect } from '@playwright/test';
import { entrar, ESTADO_GESTOR } from './apoio.js';

setup('login do gestor abre o painel e o diário', async ({ page }) => {
    await entrar(page, 'gestor@dem.local');
    await page.waitForURL('**/painel');
    await expect(page.getByRole('heading', { name: /Olá, Carlos/ })).toBeVisible();

    await page.goto('/diario');
    await expect(page.getByTestId('app-diario')).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Diário' })).toBeVisible();
    await expect(page.getByTestId('status-sync')).toHaveText('Sincronizado');
    await expect(page.getByTestId('cartao-turma')).toHaveCount(5);
    await page.context().storageState({ path: ESTADO_GESTOR });
});
