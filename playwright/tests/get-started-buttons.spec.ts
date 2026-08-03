import { expect, test } from '@playwright/test';

test.describe('Marketing Get Started Buttons', () => {
    test('home CTA buttons navigate correctly', async ({ page }) => {
        await page.goto('/en', { waitUntil: 'networkidle' });

        const clientButton = page.getByRole('link', { name: /I Need Services/i });
        await clientButton.scrollIntoViewIfNeeded();
        await Promise.all([
            page.waitForURL(/\/en\/register\?type=client/),
            clientButton.click(),
        ]);
        await expect(page.locator('#user_type')).toHaveValue('client');

        await page.goto('/en', { waitUntil: 'networkidle' });

        const taskerButton = page.getByRole('link', { name: /I Offer Services/i });
        await taskerButton.scrollIntoViewIfNeeded();
        await Promise.all([
            page.waitForURL(/\/en\/register\?type=tasker/),
            taskerButton.click(),
        ]);
        await expect(page.locator('#user_type')).toHaveValue('tasker');
    });

    test('how it works CTA buttons navigate correctly', async ({ page }) => {
        await page.goto('/en/how-it-works', { waitUntil: 'networkidle' });

        const clientButton = page.getByRole('link', { name: /I Need Services/i });
        await clientButton.scrollIntoViewIfNeeded();
        await Promise.all([
            page.waitForURL(/\/en\/register\?type=client/),
            clientButton.click(),
        ]);
        await expect(page.locator('#user_type')).toHaveValue('client');

        await page.goto('/en/how-it-works', { waitUntil: 'networkidle' });

        const taskerButton = page.getByRole('link', { name: /I Offer Services/i });
        await taskerButton.scrollIntoViewIfNeeded();
        await Promise.all([
            page.waitForURL(/\/en\/register\?type=tasker/),
            taskerButton.click(),
        ]);
        await expect(page.locator('#user_type')).toHaveValue('tasker');
    });

    test('pricing and success stories get started buttons navigate to register', async ({ page }) => {
        for (const path of ['/en/pricing', '/en/success-stories']) {
            await page.goto(path, { waitUntil: 'networkidle' });
            const getStartedButton = page.getByRole('link', { name: /^Get Started$/i }).first();
            await getStartedButton.scrollIntoViewIfNeeded();
            await Promise.all([
                page.waitForURL(/\/en\/register/),
                getStartedButton.click(),
            ]);
            await expect(page).toHaveURL(/\/en\/register/);
        }
    });

    test('tasker guide signup CTA preselects tasker role', async ({ page }) => {
        await page.goto('/en/tasker-guide', { waitUntil: 'networkidle' });

        const signUpButton = page.getByRole('link', { name: /Sign Up as Tasker/i });
        await signUpButton.scrollIntoViewIfNeeded();
        await Promise.all([
            page.waitForURL(/\/en\/register\?type=tasker/),
            signUpButton.click(),
        ]);

        await expect(page.locator('#user_type')).toHaveValue('tasker');
    });
});
