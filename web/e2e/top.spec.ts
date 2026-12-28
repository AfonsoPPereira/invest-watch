import { AxeBuilder } from '@axe-core/playwright'
import { expect, test, type Page } from '@playwright/test'
import { execFileSync } from 'node:child_process'

const MAIL_API = 'http://localhost:8135/api/v1'

const artisan = (...args: string[]) =>
  execFileSync('docker', ['compose', '-f', '../docker-compose.e2e.yml', 'exec', '-T', 'app', 'php', 'artisan', ...args])

async function expectAccessible(page: Page) {
  const { violations } = await new AxeBuilder({ page }).analyze()
  expect(violations.map(({ id, nodes }) => [id, nodes.map(({ html }) => html)])).toEqual([])
}

test('from the public ranking to the top by email', async ({ page, request }, { project, repeatEachIndex }) => {
  const email = `${project.name}-${repeatEachIndex}@example.com`

  await page.goto('/')
  await expect(page.getByRole('heading', { name: 'Top 10' })).toBeVisible()
  await expect(page.getByLabel('Risco até')).toHaveValue('5')
  await page.getByLabel('Tipo').selectOption('Só ETFs')
  await expect(page.getByText(/^Ação ·/)).toHaveCount(0)
  await page.getByText('Porquê, preço e notícias').first().click()
  await expect(page.getByRole('img', { name: /^De .+ para / })).toBeVisible()
  await expect(page.getByRole('heading', { name: 'Estas previsões acertam?' })).toBeVisible()
  await expectAccessible(page)
  const overflow = () => page.locator('html').evaluate((html) => html.scrollWidth - html.clientWidth)
  expect(await overflow()).toBe(0)

  await page.getByRole('button', { name: 'Avisos por email' }).click()
  await page.getByRole('button', { name: 'Ainda não tenho conta' }).click()
  await page.getByLabel('Email').fill(email)
  await page.getByLabel('Palavra-passe').fill('correct horse battery')
  await expectAccessible(page)
  await page.getByRole('button', { name: 'Criar conta' }).click()

  await expect(page.getByRole('heading', { name: 'Avisos por email' })).toBeFocused()
  await expect(page.getByLabel('Risco até')).toHaveValue('3')
  await page.getByLabel('Ganho mínimo').fill('0.5')
  await page.getByRole('button', { name: 'Guardar avisos' }).click()
  await expect(page.getByText('Guardado.')).toBeVisible()
  await expectAccessible(page)
  expect(await overflow()).toBe(0)

  // What the daily update does after it finishes.
  artisan('alerts:send')
  artisan('queue:work', '--stop-when-empty')

  await page.reload()
  await page.getByRole('button', { name: 'Avisos por email' }).click()
  await expect(page.getByText(/\(risco /)).toBeVisible()
  const inbox = await (await request.get(`${MAIL_API}/search`, { params: { query: `to:${email}` } })).json()
  expect(inbox.messages.map(({ Subject }: { Subject: string }) => Subject)).toEqual([
    expect.stringMatching(/^Top de ganhos previstos: .+ \(\+.+%\)$/),
  ])

  await page.getByRole('button', { name: 'Sair' }).click()
  await expect(page.getByRole('heading', { name: 'Top 10' })).toBeVisible()
  await expect(page.getByRole('button', { name: 'Sair' })).toHaveCount(0)
})

test('can be installed', async ({ playwright, baseURL }, testInfo) => {
  // Test pages are incognito, where Chrome never installs apps. A profile is not.
  const { channel, viewport, isMobile, userAgent } = testInfo.project.use
  const context = await playwright.chromium.launchPersistentContext(testInfo.outputPath('profile'), {
    channel,
    viewport,
    isMobile,
    userAgent,
  })
  const page = await context.newPage()
  await page.goto(baseURL!)
  const devtools = await context.newCDPSession(page)
  const { errors } = await devtools.send('Page.getAppManifest')
  expect(errors).toEqual([])
  const { installabilityErrors } = await devtools.send('Page.getInstallabilityErrors')
  expect(installabilityErrors).toEqual([])
  await context.close()
})
